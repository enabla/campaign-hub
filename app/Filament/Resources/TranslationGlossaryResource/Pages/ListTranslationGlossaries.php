<?php

namespace App\Filament\Resources\TranslationGlossaryResource\Pages;

use App\Filament\Resources\TranslationGlossaryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTranslationGlossaries extends ListRecords
{
    protected static string $resource = TranslationGlossaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
