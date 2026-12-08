<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCitizenViewRequest;
use App\Models\CampaignSetting;
use App\Models\CitizenView;
use App\Models\Sector;
use App\Models\Village;
use App\Models\Ward;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CitizenViewSubmissionController extends Controller
{
    
    public function create(): View
    {
        $settings = CampaignSetting::current();
        $wards = \App\Support\PublicWardScope::query()->orderBy('sort_order')->orderBy('name')->get();
        $villagesByWard = Village::query()
    ->whereIn('ward_id', $wards->pluck('id'))
    ->orderBy('sort_order')
    ->orderBy('name')
    ->get(['id', 'ward_id', 'name'])
    ->groupBy('ward_id')
    ->mapWithKeys(fn ($items, $wardId) => [(string) $wardId => $items->values()]);
        $sectors = Sector::orderBy('sort_order')->get();

        // Constituency is only a narrowing step for the ward list; it is not submitted or stored.
        $constituencyNames = \App\Models\Constituency::query()
            ->whereIn('id', $wards->pluck('constituency_id')->filter()->unique())
            ->orderBy('name')
            ->pluck('name', 'id');
        $constituencies = $constituencyNames->map(fn ($name, $id) => ['id' => (string) $id, 'name' => $name])->values();
        $wardList = $wards->map(fn ($w) => ['id' => (string) $w->id, 'name' => $w->name, 'constituency_id' => (string) ($w->constituency_id ?? '')])->values();

        return view('public.share-views', compact('settings', 'wards', 'villagesByWard', 'sectors', 'constituencies', 'wardList'));
    }

    public function store(StoreCitizenViewRequest $request): RedirectResponse
    {
        // Silent acceptance if honeypot is triggered
        if ($request->filled('website_hp')) {
            return redirect()
                ->route('share-views.create')
                ->with('status', app()->getLocale() === 'sw'
                    ? 'Asante! Maoni yako yamepokelewa.'
                    : 'Thank you! Your view has been recorded.');
        }

        $validated = $request->validated();

        CitizenView::create([
            'ward_id' => $validated['ward_id'],
            'village_id' => $validated['village_id'] ?? null,
            'custom_village_name' => $validated['custom_village_name'] ?? null,
            'sector_id' => $validated['sector_id'] ?? null,
            'raw_custom_topic' => empty($validated['sector_id']) ? ($validated['raw_custom_topic'] ?? null) : null,
            'sentiment' => $validated['sentiment'] ?? 'suggestion',
            'message' => $validated['message'],
            'citizen_name' => $validated['citizen_name'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'consent_given' => true,
            'status' => 'new',
        ]);

        return redirect()
            ->route('share-views.create')
            ->with('status', app()->getLocale() === 'sw'
                ? 'Asante! Maoni yako yamepokelewa na yatafanyiwa kazi.'
                : 'Thank you! Your feedback has been submitted to our campaign team.');
    }
}