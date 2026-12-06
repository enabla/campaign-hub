@php
    $setting = \App\Models\CampaignSetting::current();
    $seatTitle = $setting->trans('seat_title') ?: $setting->seat_label;
    $areaOfRepresentation = $setting->area_of_representation;
@endphp

<div class="candidate-seat-badge">
    <span class="seat-title">{{ $seatTitle }}</span>
    <span class="area-of-representation">{{ $areaOfRepresentation }}</span>
    @if (filled($setting->candidate_name))
        <span class="candidate-name">{{ $setting->candidate_name }}</span>
    @endif
</div>
