<?php

namespace App\Support;

use App\Models\Constituency;
use App\Models\County;
use App\Models\Village;
use App\Models\Ward;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

/**
 * One set of county / constituency / ward / village columns and filters,
 * so every list that belongs to an area can be searched, sorted and narrowed the same way.
 * The table's model must have ward() and village() relations (ward_id / village_id columns).
 */
class AreaTable
{
    /** @return list<TextColumn> */
    public static function columns(bool $withVillage = true): array
    {
        $columns = [
            TextColumn::make('ward.constituency.county.name')
                ->label('County')
                ->placeholder('—')
                ->searchable()
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('ward.constituency.name')
                ->label('Constituency')
                ->placeholder('—')
                ->searchable()
                ->toggleable(),
            TextColumn::make('ward.name')
                ->label('Ward')
                ->placeholder('—')
                ->searchable()
                ->sortable(),
        ];

        if ($withVillage) {
            $columns[] = TextColumn::make('village.name')
                ->label('Village')
                ->placeholder('—')
                ->searchable()
                ->sortable();
        }

        return $columns;
    }

    /** @return list<Filter> */
    public static function filters(bool $withVillage = true): array
    {
        $filters = [
            Filter::make('area_county')
                ->label('County')
                ->schema([
                    Select::make('county_id')
                        ->label('County')
                        ->options(fn (): array => County::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable(),
                ])
                ->query(fn (Builder $q, array $data): Builder => $q->when(
                    filled($data['county_id'] ?? null),
                    fn (Builder $q) => $q->whereHas('ward.constituency', fn (Builder $c) => $c->where('county_id', (int) $data['county_id']))
                ))
                ->indicateUsing(fn (array $data): ?string => filled($data['county_id'] ?? null)
                    ? 'County: '.County::query()->whereKey((int) $data['county_id'])->value('name')
                    : null),

            Filter::make('area_constituency')
                ->label('Constituency')
                ->schema([
                    Select::make('constituency_id')
                        ->label('Constituency')
                        ->options(fn (): array => Constituency::query()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable(),
                ])
                ->query(fn (Builder $q, array $data): Builder => $q->when(
                    filled($data['constituency_id'] ?? null),
                    fn (Builder $q) => $q->whereHas('ward', fn (Builder $w) => $w->where('constituency_id', (int) $data['constituency_id']))
                ))
                ->indicateUsing(fn (array $data): ?string => filled($data['constituency_id'] ?? null)
                    ? 'Constituency: '.Constituency::query()->whereKey((int) $data['constituency_id'])->value('name')
                    : null),

            Filter::make('area_ward')
                ->label('Ward')
                ->schema([
                    Select::make('ward_id')
                        ->label('Ward')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => Ward::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(50)->pluck('name', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Ward::query()->whereKey((int) $value)->value('name')),
                ])
                ->query(fn (Builder $q, array $data): Builder => $q->when(
                    filled($data['ward_id'] ?? null),
                    fn (Builder $q) => $q->where('ward_id', (int) $data['ward_id'])
                ))
                ->indicateUsing(fn (array $data): ?string => filled($data['ward_id'] ?? null)
                    ? 'Ward: '.Ward::query()->whereKey((int) $data['ward_id'])->value('name')
                    : null),
        ];

        if ($withVillage) {
            $filters[] = Filter::make('area_village')
                ->label('Village')
                ->schema([
                    Select::make('village_id')
                        ->label('Village')
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search): array => Village::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(50)->pluck('name', 'id')->all())
                        ->getOptionLabelUsing(fn ($value): ?string => Village::query()->whereKey((int) $value)->value('name')),
                ])
                ->query(fn (Builder $q, array $data): Builder => $q->when(
                    filled($data['village_id'] ?? null),
                    fn (Builder $q) => $q->where('village_id', (int) $data['village_id'])
                ))
                ->indicateUsing(fn (array $data): ?string => filled($data['village_id'] ?? null)
                    ? 'Village: '.Village::query()->whereKey((int) $data['village_id'])->value('name')
                    : null);
        }

        return $filters;
    }
}
