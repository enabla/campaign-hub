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

            foreach ($competitors as $idx => $comp) {
                $match = collect($stored)->first(fn (array $row): bool => static::sameCompetitor($row, $comp));
                $map["c_{$idx}"] = (int) ($match['votes'] ?? 0);
            }

            $data['competitor_votes_map'] = $map;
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
