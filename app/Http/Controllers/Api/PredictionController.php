<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\BatchPredictRequest;
use App\Http\Requests\Api\PredictRequest;
use App\Http\Resources\Api\PredictionResource;
use App\Models\MLModel;
use App\Models\Prediction;
use App\Services\MLTrainingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PredictionController extends BaseApiController
{
    public function __construct(private readonly MLTrainingService $trainingService) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $query = Prediction::with('mlModel')->orderBy('created_at', 'desc');

            // Filter by model if specified
            if ($request->has('model_id')) {
                $query->where('ml_model_id', $request->model_id);
            }

            // Filter by student identifier if specified
            if ($request->has('student_identifier')) {
                $query->where('student_identifier', 'like', '%'.$request->student_identifier.'%');
            }

            // Filter by risk level if specified
            if ($request->has('risk_level')) {
                $query->where('risk_level', $request->risk_level);
            }

            // Filter by prediction outcome if specified
            if ($request->has('prediction')) {
                $query->where('ensemble_prediction', $request->prediction);
            }

            $predictions = $query->paginate($request->get('per_page', 15));

            return $this->successResponse(
                PredictionResource::collection($predictions)->response()->getData(true),
                'Predictions retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve predictions: '.$e->getMessage());
        }
    }

    public function show(Prediction $prediction): JsonResponse
    {
        try {
            $prediction->load('mlModel');

            return $this->successResponse(
                new PredictionResource($prediction),
                'Prediction retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to retrieve prediction: '.$e->getMessage());
        }
    }

    public function store(PredictRequest $request): JsonResponse
    {
        try {
            // Get the active model or specified model
            $modelId = $request->input('model_id');
            $model = $modelId
                ? MLModel::findOrFail($modelId)
                : MLModel::where('is_active', true)->first();

            if (! $model) {
                return $this->notFoundResponse('No active model available for predictions');
            }

            if (! $model->is_active && ! $modelId) {
                return $this->errorResponse('Model is not active', null, 400);
            }

            // Extract features from request
            $features = $request->input('features', []);
            if (empty($features)) {
                return $this->validationErrorResponse(['features' => ['Features are required for prediction']]);
            }

            // Make prediction using ML service
            $predictionResult = $this->trainingService->predict($model, $features);

            // Store prediction in database
            $prediction = Prediction::create([
                'ml_model_id' => $model->id,
                'student_identifier' => $request->input('student_identifier'),
                'input_data' => $features,
                'logistic_regression_result' => $predictionResult['individual_predictions']['logistic_regression'] ?? null,
                'knn_result' => $predictionResult['individual_predictions']['k_nearest_neighbors'] ?? null,
                'random_forest_result' => $predictionResult['individual_predictions']['random_forest'] ?? null,
                'ensemble_prediction' => $predictionResult['prediction'],
                'risk_level' => $predictionResult['risk_band'],
            ]);

            $prediction->load('mlModel');

            return $this->successResponse(
                new PredictionResource($prediction),
                'Prediction created successfully',
                201
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Prediction failed: '.$e->getMessage());
        }
    }

    /**
     * Make a public prediction using the active ML model.
     *
     * IMPORTANT: The model expects exactly 4 numeric features in this order:
     * [level, dept, entry_type, age]
     *
     * Where:
     * - level: Student level (1, 2, 3, 4)
     * - dept: Department (1=Engineering, 2=Science, 3=Arts, etc.)
     * - entry_type: Entry type (1=UTME, 2=DE, etc.)
     * - age: Student age (numeric)
     *
     * Example: [1, 1, 1, 20] = Level 1, Engineering, UTME, Age 20
     */
    public function publicPredict(PredictRequest $request): JsonResponse
    {
        try {
            // Get the active model for public predictions
            $model = MLModel::where('is_active', true)->first();

            if (! $model) {
                return $this->notFoundResponse('No active model available for public predictions');
            }

            // Extract features from request
            $features = $request->input('features', []);
            if (empty($features)) {
                return $this->validationErrorResponse(['features' => ['Features are required for prediction']]);
            }

            // Make prediction using ML service (don't store for public predictions)
            $predictionResult = $this->trainingService->predict($model, $features);

            // Return prediction result without storing
            return $this->successResponse([
                'prediction' => $predictionResult['prediction'],
                'risk_level' => $predictionResult['risk_band'],
                'confidence' => $predictionResult['confidence'],
                'individual_predictions' => $predictionResult['individual_predictions'],
                'model' => [
                    'id' => $model->id,
                    'name' => $model->name,
                    'best_algorithm' => $predictionResult['best_algorithm'],
                ],
                'timestamp' => now()->toISOString(),
            ], 'Public prediction completed successfully');
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Public prediction failed: '.$e->getMessage());
        }
    }

    public function batchPredict(BatchPredictRequest $request): JsonResponse
    {
        try {
            // Get the active model or specified model
            $modelId = $request->input('model_id');
            $model = $modelId
                ? MLModel::findOrFail($modelId)
                : MLModel::where('is_active', true)->first();

            if (! $model) {
                return $this->notFoundResponse('No active model available for batch predictions');
            }

            if (! $model->is_active && ! $modelId) {
                return $this->errorResponse('Model is not active', null, 400);
            }

            // Extract batch predictions data
            $batchData = $request->input('predictions', []);
            if (empty($batchData)) {
                return $this->validationErrorResponse(['predictions' => ['Batch predictions data is required']]);
            }

            $results = [];
            $errors = [];

            foreach ($batchData as $index => $predictionData) {
                try {
                    $features = $predictionData['features'] ?? [];
                    if (empty($features)) {
                        $errors[$index] = 'Features are required';

                        continue;
                    }

                    // Make prediction
                    $predictionResult = $this->trainingService->predict($model, $features);

                    // Store prediction
                    $prediction = Prediction::create([
                        'ml_model_id' => $model->id,
                        'student_identifier' => $predictionData['student_identifier'] ?? null,
                        'input_data' => $features,
                        'logistic_regression_result' => $predictionResult['individual_predictions']['logistic_regression'] ?? null,
                        'knn_result' => $predictionResult['individual_predictions']['k_nearest_neighbors'] ?? null,
                        'random_forest_result' => $predictionResult['individual_predictions']['random_forest'] ?? null,
                        'ensemble_prediction' => $predictionResult['prediction'],
                        'risk_level' => $predictionResult['risk_band'],
                    ]);

                    $prediction->load('mlModel');
                    $results[] = new PredictionResource($prediction);
                } catch (\Exception $e) {
                    $errors[$index] = $e->getMessage();
                }
            }

            $response = [
                'successful_predictions' => count($results),
                'failed_predictions' => count($errors),
                'results' => $results,
            ];

            if (! empty($errors)) {
                $response['errors'] = $errors;
            }

            return $this->successResponse(
                $response,
                sprintf('Batch prediction completed: %d successful, %d failed', count($results), count($errors)),
                201
            );
        } catch (\Exception $e) {
            return $this->serverErrorResponse('Batch prediction failed: '.$e->getMessage());
        }
    }
}
