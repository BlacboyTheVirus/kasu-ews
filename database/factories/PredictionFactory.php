<?php

namespace Database\Factories;

use App\Models\MLModel;
use App\Models\Prediction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Prediction>
 */
class PredictionFactory extends Factory
{
    protected $model = Prediction::class;

    public function definition(): array
    {
        $riskLevels = ['High', 'Watch', 'Low'];
        $predictions = ['Pass', 'Fail'];

        return [
            'ml_model_id' => MLModel::factory(),
            'student_identifier' => $this->faker->regexify('[A-Z]{3}[0-9]{3}'),
            'input_data' => [
                'dept' => $this->faker->randomElement(['CS', 'ENG', 'MED', 'LAW']),
                'level' => $this->faker->randomElement([100, 200, 300, 400]),
                'entry_type' => $this->faker->randomElement(['UTME', 'DE']),
                'gender' => $this->faker->randomElement(['M', 'F']),
            ],
            'logistic_regression_result' => [
                'prediction' => $this->faker->randomElement($predictions),
                'probability' => [
                    'Pass' => $this->faker->randomFloat(4, 0.1, 0.9),
                    'Fail' => $this->faker->randomFloat(4, 0.1, 0.9),
                ],
            ],
            'knn_result' => [
                'prediction' => $this->faker->randomElement($predictions),
                'probability' => [
                    'Pass' => $this->faker->randomFloat(4, 0.1, 0.9),
                    'Fail' => $this->faker->randomFloat(4, 0.1, 0.9),
                ],
            ],
            'random_forest_result' => [
                'prediction' => $this->faker->randomElement($predictions),
                'probability' => [
                    'Pass' => $this->faker->randomFloat(4, 0.1, 0.9),
                    'Fail' => $this->faker->randomFloat(4, 0.1, 0.9),
                ],
            ],
            'ensemble_prediction' => $this->faker->randomElement($predictions),
            'risk_level' => $this->faker->randomElement($riskLevels),
        ];
    }

    public function highRisk(): static
    {
        return $this->state(fn (array $attributes) => [
            'ensemble_prediction' => 'Fail',
            'risk_level' => 'High',
        ]);
    }

    public function lowRisk(): static
    {
        return $this->state(fn (array $attributes) => [
            'ensemble_prediction' => 'Pass',
            'risk_level' => 'Low',
        ]);
    }

    public function watchRisk(): static
    {
        return $this->state(fn (array $attributes) => [
            'risk_level' => 'Watch',
        ]);
    }
}
