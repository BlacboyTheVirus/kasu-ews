<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\TrainModelRequest;
use App\Http\Resources\Api\MLModelResource;
use App\Models\MLModel;
use App\Services\MLTrainingService;
use Illuminate\Http\JsonResponse;

class ModelController extends BaseApiController
{
    public function __construct(private readonly MLTrainingService $trainingService) {}

    public function index(): JsonResponse
    {
        try {
            $models = MLModel::with('dataset')->orderBy('created_at', 'desc')->get();

            return $this->successResponse(
                MLModelResource::collection($models),
                'ML models retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve models: '.$e->getMessage());
        }
    }

    public function store(TrainModelRequest $request): JsonResponse
    {
        try {
            $model = $this->trainingService->trainModel(
                $request->validated()
            );

            return $this->successResponse(
                new MLModelResource($model),
                'Model training completed successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Model training failed: '.$e->getMessage());
        }
    }

    public function show(MLModel $model): JsonResponse
    {
        try {
            $model->load('dataset');

            return $this->successResponse(
                new MLModelResource($model),
                'Model retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve model: '.$e->getMessage());
        }
    }

    public function activate(MLModel $model): JsonResponse
    {
        try {
            if (! $model->training_accuracy) {
                return $this->errorResponse(
                    'Only trained models can be activated',
                    null,
                    400
                );
            }

            MLModel::where('is_active', true)->update(['is_active' => false]);

            $model->update(['is_active' => true]);

            return $this->successResponse(
                new MLModelResource($model->fresh('dataset')),
                'Model activated successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to activate model: '.$e->getMessage());
        }
    }

    public function performance(MLModel $model): JsonResponse
    {
        try {
            $featureSchema = $model->feature_schema ?? [];
            $performanceMetrics = $featureSchema['performance_metrics'] ?? null;

            if (! $performanceMetrics) {
                return $this->notFoundResponse(
                    'Performance metrics not available for this model'
                );
            }

            return $this->successResponse([
                'model' => [
                    'id' => $model->id,
                    'name' => $model->name,
                    'best_algorithm' => $featureSchema['best_algorithm'] ?? null,
                    'algorithms' => $featureSchema['algorithms'] ?? [],
                ],
                'performance_metrics' => $performanceMetrics,
                'training_info' => [
                    'training_duration' => $featureSchema['total_training_duration'] ?? null,
                    'test_size' => $model->holdout_value,
                    'feature_count' => $featureSchema['feature_count'] ?? null,
                    'feature_names' => $featureSchema['feature_names'] ?? [],
                ],
                'risk_configuration' => [
                    'fail_label' => $model->fail_label,
                    'risk_bands' => $model->risk_bands,
                ],
            ], 'Model performance metrics retrieved successfully');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve performance metrics: '.$e->getMessage());
        }
    }

    public function destroy(MLModel $model): JsonResponse
    {
        try {
            if ($model->is_active) {
                return $this->errorResponse(
                    'Cannot delete active model. Please deactivate it first.',
                    null,
                    400
                );
            }

            $this->trainingService->deleteModel($model);

            return $this->successResponse(
                null,
                'Model deleted successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to delete model: '.$e->getMessage());
        }
    }
}
