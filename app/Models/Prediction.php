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
            if (empty($result)) {
                continue;
            }

            $failProbability = null;

            // Check for new format first (p_fail)
            if (isset($result['p_fail'])) {
                $failProbability = $result['p_fail'];
            }
            // Check for legacy format (probability array)
            elseif (isset($result['probability']['Fail'])) {
                $failProbability = $result['probability']['Fail'];
            }
            // Fallback: if prediction is 'Fail' but no probability, assume high probability
            elseif (isset($result['prediction']) && $result['prediction'] === 'Fail') {
                $failProbability = 0.8; // Default high probability for hard fail predictions
            }

            if ($failProbability !== null) {
                $total += $failProbability;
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
            if (empty($result)) {
                continue;
            }

            $risk = null;

            // Check for direct risk field
            if (isset($result['risk'])) {
                $risk = $result['risk'];
            }
            // Calculate risk from p_fail if available
            elseif (isset($result['p_fail'])) {
                $pFail = $result['p_fail'];
                if ($pFail >= 0.70) {
                    $risk = 'High-risk';
                } elseif ($pFail >= 0.40) {
                    $risk = 'Watch';
                } else {
                    $risk = 'Low';
                }
            }
            // Fallback: use prediction to estimate risk
            elseif (isset($result['prediction'])) {
                $risk = $result['prediction'] === 'Fail' ? 'High-risk' : 'Low';
            }

            if ($risk && isset($riskCounts[$risk])) {
                $riskCounts[$risk]++;
            }
        }

        $maxCount = max($riskCounts);

        return $maxCount > 0 ? array_keys($riskCounts, $maxCount)[0] : 'Low';
    }
}
