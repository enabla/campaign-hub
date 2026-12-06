<?php

namespace App\Livewire\ElectoralAreas;

use App\Filament\Resources\WardResource;
use App\Models\PollingStation;
use App\Models\Village;
use App\Models\Ward;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema as DbSchema;

class VillagesTable extends BaseAreaTable
{
    public function table(Table $table): Table
    {
        $hasChief = DbSchema::hasColumn('villages', 'chief_campaigner_id');

        return $table
            ->query(function (): Builder {
                return Village::query()
                    ->with('ward.constituency')
                    ->whereHas('ward', fn (Builder $w) => WardResource::applySeatTerritoryScope($w));
            })
            ->columns(array_values(array_filter([
                TextColumn::make('name')
                    ->label('Village')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('polling_station')
                    ->label('Polling Station')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ward.name')
                    ->label('Ward')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ward.constituency.name')
                    ->label('Constituency')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('chief_village_campaigner_name')
                    ->label('Chief Village Campaigner')
                    ->state(fn (Village $record): string => $this->campaignerName($record->getAttribute('chief_campaigner_id'))),
                TextColumn::make('chief_village_campaigner_phone')
                    ->label('Phone Number')
                    ->state(fn (Village $record): string => $this->campaignerPhone($record->getAttribute('chief_campaigner_id'))),
            ])))
            ->filters([
                SelectFilter::make('constituency_id')
                    ->label('Constituency')
                    ->options(fn () => $this->allowedConstituencyOptions()->all())
                    ->query(function (Builder $query, array $data): Builder {
                        $constituencyId = $data['value'] ?? null;
                        if (! $constituencyId) {
                            return $query;
                        }

                        return $query->whereHas('ward', fn (Builder $w) => $w->where('constituency_id', (int) $constituencyId));
                    }),
                SelectFilter::make('ward_id')
                    ->label('Ward')
                    ->options(function (): array {
                        return WardResource::applySeatTerritoryScope(Ward::query())
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();
                    })
                    ->searchable(),
                SelectFilter::make('polling_station')
                    ->label('Polling Station')
                    ->options(function (): array {
                        return PollingStation::query()
                            ->whereHas('ward', fn (Builder $w) => WardResource::applySeatTerritoryScope($w))
                            ->orderBy('name')
                            ->pluck('name', 'name')
                            ->all();
                    })
                    ->searchable(),
            ])
            ->defaultSort('sort_order')
            ->recordActions([
                EditAction::make()
                    ->schema(function (Village $record) use ($hasChief): array {
                        return array_values(array_filter([
                            TextInput::make('name')
                                ->label('Village Name')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('polling_station')
                                ->label('Polling Station')
                                ->maxLength(255),
                            TextInput::make('sort_order')
                                ->label('Sort Order')
                                ->numeric()
                                ->default(0),
                            $hasChief
                                ? Select::make('chief_campaigner_id')
                                    ->label('Chief Village Campaigner')
                                    ->options(fn () => WardResource::campaignerOptionsForArea(
                                        wardId: $record->ward_id ? (int) $record->ward_id : null,
                                        villageId: $record->id,
                                    ))
                                    ->searchable()
                                    ->placeholder('Select campaigner in this village')
                                : null,
                        ]));
                    }),
            ]);
    }
}