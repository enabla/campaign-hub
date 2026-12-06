<?php

namespace App\Filament\Resources\MeetingActionItemResource\Pages;

use App\Filament\Resources\MeetingActionItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMeetingActionItems extends ListRecords
{
    protected static string $resource = MeetingActionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
