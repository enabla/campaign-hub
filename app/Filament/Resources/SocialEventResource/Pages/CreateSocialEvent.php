<?php

namespace App\Filament\Resources\SocialEventResource\Pages;

use App\Filament\Resources\SocialEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSocialEvent extends CreateRecord
{
    protected static string $resource = SocialEventResource::class;

    protected function afterCreate(): void
    {
        $this->dispatch('social-event-updated');
    }
}
