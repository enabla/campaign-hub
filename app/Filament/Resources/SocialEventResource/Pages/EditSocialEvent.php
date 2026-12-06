<?php

namespace App\Filament\Resources\SocialEventResource\Pages;

use App\Filament\Resources\SocialEventResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSocialEvent extends EditRecord
{
    protected static string $resource = SocialEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $this->dispatch('social-event-updated');
    }
}
