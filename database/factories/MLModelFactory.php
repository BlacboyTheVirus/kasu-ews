<?php

namespace Database\Factories;

use App\Models\Dataset;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MLModel>
 */
class MLModelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->words(2, true).' Model';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'dataset_id' => Dataset::factory(),
            'holdout_value' => fake()->randomFloat(2, 0.1, 0.3),
            'fail_label' => fake()->numberBetween(1, 2),
            'training_accuracy' => fake()->randomFloat(4, 0.7, 0.95),
            'is_active' => false,
            'risk_bands' => [
                'thresholds' => [
                    'high' => 0.70,
                    'watch' => 0.40,
                ],
            ],
            'feature_schema' => [
                'feature_names' => ['dept', 'level', 'entry_type', 'gender', 'age', 'state_of_origin', 'admission_year'],
                'categorical_fields' => ['dept', 'entry_type', 'gender', 'state_of_origin'],
                'data_types' => [
                    'dept' => 'categorical',
                    'level' => 'integer',
                    'entry_type' => 'categorical',
                    'gender' => 'categorical',
                    'age' => 'integer',
                    'state_of_origin' => 'categorical',
                    'admission_year' => 'integer',
                ],
            ],
            'hyperparameters' => [
                'logistic_regression' => [
                    'learning_rate' => 0.001,
                    'epochs' => 1000,
                    'batch_size' => 100,
                ],
                'k_nearest_neighbors' => [
                    'k' => 5,
                    'weighted' => true,
                ],
                'random_forest' => [
                    'n_estimators' => 100,
                    'max_depth' => null,
                    'min_samples_split' => 2,
                    'max_features' => 'sqrt',
                ],
            ],
        ];
    }

    /**
     * Create an active model
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }
}
