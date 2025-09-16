<?php

use App\Models\Dataset;
use App\Models\MLModel;
use App\Models\Prediction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();

    // Standard 27 features for testing (excluding outcome_sem)
    $this->testFeatures = [
        '400',        // level
        'Mathematics', // dept
        'UTME',       // entry_type
        '25',         // age
        'Male',       // gender
        '4',          // courses_reg_proxy
        '1',          // repeat_course_count
        '1',          // self_report_mode
        '24',         // credits_reg_proxy
        '1.00',       // load_ratio_proxy
        '3',          // attendance_proxy_2wks
        '1',          // ca_missing_count
        '1',          // study_hours_band
        '1',          // keeps_timetable_likert
        '1',          // revise_24h_likert
        '1',          // past_q_practice_likert
        '1',          // submit_on_time_likert
        '3',          // self_efficacy_likert
        '2',          // commute_time_band
        '1',          // laptop_yesno
        '5',          // internet_reliability_likert
        '2',          // financial_stress_likert
        '3',          // power_reliability_likert
        '2',          // sleep_hours_likert
        '5',          // stress_often_likert
        '3',          // peer_support_likert
        '1',          // miss_reason_likert
    ];

    // Alternative features for batch testing
    $this->altTestFeatures = [
        '300',        // level
        'Engineering', // dept
        'DE',         // entry_type
        '22',         // age
        'Female',     // gender
        '5',          // courses_reg_proxy
        '0',          // repeat_course_count
        '0',          // self_report_mode
        '20',         // credits_reg_proxy
        '0.85',       // load_ratio_proxy
        '4',          // attendance_proxy_2wks
        '0',          // ca_missing_count
        '2',          // study_hours_band
        '2',          // keeps_timetable_likert
        '2',          // revise_24h_likert
        '2',          // past_q_practice_likert
        '2',          // submit_on_time_likert
        '4',          // self_efficacy_likert
        '1',          // commute_time_band
        '1',          // laptop_yesno
        '4',          // internet_reliability_likert
        '3',          // financial_stress_likert
        '2',          // power_reliability_likert
        '3',          // sleep_hours_likert
        '2',          // stress_often_likert
        '4',          // peer_support_likert
        '2',          // miss_reason_likert
    ];
});

test('can retrieve predictions list', function () {
    $dataset = Dataset::factory()->create();
    $model = MLModel::factory()->create(['dataset_id' => $dataset->id, 'is_active' => true]);

    // Create some predictions
    $predictions = Prediction::factory()->count(3)->create([
        'ml_model_id' => $model->id,
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/predictions');

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'data' => [
                    '*' => [
                        'id',
                        'student_identifier',
                        'ensemble_prediction',
                        'risk_level',
                        'confidence',
                        'input_data',
                        'individual_predictions',
                        'model',
                        'created_at',
                        'updated_at',
                    ],
                ],
            ],
        ]);
});

test('can show specific prediction', function () {
    $dataset = Dataset::factory()->create();
    $model = MLModel::factory()->create(['dataset_id' => $dataset->id]);
    $prediction = Prediction::factory()->create(['ml_model_id' => $model->id]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/predictions/{$prediction->id}");

    $response->assertSuccessful()
        ->assertJson([
            'success' => true,
            'data' => [
                'id' => $prediction->id,
                'ensemble_prediction' => $prediction->ensemble_prediction,
                'risk_level' => $prediction->risk_level,
            ],
        ]);
});

test('can create single prediction', function () {
    // Mock the ML training service using the mock method
    $this->mock(\App\Services\MLTrainingService::class, function ($mock) {
        $mock->shouldReceive('predict')
            ->once()
            ->andReturn([
                'prediction' => 'Pass',
                'confidence' => 0.75,
                'risk_band' => 'Low',
                'individual_predictions' => [
                    'logistic_regression' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.7, 'Fail' => 0.3]],
                    'k_nearest_neighbors' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.8, 'Fail' => 0.2]],
                    'random_forest' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.75, 'Fail' => 0.25]],
                ],
                'best_algorithm' => 'random_forest',
                'performance_metrics' => [],
            ]);
    });

    $dataset = Dataset::factory()->create();
    $model = MLModel::factory()->create([
        'dataset_id' => $dataset->id,
        'is_active' => true,
        'training_accuracy' => 0.85,
        'feature_schema' => [
            'algorithms' => ['logistic_regression', 'k_nearest_neighbors', 'random_forest'],
            'best_algorithm' => 'random_forest',
            'feature_count' => 4,
            'performance_metrics' => [
                'random_forest' => ['accuracy' => 0.85],
                'logistic_regression' => ['accuracy' => 0.80],
                'k_nearest_neighbors' => ['accuracy' => 0.78],
            ],
        ],
        'hyperparameters' => [
            'logistic_regression' => ['learning_rate' => 0.01, 'epochs' => 500],
            'k_nearest_neighbors' => ['k' => 3],
            'random_forest' => ['n_estimators' => 50],
        ],
    ]);

    $predictionData = [
        'features' => $this->testFeatures,
        'student_identifier' => 'STU001',
    ];

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/predictions', $predictionData);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'student_identifier',
                'ensemble_prediction',
                'risk_level',
                'confidence',
                'individual_predictions',
                'model',
            ],
        ]);

    expect(Prediction::count())->toBe(1);
    $prediction = Prediction::first();
    expect($prediction->student_identifier)->toBe('STU001');
    expect($prediction->ml_model_id)->toBe($model->id);
    expect($prediction->ensemble_prediction)->toBe('Pass');
    expect($prediction->risk_level)->toBe('Low');
});

test('can make public prediction without authentication', function () {
    // Mock the ML training service using the mock method
    $this->mock(\App\Services\MLTrainingService::class, function ($mock) {
        $mock->shouldReceive('predict')
            ->once()
            ->andReturn([
                'prediction' => 'Pass',
                'confidence' => 0.80,
                'risk_band' => 'Low',
                'individual_predictions' => [
                    'logistic_regression' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.75, 'Fail' => 0.25]],
                    'k_nearest_neighbors' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.85, 'Fail' => 0.15]],
                    'random_forest' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.80, 'Fail' => 0.20]],
                ],
                'best_algorithm' => 'random_forest',
                'performance_metrics' => [],
            ]);
    });

    $dataset = Dataset::factory()->create();
    $model = MLModel::factory()->create([
        'dataset_id' => $dataset->id,
        'is_active' => true,
        'training_accuracy' => 0.85,
        'feature_schema' => [
            'algorithms' => ['logistic_regression', 'k_nearest_neighbors', 'random_forest'],
            'best_algorithm' => 'random_forest',
            'feature_count' => 4,
        ],
        'hyperparameters' => [
            'random_forest' => ['n_estimators' => 50],
        ],
    ]);

    $predictionData = [
        'features' => $this->testFeatures,
    ];

    $response = $this->postJson('/api/public/predict', $predictionData);

    $response->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'prediction',
                'risk_level',
                'confidence',
                'individual_predictions',
                'model',
                'timestamp',
            ],
        ]);

    // Public predictions should not be stored in database
    expect(Prediction::count())->toBe(0);
});

test('can make batch predictions', function () {
    // Mock the ML training service using the mock method
    $this->mock(\App\Services\MLTrainingService::class, function ($mock) {
        $mock->shouldReceive('predict')
            ->times(2) // Two predictions in the batch
            ->andReturnUsing(function ($model, $features) {
                // Return different responses based on input features
                if ($features === $this->testFeatures) {
                    return [
                        'prediction' => 'Pass',
                        'confidence' => 0.75,
                        'risk_band' => 'Low',
                        'individual_predictions' => [
                            'logistic_regression' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.7, 'Fail' => 0.3]],
                            'k_nearest_neighbors' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.8, 'Fail' => 0.2]],
                            'random_forest' => ['prediction' => 'Pass', 'probability' => ['Pass' => 0.75, 'Fail' => 0.25]],
                        ],
                        'best_algorithm' => 'random_forest',
                        'performance_metrics' => [],
                    ];
                } else {
                    return [
                        'prediction' => 'Fail',
                        'confidence' => 0.85,
                        'risk_band' => 'High-risk',
                        'individual_predictions' => [
                            'logistic_regression' => ['prediction' => 'Fail', 'probability' => ['Pass' => 0.2, 'Fail' => 0.8]],
                            'k_nearest_neighbors' => ['prediction' => 'Fail', 'probability' => ['Pass' => 0.1, 'Fail' => 0.9]],
                            'random_forest' => ['prediction' => 'Fail', 'probability' => ['Pass' => 0.15, 'Fail' => 0.85]],
                        ],
                        'best_algorithm' => 'random_forest',
                        'performance_metrics' => [],
                    ];
                }
            });
    });

    $dataset = Dataset::factory()->create();
    $model = MLModel::factory()->create([
        'dataset_id' => $dataset->id,
        'is_active' => true,
        'training_accuracy' => 0.85,
        'feature_schema' => [
            'algorithms' => ['logistic_regression', 'k_nearest_neighbors', 'random_forest'],
            'best_algorithm' => 'random_forest',
            'feature_count' => 4,
        ],
        'hyperparameters' => [
            'random_forest' => ['n_estimators' => 50],
        ],
    ]);

    $batchData = [
        'predictions' => [
            [
                'features' => $this->testFeatures,
                'student_identifier' => 'STU001',
            ],
            [
                'features' => $this->altTestFeatures,
                'student_identifier' => 'STU002',
            ],
        ],
    ];

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/predictions/batch', $batchData);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'successful_predictions',
                'failed_predictions',
                'results',
            ],
        ]);

    expect(Prediction::count())->toBe(2);
});

test('validates required features for predictions', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/predictions', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['features']);
});

test('validates batch prediction limits', function () {
    $batchData = [
        'predictions' => array_fill(0, 101, [
            'features' => $this->testFeatures,
        ]),
    ];

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/predictions/batch', $batchData);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['predictions']);
});

test('requires active model for predictions', function () {
    // No active models
    $predictionData = [
        'features' => $this->testFeatures,
    ];

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/predictions', $predictionData);

    $response->assertStatus(404)
        ->assertJson([
            'success' => false,
            'message' => 'No active model available for predictions',
        ]);
});

test('can filter predictions by model', function () {
    $dataset1 = Dataset::factory()->create();
    $dataset2 = Dataset::factory()->create();
    $model1 = MLModel::factory()->create(['dataset_id' => $dataset1->id]);
    $model2 = MLModel::factory()->create(['dataset_id' => $dataset2->id]);

    Prediction::factory()->count(2)->create(['ml_model_id' => $model1->id]);
    Prediction::factory()->count(3)->create(['ml_model_id' => $model2->id]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/predictions?model_id={$model1->id}");

    $response->assertSuccessful();
    $data = $response->json('data.data');
    expect(count($data))->toBe(2);
});

test('can filter predictions by risk level', function () {
    $dataset = Dataset::factory()->create();
    $model = MLModel::factory()->create(['dataset_id' => $dataset->id]);

    Prediction::factory()->count(2)->create(['ml_model_id' => $model->id, 'risk_level' => 'High']);
    Prediction::factory()->count(3)->create(['ml_model_id' => $model->id, 'risk_level' => 'Low']);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/predictions?risk_level=High');

    $response->assertSuccessful();
    $data = $response->json('data.data');
    expect(count($data))->toBe(2);
});
