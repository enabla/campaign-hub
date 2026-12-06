<?php

namespace App\Filament\Resources\SectorResource\Pages;

use App\Filament\Resources\SectorResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSector extends EditRecord
{
    protected static string $resource = SectorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, $record): void {
                    $deps = \App\Support\DeletionGuard::dependents('sector_id', (int) $record->getKey(), \App\Support\DeletionGuard::SECTOR_TABLES);
                    if ($deps !== []) {
                        \Filament\Notifications\Notification::make()
                            ->danger()
                            ->title('This sector still has records')
                            ->body('Remove or move these first: '.collect($deps)->map(fn ($n, $t) => "{$t} ({$n})")->implode(', '))
                            ->send();
                        $action->cancel();
                    }
                }),
        ];
    }
}
