<?php

namespace App\Support;

use App\Filament\Resources\VoteTallyResource;
use App\Models\User;
use App\Models\VoteTally;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Schema;

/**
 * Server-side rules shared by the create and edit vote tally pages.
 * Browser-side locks and totals can be tampered with, so everything is rebuilt here.
 */
trait PreparesTallyData
{
    protected function applyServerRules(array $data, ?VoteTally $existing = null): array
    {
        $user = Filament::auth()->user();
        $userModel = $user instanceof User ? $user : null;
        $table = (new VoteTally)->getTable();

        // Locked location fields come from the agent's assignment, never from the browser.
        if (CampaignRoleScope::isElectionAgent($userModel)) {
            $defaults = CampaignRoleScope::agentDefaults($userModel);
            foreach (['county_id', 'constituency_id', 'ward_id', 'village_id', 'polling_station_name', 'polling_station_code', 'tally_level'] as $field) {
                if (Schema::hasColumn($table, $field) && filled($defaults[$field] ?? null)) {
                    $data[$field] = $defaults[$field];
                }
            }
        }

        // The IEBC station code recorded by HQ always wins over what the browser sent.
        // Only HQ can change it here; when HQ has not set one, the agent's entry is kept.
        $isHqUser = $userModel && ! CampaignRoleScope::isElectionAgent($userModel)
            && (CampaignRoleScope::isHqOrAdmin($userModel) || \App\Support\VoteAccess::canManage($userModel));
        if (! $isHqUser && Schema::hasColumn($table, 'polling_station_code')) {
            $official = StationCodes::official(
                $data['ward_id'] ?? $existing?->ward_id,
                $data['polling_station_name'] ?? $existing?->polling_station_name
            );
            if ($official !== null) {
                $data['polling_station_code'] = $official;
            }
        }

        // Our aspirant's name and party come from the campaign settings (or the saved tally), never from a non-HQ browser.
        if (! $isHqUser) {
            $setting = Schema::hasTable('campaign_settings') ? \App\Models\CampaignSetting::current() : null;
            if (Schema::hasColumn($table, 'candidate_name')) {
                $data['candidate_name'] = $existing?->candidate_name ?: ($setting?->candidate_name ?: ($data['candidate_name'] ?? null));
            }
            if (Schema::hasColumn($table, 'party_or_label')) {
                $data['party_or_label'] = $existing?->party_or_label ?: ($setting?->party_name ?: ($data['party_or_label'] ?? null));
            }
        }

        // Verification and authorship are only changed by their own controlled actions.
        unset($data['is_verified'], $data['verified_by'], $data['verified_at']);
        if ($existing) {
            unset($data['recorded_by']);
        }

        // Competitor votes.
        $competitors = VoteTallyResource::activeCompetitors();
        if ($competitors !== [] && isset($data['competitor_votes_map']) && is_array($data['competitor_votes_map'])) {
            $rows = [];
            foreach ($competitors as $idx => $comp) {
                $rows[] = [
                    'aspirant_name' => $comp['aspirant_name'],
                    'party' => $comp['party'],
                    'votes' => max(0, (int) ($data['competitor_votes_map']["c_{$idx}"] ?? 0)),
                ];
            }

            // Rivals the agent saw on the form but who are not in HQ's list (shown and editable on the form).
            foreach (VoteTally::normalizeOtherAspirantsInput($data['unlisted_aspirants'] ?? []) as $extra) {
                if (! collect($rows)->contains(fn (array $r): bool => static::sameName($r, $extra))) {
                    $rows[] = $extra;
                }
            }

            $data['other_aspirants'] = $rows;
        } elseif (isset($data['other_aspirants'])) {
            $data['other_aspirants'] = VoteTally::normalizeOtherAspirantsInput($data['other_aspirants']);
        }
        unset($data['competitor_votes_map'], $data['unlisted_aspirants']);

        // Totals are always calculated here.
        $ourVotes = max(0, (int) ($data['votes_count'] ?? $existing?->votes_count ?? 0));
        $spoilt = max(0, (int) ($data['spoilt_votes'] ?? $existing?->spoilt_votes ?? 0));
        $othersTotal = VoteTally::sumOtherAspirantsVotes($data['other_aspirants'] ?? $existing?->other_aspirants ?? []);
        $totalValid = $ourVotes + $othersTotal;

        if (Schema::hasColumn($table, 'total_valid_votes')) {
            $data['total_valid_votes'] = $totalValid;
        }
        if (Schema::hasColumn($table, 'total_votes_cast')) {
            $data['total_votes_cast'] = $totalValid + $spoilt;
        }

        return $data;
    }

    protected static function sameName(array $a, array $b): bool
    {
        return mb_strtolower(trim((string) ($a['aspirant_name'] ?? ''))) === mb_strtolower(trim((string) ($b['aspirant_name'] ?? '')));
    }

    protected static function sameCompetitor(array $a, array $b): bool
    {
        return mb_strtolower(trim((string) ($a['aspirant_name'] ?? ''))) === mb_strtolower(trim((string) ($b['aspirant_name'] ?? '')))
            && mb_strtolower(trim((string) ($a['party'] ?? ''))) === mb_strtolower(trim((string) ($b['party'] ?? '')));
    }

    /**
     * Stops a second entry for the same station, level and candidate.
     */
    protected function guardAgainstDuplicateTally(array $data, ?int $ignoreId = null): void
    {
        $table = (new VoteTally)->getTable();
        $query = VoteTally::query();

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if (Schema::hasColumn($table, 'tally_level')) {
            $level = $data['tally_level'] ?? null;
            if (blank($level) || $level === 'polling_station') {
                $query->where(fn ($q) => $q->whereNull('tally_level')->orWhere('tally_level', 'polling_station'));
            } else {
                $query->where('tally_level', $level);
            }
        }

        if (filled($data['polling_station_code'] ?? null) && Schema::hasColumn($table, 'polling_station_code')) {
            $query->where('polling_station_code', $data['polling_station_code']);
        } elseif (filled($data['polling_station_name'] ?? null)) {
            $query->where('polling_station_name', $data['polling_station_name']);
            if (filled($data['ward_id'] ?? null) && Schema::hasColumn($table, 'ward_id')) {
                $query->where('ward_id', $data['ward_id']);
            }
        } else {
            return;
        }

        if (filled($data['candidate_name'] ?? null)) {
            $query->where('candidate_name', $data['candidate_name']);
        }

        if ($query->exists()) {
            Notification::make()
                ->title('This polling station already has a tally for this candidate')
                ->body('Open the existing entry and edit it instead of entering it again.')
                ->danger()
                ->send();

            throw new Halt;
        }
    }
}
