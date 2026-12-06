<?php

namespace App\Filament\Resources\CampaignerProfileResource\Pages;

use App\Filament\Resources\CampaignerProfileResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Schema;

class EditCampaignerProfile extends EditRecord
{
    protected static string $resource = CampaignerProfileResource::class;

    private ?array $pendingGroupIds = null;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record && Schema::hasTable('campaigner_interest_group')) {
            $data['interestGroups'] = $this->record->interestGroups()->pluck('interest_groups.id')->all();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rawState = $this->form->getRawState();
        if (array_key_exists('interestGroups', $rawState) && is_array($rawState['interestGroups'])) {
            $this->pendingGroupIds = array_values(array_unique(array_map('intval', array_filter($rawState['interestGroups'], fn ($v) => filled($v)))));
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->record;

        if ($record && $this->pendingGroupIds !== null && Schema::hasTable('campaigner_interest_group')) {
            $record->interestGroups()->sync($this->pendingGroupIds);
        }

        $user = $record?->user;
        if (! $user) {
            return;
        }

        $sync = [];
        if (Schema::hasColumn('users', 'county_id')) {
            $sync['county_id'] = $record->county_id;
        }
        if (Schema::hasColumn('users', 'constituency_id')) {
            $sync['constituency_id'] = $record->constituency_id;
        }
        if (Schema::hasColumn('users', 'ward_id')) {
            $sync['ward_id'] = $record->ward_id;
        }
        if (Schema::hasColumn('users', 'village_id')) {
            $sync['village_id'] = $record->village_id;
        }
        if (Schema::hasColumn('users', 'polling_station_name')) {
            $sync['polling_station_name'] = $record->polling_station_name;
        }
        if (Schema::hasColumn('users', 'can_view_issue_contacts')) {
            $sync['can_view_issue_contacts'] = (bool) $record->can_view_submitter_contacts;
        }

        if ($sync !== []) {
            $user->update($sync);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
