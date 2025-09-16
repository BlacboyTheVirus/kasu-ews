<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MLModel extends Model
{
    use HasFactory;

    protected $table = 'ml_models';

    protected $fillable = [
        'name',
        'slug',
        'dataset_id',
        'holdout_value',
        'fail_label',
        'training_accuracy',
        'is_active',
        'risk_bands',
        'feature_schema',
        'hyperparameters',
    ];

    protected function casts(): array
    {
        return [
            'holdout_value' => 'decimal:2',
            'training_accuracy' => 'decimal:4',
            'is_active' => 'boolean',
            'risk_bands' => 'array',
            'feature_schema' => 'array',
            'hyperparameters' => 'array',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (MLModel $model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->name);
            }
        });

        // Ensure only one active model at a time
        static::saving(function (MLModel $model) {
            if ($model->is_active) {
                static::where('id', '!=', $model->id)->update(['is_active' => false]);
            }
        });
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(Dataset::class);
    }

    public function predictions(): HasMany
    {
        return $this->hasMany(Prediction::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getFeatureNamesAttribute(): array
    {
        return $this->feature_schema['feature_names'] ?? [];
    }

    public function getRiskThresholdsAttribute(): array
    {
        return $this->risk_bands['thresholds'] ?? [
            'high' => 0.70,
            'watch' => 0.40,
        ];
    }

    public function getModelFilePathsAttribute(): array
    {
        return [
            'logistic_regression' => storage_path("app/models/{$this->slug}-lr.rbx"),
            'knn' => storage_path("app/models/{$this->slug}-knn.rbx"),
            'random_forest' => storage_path("app/models/{$this->slug}-rf.rbx"),
        ];
    }

    public function calculateRiskBand(float $pFail): string
    {
        $thresholds = $this->risk_thresholds;

        if ($pFail >= $thresholds['high']) {
            return 'High-risk';
        }

        if ($pFail >= $thresholds['watch']) {
            return 'Watch';
        }

        return 'Low';
    }
}
