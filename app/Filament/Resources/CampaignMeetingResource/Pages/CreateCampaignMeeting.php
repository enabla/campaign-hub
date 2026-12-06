<?php

namespace App\Filament\Resources\CampaignMeetingResource\Pages;

use App\Filament\Resources\CampaignMeetingResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCampaignMeeting extends CreateRecord
{
    protected static string $resource = CampaignMeetingResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] ??= Auth::id();

        return $data;
    }
}