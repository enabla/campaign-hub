<?php

namespace App\Filament\Resources\WardResource\Pages;

use App\Filament\Resources\WardResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWard extends EditRecord
{
    protected static string $resource = WardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function (DeleteAction $action, $record): void {
                    $deps = \App\Support\DeletionGuard::dependents('ward_id', (int) $record->getKey(), \App\Support\DeletionGuard::WARD_TABLES);
                    if ($deps !== []) {
                        \Filament\Notifications\Notification::make()
                            ->danger()
                            ->title('This ward still has records')
                            ->body('Remove or move these first: '.collect($deps)->map(fn ($n, $t) => "{$t} ({$n})")->implode(', '))
                            ->send();
                        $action->cancel();
                    }
                }),
        ];
    }
}
