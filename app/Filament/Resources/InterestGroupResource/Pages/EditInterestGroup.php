<?php

namespace App\Filament\Resources\InterestGroupResource\Pages;

use App\Filament\Resources\InterestGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInterestGroup extends EditRecord
{
    protected static string $resource = InterestGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
