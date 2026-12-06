<?php

namespace App\Filament\Resources\SpeechBriefResource\Pages;

use App\Filament\Resources\SpeechBriefResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateSpeechBrief extends CreateRecord
{
    protected static string $resource = SpeechBriefResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // created_by is required by the database; never trust the browser for it.
        $data['created_by'] = Filament::auth()->id();

        return $data;
    }
}
