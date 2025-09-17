<?php

namespace App\Filament\Admin\Resources\MLModelResource\Pages;

use App\Filament\Admin\Resources\MLModelResource;
use Filament\Resources\Pages\ViewRecord;

class ViewMLModel extends ViewRecord
{
    protected static string $resource = MLModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //
        ];
    }
}
