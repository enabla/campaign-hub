<?php

namespace App\Filament\Resources\VoteTallyResource\Pages;

use App\Filament\Resources\VoteTallyResource;
use App\Models\User;
use App\Support\CampaignRoleScope;
use App\Support\PreparesTallyData;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Schema;

class CreateVoteTally extends CreateRecord
{
    use PreparesTallyData;

    protected static string $resource = VoteTallyResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;

        if (CampaignRoleScope::isElectionAgent($userModel)) {
            $defaults = CampaignRoleScope::agentDefaults($userModel);
            foreach ($defaults as $key => $val) {
                if (filled($val) && (! isset($data[$key]) || blank($data[$key]))) {
                    $data[$key] = $val;
                }
            }
        }

        return $data;
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;
        $table = $this->getModel()::make()->getTable();

        $data = $this->applyServerRules($data);
        $this->guardAgainstDuplicateTally($data);

        if (Schema::hasColumn($table, 'recorded_by') && blank($data['recorded_by'] ?? null) && $userModel) {
            $data['recorded_by'] = $userModel->getKey();
        }
        if (Schema::hasColumn($table, 'tallied_at') && blank($data['tallied_at'] ?? null)) {
            $data['tallied_at'] = now();
        }

        return $data;
    }
}
