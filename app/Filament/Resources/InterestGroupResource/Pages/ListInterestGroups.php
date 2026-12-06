<?php

namespace App\Filament\Resources\InterestGroupResource\Pages;

use App\Filament\Resources\InterestGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInterestGroups extends ListRecords
{
    protected static string $resource = InterestGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
