<?php

namespace App\Filament\Resources\CitizenViewResource\Pages;

use App\Filament\Resources\CitizenViewResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateCitizenView extends CreateRecord
{
    protected static string $resource = CitizenViewResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['captured_by'] ??= Auth::id();
        $data = \App\Support\LocksCampaignerArea::apply($data, Auth::user());

        return $data;
    }
}