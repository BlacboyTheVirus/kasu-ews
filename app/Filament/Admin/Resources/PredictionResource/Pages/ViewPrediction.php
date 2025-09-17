<?php

namespace App\Filament\Admin\Resources\PredictionResource\Pages;

use App\Filament\Admin\Resources\PredictionResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewPrediction extends ViewRecord
{
    protected static string $resource = PredictionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
