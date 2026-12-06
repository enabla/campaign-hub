<?php

namespace App\Livewire\ElectoralAreas;

use App\Filament\Resources\WardResource;
use App\Models\Constituency;
use App\Models\Ward;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema as DbSchema;

class WardsTable extends BaseAreaTable
{
    public function table(Table $table): Table
    {
        $hasVoters = DbSchema::hasColumn('wards', 'registered_voters');
        $hasChief = DbSchema::hasColumn('wards', 'chief_campaigner_id');

        return $table
            ->query(function (): Builder {
                $query = Ward::query();
                if (DbSchema::hasColumn('wards', 'constituency_id')) {
                    $query->with('constituency');
                }

                return WardResource::applySeatTerritoryScope($query);
            })
            ->columns(array_values(array_filter([
                TextColumn::make('name')
                    ->label('Ward')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('constituency.name')
                    ->label('Constituency')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                $hasVoters
                    ? TextColumn::make('registered_voters')
                        ->label('Registered Voters')
                        ->numeric()
                        ->sortable()
                    : null,
                TextColumn::make('constituency_chief_name')
                    ->label('Constituency Campaigner')
                    ->state(function (Ward $record): string {
                        $chiefId = $record->constituency?->getAttribute('chief_campaigner_id');

                        return $this->campaignerName($chiefId ? (int) $chiefId : null);
                    }),
                TextColumn::make('constituency_chief_phone')
                    ->label('Constituency Campaigner Phone')
                    ->state(function (Ward $record): string {
                        $chiefId = $record->constituency?->getAttribute('chief_campaigner_id');

                        return $this->campaignerPhone($chiefId ? (int) $chiefId : null);
                    }),
                TextColumn::make('ward_chief_name')
                    ->label('Chief Ward Campaigner')
                    ->state(fn (Ward $record): string => $this->campaignerName($record->getAttribute('chief_campaigner_id'))),
                TextColumn::make('ward_chief_phone')
                    ->label('Ward Campaigner Phone')
                    ->state(fn (Ward $record): string => $this->campaignerPhone($record->getAttribute('chief_campaigner_id'))),
            ])))
            ->filters([
                SelectFilter::make('constituency_id')
                    ->label('Constituency')
                    ->options(fn () => $this->allowedConstituencyOptions()->all())
                    ->searchable(),
            ])
            ->defaultSort($hasVoters ? 'registered_voters' : 'sort_order', $hasVoters ? 'desc' : 'asc')
            ->recordActions([
                EditAction::make()
                    ->schema(function (Ward $record) use ($hasVoters, $hasChief): array {
                        return array_values(array_filter([
                            TextInput::make('name')
                                ->label('Ward Name')
                                ->required()
                                ->maxLength(255),
                            $hasVoters
                                ? TextInput::make('registered_voters')
                                    ->label('Total Registered Voters')
                                    ->numeric()
                                    ->minValue(0)
                                : null,
                            TextInput::make('sort_order')
                                ->label('Sort Order')
                                ->numeric()
                                ->default(0),
                            $hasChief
                                ? Select::make('chief_campaigner_id')
                                    ->label('Chief Ward Campaigner')
                                    ->options(fn () => WardResource::campaignerOptionsForArea(wardId: $record->id))
                                    ->searchable()
                                    ->placeholder('Select campaigner in this ward')
                                : null,
                        ]));
                    }),
            ]);
    }
}