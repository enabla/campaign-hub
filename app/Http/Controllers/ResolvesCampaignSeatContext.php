<?php

namespace App\Http\Controllers;

use App\Models\CampaignSetting;

/**
 * Ensures any view rendered by PublicCampaignController always has an up-to-date
 * $settings instance with seat_label and area_of_representation resolved.
 */
trait ResolvesCampaignSeatContext
{
    protected function resolveCampaignSettings(): CampaignSetting
    {
        $setting = class_exists(CampaignSetting::class)
            ? CampaignSetting::current()
            : new CampaignSetting();

        if (! filled($setting->seat_label) && method_exists($setting, 'getSeatLabelAttribute')) {
            $setting->setAttribute('seat_label', $setting->seat_label);
        }

        if (! filled($setting->area_of_representation) && method_exists($setting, 'getAreaOfRepresentationAttribute')) {
            $setting->setAttribute('area_of_representation', $setting->area_of_representation);
        }

        return $setting;
    }
}
