<?php

namespace App\Filament\Resources\VoteTallyResource\Pages;

use App\Filament\Resources\VoteTallyResource;
use App\Models\VoteTally;
use App\Support\PreparesTallyData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVoteTally extends EditRecord
{
    use PreparesTallyData;

    protected static string $resource = VoteTallyResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * Fills the competitor vote boxes from the saved rows.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $competitors = VoteTallyResource::activeCompetitors();

        if ($competitors !== []) {
            $stored = VoteTally::normalizeOtherAspirantsInput($data['other_aspirants'] ?? []);
            $map = [];

            $matched = [];
            foreach ($competitors as $idx => $comp) {
                // Same name and party first, then the same name with a differently written party.
                $matchKey = collect($stored)->search(fn (array $row): bool => static::sameCompetitor($row, $comp));
                if ($matchKey === false) {
                    $matchKey = collect($stored)->search(fn (array $row): bool => static::sameName($row, $comp));
                }
                $map["c_{$idx}"] = $matchKey === false ? 0 : (int) $stored[$matchKey]['votes'];
                if ($matchKey !== false) {
                    $matched[] = $matchKey;
                }
            }

            $data['competitor_votes_map'] = $map;
            // Everything saved that no registered competitor accounts for stays visible and editable.
            $data['unlisted_aspirants'] = collect($stored)->reject(fn ($row, $k) => in_array($k, $matched, true))->values()->all();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var VoteTally $record */
        $record = $this->getRecord();

        $data = $this->applyServerRules($data, $record);

        // Check the entry as it will be after saving.
        $this->guardAgainstDuplicateTally(array_merge($record->only([
            'tally_level', 'polling_station_code', 'polling_station_name', 'ward_id', 'candidate_name',
        ]), $data), (int) $record->getKey());

        return $data;
    }
}
