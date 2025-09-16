<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Dataset extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'filename',
        'file_path',
        'columns_count',
        'rows_count',
        'columns_info',
    ];

    protected function casts(): array
    {
        return [
            'columns_info' => 'array',
            'columns_count' => 'integer',
            'rows_count' => 'integer',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Dataset $dataset) {
            if (empty($dataset->slug)) {
                $dataset->slug = Str::slug($dataset->name);
            }
        });
    }

    public function mlModels(): HasMany
    {
        return $this->hasMany(MLModel::class);
    }

    public function getFeatureNamesAttribute(): array
    {
        return $this->columns_info['feature_names'] ?? [];
    }

    public function getDataPreviewAttribute(): array
    {
        return $this->columns_info['preview'] ?? [];
    }
}
