<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PredictionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_identifier' => $this->student_identifier,
            'ensemble_prediction' => $this->ensemble_prediction,
            'risk_level' => $this->risk_level,
            'confidence' => $this->average_fail_probability,
            'input_data' => $this->input_data,
            'individual_predictions' => [
                'logistic_regression' => $this->logistic_regression_result,
                'k_nearest_neighbors' => $this->knn_result,
                'random_forest' => $this->random_forest_result,
            ],
            'model' => [
                'id' => $this->mlModel->id,
                'name' => $this->mlModel->name,
                'best_algorithm' => $this->mlModel->feature_schema['best_algorithm'] ?? null,
            ],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
