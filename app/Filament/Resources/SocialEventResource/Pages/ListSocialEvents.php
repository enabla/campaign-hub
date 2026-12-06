<?php

namespace App\Filament\Resources\SocialEventResource\Pages;

use App\Filament\Resources\SocialEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSocialEvents extends ListRecords
{
    protected static string $resource = SocialEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
