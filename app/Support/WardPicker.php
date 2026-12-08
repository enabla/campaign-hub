<?php

namespace App\Support;

use App\Models\CampaignSetting;
use App\Models\Constituency;
use App\Models\User;
use App\Models\Ward;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

/**
 * Constituency-first ward picking.
 *
 * For county-level (and wider) seats the ward list would hold hundreds of wards,
 * so the user first picks a constituency, which then filters the ward list.
 * For MP and MCA seats the campaign already sits inside one constituency,
 * so the constituency step is hidden and wards are limited to it.
 */
class WardPicker
{
    public const FIELD = 'filter_constituency_id';

    protected static function setting(): ?CampaignSetting
    {
        return Schema::hasTable('campaign_settings') ? CampaignSetting::current() : null;
    }

    public static function needsConstituency(): bool
    {
        $seat = strtolower((string) static::setting()?->elective_seat);

        return ! in_array($seat, ['mp', 'mca'], true);
    }

    /** @return array<int, string> */
    public static function constituencyOptions(): array
    {
        $countyId = static::setting()?->county_id;

        return Constituency::query()
            ->when(filled($countyId), fn ($q) => $q->where('county_id', (int) $countyId))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function wardOptions(mixed $constituencyId, mixed $selectedWardId = null, ?User $user = null): array
    {
        $user ??= Auth::user() instanceof User ? Auth::user() : null;

        $query = Ward::query();

        if (filled($constituencyId)) {
            $query->where('constituency_id', (int) $constituencyId);
        } elseif (! static::needsConstituency()) {
            $own = static::setting()?->constituency_id;
            if (filled($own)) {
                $query->where('constituency_id', (int) $own);
            }
        } else {
            // County-level seat and no constituency chosen yet: show nothing,
            // except the ward already selected (so saved records still display).
            $query->whereRaw('1 = 0');
        }

        if ($user && ! $user->isExecutive()) {
            $allowed = $user->accessibleWardIds() ?? [];
            $query->whereIn('id', $allowed !== [] ? $allowed : [0]);
        }

        $options = $query->orderBy('name')->pluck('name', 'id')->all();

        if (filled($selectedWardId) && ! array_key_exists((int) $selectedWardId, $options)) {
            $name = Ward::query()->whereKey((int) $selectedWardId)->value('name');
            if ($name !== null) {
                $options[(int) $selectedWardId] = $name;
            }
        }

        return $options;
    }

    public static function constituencyFor(mixed $wardId): ?int
    {
        return filled($wardId) ? Ward::query()->whereKey((int) $wardId)->value('constituency_id') : null;
    }

    /**
     * The "Constituency" select that sits just before the ward select.
     * It is never saved; it only filters the ward list.
     */
    public static function constituencyField(mixed $defaultWardId = null, bool|Closure $disabled = false): Select
    {
        return Select::make(static::FIELD)
            ->label('Constituency')
            ->options(fn (): array => static::constituencyOptions())
            ->default(fn () => static::constituencyFor($defaultWardId))
            ->afterStateHydrated(function (Select $component, Get $get): void {
                if (blank($component->getState()) && filled($get('ward_id'))) {
                    $component->state(static::constituencyFor($get('ward_id')));
                }
            })
            ->searchable()
            ->live()
            ->dehydrated(false)
            ->disabled($disabled)
            ->visible(fn (): bool => static::needsConstituency())
            ->afterStateUpdated(function (Set $set): void {
                $set('ward_id', null);
                $set('village_id', null);
            });
    }

    /** Options closure for the ward select that follows the constituency select. */
    public static function wardOptionsFor(Get $get): array
    {
        return static::wardOptions($get(static::FIELD), $get('ward_id'));
    }
}
