<?php

namespace App\Filament\Resources\CampaignMeetingResource\Pages;

use App\Filament\Resources\CampaignMeetingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCampaignMeeting extends EditRecord
{
    protected static string $resource = CampaignMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}