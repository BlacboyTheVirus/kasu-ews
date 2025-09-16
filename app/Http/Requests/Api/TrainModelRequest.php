<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class TrainModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dataset_id' => ['required', 'integer', 'exists:datasets,id'],
            'name' => ['required', 'string', 'max:255', 'unique:ml_models,name'],
            'fail_label' => ['required', 'numeric'],
            'risk_bands' => ['required', 'array'],
            'risk_bands.thresholds' => ['required', 'array'],
            'risk_bands.thresholds.high' => ['required', 'numeric', 'min:0', 'max:1'],
            'risk_bands.thresholds.watch' => ['required', 'numeric', 'min:0', 'max:1'],
            'test_size' => ['sometimes', 'numeric', 'min:0.1', 'max:0.5'],

            // Hyperparameters for all 3 algorithms
            'hyperparameters' => ['sometimes', 'array'],
            'hyperparameters.logistic_regression' => ['sometimes', 'array'],
            'hyperparameters.logistic_regression.learning_rate' => ['sometimes', 'numeric', 'min:0.0001', 'max:1'],
            'hyperparameters.logistic_regression.epochs' => ['sometimes', 'integer', 'min:100', 'max:5000'],
            'hyperparameters.logistic_regression.batch_size' => ['sometimes', 'integer', 'min:10', 'max:500'],

            'hyperparameters.k_nearest_neighbors' => ['sometimes', 'array'],
            'hyperparameters.k_nearest_neighbors.k' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'hyperparameters.k_nearest_neighbors.weighted' => ['sometimes', 'boolean'],

            'hyperparameters.random_forest' => ['sometimes', 'array'],
            'hyperparameters.random_forest.n_estimators' => ['sometimes', 'integer', 'min:10', 'max:500'],
            'hyperparameters.random_forest.max_depth' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'hyperparameters.random_forest.min_samples_split' => ['sometimes', 'integer', 'min:2', 'max:20'],
            'hyperparameters.random_forest.max_features' => ['sometimes', 'string', 'in:sqrt,log2,auto'],
        ];
    }

    public function messages(): array
    {
        return [
            'dataset_id.required' => 'Dataset is required.',
            'dataset_id.exists' => 'The selected dataset does not exist.',

            'name.required' => 'Model name is required.',
            'name.unique' => 'A model with this name already exists.',
            'name.max' => 'Model name cannot exceed 255 characters.',

            'fail_label.required' => 'Fail label threshold is required.',
            'fail_label.numeric' => 'Fail label must be a numeric value.',

            'risk_bands.required' => 'Risk bands configuration is required.',
            'risk_bands.thresholds.required' => 'Risk band thresholds are required.',
            'risk_bands.thresholds.high.required' => 'High risk threshold is required.',
            'risk_bands.thresholds.high.min' => 'High risk threshold must be at least 0.',
            'risk_bands.thresholds.high.max' => 'High risk threshold cannot exceed 1.',
            'risk_bands.thresholds.watch.required' => 'Watch risk threshold is required.',
            'risk_bands.thresholds.watch.min' => 'Watch risk threshold must be at least 0.',
            'risk_bands.thresholds.watch.max' => 'Watch risk threshold cannot exceed 1.',

            'test_size.min' => 'Test size must be at least 10%.',
            'test_size.max' => 'Test size cannot exceed 50%.',

            // Logistic Regression
            'hyperparameters.logistic_regression.learning_rate.min' => 'Learning rate must be at least 0.0001.',
            'hyperparameters.logistic_regression.learning_rate.max' => 'Learning rate cannot exceed 1.',
            'hyperparameters.logistic_regression.epochs.min' => 'Epochs must be at least 100.',
            'hyperparameters.logistic_regression.epochs.max' => 'Epochs cannot exceed 5000.',
            'hyperparameters.logistic_regression.batch_size.min' => 'Batch size must be at least 10.',
            'hyperparameters.logistic_regression.batch_size.max' => 'Batch size cannot exceed 500.',

            // K-Nearest Neighbors
            'hyperparameters.k_nearest_neighbors.k.min' => 'K value must be at least 1.',
            'hyperparameters.k_nearest_neighbors.k.max' => 'K value cannot exceed 50.',

            // Random Forest
            'hyperparameters.random_forest.n_estimators.min' => 'Number of estimators must be at least 10.',
            'hyperparameters.random_forest.n_estimators.max' => 'Number of estimators cannot exceed 500.',
            'hyperparameters.random_forest.max_depth.min' => 'Max depth must be at least 1.',
            'hyperparameters.random_forest.max_depth.max' => 'Max depth cannot exceed 50.',
            'hyperparameters.random_forest.min_samples_split.min' => 'Min samples split must be at least 2.',
            'hyperparameters.random_forest.min_samples_split.max' => 'Min samples split cannot exceed 20.',
            'hyperparameters.random_forest.max_features.in' => 'Max features must be one of: sqrt, log2, auto.',
        ];
    }

    public function attributes(): array
    {
        return [
            'dataset_id' => 'dataset',
            'fail_label' => 'failure threshold',
            'risk_bands.thresholds.high' => 'high risk threshold',
            'risk_bands.thresholds.watch' => 'watch risk threshold',
            'test_size' => 'test split size',
            'hyperparameters.logistic_regression.learning_rate' => 'logistic regression learning rate',
            'hyperparameters.k_nearest_neighbors.k' => 'KNN k value',
            'hyperparameters.random_forest.n_estimators' => 'random forest estimators count',
        ];
    }
}
