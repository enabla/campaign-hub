<?php

namespace App\Filament\Resources\CitizenViewResource\Pages;

use App\Filament\Resources\CitizenViewResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCitizenViews extends ListRecords
{
    protected static string $resource = CitizenViewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}