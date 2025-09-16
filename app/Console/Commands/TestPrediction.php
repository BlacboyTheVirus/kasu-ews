<?php

namespace App\Console\Commands;

use App\Models\MLModel;
use App\Services\MLTrainingService;
use Illuminate\Console\Command;

class TestPrediction extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-prediction';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test ML prediction functionality';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Testing ML Prediction Functionality');
        $this->line('');

        // Get active model
        $model = MLModel::where('is_active', true)->first();

        if (! $model) {
            $this->error('No active model found');

            return 1;
        }

        $this->info("Active Model: {$model->name} (ID: {$model->id})");
        $this->info("Feature Count: {$model->feature_schema['feature_count']}");
        $this->info("Best Algorithm: {$model->feature_schema['best_algorithm']}");
        $this->line('');

        // Test with sample features (4 numeric features based on feature_count)
        // Based on filtering logic, first 4 features should be: level, dept, entry_type, age
        // Convert categorical to numeric: dept (1=Engineering, 2=Science, 3=Arts), entry_type (1=UTME, 2=DE)
        $testFeatures = [
            [1, 1, 1, 20], // Level 1, Engineering, UTME, Age 20
            [2, 2, 2, 22], // Level 2, Science, DE, Age 22
            [1, 3, 1, 19], // Level 1, Arts, UTME, Age 19
        ];

        $trainingService = app(MLTrainingService::class);

        foreach ($testFeatures as $index => $features) {
            $this->info('Test Case '.($index + 1).':');
            $this->info('Features: '.json_encode($features));

            try {
                $result = $trainingService->predict($model, $features);

                $this->info("✅ Prediction: {$result['prediction']}");
                $this->info("   Risk Level: {$result['risk_band']}");
                $this->info('   Confidence: '.round($result['confidence'], 4));
                $this->info("   Best Algorithm: {$result['best_algorithm']}");

            } catch (\Exception $e) {
                $this->error('❌ Prediction failed: '.$e->getMessage());
            }

            $this->line('');
        }

        $this->info('Testing completed!');

        return 0;
    }
}
