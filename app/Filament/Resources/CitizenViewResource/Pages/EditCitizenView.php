<?php

namespace App\Filament\Resources\CitizenViewResource\Pages;

use App\Filament\Resources\CitizenViewResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCitizenView extends EditRecord
{
    protected static string $resource = CitizenViewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}