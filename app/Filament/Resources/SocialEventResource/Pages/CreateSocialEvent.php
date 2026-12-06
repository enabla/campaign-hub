<?php

namespace App\Filament\Resources\SocialEventResource\Pages;

use App\Filament\Resources\SocialEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSocialEvent extends CreateRecord
{
    protected static string $resource = SocialEventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return \App\Support\LocksCampaignerArea::apply($data, \Illuminate\Support\Facades\Auth::user());
    }

    protected function afterCreate(): void
    {
        $this->dispatch('social-event-updated');
    }
}
