<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\DatasetResource;
use App\Models\Dataset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatasetController extends BaseApiController
{
    public function index(): JsonResponse
    {
        $datasets = Dataset::with('mlModels')->latest()->get();

        return $this->successResponse(
            DatasetResource::collection($datasets),
            'Datasets retrieved successfully'
        );
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:datasets,name',
            'file' => 'required|file|mimes:csv|max:51200', // Max 50MB
        ]);

        try {
            $file = $request->file('file');
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $filename = Str::slug($originalName).'-'.time().'.csv';
            $filePath = $file->storeAs('datasets', $filename);

            // Process the CSV file
            $csvData = $this->processCsvFile($filePath);

            $dataset = Dataset::create([
                'name' => $request->name,
                'filename' => $filename,
                'file_path' => $filePath,
                'columns_count' => $csvData['columns_count'],
                'rows_count' => $csvData['rows_count'],
                'columns_info' => $csvData['columns_info'],
            ]);

            return $this->successResponse(
                new DatasetResource($dataset),
                'Dataset uploaded successfully',
                201
            );

        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to process dataset: '.$e->getMessage());
        }
    }

    public function show(Dataset $dataset): JsonResponse
    {
        return $this->successResponse(
            new DatasetResource($dataset->load('mlModels')),
            'Dataset retrieved successfully'
        );
    }

    public function preview(Dataset $dataset): JsonResponse
    {
        $previewData = $dataset->columns_info['preview'] ?? [];

        return $this->successResponse([
            'dataset' => $dataset->only(['id', 'name', 'columns_count', 'rows_count']),
            'preview' => $previewData,
        ], 'Dataset preview retrieved successfully');
    }

    public function destroy(Dataset $dataset): JsonResponse
    {
        try {
            // Check if dataset is being used by any models
            if ($dataset->mlModels()->exists()) {
                return $this->errorResponse(
                    'Cannot delete dataset that is being used by ML models',
                    null,
                    400
                );
            }

            // Delete the file from storage
            if (Storage::exists($dataset->file_path)) {
                Storage::delete($dataset->file_path);
            }

            $dataset->delete();

            return $this->successResponse(null, 'Dataset deleted successfully');

        } catch (\Exception $e) {
            return $this->serverErrorResponse('Failed to delete dataset: '.$e->getMessage());
        }
    }

    private function processCsvFile(string $filePath): array
    {
        if (! Storage::exists($filePath)) {
            throw new \Exception('CSV file not found');
        }

        $fileContent = Storage::get($filePath);
        $lines = explode("\n", $fileContent);
        $lines = array_filter($lines, fn ($line) => trim($line) !== ''); // Remove empty lines

        if (empty($lines)) {
            throw new \Exception('Invalid CSV file - no content found');
        }

        $headers = str_getcsv($lines[0]);
        if (! $headers) {
            throw new \Exception('Invalid CSV file - no headers found');
        }

        // Remove 'outcome_sem' from feature names (it's the target field)
        $featureNames = array_filter($headers, fn ($header) => $header !== 'outcome_sem');
        $featureNames = array_values($featureNames); // reindex array

        $preview = [];
        $dataTypes = [];

        // Process data rows for preview and data type detection
        for ($i = 1; $i < min(21, count($lines)); $i++) { // Process first 20 data rows for preview
            $row = str_getcsv($lines[$i]);
            if (count($row) === count($headers)) {
                $rowData = array_combine($headers, $row);
                $preview[] = $rowData;

                // Detect data types on first row
                if ($i === 1) {
                    foreach ($headers as $header) {
                        $value = $rowData[$header];

                        if (is_numeric($value)) {
                            $dataTypes[$header] = str_contains($value, '.') ? 'float' : 'integer';
                        } else {
                            $dataTypes[$header] = 'string';
                        }
                    }
                }
            }
        }

        $rowCount = count($lines) - 1; // Subtract header row

        // Identify categorical fields (department, entry_type, gender should be categorical)
        $categoricalFields = ['level', 'dept', 'entry_type', 'gender'];
        foreach ($categoricalFields as $field) {
            if (in_array($field, $headers)) {
                $dataTypes[$field] = 'categorical';
            }
        }

        return [
            'columns_count' => count($headers),
            'rows_count' => $rowCount,
            'columns_info' => [
                'headers' => $headers,
                'feature_names' => $featureNames,
                'data_types' => $dataTypes,
                'preview' => $preview,
                'categorical_fields' => array_intersect($categoricalFields, $headers),
                'target_field' => 'outcome_sem',
            ],
        ];
    }
}
