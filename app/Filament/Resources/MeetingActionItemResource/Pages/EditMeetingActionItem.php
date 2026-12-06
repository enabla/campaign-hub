<?php

namespace App\Filament\Resources\MeetingActionItemResource\Pages;

use App\Filament\Resources\MeetingActionItemResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMeetingActionItem extends EditRecord
{
    protected static string $resource = MeetingActionItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
