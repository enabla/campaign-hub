<?php

namespace App\Filament\Resources\SpeechBriefResource\Pages;

use App\Filament\Resources\SpeechBriefResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpeechBriefs extends ListRecords
{
    protected static string $resource = SpeechBriefResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
