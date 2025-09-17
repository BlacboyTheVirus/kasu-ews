<?php

namespace App\Filament\Admin\Resources\MLModelResource\Pages;

use App\Filament\Admin\Resources\MLModelResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMLModel extends EditRecord
{
    protected static string $resource = MLModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
