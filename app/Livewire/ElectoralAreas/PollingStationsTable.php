<?php

namespace App\Livewire\ElectoralAreas;

use App\Filament\Resources\WardResource;
use App\Models\PollingStation;
use App\Models\Ward;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema as DbSchema;

class PollingStationsTable extends BaseAreaTable
{
    public function table(Table $table): Table
    {
        $hasChief = DbSchema::hasColumn('polling_stations', 'chief_campaigner_id');

        return $table
            ->query(function (): Builder {
                return PollingStation::query()
                    ->with('ward.constituency')
                    ->whereHas('ward', fn (Builder $w) => WardResource::applySeatTerritoryScope($w));
            })
            ->columns(array_values(array_filter([
                TextColumn::make('name')
                    ->label('Polling Station')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('iebc_code')
                    ->label('Code')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('stream_number')
                    ->label('Stream')
                    ->placeholder('—')
                    ->toggleable()
                    ->sortable(),
                TextColumn::make('reg_centre_name')
                    ->label('Registration Centre')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),
                TextColumn::make('ward.name')
                    ->label('Ward')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('ward.constituency.name')
                    ->label('Constituency')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('registered_voters')
                    ->label('Registered Voters')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('chief_campaigner_name')
                    ->label('Chief Ward Campaigner')
                    ->state(function (PollingStation $record): string {
                        $hasStationChief = DbSchema::hasColumn('polling_stations', 'chief_campaigner_id');
                        $chiefId = $hasStationChief
                            ? $record->getAttribute('chief_campaigner_id')
                            : $record->ward?->getAttribute('chief_campaigner_id');

                        return $this->campaignerName($chiefId ? (int) $chiefId : null);
                    }),
                TextColumn::make('chief_campaigner_phone')
                    ->label('Phone Number')
                    ->state(function (PollingStation $record): string {
                        $hasStationChief = DbSchema::hasColumn('polling_stations', 'chief_campaigner_id');
                        $chiefId = $hasStationChief
                            ? $record->getAttribute('chief_campaigner_id')
                            : $record->ward?->getAttribute('chief_campaigner_id');

                        return $this->campaignerPhone($chiefId ? (int) $chiefId : null);
                    }),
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
            ])
            ->defaultSort('registered_voters', 'desc')
            ->recordActions([
                EditAction::make()
                    ->schema(function (PollingStation $record) use ($hasChief): array {
                        return array_values(array_filter([
                            TextInput::make('name')
                                ->label('Polling Station Name')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('iebc_code')
                                ->label('IEBC Code')
                                ->maxLength(100),
                            TextInput::make('registered_voters')
                                ->label('Registered Voters')
                                ->numeric()
                                ->minValue(0),
                            $hasChief
                                ? Select::make('chief_campaigner_id')
                                    ->label('Chief Campaigner')
                                    ->options(fn (Get $get) => WardResource::campaignerOptionsForArea(
                                        wardId: $record->ward_id ? (int) $record->ward_id : null,
                                        pollingStationName: $get('name') ?: $record->name,
                                    ))
                                    ->searchable()
                                    ->placeholder('Select campaigner under this area')
                                : null,
                        ]));
                    }),
            ]);
    }
}