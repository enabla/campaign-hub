<?php

namespace App\Filament\Resources\WardResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class VillagesRelationManager extends RelationManager
{
    protected static string $relationship = 'villages';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('polling_station')->maxLength(255),
            TextInput::make('sort_order')->numeric()->default(0),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('polling_station')->placeholder('—'),
                Tables\Columns\TextColumn::make('sort_order'),
            ])
            ->headerActions([
                CreateAction::make()->label('Add Village'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, $record): void {
                        $deps = \App\Support\DeletionGuard::dependents('village_id', (int) $record->getKey(), \App\Support\DeletionGuard::VILLAGE_TABLES);
                        if ($deps !== []) {
                            \Filament\Notifications\Notification::make()
                                ->danger()
                                ->title('This village still has records')
                                ->body('Remove or move these first: '.collect($deps)->map(fn ($n, $t) => "{$t} ({$n})")->implode(', '))
                                ->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }
}