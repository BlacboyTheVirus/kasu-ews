<?php

namespace App\Services;

use App\Models\Dataset;
use App\Models\MLModel;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Rubix\ML\Classifiers\KNearestNeighbors;
use Rubix\ML\Classifiers\LogisticRegression;
use Rubix\ML\Classifiers\RandomForest;
use Rubix\ML\CrossValidation\Metrics\Accuracy;
use Rubix\ML\CrossValidation\Metrics\FBeta;
use Rubix\ML\CrossValidation\Metrics\MCC;
use Rubix\ML\CrossValidation\Reports\ConfusionMatrix;
use Rubix\ML\Datasets\Labeled;
use Rubix\ML\Datasets\Unlabeled;
use Rubix\ML\Extractors\CSV;
use Rubix\ML\NeuralNet\Optimizers\Adam;
use Rubix\ML\PersistentModel;
use Rubix\ML\Persisters\Filesystem;
use Rubix\ML\Serializers\RBX;
use Rubix\ML\Transformers\NumericStringConverter;
use Rubix\ML\Transformers\OneHotEncoder;
use RuntimeException;

class MLTrainingService
{
    public function trainModel(array $data): MLModel
    {
        $startTime = microtime(true);

        $dataset = Dataset::findOrFail($data['dataset_id']);
        $testSize = $data['test_size'] ?? 0.2;

        // Create the model record with required fields
        $model = MLModel::create([
            'name' => $data['name'],
            'dataset_id' => $data['dataset_id'],
            'holdout_value' => $testSize,
            'fail_label' => (string) $data['fail_label'],
            'training_accuracy' => 0.0, // Will be updated with best algorithm's accuracy
            'is_active' => false,
            'risk_bands' => $data['risk_bands'],
            'feature_schema' => [], // Will be populated during training
        ]);

        try {
            // Preprocess data and create binary classification labels
            $preprocessResult = $this->preprocessData($dataset, $data['fail_label']);
            $processedData = $preprocessResult['dataset'];
            $oneHotEncoder = $preprocessResult['one_hot_encoder'];
            $categoricalColumns = $preprocessResult['categorical_columns'];

            // Get hyperparameters with defaults
            $hyperparameters = $this->getHyperparametersWithDefaults($data['hyperparameters'] ?? []);

            // Train all 3 algorithms using stratified K-fold cross-validation
            $algorithms = ['logistic_regression', 'k_nearest_neighbors', 'random_forest'];
            $results = [];
            $bestCVAccuracy = 0;
            $bestAlgorithm = '';

            foreach ($algorithms as $algorithm) {
                $algorithmStartTime = microtime(true);

                // Perform stratified K-fold cross-validation
                $cvResults = $this->performCrossValidation($processedData, $algorithm, $hyperparameters[$algorithm]);

                // Train final model on full dataset for deployment
                $estimator = $this->createEstimator($algorithm, $hyperparameters[$algorithm]);
                $estimator->train($processedData);

                $trainingDuration = round((microtime(true) - $algorithmStartTime) * 1000);

                // Save individual model file
                $this->saveAlgorithmModel($model, $estimator, $algorithm);

                $results[$algorithm] = [
                    'cv_accuracy_mean' => $cvResults['accuracy_mean'],
                    'cv_accuracy_std' => $cvResults['accuracy_std'],
                    'cv_f1_macro_mean' => $cvResults['f1_macro_mean'],
                    'cv_f1_macro_std' => $cvResults['f1_macro_std'],
                    'cv_mcc_mean' => $cvResults['mcc_mean'],
                    'cv_mcc_std' => $cvResults['mcc_std'],
                    'cv_fold_scores' => $cvResults['fold_scores'],
                    'training_duration' => $trainingDuration,
                    // Legacy fields for backward compatibility
                    'accuracy' => $cvResults['accuracy_mean'],
                    'f1_score' => $cvResults['f1_macro_mean'],
                    'matthews_correlation_coefficient' => $cvResults['mcc_mean'],
                    'confusion_matrix' => $cvResults['confusion_matrix'],
                ];

                // Track best performing algorithm based on cross-validation accuracy
                if ($cvResults['accuracy_mean'] > $bestCVAccuracy) {
                    $bestCVAccuracy = $cvResults['accuracy_mean'];
                    $bestAlgorithm = $algorithm;
                }
            }

            $totalTrainingDuration = round((microtime(true) - $startTime) * 1000);

            // Update model with ensemble results
            $model->update([
                'training_accuracy' => $bestCVAccuracy,
                'hyperparameters' => $hyperparameters,
                'feature_schema' => [
                    'algorithms' => $algorithms,
                    'performance_metrics' => $results,
                    'best_algorithm' => $bestAlgorithm,
                    'total_training_duration' => $totalTrainingDuration,
                    'feature_names' => $dataset->feature_names,
                    'feature_count' => count($processedData->sample(0)),
                    'target_field' => $dataset->columns_info['target_field'] ?? 'outcome_sem',
                    'one_hot_encoder' => $oneHotEncoder ? serialize($oneHotEncoder) : null,
                    'categorical_columns' => $categoricalColumns,
                ],
                'is_active' => true,
            ]);

        } catch (\Exception $e) {
            // Clean up any partial model files
            $this->cleanupModelFiles($model);
            $model->delete();
            throw $e;
        }

        return $model->fresh('dataset');
    }

    private function preprocessData(Dataset $dataset, float $failLabel): array
    {
        $filePath = Storage::path($dataset->file_path);
        $extractor = new CSV($filePath, true);

        $rawDataset = Labeled::fromIterator($extractor);

        // Feature exclusion: Remove future-leaking features that wouldn't be available in week 2
        // Note: prior_cgpa_band is already excluded from this dataset
        $excludedFeatures = [];

        // Filter features to only include Week-2 available data
        $filteredDataset = $this->filterWeek2Features($rawDataset, $excludedFeatures, $filePath);

        // Identify categorical columns BEFORE converting to numeric
        $categoricalColumns = $this->identifyCategoricalColumns($filteredDataset);
        
        
        // Convert numeric strings and apply one-hot encoding
        $processedDataset = $filteredDataset->apply(new NumericStringConverter);

        $oneHotEncoder = null;
        if (! empty($categoricalColumns)) {
            $oneHotEncoder = new OneHotEncoder;
            $processedDataset = $processedDataset->apply($oneHotEncoder);
        }

        // Convert target labels to binary Fail/Pass classification
        $samples = $processedDataset->samples();
        $originalLabels = $processedDataset->labels();
        $binaryLabels = [];

        foreach ($originalLabels as $label) {
            // If outcome_sem <= fail_label then "Fail", else "Pass"
            $numericValue = is_numeric($label) ? (float) $label : 0;
            $binaryLabels[] = $numericValue <= $failLabel ? 'Fail' : 'Pass';
        }

        $processedData = new Labeled($samples, $binaryLabels);
        
        return [
            'dataset' => $processedData,
            'one_hot_encoder' => $oneHotEncoder,
            'categorical_columns' => $categoricalColumns,
        ];
    }

    private function filterWeek2Features(Labeled $dataset, array $excludedFeatures, ?string $csvFilePath = null): Labeled
    {
        // Get all samples and labels
        $samples = $dataset->samples();
        $labels = $dataset->labels();

        if (empty($samples)) {
            return $dataset;
        }

        // Get the first sample to identify column structure
        $firstSample = $samples[0];
        if (! is_array($firstSample)) {
            return $dataset;
        }

        // Read CSV headers to get column names for semantic filtering
        $csvHeaders = $this->getCSVHeaders($csvFilePath);

        if (empty($csvHeaders)) {
            // Fallback: if we can't read headers, include all columns except known positions
            $totalColumns = count($firstSample);
            $columnsToKeep = range(0, $totalColumns - 1);
        } else {
            // Semantic filtering: exclude only specified features by name
            $columnsToKeep = [];
            foreach ($csvHeaders as $columnIndex => $columnName) {
                $shouldKeep = ! in_array(trim($columnName), $excludedFeatures);

                if ($shouldKeep) {
                    $columnsToKeep[] = $columnIndex;
                }
            }
        }

        // Filter all samples to only include allowed columns
        $filteredSamples = [];
        foreach ($samples as $sample) {
            $filteredSample = [];
            foreach ($columnsToKeep as $columnIndex) {
                $filteredSample[] = $sample[$columnIndex] ?? null;
            }
            $filteredSamples[] = $filteredSample;
        }

        return new Labeled($filteredSamples, $labels);
    }

    /**
     * Extract CSV headers to enable semantic feature filtering
     */
    private function getCSVHeaders(?string $csvFilePath = null): array
    {
        if (! $csvFilePath || ! file_exists($csvFilePath)) {
            return [];
        }

        try {
            // Read just the first line to get headers
            $handle = fopen($csvFilePath, 'r');
            if (! $handle) {
                return [];
            }

            $headers = fgetcsv($handle);
            fclose($handle);

            if (! $headers) {
                return [];
            }

            // Remove the target column (outcome_sem) from headers since RubixML separates it
            $filteredHeaders = [];
            foreach ($headers as $index => $header) {
                if (trim($header) !== 'outcome_sem') {
                    $filteredHeaders[] = trim($header);
                }
            }

            return $filteredHeaders;
        } catch (\Exception $e) {
            // Log error and return empty array to use fallback
            return [];
        }
    }

    private function identifyCategoricalColumns(Labeled $dataset): array
    {
        $sample = $dataset->sample(0);
        $categoricalColumns = [];
        

        // Based on the dataset structure: [level, dept, entry_type, age, gender, ...]
        // We know that certain columns should be categorical regardless of their current format
        $knownCategoricalPositions = [
            1,  // dept (Mathematics, Engineering, etc.)
            2,  // entry_type (UTME, DE, etc.)
            4,  // gender (Male, Female)
            12, // study_hours_band
            18, // commute_time_band
        ];
        
        foreach ($sample as $index => $value) {
            // Traditional detection: non-numeric strings
            if (is_string($value) && ! is_numeric($value)) {
                $categoricalColumns[] = $index;
            }
            // Semantic detection: known categorical positions
            elseif (in_array($index, $knownCategoricalPositions)) {
                $categoricalColumns[] = $index;
            }
        }
        
        // Remove duplicates and sort
        $categoricalColumns = array_unique($categoricalColumns);
        sort($categoricalColumns);

        return $categoricalColumns;
    }

    private function splitData(Labeled $dataset, float $testSize): array
    {
        $totalSamples = $dataset->numSamples();
        $testSamples = (int) round($totalSamples * $testSize);
        $trainSamples = $totalSamples - $testSamples;

        $shuffled = $dataset->randomize();

        $testDataset = $shuffled->take($testSamples);
        $trainDataset = $shuffled->take($trainSamples, $testSamples); // Skip first testSamples

        return [$trainDataset, $testDataset];
    }

    /**
     * Perform stratified K-fold cross-validation for a given algorithm
     */
    private function performCrossValidation(Labeled $dataset, string $algorithm, array $hyperparameters, int $k = 5): array
    {
        // Create stratified K-fold splits
        $folds = $this->createStratifiedKFolds($dataset, $k);

        $accuracyScores = [];
        $f1MacroScores = [];
        $mccScores = [];
        $foldResults = [];
        $allConfusionMatrices = [];

        // Perform cross-validation
        for ($i = 0; $i < $k; $i++) {
            // Use fold $i as validation set, rest as training set
            $validationSet = $folds[$i];
            $trainingSamples = [];
            $trainingLabels = [];

            // Combine all other folds for training
            for ($j = 0; $j < $k; $j++) {
                if ($j !== $i) {
                    $trainingSamples = array_merge($trainingSamples, $folds[$j]->samples());
                    $trainingLabels = array_merge($trainingLabels, $folds[$j]->labels());
                }
            }

            $trainingSet = new Labeled($trainingSamples, $trainingLabels);

            // Train estimator on training fold
            $estimator = $this->createEstimator($algorithm, $hyperparameters);
            $estimator->train($trainingSet);

            // Predict on validation fold
            $predictions = $estimator->predict($validationSet);
            $labels = $validationSet->labels();

            // Calculate metrics for this fold
            $accuracy = new Accuracy;
            $mcc = new MCC;
            $confusionMatrix = new ConfusionMatrix;

            $foldAccuracy = $accuracy->score($predictions, $labels);
            $foldF1Macro = $this->calculateMacroF1Score($predictions, $labels);
            $foldMCC = $mcc->score($predictions, $labels);
            $foldConfusionMatrix = $confusionMatrix->generate($predictions, $labels);

            $accuracyScores[] = $foldAccuracy;
            $f1MacroScores[] = $foldF1Macro;
            $mccScores[] = $foldMCC;
            $allConfusionMatrices[] = $foldConfusionMatrix;

            $foldResults[] = [
                'fold' => $i + 1,
                'accuracy' => $foldAccuracy,
                'f1_macro' => $foldF1Macro,
                'mcc' => $foldMCC,
                'confusion_matrix' => $foldConfusionMatrix,
            ];
        }

        // Calculate aggregate statistics
        $accuracyMean = array_sum($accuracyScores) / count($accuracyScores);
        $f1MacroMean = array_sum($f1MacroScores) / count($f1MacroScores);
        $mccMean = array_sum($mccScores) / count($mccScores);

        $accuracyStd = $this->calculateStandardDeviation($accuracyScores, $accuracyMean);
        $f1MacroStd = $this->calculateStandardDeviation($f1MacroScores, $f1MacroMean);
        $mccStd = $this->calculateStandardDeviation($mccScores, $mccMean);

        return [
            'accuracy_mean' => $accuracyMean,
            'accuracy_std' => $accuracyStd,
            'f1_macro_mean' => $f1MacroMean,
            'f1_macro_std' => $f1MacroStd,
            'mcc_mean' => $mccMean,
            'mcc_std' => $mccStd,
            'fold_scores' => $foldResults,
            'confusion_matrix' => $allConfusionMatrices[0], // Use first fold's matrix for legacy compatibility
        ];
    }

    /**
     * Calculate standard deviation
     */
    private function calculateStandardDeviation(array $values, float $mean): float
    {
        if (count($values) <= 1) {
            return 0.0;
        }

        $variance = 0.0;
        foreach ($values as $value) {
            $variance += pow($value - $mean, 2);
        }
        $variance /= count($values) - 1; // Sample standard deviation

        return sqrt($variance);
    }

    /**
     * Create stratified K-Fold splits ensuring balanced class distribution across folds
     */
    private function createStratifiedKFolds(Labeled $dataset, int $k = 5): array
    {
        $samples = $dataset->samples();
        $labels = $dataset->labels();
        $totalSamples = count($samples);

        // Group samples by class label
        $classSamples = [];
        foreach ($labels as $index => $label) {
            if (! isset($classSamples[$label])) {
                $classSamples[$label] = [];
            }
            $classSamples[$label][] = $index;
        }

        // Shuffle samples within each class
        foreach ($classSamples as &$indices) {
            shuffle($indices);
        }

        // Initialize folds
        $folds = array_fill(0, $k, []);

        // Distribute samples from each class across folds
        foreach ($classSamples as $classIndices) {
            $classSize = count($classIndices);
            $baseSize = intval($classSize / $k);
            $remainder = $classSize % $k;

            $currentIndex = 0;
            for ($fold = 0; $fold < $k; $fold++) {
                $foldSize = $baseSize + ($fold < $remainder ? 1 : 0);
                $foldIndices = array_slice($classIndices, $currentIndex, $foldSize);
                $folds[$fold] = array_merge($folds[$fold], $foldIndices);
                $currentIndex += $foldSize;
            }
        }

        // Create labeled datasets for each fold
        $foldDatasets = [];
        foreach ($folds as $foldIndices) {
            $foldSamples = [];
            $foldLabels = [];
            foreach ($foldIndices as $index) {
                $foldSamples[] = $samples[$index];
                $foldLabels[] = $labels[$index];
            }
            $foldDatasets[] = new Labeled($foldSamples, $foldLabels);
        }

        return $foldDatasets;
    }

    /**
     * Macro-averaged F1 Score implementation
     */
    private function calculateMacroF1Score(array $predictions, array $labels): float
    {
        $classes = array_unique(array_merge($predictions, $labels));
        $f1Scores = [];

        foreach ($classes as $class) {
            $tp = $fp = $fn = 0;

            for ($i = 0; $i < count($predictions); $i++) {
                if ($predictions[$i] === $class && $labels[$i] === $class) {
                    $tp++;
                } elseif ($predictions[$i] === $class && $labels[$i] !== $class) {
                    $fp++;
                } elseif ($predictions[$i] !== $class && $labels[$i] === $class) {
                    $fn++;
                }
            }

            $precision = $tp + $fp > 0 ? $tp / ($tp + $fp) : 0;
            $recall = $tp + $fn > 0 ? $tp / ($tp + $fn) : 0;
            $f1 = $precision + $recall > 0 ? 2 * ($precision * $recall) / ($precision + $recall) : 0;

            $f1Scores[] = $f1;
        }

        return count($f1Scores) > 0 ? array_sum($f1Scores) / count($f1Scores) : 0;
    }

    private function getHyperparametersWithDefaults(array $userHyperparameters): array
    {
        $defaults = [
            'logistic_regression' => [
                'learning_rate' => 0.001,
                'epochs' => 1000,
                'batch_size' => 100,
            ],
            'k_nearest_neighbors' => [
                'k' => 5,
                'weighted' => true,
            ],
            'random_forest' => [
                'n_estimators' => 100,
                'max_depth' => null,
                'min_samples_split' => 2,
                'max_features' => 'sqrt',
            ],
        ];

        // Merge user parameters with defaults
        foreach ($defaults as $algorithm => $defaultParams) {
            if (isset($userHyperparameters[$algorithm])) {
                $defaults[$algorithm] = array_merge($defaultParams, $userHyperparameters[$algorithm]);
            }
        }

        return $defaults;
    }

    private function saveAlgorithmModel(MLModel $model, mixed $estimator, string $algorithm): void
    {
        $modelFiles = $model->model_file_paths;
        $algorithmKey = match ($algorithm) {
            'logistic_regression' => 'logistic_regression',
            'k_nearest_neighbors' => 'knn',
            'random_forest' => 'random_forest',
        };

        $filePath = $modelFiles[$algorithmKey] ?? storage_path("app/models/{$model->slug}-{$algorithm}.rbx");

        // Ensure directory exists
        $directory = dirname($filePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        // Use PersistentModel to properly save the estimator
        $persistentModel = new PersistentModel($estimator, new Filesystem($filePath), new RBX);
        $persistentModel->save();
    }

    private function cleanupModelFiles(MLModel $model): void
    {
        $algorithms = ['logistic_regression', 'knn', 'random_forest'];
        $modelFiles = $model->model_file_paths;

        foreach ($algorithms as $algorithm) {
            if (isset($modelFiles[$algorithm]) && file_exists($modelFiles[$algorithm])) {
                unlink($modelFiles[$algorithm]);
            }
        }
    }

    private function createEstimator(string $algorithm, array $hyperparameters): RandomForest|KNearestNeighbors|LogisticRegression
    {
        return match ($algorithm) {
            'random_forest' => new RandomForest(
                null, // base learner (use default)
                $hyperparameters['n_estimators'] ?? 100,
                0.2, // ratio (use default)
                true // balanced (use default)
            ),
            'logistic_regression' => new LogisticRegression(
                $hyperparameters['batch_size'] ?? 100,
                new Adam($hyperparameters['learning_rate'] ?? 0.001),
                $hyperparameters['epochs'] ?? 1000
            ),
            'k_nearest_neighbors' => new KNearestNeighbors(
                $hyperparameters['k'] ?? 5,
                $hyperparameters['weighted'] ?? true
            ),
            default => throw new InvalidArgumentException("Unsupported algorithm: $algorithm")
        };
    }

    private function calculateMetrics(array $labels, array $predictions): array
    {
        $accuracy = new Accuracy;
        $confusionMatrix = new ConfusionMatrix;
        $fbeta = new FBeta;
        $mcc = new MCC;

        return [
            'accuracy' => $accuracy->score($predictions, $labels),
            'confusion_matrix' => $confusionMatrix->generate($predictions, $labels),
            'f1_score' => $fbeta->score($predictions, $labels),
            'matthews_correlation_coefficient' => $mcc->score($predictions, $labels),
            'class_distribution' => array_count_values($labels),
            'prediction_distribution' => array_count_values($predictions),
        ];
    }

    public function loadModel(MLModel $model, ?string $algorithm = null): mixed
    {
        if ($algorithm) {
            $modelFiles = $model->model_file_paths;
            $algorithmKey = match ($algorithm) {
                'logistic_regression' => 'logistic_regression',
                'k_nearest_neighbors' => 'knn',
                'random_forest' => 'random_forest',
            };

            $filePath = $modelFiles[$algorithmKey] ?? null;
            if (! $filePath || ! file_exists($filePath)) {
                throw new RuntimeException("Model file not found for algorithm: $algorithm");
            }

            $persistentModel = PersistentModel::load(new Filesystem($filePath), new RBX);

            return $persistentModel;
        }

        // Legacy support for old single model approach
        if (! $model->model_path || ! Storage::exists($model->model_path)) {
            throw new RuntimeException("Model file not found for model ID: {$model->id}");
        }

        $fullPath = Storage::path($model->model_path);
        $persistentModel = PersistentModel::load(new Filesystem($fullPath), new RBX);

        return $persistentModel;
    }

    public function deleteModel(MLModel $model): void
    {
        // Clean up algorithm-specific model files
        $this->cleanupModelFiles($model);

        // Clean up legacy single model file if it exists
        if ($model->model_path && Storage::exists($model->model_path)) {
            Storage::delete($model->model_path);
        }

        $model->delete();
    }

    public function predict(MLModel $model, array $features): array
    {
        
        if (! $model->is_active) {
            throw new RuntimeException('Model is not active');
        }

        // Apply the same preprocessing that was used during training
        $preprocessedFeatures = $this->preprocessPredictionFeatures($features, $model);

        $algorithms = ['logistic_regression', 'k_nearest_neighbors', 'random_forest'];
        $predictions = [];
        $probabilities = [];
        $dataset = new Unlabeled([$preprocessedFeatures]);
        

        foreach ($algorithms as $algorithm) {
            try {
                $estimator = $this->loadModel($model, $algorithm);
                
                $prediction = $estimator->predict($dataset)[0];
                
                $proba = method_exists($estimator, 'proba') ? $estimator->proba($dataset)[0] : null;

                $predictions[$algorithm] = [
                    'prediction' => $prediction,
                    'probability' => $proba,
                ];
            } catch (\Exception $e) {
                // Log the specific error for debugging

                // Skip failed algorithms
                continue;
            }
        }

        if (empty($predictions)) {
            throw new RuntimeException('No algorithms available for prediction');
        }

        // Get best performing algorithm from training metrics
        $bestAlgorithm = $model->feature_schema['best_algorithm'] ?? 'random_forest';
        $performanceMetrics = $model->feature_schema['performance_metrics'] ?? [];

        // Ensemble voting: majority vote with confidence weighting
        $votes = ['Fail' => 0, 'Pass' => 0];
        $confidences = [];

        foreach ($predictions as $algorithm => $result) {
            $prediction = $result['prediction'];
            $votes[$prediction]++;

            if (isset($result['probability'])) {
                $confidences[$algorithm] = $result['probability'];
            }
        }

        $ensemblePrediction = array_keys($votes, max($votes))[0];
        $pFail = 0.0;

        // Calculate average probability of failure from all algorithms
        foreach ($predictions as $algorithm => $result) {
            if (isset($result['probability']['Fail'])) {
                $pFail += $result['probability']['Fail'];
            } elseif ($result['prediction'] === 'Fail') {
                $pFail += 1.0; // Hard vote
            }
        }
        $pFail = $pFail / count($predictions);

        return [
            'prediction' => $ensemblePrediction,
            'confidence' => $pFail,
            'risk_band' => $model->calculateRiskBand($pFail),
            'individual_predictions' => $predictions,
            'best_algorithm' => $bestAlgorithm,
            'performance_metrics' => $performanceMetrics,
        ];
    }

    /**
     * Apply the same preprocessing transformations to prediction features
     * that were used during training
     */
    private function preprocessPredictionFeatures(array $features, MLModel $model): array
    {
        // Log initial input
        
        // Validate input features count
        $expectedFeatureCount = 27; // We expect 27 features (28 total - outcome_sem)
        if (count($features) !== $expectedFeatureCount) {
            throw new \InvalidArgumentException("Expected {$expectedFeatureCount} features, got " . count($features));
        }

        // Create a temporary unlabeled dataset with the prediction features
        $tempDataset = new Unlabeled([$features]);

        try {
            // Apply NumericStringConverter first (same as training)
            $processedDataset = $tempDataset->apply(new NumericStringConverter);
            $afterNumericConversion = $processedDataset->sample(0);

            // Identify categorical columns the same way as during training
            $categoricalColumns = $this->identifyCategoricalColumnsFromFeatures($features);

            // Apply OneHotEncoder if there are categorical columns
            if (! empty($categoricalColumns)) {
                
                // Get the stored feature schema to understand the expected structure
                $featureSchema = $model->feature_schema;
                $expectedFeatureCount = $featureSchema['feature_count'] ?? count($features);
                

                // If we have categorical columns, we need to handle one-hot encoding carefully
                // For prediction, we need to ensure the same encoding as training
                $processedDataset = $this->applyPredictionOneHotEncoding(
                    $processedDataset,
                    $categoricalColumns,
                    $model
                );
                
                $afterOneHot = $processedDataset->sample(0);
            }

            // Ensure all values are numeric floats after processing
            $processedSample = $processedDataset->sample(0);
            
            $numericSample = [];
            $stringValuesFound = [];
            foreach ($processedSample as $index => $value) {
                if (is_numeric($value)) {
                    $numericSample[] = (float) $value;
                } else {
                    // Log any non-numeric values found
                    $stringValuesFound[] = ['index' => $index, 'value' => $value, 'type' => gettype($value)];
                    // Fallback conversion for any remaining non-numeric values
                    $converted = $this->convertCategoricalToNumeric($value);
                    $numericSample[] = (float) $converted;
                }
            }
            
            if (!empty($stringValuesFound)) {
            }
            
            
            // Final validation: ensure ALL values are numeric
            $this->validateAllNumeric($numericSample);

            return $numericSample;

        } catch (\Exception $e) {
            // If preprocessing fails, try to handle the error gracefully
            // Convert all values to numeric where possible
            $processedFeatures = [];
            foreach ($features as $feature) {
                if (is_numeric($feature)) {
                    $processedFeatures[] = (float) $feature;
                } elseif (is_string($feature)) {
                    // For categorical strings, convert to a numeric representation
                    // This is a fallback - ideally we'd have the original encoding mapping
                    $processedFeatures[] = (float) $this->convertCategoricalToNumeric($feature);
                } else {
                    $processedFeatures[] = 0.0; // Default fallback
                }
            }

            return $processedFeatures;
        }
    }

    /**
     * Identify categorical columns from raw features array
     */
    private function identifyCategoricalColumnsFromFeatures(array $features): array
    {
        $categoricalColumns = [];
        foreach ($features as $index => $value) {
            if (is_string($value) && ! is_numeric($value)) {
                $categoricalColumns[] = $index;
            }
        }

        return $categoricalColumns;
    }

    /**
     * Apply one-hot encoding for prediction, ensuring consistency with training
     * Now supports all 28 features (29 minus excluded prior_cgpa_band)
     */
    private function applyPredictionOneHotEncoding(Unlabeled $dataset, array $categoricalColumns, MLModel $model): Unlabeled
    {
        // Get the stored OneHotEncoder from training
        $featureSchema = $model->feature_schema;
        $serializedEncoder = $featureSchema['one_hot_encoder'] ?? null;
        
        if ($serializedEncoder) {
            try {
                // Use the exact same encoder that was fitted during training
                $oneHotEncoder = unserialize($serializedEncoder);
                return $dataset->apply($oneHotEncoder);
            } catch (\Exception $e) {
                // If deserialization or application fails, log and fall back
                error_log('Failed to use stored OneHotEncoder: ' . $e->getMessage());
            }
        }
        
        // Fallback: create new encoder (this should be rare)
        try {
            return $dataset->apply(new OneHotEncoder);
        } catch (\Exception $e) {
            throw new RuntimeException('OneHotEncoder failed during prediction. Error: '.$e->getMessage());
        }
    }

    /**
     * Legacy method kept for fallback scenarios
     */
    private function applyPredictionOneHotEncodingLegacy(Unlabeled $dataset, array $categoricalColumns, MLModel $model): Unlabeled
    {
        try {
            // Apply OneHotEncoder - this might fail if categories don't match training
            return $dataset->apply(new OneHotEncoder);
        } catch (\Exception $e) {
            // If one-hot encoding fails, convert categorical to numeric manually
            $samples = $dataset->samples();
            $processedSamples = [];

            foreach ($samples as $sample) {
                $processedSample = [];
                foreach ($sample as $index => $value) {
                    if (in_array($index, $categoricalColumns)) {
                        // Convert categorical to numeric representation
                        $processedSample[] = $this->convertCategoricalToNumeric($value);
                    } else {
                        $processedSample[] = is_numeric($value) ? (float) $value : 0.0;
                    }
                }
                $processedSamples[] = $processedSample;
            }

            return new Unlabeled($processedSamples);
        }
    }

    /**
     * Convert categorical string values to numeric representation
     * Enhanced with comprehensive mapping and detailed logging
     */
    private function convertCategoricalToNumeric($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }

        // For string values, create a comprehensive mapping based on the actual dataset
        if (is_string($value)) {
            $mapping = [
                // Academic departments (from dataset)
                'MATHEMATICS' => 1, 'MATH' => 1, 'MTH' => 1,
                'COMPUTER SCIENCE' => 2, 'CS' => 2, 'CSC' => 2,
                'ENGINEERING' => 3, 'ENG' => 3, 'ENGR' => 3,
                'PHYSICS' => 4, 'PHY' => 4, 'PHY' => 4,
                'CHEMISTRY' => 5, 'CHEM' => 5, 'CHM' => 5,
                'BIOLOGY' => 6, 'BIO' => 6, 'BLG' => 6,
                'ECONOMICS' => 7, 'ECO' => 7, 'ECON' => 7,
                'SOCIOLOGY' => 8, 'SOC' => 8,
                'PSYCHOLOGY' => 9, 'PSY' => 9,
                'POLITICAL SCIENCE' => 10, 'POLS' => 10,
                
                // Entry types
                'UTME' => 1, 'JAMB' => 1,
                'DE' => 2, 'DIRECT ENTRY' => 2,
                'TRANSFER' => 3, 'TRANS' => 3,
                
                // Gender
                'MALE' => 1, 'M' => 1,
                'FEMALE' => 2, 'F' => 2,
                
                // Yes/No values
                'YES' => 1, 'Y' => 1, 'TRUE' => 1, '1' => 1,
                'NO' => 0, 'N' => 0, 'FALSE' => 0, '0' => 0,
                
                // Level indicators
                'HIGH' => 3, 'H' => 3,
                'MEDIUM' => 2, 'MED' => 2, 'M' => 2,
                'LOW' => 1, 'L' => 1,
                
                // Study hours bands
                '1-2 HOURS' => 1, '1-2' => 1,
                '3-4 HOURS' => 2, '3-4' => 2,
                '5-6 HOURS' => 3, '5-6' => 3,
                '7+ HOURS' => 4, '7+' => 4,
                
                // Common level values
                '100' => 1, '200' => 2, '300' => 3, '400' => 4, '500' => 5,
                
                // Commute time
                'LESS THAN 30 MIN' => 1, '<30' => 1,
                '30-60 MIN' => 2, '30-60' => 2,
                'MORE THAN 60 MIN' => 3, '>60' => 3,
            ];

            $upperValue = strtoupper(trim($value));
            if (isset($mapping[$upperValue])) {
                $converted = (float) $mapping[$upperValue];
                return $converted;
            }

            // Try to extract numeric parts from strings like "400", "Mathematics", etc.
            if (preg_match('/(\d+)/', $value, $matches)) {
                $converted = (float) $matches[1];
                return $converted;
            }

            // For unknown categorical values, use a hash-based approach
            $hashValue = abs(crc32($upperValue)) % 100; // Limit to 0-99 range
            return (float) $hashValue;
        }

        // For other data types, convert to float or default to 0
        if (is_bool($value)) {
            return $value ? 1.0 : 0.0;
        }

        return 0.0;
    }

    /**
     * Validate that all values in the array are numeric
     */
    private function validateAllNumeric(array $values): void
    {
        $nonNumericValues = [];
        foreach ($values as $index => $value) {
            if (!is_numeric($value)) {
                $nonNumericValues[] = ['index' => $index, 'value' => $value, 'type' => gettype($value)];
            }
        }
        
        if (!empty($nonNumericValues)) {
            throw new \RuntimeException('Preprocessing failed: Non-numeric values still present after conversion: ' . json_encode($nonNumericValues));
        }
        
    }
}
