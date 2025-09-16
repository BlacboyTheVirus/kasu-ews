<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'ml_model_id',
        'student_identifier',
        'input_data',
        'logistic_regression_result',
        'knn_result',
        'random_forest_result',
        'ensemble_prediction',
        'risk_level',
    ];

    protected function casts(): array
    {
        return [
            'input_data' => 'array',
            'logistic_regression_result' => 'array',
            'knn_result' => 'array',
            'random_forest_result' => 'array',
        ];
    }

    public function mlModel(): BelongsTo
    {
        return $this->belongsTo(MLModel::class);
    }

    public function getAllResultsAttribute(): array
    {
        return [
            'logistic_regression' => $this->logistic_regression_result,
            'knn' => $this->knn_result,
            'random_forest' => $this->random_forest_result,
        ];
    }

    public function getAverageFailProbabilityAttribute(): float
    {
        $results = $this->all_results;
        $total = 0;
        $count = 0;

        foreach ($results as $result) {
            if (isset($result['p_fail'])) {
                $total += $result['p_fail'];
                $count++;
            }
        }

        return $count > 0 ? round($total / $count, 4) : 0.0;
    }

    public function getConsensusRiskLevelAttribute(): string
    {
        $results = $this->all_results;
        $riskCounts = ['High-risk' => 0, 'Watch' => 0, 'Low' => 0];

        foreach ($results as $result) {
            if (isset($result['risk'])) {
                $riskCounts[$result['risk']] = ($riskCounts[$result['risk']] ?? 0) + 1;
            }
        }

        return array_keys($riskCounts, max($riskCounts))[0];
    }
}
