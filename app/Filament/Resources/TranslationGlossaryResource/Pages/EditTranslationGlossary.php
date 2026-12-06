<?php

namespace App\Filament\Resources\TranslationGlossaryResource\Pages;

use App\Filament\Resources\TranslationGlossaryResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTranslationGlossary extends EditRecord
{
    protected static string $resource = TranslationGlossaryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
