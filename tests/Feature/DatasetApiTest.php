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
});

// Authentication Tests
test('requires authentication for datasets', function () {
    $response = $this->getJson('/api/datasets');
    $response->assertUnauthorized();
});

// List Datasets Tests
test('can list datasets with authentication', function () {
    $datasets = Dataset::factory()->count(3)->create();

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/datasets');

    $response
        ->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'slug',
                    'filename',
                    'columns_count',
                    'rows_count',
                    'feature_names',
                    'data_types',
                    'categorical_fields',
                    'target_field',
                    'created_at',
                    'updated_at',
                ],
            ],
            'errors',
            'meta',
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Datasets retrieved successfully',
        ]);

    expect($response->json('data'))->toHaveCount(3);
});

test('returns datasets with ml models count when loaded', function () {
    $dataset = Dataset::factory()->create();
    MLModel::factory()->count(2)->create(['dataset_id' => $dataset->id]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/datasets');

    $response->assertSuccessful();
    expect($response->json('data.0.models_count'))->toBe(2);
});

// Store Dataset Tests
test('can upload a valid CSV dataset', function () {
    $csvContent = "dept,level,entry_type,gender,outcome_sem\n";
    $csvContent .= "Engineering,100,Direct,M,1\n";
    $csvContent .= "Medicine,200,Transfer,F,2\n";

    $file = UploadedFile::fake()->createWithContent('test-dataset.csv', $csvContent);

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/datasets', [
            'name' => 'Test Dataset',
            'file' => $file,
        ]);

    $response
        ->assertStatus(201)
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'name',
                'slug',
                'filename',
                'columns_count',
                'rows_count',
                'feature_names',
                'data_types',
                'categorical_fields',
                'target_field',
            ],
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Dataset uploaded successfully',
            'data' => [
                'name' => 'Test Dataset',
                'columns_count' => 5,
                'rows_count' => 2,
                'feature_names' => ['dept', 'level', 'entry_type', 'gender'],
                'target_field' => 'outcome_sem',
            ],
        ]);

    $this->assertDatabaseHas('datasets', [
        'name' => 'Test Dataset',
        'columns_count' => 5,
        'rows_count' => 2,
    ]);

    Storage::assertExists('datasets/'.$response->json('data.filename'));
});

test('validates required fields when storing dataset', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/datasets', []);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'file']);
});

test('validates unique dataset name', function () {
    Dataset::factory()->create(['name' => 'Existing Dataset']);

    $file = UploadedFile::fake()->createWithContent('test.csv', "col1,col2\nval1,val2");

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/datasets', [
            'name' => 'Existing Dataset',
            'file' => $file,
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name']);
});

test('validates file is CSV format', function () {
    $file = UploadedFile::fake()->create('document.txt', 100, 'text/plain');

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/datasets', [
            'name' => 'Test Dataset',
            'file' => $file,
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['file']);
});

test('validates file size limit', function () {
    $file = UploadedFile::fake()->create('large.csv', 60000); // 60MB > 50MB limit

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/datasets', [
            'name' => 'Test Dataset',
            'file' => $file,
        ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['file']);
});

test('handles invalid CSV file gracefully', function () {
    $file = UploadedFile::fake()->createWithContent('invalid.csv', 'invalid,csv,content');

    $response = $this->actingAs($this->user, 'sanctum')
        ->postJson('/api/datasets', [
            'name' => 'Invalid Dataset',
            'file' => $file,
        ]);

    // The CSV processing is now more lenient, so this should succeed
    $response->assertSuccessful();
});

// Show Dataset Tests
test('can show specific dataset', function () {
    $dataset = Dataset::factory()->create();
    MLModel::factory()->count(2)->create(['dataset_id' => $dataset->id]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/datasets/{$dataset->id}");

    $response
        ->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'id',
                'name',
                'slug',
                'filename',
                'columns_count',
                'rows_count',
                'feature_names',
                'data_types',
                'categorical_fields',
                'target_field',
                'created_at',
                'updated_at',
                'models_count',
            ],
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Dataset retrieved successfully',
            'data' => [
                'id' => $dataset->id,
                'name' => $dataset->name,
                'models_count' => 2,
            ],
        ]);
});

test('returns 404 for non-existent dataset', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson('/api/datasets/999');

    $response->assertNotFound();
});

// Preview Dataset Tests
test('can preview dataset', function () {
    $dataset = Dataset::factory()->create([
        'columns_info' => [
            'preview' => [
                ['dept' => 'Engineering', 'level' => '100', 'gender' => 'M'],
                ['dept' => 'Medicine', 'level' => '200', 'gender' => 'F'],
            ],
        ],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/datasets/{$dataset->id}/preview");

    $response
        ->assertSuccessful()
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'dataset' => [
                    'id',
                    'name',
                    'columns_count',
                    'rows_count',
                ],
                'preview',
            ],
        ])
        ->assertJson([
            'success' => true,
            'message' => 'Dataset preview retrieved successfully',
            'data' => [
                'dataset' => [
                    'id' => $dataset->id,
                    'name' => $dataset->name,
                ],
            ],
        ]);
});

test('handles empty preview data', function () {
    $dataset = Dataset::factory()->create([
        'columns_info' => [],
    ]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->getJson("/api/datasets/{$dataset->id}/preview");

    $response
        ->assertSuccessful()
        ->assertJson([
            'data' => [
                'preview' => [],
            ],
        ]);
});

// Delete Dataset Tests
test('can delete dataset when not used by models', function () {
    $dataset = Dataset::factory()->create();
    Storage::put($dataset->file_path, 'fake csv content');

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/datasets/{$dataset->id}");

    $response
        ->assertSuccessful()
        ->assertJson([
            'success' => true,
            'message' => 'Dataset deleted successfully',
            'data' => null,
        ]);

    $this->assertDatabaseMissing('datasets', ['id' => $dataset->id]);
    Storage::assertMissing($dataset->file_path);
});

test('cannot delete dataset when used by models', function () {
    $dataset = Dataset::factory()->create();
    MLModel::factory()->create(['dataset_id' => $dataset->id]);

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/datasets/{$dataset->id}");

    $response
        ->assertStatus(400)
        ->assertJson([
            'success' => false,
            'message' => 'Cannot delete dataset that is being used by ML models',
        ]);

    $this->assertDatabaseHas('datasets', ['id' => $dataset->id]);
});

test('handles missing file during deletion gracefully', function () {
    $dataset = Dataset::factory()->create();
    // Don't create the file, it should handle missing file gracefully

    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson("/api/datasets/{$dataset->id}");

    $response->assertSuccessful();
    $this->assertDatabaseMissing('datasets', ['id' => $dataset->id]);
});

test('returns 404 when deleting non-existent dataset', function () {
    $response = $this->actingAs($this->user, 'sanctum')
        ->deleteJson('/api/datasets/999');

    $response->assertNotFound();
});
