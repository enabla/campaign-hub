<?php

namespace App\Filament\Resources\VoteTallyResource\Pages;

use App\Filament\Resources\VoteTallyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVoteTallies extends ListRecords
{
    protected static string $resource = VoteTallyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Enter Vote Tally'),
        ];
    }
}