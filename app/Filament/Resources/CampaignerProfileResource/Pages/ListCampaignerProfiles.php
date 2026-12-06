<?php

namespace App\Filament\Resources\CampaignerProfileResource\Pages;

use App\Filament\Resources\CampaignerProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCampaignerProfiles extends ListRecords
{
    protected static string $resource = CampaignerProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Register Campaigner'),
        ];
    }
}
