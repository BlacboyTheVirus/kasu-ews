<?php

use App\Models\MLModel;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('can display the prediction form', function () {
    // Create an active ML model for the form to work
    MLModel::factory()->create([
        'is_active' => true,
        'name' => 'Test Model',
        'training_accuracy' => 0.85,
    ]);

    $response = $this->get(route('predict.form'));

    $response->assertOk()
        ->assertSee('Academic Risk Assessment')
        ->assertSee('Fill out this form to get your personalized academic risk prediction')
        ->assertSee('Get My Prediction');
});

it('shows error when no active model exists', function () {
    $response = $this->get(route('predict.form'));

    $response->assertStatus(503);
});

it('can submit prediction form with valid data', function () {
    // Create an active ML model
    $model = MLModel::factory()->create([
        'is_active' => true,
        'name' => 'Test Model',
        'training_accuracy' => 0.85,
        'feature_schema' => [
            'feature_names' => [
                'level', 'dept', 'entry_type', 'age', 'gender',
                'courses_reg_proxy', 'repeat_course_count', 'self_report_mode',
                'credits_reg_proxy', 'load_ratio_proxy', 'attendance_proxy_2wks',
                'ca_missing_count', 'study_hours_band', 'keeps_timetable_likert',
                'revise_24h_likert', 'past_q_practice_likert', 'submit_on_time_likert',
                'self_efficacy_likert', 'commute_time_band', 'laptop_yesno',
                'internet_reliability_likert', 'financial_stress_likert', 'power_reliability_likert',
                'sleep_hours_likert', 'stress_often_likert', 'peer_support_likert', 'miss_reason_likert'
            ]
        ]
    ]);

    $formData = [
        'student_identifier' => 'TEST001',
        'level' => '300',
        'dept' => 'Computer Science',
        'entry_type' => 'UTME',
        'age' => 20,
        'gender' => 'Male',
        'courses_reg_proxy' => 8,
        'repeat_course_count' => 0,
        'self_report_mode' => 1,
        'credits_reg_proxy' => 24,
        'load_ratio_proxy' => 1.2,
        'attendance_proxy_2wks' => 12,
        'ca_missing_count' => 1,
        'study_hours_band' => '3-5',
        'keeps_timetable_likert' => 4,
        'revise_24h_likert' => 3,
        'past_q_practice_likert' => 4,
        'submit_on_time_likert' => 5,
        'self_efficacy_likert' => 4,
        'commute_time_band' => '31-60min',
        'laptop_yesno' => 1,
        'internet_reliability_likert' => 3,
        'financial_stress_likert' => 2,
        'power_reliability_likert' => 3,
        'sleep_hours_likert' => 4,
        'stress_often_likert' => 2,
        'peer_support_likert' => 4,
        'miss_reason_likert' => 1,
    ];

    // Mock the ML service prediction
    $this->mock(\App\Services\MLTrainingService::class, function ($mock) {
        $mock->shouldReceive('predict')
            ->once()
            ->andReturn([
                'prediction' => 3.2,
                'confidence' => 0.85,
                'ensemble_prediction' => 'Good Performance',
                'risk_level' => 'Low Risk'
            ]);
    });

    $response = $this->post(route('predict.submit'), $formData);

    $response->assertOk()
        ->assertViewIs('predict-result')
        ->assertViewHas('prediction')
        ->assertViewHas('model')
        ->assertViewHas('student_identifier', 'TEST001')
        ->assertSee('3.20')
        ->assertSee('Excellent Performance');
});

it('validates required fields', function () {
    MLModel::factory()->create(['is_active' => true]);

    $response = $this->post(route('predict.submit'), []);

    $response->assertSessionHasErrors([
        'level',
        'dept',
        'entry_type',
        'age',
        'gender',
        'courses_reg_proxy',
        'repeat_course_count',
        'self_report_mode',
        'credits_reg_proxy',
        'load_ratio_proxy',
        'attendance_proxy_2wks',
        'ca_missing_count',
        'study_hours_band',
        'keeps_timetable_likert',
        'revise_24h_likert',
        'past_q_practice_likert',
        'submit_on_time_likert',
        'self_efficacy_likert',
        'commute_time_band',
        'laptop_yesno',
        'internet_reliability_likert',
        'financial_stress_likert',
        'power_reliability_likert',
        'sleep_hours_likert',
        'stress_often_likert',
        'peer_support_likert',
        'miss_reason_likert',
    ]);
});

it('handles prediction service errors gracefully', function () {
    MLModel::factory()->create(['is_active' => true]);

    $formData = [
        'level' => '300',
        'dept' => 'Computer Science',
        'entry_type' => 'UTME',
        'age' => 20,
        'gender' => 'Male',
        'courses_reg_proxy' => 8,
        'repeat_course_count' => 0,
        'self_report_mode' => 1,
        'credits_reg_proxy' => 24,
        'load_ratio_proxy' => 1.2,
        'attendance_proxy_2wks' => 12,
        'ca_missing_count' => 1,
        'study_hours_band' => '3-5',
        'keeps_timetable_likert' => 4,
        'revise_24h_likert' => 3,
        'past_q_practice_likert' => 4,
        'submit_on_time_likert' => 5,
        'self_efficacy_likert' => 4,
        'commute_time_band' => '31-60min',
        'laptop_yesno' => 1,
        'internet_reliability_likert' => 3,
        'financial_stress_likert' => 2,
        'power_reliability_likert' => 3,
        'sleep_hours_likert' => 4,
        'stress_often_likert' => 2,
        'peer_support_likert' => 4,
        'miss_reason_likert' => 1,
    ];

    // Mock the ML service to throw an exception
    $this->mock(\App\Services\MLTrainingService::class, function ($mock) {
        $mock->shouldReceive('predict')
            ->once()
            ->andThrow(new \Exception('Prediction service error'));
    });

    $response = $this->post(route('predict.submit'), $formData);

    $response->assertRedirect()
        ->assertSessionHasErrors(['error']);
});