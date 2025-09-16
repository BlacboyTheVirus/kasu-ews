<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MLModelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $featureSchema = $this->feature_schema ?? [];
        $performanceMetrics = $featureSchema['performance_metrics'] ?? [];

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'best_algorithm' => $featureSchema['best_algorithm'] ?? null,
            'algorithms' => $featureSchema['algorithms'] ?? [],
            'status' => $this->training_accuracy ? 'trained' : 'pending',
            'is_active' => $this->is_active,
            'fail_label' => $this->fail_label,
            'risk_bands' => $this->risk_bands,
            'training_accuracy' => $this->training_accuracy,
            'holdout_value' => $this->holdout_value,
            'hyperparameters' => $this->hyperparameters,
            'performance_metrics' => $performanceMetrics,
            'dataset' => [
                'id' => $this->dataset->id,
                'name' => $this->dataset->name,
                'rows_count' => $this->dataset->rows_count,
                'columns_count' => $this->dataset->columns_count,
            ],
            'training_duration' => $featureSchema['total_training_duration'] ?? null,
            'test_size' => $this->holdout_value,
            'feature_count' => $featureSchema['feature_count'] ?? null,
            'feature_names' => $featureSchema['feature_names'] ?? [],
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
