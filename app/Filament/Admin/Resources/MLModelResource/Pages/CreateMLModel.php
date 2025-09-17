<?php

namespace App\Filament\Admin\Resources\MLModelResource\Pages;

use App\Filament\Admin\Resources\MLModelResource;
use App\Services\MLTrainingService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMLModel extends CreateRecord
{
    protected static string $resource = MLModelResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Prepare data for API endpoint format
        $apiData = [
            'dataset_id' => $data['dataset_id'],
            'name' => $data['name'],
            'fail_label' => $data['fail_label'],
            'test_size' => $data['holdout_value'] ?? 0.20,
            'risk_bands' => [
                'thresholds' => [
                    'high' => $data['risk_bands']['thresholds']['high'] ?? 0.70,
                    'watch' => $data['risk_bands']['thresholds']['watch'] ?? 0.40,
                ],
            ],
            'hyperparameters' => $data['hyperparameters'] ?? [],
        ];

        // Remove the API-specific fields and add the prepared data
        unset($data['risk_bands']);
        $data['risk_bands'] = $apiData['risk_bands'];

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            // Use the ML Training Service to create and train the model
            $trainingService = app(MLTrainingService::class);

            $model = $trainingService->trainModel($data);

            Notification::make()
                ->title('Model Training Started')
                ->body('Your ML model training has been initiated successfully.')
                ->success()
                ->send();

            return $model;

        } catch (\Exception $e) {
            Notification::make()
                ->title('Training Failed')
                ->body('Model training failed: '.$e->getMessage())
                ->danger()
                ->send();

            throw $e;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'ML Model created and training completed successfully!';
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
