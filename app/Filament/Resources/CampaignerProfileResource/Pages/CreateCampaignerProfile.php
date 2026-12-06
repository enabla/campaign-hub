<?php

namespace App\Filament\Resources\CampaignerProfileResource\Pages;

use App\Filament\Resources\CampaignerProfileResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class CreateCampaignerProfile extends CreateRecord
{
    protected static string $resource = CampaignerProfileResource::class;

    private array $selectedInterestGroupIds = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawState = $this->form->getRawState();

        $rawGroups = $rawState['interestGroups'] ?? [];
        if (is_array($rawGroups)) {
            $this->selectedInterestGroupIds = array_values(array_unique(array_map('intval', array_filter($rawGroups, fn ($v) => filled($v)))));
        }

        if (! empty($rawState['create_new_user'])) {
            $userAttributes = [
                'name' => $rawState['new_user_name'],
                'email' => $rawState['new_user_email'],
                'password' => Hash::make((string) $rawState['new_user_password']),
            ];

            if (Schema::hasColumn('users', 'phone') && filled($rawState['new_user_phone'] ?? null)) {
                $userAttributes['phone'] = $rawState['new_user_phone'];
            }
            if (Schema::hasColumn('users', 'team_role')) {
                $userAttributes['team_role'] = 'campaigner';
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
            if (Schema::hasColumn('users', 'can_view_issue_contacts')) {
                $userAttributes['can_view_issue_contacts'] = (bool) ($data['can_view_submitter_contacts'] ?? false);
            }

            $user = User::query()->create($userAttributes);
            $data['user_id'] = $user->getKey();
        } elseif (! empty($data['user_id'])) {
            $user = User::query()->find($data['user_id']);
            if ($user) {
                $sync = [];
                if (Schema::hasColumn('users', 'team_role') && blank($user->team_role)) {
                    $sync['team_role'] = 'campaigner';
                }
                if (Schema::hasColumn('users', 'county_id') && filled($data['county_id'] ?? null)) {
                    $sync['county_id'] = $data['county_id'];
                }
                if (Schema::hasColumn('users', 'constituency_id') && filled($data['constituency_id'] ?? null)) {
                    $sync['constituency_id'] = $data['constituency_id'];
                }
                if (Schema::hasColumn('users', 'ward_id') && filled($data['ward_id'] ?? null)) {
                    $sync['ward_id'] = $data['ward_id'];
                }
                if (Schema::hasColumn('users', 'village_id') && filled($data['village_id'] ?? null)) {
                    $sync['village_id'] = $data['village_id'];
                }
                if (Schema::hasColumn('users', 'polling_station_name') && filled($data['polling_station_name'] ?? null)) {
                    $sync['polling_station_name'] = $data['polling_station_name'];
                }
                if (Schema::hasColumn('users', 'can_view_issue_contacts')) {
                    $sync['can_view_issue_contacts'] = (bool) ($data['can_view_submitter_contacts'] ?? false);
                }
                if ($sync !== []) {
                    $user->update($sync);
                }
            }
        }

        $data['registered_by'] = Filament::auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->record && Schema::hasTable('campaigner_interest_group')) {
            $this->record->interestGroups()->sync($this->selectedInterestGroupIds);
        }
    }
}
