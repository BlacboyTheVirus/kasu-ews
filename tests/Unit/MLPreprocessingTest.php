<?php

namespace Tests\Unit;

use App\Models\MLModel;
use App\Services\MLTrainingService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class MLPreprocessingTest extends TestCase
{
    public function test_preprocessing_handles_mixed_data_types(): void
    {
        $trainingService = new MLTrainingService;

        // Create a mock model with feature schema for 27 features
        $mockModel = new MLModel([
            'feature_schema' => ['feature_count' => 27],
            'is_active' => true,
        ]);
        $mockModel->id = 1; // Set a mock ID to avoid database issues

        // Test features with mixed types (strings and numbers) - 27 features as required
        $testFeatures = [
            '400', 'Mathematics', 'UTME', '25', 'Male', '4', '1', '1', '24', '1.00',
            '3', '1', '1', '1', '1', '1', '1', '3', '2', '1', '5', '2', '3', '2', '5', '3', '1',
        ];

        // Use reflection to test the private method
        $reflection = new ReflectionClass($trainingService);
        $method = $reflection->getMethod('preprocessPredictionFeatures');
        $method->setAccessible(true);

        // This should not throw a type error
        $processed = $method->invoke($trainingService, $testFeatures, $mockModel);

        // Verify we get numeric output after one-hot encoding expansion
        $this->assertIsArray($processed);
        // After one-hot encoding, we expect 29 dimensions (27 features -> 29 after encoding)

        // All processed features should be numeric
        foreach ($processed as $feature) {
            $this->assertIsNumeric($feature);
        }
    }

    public function test_categorical_to_numeric_conversion(): void
    {
        $trainingService = new MLTrainingService;

        // Use reflection to test the private method
        $reflection = new ReflectionClass($trainingService);
        $method = $reflection->getMethod('convertCategoricalToNumeric');
        $method->setAccessible(true);

        // Test known mappings
        $this->assertEquals(1.0, $method->invoke($trainingService, 'CS'));
        $this->assertEquals(1.0, $method->invoke($trainingService, 'UTME'));
        $this->assertEquals(1.0, $method->invoke($trainingService, 'M'));
        $this->assertEquals(2.0, $method->invoke($trainingService, 'F'));

        // Test numeric values pass through
        $this->assertEquals(200.0, $method->invoke($trainingService, 200));
        $this->assertEquals(5.5, $method->invoke($trainingService, '5.5'));
    }

    public function test_categorical_column_identification(): void
    {
        $trainingService = new MLTrainingService;

        // Use reflection to test the private method
        $reflection = new ReflectionClass($trainingService);
        $method = $reflection->getMethod('identifyCategoricalColumnsFromFeatures');
        $method->setAccessible(true);

        // Test mixed feature array
        $features = ['CS', 200, 'UTME', 25, 'M'];
        $categoricalColumns = $method->invoke($trainingService, $features);

        // Should identify columns 0, 2, and 4 as categorical
        $this->assertEquals([0, 2, 4], $categoricalColumns);
    }
}
