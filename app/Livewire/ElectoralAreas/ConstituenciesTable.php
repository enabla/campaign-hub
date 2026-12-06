<?php

namespace App\Livewire\ElectoralAreas;

use App\Filament\Resources\WardResource;
use App\Models\Constituency;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema as DbSchema;

class ConstituenciesTable extends BaseAreaTable
{
    public function table(Table $table): Table
    {
        $setting = $this->setting();
        $hasVoters = DbSchema::hasColumn('constituencies', 'registered_voters');
        $hasChief = DbSchema::hasColumn('constituencies', 'chief_campaigner_id');

        return $table
            ->query(function (): Builder {
                $setting = $this->setting();

                return Constituency::query()
                    ->when(
                        $setting?->county_id && DbSchema::hasColumn('constituencies', 'county_id'),
                        fn (Builder $q) => $q->where('county_id', (int) $setting->county_id),
                        fn (Builder $q) => $q->whereKey(-1)
                    );
            })
            ->columns(array_values(array_filter([
                TextColumn::make('name')
                    ->label('Constituency')
                    ->searchable()
                    ->sortable(),
                $hasVoters
                    ? TextColumn::make('registered_voters')
                        ->label('Registered Voters')
                        ->numeric()
                        ->sortable()
                    : null,
                TextColumn::make('chief_campaigner_name')
                    ->label('Chief Constituency Campaigner')
                    ->state(fn (Constituency $record): string => $this->campaignerName($record->getAttribute('chief_campaigner_id'))),
                TextColumn::make('chief_campaigner_phone')
                    ->label('Phone Number')
                    ->state(fn (Constituency $record): string => $this->campaignerPhone($record->getAttribute('chief_campaigner_id'))),
            ])))
            ->defaultSort($hasVoters ? 'registered_voters' : 'name', $hasVoters ? 'desc' : 'asc')
            ->recordActions([
                EditAction::make()
                    ->schema(function (Constituency $record) use ($hasVoters, $hasChief): array {
                        return array_values(array_filter([
                            TextInput::make('name')
                                ->label('Constituency Name')
                                ->required()
                                ->maxLength(255),
                            $hasVoters
                                ? TextInput::make('registered_voters')
                                    ->label('Total Registered Voters')
                                    ->numeric()
                                    ->minValue(0)
                                : null,
                            $hasChief
                                ? Select::make('chief_campaigner_id')
                                    ->label('Chief Constituency Campaigner')
                                    ->options(fn () => WardResource::campaignerOptionsForArea(constituencyId: $record->id))
                                    ->searchable()
                                    ->placeholder('Select campaigner in this constituency')
                                : null,
                        ]));
                    }),
            ]);
    }
}