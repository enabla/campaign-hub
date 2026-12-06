<?php

namespace App\Support;

use App\Filament\Resources\WardResource;
use App\Models\CampaignSetting;
use App\Models\Ward;
use Illuminate\Database\Eloquent\Builder;

/**
 * Wards the public may pick from: the campaign's own area. If the campaign area has not
 * been configured yet, every ward is allowed so the form still works.
 */
class PublicWardScope
{
    public static function query(): Builder
    {
        $setting = CampaignSetting::current();
        $configured = match ($setting->elective_seat) {
            'mca' => filled($setting->ward_id),
            'mp' => filled($setting->constituency_id),
            default => filled($setting->county_id),
        };

        $query = Ward::query();

        return $configured ? WardResource::applySeatTerritoryScope($query) : $query;
    }
}
