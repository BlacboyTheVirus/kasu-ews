<?php

namespace App\Filament\Admin\Resources\MLModelResource\Pages;

use App\Filament\Admin\Resources\MLModelResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMLModels extends ListRecords
{
    protected static string $resource = MLModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
