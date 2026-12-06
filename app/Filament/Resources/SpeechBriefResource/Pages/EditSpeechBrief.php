<?php

namespace App\Filament\Resources\SpeechBriefResource\Pages;

use App\Filament\Resources\SpeechBriefResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpeechBrief extends EditRecord
{
    protected static string $resource = SpeechBriefResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
