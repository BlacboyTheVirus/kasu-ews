<?php

use App\Filament\Admin\Resources\PredictionResource\Pages\CreatePrediction;
use App\Models\MLModel;
use App\Models\Prediction;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('can create prediction using array input', function () {
    $mlModel = MLModel::factory()->create();

    $arrayInput = json_encode(['300', 'Business Administration', 'UTME', 24]);

    $response = Livewire::test(CreatePrediction::class)
        ->fillForm([
            'ml_model_id' => $mlModel->id,
            'student_identifier' => 'STUDENT_001',
            'use_json_input' => true,
            'input_data_json' => $arrayInput,
        ]);

    // Debug the errors
    if (! $response->errors()->isEmpty()) {
        dump('Form errors:', $response->errors()->toArray());
    }

    $response->call('create')
        ->assertHasNoFormErrors();

    expect(Prediction::count())->toBe(1);

    $prediction = Prediction::first();
    expect($prediction->input_data)->toEqual(['300', 'Business Administration', 'UTME', 24]);
    expect($prediction->ensemble_prediction)->toBe(0.0);
    expect($prediction->risk_level)->toBe('Low');
});

it('can create prediction using key-value input', function () {
    $mlModel = MLModel::factory()->create();

    Livewire::test(CreatePrediction::class)
        ->fillForm([
            'ml_model_id' => $mlModel->id,
            'student_identifier' => 'STUDENT_002',
            'use_json_input' => false,
            'input_data' => [
                'gpa' => '3.2',
                'attendance' => '90',
                'assignments_completed' => '10',
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Prediction::count())->toBe(1);

    $prediction = Prediction::first();
    expect($prediction->input_data)->toEqual([
        'gpa' => '3.2',
        'attendance' => '90',
        'assignments_completed' => '10',
    ]);
    expect($prediction->ensemble_prediction)->toBe(0.0);
    expect($prediction->risk_level)->toBe('Low');
});

it('validates invalid JSON format', function () {
    $mlModel = MLModel::factory()->create();

    Livewire::test(CreatePrediction::class)
        ->fillForm([
            'ml_model_id' => $mlModel->id,
            'student_identifier' => 'STUDENT_003',
            'use_json_input' => true,
            'input_data_json' => '{"invalid": json}', // Invalid JSON
        ])
        ->call('create')
        ->assertHasFormErrors(['input_data_json']);
});

it('validates empty JSON array', function () {
    $mlModel = MLModel::factory()->create();

    Livewire::test(CreatePrediction::class)
        ->fillForm([
            'ml_model_id' => $mlModel->id,
            'student_identifier' => 'STUDENT_004',
            'use_json_input' => true,
            'input_data_json' => '[]', // Empty array
        ])
        ->call('create')
        ->assertHasFormErrors(['input_data_json']);
});

it('validates object JSON instead of array', function () {
    $mlModel = MLModel::factory()->create();

    Livewire::test(CreatePrediction::class)
        ->fillForm([
            'ml_model_id' => $mlModel->id,
            'student_identifier' => 'STUDENT_005',
            'use_json_input' => true,
            'input_data_json' => '{"key": "value"}', // Object instead of array
        ])
        ->call('create')
        ->assertHasFormErrors(['input_data_json']);
});

it('validates nested arrays', function () {
    $mlModel = MLModel::factory()->create();

    Livewire::test(CreatePrediction::class)
        ->fillForm([
            'ml_model_id' => $mlModel->id,
            'student_identifier' => 'STUDENT_006',
            'use_json_input' => true,
            'input_data_json' => '[1, [2, 3], 4]', // Nested array
        ])
        ->call('create')
        ->assertHasFormErrors(['input_data_json']);
});
