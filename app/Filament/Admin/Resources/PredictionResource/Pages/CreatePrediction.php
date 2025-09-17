<?php

namespace App\Filament\Admin\Resources\PredictionResource\Pages;

use App\Filament\Admin\Resources\PredictionResource;
use App\Models\MLModel;
use App\Services\MLTrainingService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePrediction extends CreateRecord
{
    protected static string $resource = PredictionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Handle array input conversion
        if (isset($data['use_json_input']) && $data['use_json_input'] && isset($data['input_data_json'])) {
            try {
                $arrayData = json_decode($data['input_data_json'], true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($arrayData)) {
                    throw new \InvalidArgumentException('Input must be a valid array');
                }

                // Convert simple array to indexed array for ML model
                $data['input_data'] = $arrayData;
            } catch (\JsonException $e) {
                throw new \InvalidArgumentException('Invalid array format: '.$e->getMessage());
            } catch (\InvalidArgumentException $e) {
                throw new \InvalidArgumentException($e->getMessage());
            }
        }

        // Get the ML model
        $model = MLModel::find($data['ml_model_id']);
        if (! $model) {
            throw new \InvalidArgumentException('ML Model not found');
        }

        // Get the features data
        $features = $data['input_data'] ?? [];
        if (empty($features)) {
            throw new \InvalidArgumentException('Input features are required for prediction');
        }

        try {
            // Use ML Training Service to make actual prediction
            $trainingService = app(MLTrainingService::class);
            $predictionResult = $trainingService->predict($model, $features);

            // Set the actual prediction results
            $data['logistic_regression_result'] = $predictionResult['individual_predictions']['logistic_regression'] ?? [];
            $data['knn_result'] = $predictionResult['individual_predictions']['k_nearest_neighbors'] ?? [];
            $data['random_forest_result'] = $predictionResult['individual_predictions']['random_forest'] ?? [];
            $data['ensemble_prediction'] = $predictionResult['prediction'] ?? 0.0;
            $data['risk_level'] = $predictionResult['risk_band'] ?? 'Low';

            // Show success notification
            Notification::make()
                ->title('Prediction Generated Successfully')
                ->body('ML models have been run and prediction results generated.')
                ->success()
                ->send();
        } catch (\Exception $e) {
            // If ML prediction fails, fall back to default values but log the error
            $data['logistic_regression_result'] = [];
            $data['knn_result'] = [];
            $data['random_forest_result'] = [];
            $data['ensemble_prediction'] = 0.0;
            $data['risk_level'] = 'Low';

            // Show error notification
            Notification::make()
                ->title('ML Prediction Failed')
                ->body('Prediction created with default values. Error: '.$e->getMessage())
                ->warning()
                ->send();
        }

        // Remove the temporary JSON field and toggle field
        unset($data['input_data_json'], $data['use_json_input']);

        return $data;
    }
}
