<?php

namespace App\Filament\Resources\ElectionAgentAssignmentResource\Pages;

use App\Filament\Resources\ElectionAgentAssignmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditElectionAgentAssignment extends EditRecord
{
    protected static string $resource = ElectionAgentAssignmentResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! empty($data['statutory_form_upload_path']) && empty($this->record->submitted_at)) {
            $data['submitted_at'] = now();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
