<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (Schema::hasColumn('users', 'role') && empty($data['role']) && ! empty($data['team_role'])) {
            $mapped = User::systemRoleFor($data['team_role']);
            if ($mapped !== null) {
                $data['role'] = $mapped;
            }
        }

        return $data;
    }
}
