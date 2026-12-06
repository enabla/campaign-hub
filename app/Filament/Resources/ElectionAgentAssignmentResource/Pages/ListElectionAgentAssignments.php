<?php

namespace App\Filament\Resources\ElectionAgentAssignmentResource\Pages;

use App\Filament\Resources\ElectionAgentAssignmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListElectionAgentAssignments extends ListRecords
{
    protected static string $resource = ElectionAgentAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Assign / Register Agent'),
        ];
    }
}
