<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class BatchPredictRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'predictions' => ['required', 'array', 'min:1', 'max:100'],
            'predictions.*.features' => ['required', 'array', 'min:1'],
            'predictions.*.features.*' => ['required'],
            'predictions.*.student_identifier' => ['nullable', 'string', 'max:255'],
            'model_id' => ['nullable', 'exists:ml_models,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'predictions.required' => 'Batch predictions data is required.',
            'predictions.array' => 'Predictions must be provided as an array.',
            'predictions.min' => 'At least one prediction must be provided.',
            'predictions.max' => 'Maximum of 100 predictions allowed per batch.',
            'predictions.*.features.required' => 'Features are required for each prediction.',
            'predictions.*.features.array' => 'Features must be provided as an array.',
            'predictions.*.features.min' => 'At least one feature must be provided for each prediction.',
            'predictions.*.features.*.required' => 'All feature values are required.',
            'predictions.*.student_identifier.string' => 'Student identifier must be a string.',
            'predictions.*.student_identifier.max' => 'Student identifier cannot exceed 255 characters.',
            'model_id.exists' => 'The specified model does not exist.',
        ];
    }
}
