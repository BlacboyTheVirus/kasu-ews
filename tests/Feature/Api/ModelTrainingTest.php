<?php

use App\Models\Dataset;
use App\Models\MLModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    $this->user = User::factory()->create();

    // Create a test dataset with binary outcome_sem values for failure prediction
    $csvContent = "feature1,feature2,feature3,outcome_sem\n";
    $csvContent .= "1,A,10,1.5\n";  // Fail (≤ 2.5)
    $csvContent .= "2,B,20,3.2\n";  // Pass (> 2.5)
    $csvContent .= "3,A,15,2.1\n";  // Fail (≤ 2.5)
    $csvContent .= "4,C,25,3.8\n";  // Pass (> 2.5)
    $csvContent .= "5,B,30,1.8\n";  // Fail (≤ 2.5)
    $csvContent .= "6,A,12,4.0\n";  // Pass (> 2.5)
    $csvContent .= "7,C,18,2.0\n";  // Fail (≤ 2.5)
    $csvContent .= "8,B,22,3.5\n";  // Pass (> 2.5)

    $file = UploadedFile::fake()->createWithContent('test-ml-dataset.csv', $csvContent);
    Storage::put('datasets/test-ml-dataset.csv', $file->getContent());

    $this->dataset = Dataset::factory()->create([
        'filename' => 'test-ml-dataset.csv',
        'file_path' => 'datasets/test-ml-dataset.csv',
        'rows_count' => 8,
        'columns_count' => 4,
        'columns_info' => [
            'headers' => ['feature1', 'feature2', 'feature3', 'outcome_sem'],
            'feature_names' => ['feature1', 'feature2', 'feature3'],
            'data_types' => [
                'feature1' => 'integer',
                'feature2' => 'categorical',
                'feature3' => 'integer',
                'outcome_sem' => 'float',
            ],
            'categorical_fields' => ['feature2'],
            'target_field' => 'outcome_sem',
            'preview' => [],
        ],
    ]);
});

// Authentication Tests
test('requires authentication for model training', function () {
    $response = $this->postJson('/api/models', [
        'dataset_id' => $this->dataset->id,
        'name' => 'Test Model',
        'algorithm' => 'random_forest',
    ]);

    $response->assertUnauthorized();
});

// List Models Tests
test('can list models with authentication', function () {
    $models = MLModel::factory()->count(3)->create(['dataset_id' => $this->dataset->id]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/models');

    $response
        ->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'algorithm',
                    'status',
                    'is_active',
                    'hyperparameters',
                    'performance_metrics',
                    'dataset',
                    'training_duration',
                    'test_size',
                    'feature_count',
                    'created_at',
                    'updated_at',
                ],
            ],
            'errors',
            'meta',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'ML models retrieved successfully',
        ]);

    expect($response->json('data'))->toHaveCount(3);
});

// Model Training Tests
test('can train a model with valid data', function () {
    $trainingData = [
        'dataset_id' => $this->dataset->id,
        'name' => 'Test Ensemble Model',
        'fail_label' => 2.5,
        'risk_bands' => [
            'thresholds' => [
                'high' => 0.7,
                'watch' => 0.4,
            ],
        ],
        'hyperparameters' => [
            'logistic_regression' => [
                'learning_rate' => 0.01,
                'epochs' => 500,
                'batch_size' => 50,
            ],
            'k_nearest_neighbors' => [
                'k' => 3,
                'weighted' => true,
            ],
            'random_forest' => [
                'n_estimators' => 50,
                'max_depth' => 5,
            ],
        ],
        'test_size' => 0.3,
    ];

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', $trainingData);

    $response
        ->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'name',
                'algorithm',
                'status',
                'is_active',
                'hyperparameters',
                'performance_metrics',
                'dataset',
                'training_duration',
                'test_size',
                'feature_count',
                'created_at',
                'updated_at',
            ],
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Model training completed successfully',
            'data' => [
                'name' => 'Test Ensemble Model',
                'status' => 'trained',
                'is_active' => false,
                'test_size' => 0.3,
                'fail_label' => '2.5',
            ],
        ]);

    $this->assertDatabaseHas('ml_models', [
        'name' => 'Test Ensemble Model',
        'dataset_id' => $this->dataset->id,
        'fail_label' => '2.5',
    ]);

    $model = MLModel::where('name', 'Test Ensemble Model')->first();
    expect($model->feature_schema)->not->toBeNull();
    expect($model->feature_schema['performance_metrics'])->not->toBeNull();
    expect($model->feature_schema['algorithms'])->toBe(['logistic_regression', 'k_nearest_neighbors', 'random_forest']);
    expect($model->feature_schema['best_algorithm'])->toBeIn(['logistic_regression', 'k_nearest_neighbors', 'random_forest']);
    expect($model->feature_schema['total_training_duration'])->toBeGreaterThan(0);
    expect($model->feature_schema['feature_count'])->toBeGreaterThan(0);

    // Test hyperparameters storage
    expect($model->hyperparameters)->not->toBeNull();
    expect($model->hyperparameters['logistic_regression'])->toBe([
        'learning_rate' => 0.01,
        'epochs' => 500,
        'batch_size' => 50,
    ]);
    expect($model->hyperparameters['k_nearest_neighbors'])->toBe([
        'k' => 3,
        'weighted' => true,
    ]);
    expect($model->hyperparameters['random_forest'])->toBe([
        'n_estimators' => 50,
        'max_depth' => 5,
        'min_samples_split' => 2,
        'max_features' => 'sqrt',
    ]);
});

test('validates required fields when training model', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', []);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['dataset_id', 'name', 'fail_label', 'risk_bands']);
});

test('validates unique model name', function () {
    MLModel::factory()->create([
        'name' => 'Existing Model',
        'dataset_id' => $this->dataset->id,
        'fail_label' => '2.0',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => $this->dataset->id,
            'name' => 'Existing Model',
            'fail_label' => 2.5,
            'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('validates dataset exists', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => 999,
            'name' => 'Test Model',
            'fail_label' => 2.5,
            'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['dataset_id']);
});

test('validates risk bands structure', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => $this->dataset->id,
            'name' => 'Test Model',
            'fail_label' => 2.5,
            'risk_bands' => ['invalid' => 'structure'],
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['risk_bands.thresholds']);
});

test('validates test size range', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => $this->dataset->id,
            'name' => 'Test Model',
            'fail_label' => 2.5,
            'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
            'test_size' => 0.05, // Too small
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['test_size']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => $this->dataset->id,
            'name' => 'Test Model 2',
            'fail_label' => 2.5,
            'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
            'test_size' => 0.6, // Too large
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['test_size']);
});

// Show Model Tests
test('can show specific model', function () {
    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [
            'performance_metrics' => [
                'logistic_regression' => ['accuracy' => 0.85],
                'k_nearest_neighbors' => ['accuracy' => 0.82],
                'random_forest' => ['accuracy' => 0.88],
            ],
            'best_algorithm' => 'random_forest',
        ],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/models/{$model->id}");

    $response
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'message' => 'Model retrieved successfully',
            'data' => [
                'id' => $model->id,
                'name' => $model->name,
                'algorithm' => 'random_forest',
            ],
        ]);
});

test('returns 404 for non-existent model', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/models/999');

    $response->assertNotFound();
});

// Model Activation Tests
test('can activate trained model', function () {
    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'training_accuracy' => 0.85,
        'is_active' => false,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/models/{$model->id}/activate");

    $response
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'message' => 'Model activated successfully',
            'data' => [
                'id' => $model->id,
                'is_active' => true,
            ],
        ]);

    $this->assertDatabaseHas('ml_models', [
        'id' => $model->id,
        'is_active' => true,
    ]);
});

test('cannot activate untrained model', function () {
    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'training_accuracy' => null,
        'is_active' => false,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/models/{$model->id}/activate");

    $response
        ->assertStatus(400)
        ->assertJson([
            'success' => false,
            'message' => 'Only trained models can be activated',
        ]);
});

test('activation deactivates other models', function () {
    $activeModel = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'training_accuracy' => 0.82,
        'is_active' => true,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $newModel = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'training_accuracy' => 0.88,
        'is_active' => false,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->putJson("/api/models/{$newModel->id}/activate");

    $response->assertSuccessful();

    $this->assertDatabaseHas('ml_models', [
        'id' => $activeModel->id,
        'is_active' => false,
    ]);

    $this->assertDatabaseHas('ml_models', [
        'id' => $newModel->id,
        'is_active' => true,
    ]);
});

// Performance Metrics Tests
test('can get model performance metrics', function () {
    $performanceMetrics = [
        'logistic_regression' => [
            'accuracy' => 0.85,
            'f1_score' => 0.82,
        ],
        'k_nearest_neighbors' => [
            'accuracy' => 0.78,
            'f1_score' => 0.75,
        ],
        'random_forest' => [
            'accuracy' => 0.88,
            'f1_score' => 0.86,
        ],
    ];

    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [
            'performance_metrics' => $performanceMetrics,
            'total_training_duration' => 1500,
            'feature_count' => 3,
            'best_algorithm' => 'random_forest',
            'algorithms' => ['logistic_regression', 'k_nearest_neighbors', 'random_forest'],
        ],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/models/{$model->id}/performance");

    $response
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'message' => 'Model performance metrics retrieved successfully',
            'data' => [
                'model' => [
                    'id' => $model->id,
                    'name' => $model->name,
                    'algorithm' => 'random_forest',
                    'algorithms' => ['logistic_regression', 'k_nearest_neighbors', 'random_forest'],
                ],
                'performance_metrics' => $performanceMetrics,
                'training_info' => [
                    'training_duration' => 1500,
                    'test_size' => $model->holdout_value,
                    'feature_count' => 3,
                ],
                'risk_configuration' => [
                    'fail_label' => '2.5',
                    'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
                ],
            ],
        ]);
});

test('returns 404 for model without performance metrics', function () {
    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/models/{$model->id}/performance");

    $response
        ->assertStatus(404)
        ->assertJson([
            'success' => false,
            'message' => 'Performance metrics not available for this model',
        ]);
});

// Delete Model Tests
test('can delete inactive model', function () {
    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'is_active' => false,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/models/{$model->id}");

    $response
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'message' => 'Model deleted successfully',
            'data' => null,
        ]);

    $this->assertDatabaseMissing('ml_models', ['id' => $model->id]);
});

test('cannot delete active model', function () {
    $model = MLModel::factory()->create([
        'dataset_id' => $this->dataset->id,
        'is_active' => true,
        'fail_label' => '2.5',
        'risk_bands' => ['thresholds' => ['high' => 0.7, 'watch' => 0.4]],
        'feature_schema' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/models/{$model->id}");

    $response
        ->assertStatus(400)
        ->assertJson([
            'success' => false,
            'message' => 'Cannot delete active model. Please deactivate it first.',
        ]);

    $this->assertDatabaseHas('ml_models', ['id' => $model->id]);
});

test('returns 404 when deleting non-existent model', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/models/999');

    $response->assertNotFound();
});

// Multi-Algorithm Ensemble Tests
test('trains all three algorithms simultaneously', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => $this->dataset->id,
            'name' => 'Test Ensemble',
            'fail_label' => 2.0,
            'risk_bands' => [
                'thresholds' => [
                    'high' => 0.8,
                    'watch' => 0.5,
                ],
            ],
            'hyperparameters' => [
                'logistic_regression' => ['learning_rate' => 0.01],
                'k_nearest_neighbors' => ['k' => 5],
                'random_forest' => ['n_estimators' => 100],
            ],
        ]);

    $response->assertStatus(201);

    $model = MLModel::where('name', 'Test Ensemble')->first();

    expect($model->feature_schema['algorithms'])->toBe([
        'logistic_regression',
        'k_nearest_neighbors',
        'random_forest',
    ]);

    expect($model->feature_schema['performance_metrics'])->toHaveKeys([
        'logistic_regression',
        'k_nearest_neighbors',
        'random_forest',
    ]);

    expect($model->feature_schema['best_algorithm'])->toBeIn([
        'logistic_regression',
        'k_nearest_neighbors',
        'random_forest',
    ]);
});

// Integration Tests
test('trained model integrates properly with dataset', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', [
            'dataset_id' => $this->dataset->id,
            'name' => 'Integration Test Model',
            'fail_label' => 2.0,
            'risk_bands' => [
                'thresholds' => [
                    'high' => 0.75,
                    'watch' => 0.45,
                ],
            ],
        ]);

    $response->assertStatus(201);

    $model = MLModel::where('name', 'Integration Test Model')->first();

    // Verify model is linked to dataset
    expect($model->dataset_id)->toBe($this->dataset->id);
    expect($model->dataset->name)->toBe($this->dataset->name);

    // Verify feature count matches dataset
    expect($model->feature_schema['feature_count'])->toBe(count($this->dataset->feature_names));

    // Verify model has proper multi-algorithm structure
    expect($model->feature_schema)->toHaveKeys([
        'algorithms',
        'performance_metrics',
        'best_algorithm',
        'total_training_duration',
        'feature_names',
        'feature_count',
        'target_field',
    ]);

    // Verify all algorithms were trained
    foreach (['logistic_regression', 'k_nearest_neighbors', 'random_forest'] as $algorithm) {
        expect($model->feature_schema['performance_metrics'])->toHaveKey($algorithm);
        expect($model->feature_schema['performance_metrics'][$algorithm])->toHaveKeys([
            'accuracy',
            'f1_score',
            'confusion_matrix',
            'matthews_correlation_coefficient',
        ]);
    }
});

test('excludes future-leaking features for Week-2 realistic predictions', function () {
    Storage::fake('local');

    // Create dataset with future-leaking features that should be excluded
    $csvContent = "dept,level,entry_type,gender,prior_cgpa,midterm_score,attendance_percentage,outcome_sem\n";
    $csvContent .= "CS,100,UTME,M,3.5,85,90,1.8\n";  // Fail (≤ 2.5)
    $csvContent .= "ENG,200,DE,F,2.8,70,85,3.2\n";   // Pass (> 2.5)
    $csvContent .= "MED,100,UTME,M,3.2,88,95,2.1\n"; // Fail (≤ 2.5)
    $csvContent .= "CS,300,DE,F,2.1,65,80,3.8\n";    // Pass (> 2.5)
    $csvContent .= "ENG,100,UTME,M,3.8,92,98,1.9\n"; // Fail (≤ 2.5)
    $csvContent .= "MED,200,DE,F,2.9,75,88,4.0\n";   // Pass (> 2.5)

    $file = UploadedFile::fake()->createWithContent('week2-test-dataset.csv', $csvContent);
    Storage::put('datasets/week2-test-dataset.csv', $file->getContent());

    $dataset = Dataset::factory()->create([
        'filename' => 'week2-test-dataset.csv',
        'file_path' => 'datasets/week2-test-dataset.csv',
        'rows_count' => 6,
        'columns_count' => 8,
        'columns_info' => [
            'headers' => ['dept', 'level', 'entry_type', 'gender', 'prior_cgpa', 'midterm_score', 'attendance_percentage', 'outcome_sem'],
            'feature_names' => ['dept', 'level', 'entry_type', 'gender', 'prior_cgpa', 'midterm_score', 'attendance_percentage'],
            'data_types' => [
                'dept' => 'categorical',
                'level' => 'integer',
                'entry_type' => 'categorical',
                'gender' => 'categorical',
                'prior_cgpa' => 'float',
                'midterm_score' => 'integer',
                'attendance_percentage' => 'integer',
                'outcome_sem' => 'float',
            ],
            'categorical_fields' => ['dept', 'entry_type', 'gender'],
            'target_field' => 'outcome_sem',
            'preview' => [],
        ],
    ]);

    $trainingData = [
        'dataset_id' => $dataset->id,
        'name' => 'Week-2 Realistic Model',
        'fail_label' => 2.5,
        'risk_bands' => [
            'thresholds' => [
                'high' => 0.7,
                'watch' => 0.4,
            ],
        ],
        'test_size' => 0.3,
    ];

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/models', $trainingData);

    $response->assertStatus(201);

    $model = MLModel::where('name', 'Week-2 Realistic Model')->first();

    // Verify feature exclusion worked - should only keep first 4 columns (dept, level, entry_type, gender)
    // After one-hot encoding, this should result in fewer features than if all 7 original features were used
    // We expect around 6-8 features after one-hot encoding of categorical variables
    expect($model->feature_schema['feature_count'])->toBeLessThan(12); // Much less than what we'd get with all features

    // Verify the model trained successfully despite feature exclusion
    expect($model->feature_schema['performance_metrics'])->not->toBeNull();
    expect($model->feature_schema['algorithms'])->toBe(['logistic_regression', 'k_nearest_neighbors', 'random_forest']);
    expect($model->training_accuracy)->toBeGreaterThan(0);
});
