<?php

namespace App\Filament\Resources\CampaignMeetingResource\Pages;

use App\Filament\Resources\CampaignMeetingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampaignMeetings extends ListRecords
{
    protected static string $resource = CampaignMeetingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}