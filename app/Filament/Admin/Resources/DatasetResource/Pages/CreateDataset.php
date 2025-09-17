<?php

namespace App\Filament\Admin\Resources\DatasetResource\Pages;

use App\Filament\Admin\Resources\DatasetResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Storage;

class CreateDataset extends CreateRecord
{
    protected static string $resource = DatasetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['csv_file'])) {
            $filePath = $data['csv_file'];
            $fullPath = Storage::disk('local')->path($filePath);

            // Extract filename from the uploaded file path
            $filename = basename($filePath);
            $data['filename'] = $filename;
            $data['file_path'] = $filePath;

            // Analyze the CSV file
            if (file_exists($fullPath)) {
                $csvData = $this->analyzeCsvFile($fullPath);
                $data['columns_count'] = $csvData['columns_count'];
                $data['rows_count'] = $csvData['rows_count'];
                $data['columns_info'] = $csvData['columns_info'];
            }

            // Remove the csv_file field as it's not in the database
            unset($data['csv_file']);
        }

        return $data;
    }

    private function analyzeCsvFile(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        $headers = fgetcsv($handle);
        $rowCount = 0;
        $sampleData = [];

        // Read first few rows for analysis
        while (($row = fgetcsv($handle)) !== false && $rowCount < 5) {
            $sampleData[] = $row;
            $rowCount++;
        }

        // Count total rows
        $totalRows = $rowCount;
        while (fgetcsv($handle) !== false) {
            $totalRows++;
        }

        fclose($handle);

        // Prepare columns info
        $columnsInfo = [
            'headers' => $headers,
            'feature_names' => $headers,
            'sample_data' => $sampleData,
            'preview' => array_slice($sampleData, 0, 3),
        ];

        return [
            'columns_count' => count($headers),
            'rows_count' => $totalRows,
            'columns_info' => $columnsInfo,
        ];
    }
}
