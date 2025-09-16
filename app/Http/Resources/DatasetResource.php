<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DatasetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'filename' => $this->filename,
            'columns_count' => $this->columns_count,
            'rows_count' => $this->rows_count,
            'feature_names' => $this->columns_info['feature_names'] ?? [],
            'data_types' => $this->columns_info['data_types'] ?? [],
            'categorical_fields' => $this->columns_info['categorical_fields'] ?? [],
            'target_field' => $this->columns_info['target_field'] ?? 'outcome_sem',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'models_count' => $this->whenLoaded('mlModels', fn () => $this->mlModels->count()),
        ];
    }
}
