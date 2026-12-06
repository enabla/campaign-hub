<?php

namespace App\Filament\Resources\ElectionAgentAssignmentResource\Pages;

use App\Filament\Resources\ElectionAgentAssignmentResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class CreateElectionAgentAssignment extends CreateRecord
{
    protected static string $resource = ElectionAgentAssignmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawState = $this->form->getRawState();

        if (! empty($rawState['create_new_agent_user'])) {
            $userAttributes = [
                'name' => $rawState['new_agent_name'],
                'email' => $rawState['new_agent_email'],
                'password' => Hash::make((string) $rawState['new_agent_password']),
            ];

            if (Schema::hasColumn('users', 'phone') && filled($rawState['new_agent_phone'] ?? null)) {
                $userAttributes['phone'] = $rawState['new_agent_phone'];
            }
            if (Schema::hasColumn('users', 'team_role')) {
                $userAttributes['team_role'] = 'agent';
            }
            if (Schema::hasColumn('users', 'county_id')) {
                $userAttributes['county_id'] = $data['county_id'] ?? null;
            }
            if (Schema::hasColumn('users', 'constituency_id')) {
                $userAttributes['constituency_id'] = $data['constituency_id'] ?? null;
            }
            if (Schema::hasColumn('users', 'ward_id')) {
                $userAttributes['ward_id'] = $data['ward_id'] ?? null;
            }
            if (Schema::hasColumn('users', 'village_id')) {
                $userAttributes['village_id'] = $data['village_id'] ?? null;
            }
            if (Schema::hasColumn('users', 'polling_station_name')) {
                $userAttributes['polling_station_name'] = $data['polling_station_name'] ?? null;
            }

            $user = User::query()->create($userAttributes);
            $data['user_id'] = $user->getKey();
        } elseif (! empty($data['user_id'])) {
            $user = User::query()->find($data['user_id']);
            if ($user) {
                $sync = [];
                if (Schema::hasColumn('users', 'ward_id') && filled($data['ward_id'] ?? null)) {
                    $sync['ward_id'] = $data['ward_id'];
                }
                if (Schema::hasColumn('users', 'polling_station_name') && filled($data['polling_station_name'] ?? null)) {
                    $sync['polling_station_name'] = $data['polling_station_name'];
                }
                if ($sync !== []) {
                    $user->update($sync);
                }
            }
        }

        if (! empty($data['statutory_form_upload_path'])) {
            $data['submitted_at'] = now();
        }

        $data['registered_by'] = Filament::auth()->id();

        return $data;
    }
}
