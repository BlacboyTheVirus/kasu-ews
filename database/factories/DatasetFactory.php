<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Dataset>
 */
class DatasetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(3, true).' Dataset';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'filename' => 'sample_'.Str::slug($name).'.csv',
            'file_path' => 'datasets/sample_'.Str::slug($name).'.csv',
            'columns_count' => fake()->numberBetween(10, 30),
            'rows_count' => fake()->numberBetween(100, 10000),
            'columns_info' => [
                'headers' => ['dept', 'level', 'entry_type', 'gender', 'age', 'state_of_origin', 'admission_year', 'outcome_sem'],
                'feature_names' => ['dept', 'level', 'entry_type', 'gender', 'age', 'state_of_origin', 'admission_year'],
                'data_types' => [
                    'dept' => 'categorical',
                    'level' => 'integer',
                    'entry_type' => 'categorical',
                    'gender' => 'categorical',
                    'age' => 'integer',
                    'state_of_origin' => 'categorical',
                    'admission_year' => 'integer',
                    'outcome_sem' => 'integer',
                ],
                'categorical_fields' => ['dept', 'entry_type', 'gender', 'state_of_origin'],
                'target_field' => 'outcome_sem',
                'week_2_features' => true, // Flag to indicate this uses Week-2 available features only
                'excluded_features' => ['prior_cgpa', 'previous_gpa', 'cumulative_gpa', 'midterm_score', 'assignment_score'],
                'preview' => [],
            ],
        ];
    }
}
