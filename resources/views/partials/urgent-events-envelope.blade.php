@php
    $uUser = auth()->user();
    $uShow = $uUser instanceof \App\Models\User && $uUser->isExecutive()
        && \Illuminate\Support\Facades\Schema::hasTable('social_events');
    if ($uShow) {
        $uBase = \App\Models\SocialEvent::query()->urgentForEnvelope();
        $uCount = (clone $uBase)->count();
        $uEvents = (clone $uBase)
            ->with(['ward', 'village'])
            ->orderByRaw("CASE urgency WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'moderate' THEN 3 ELSE 4 END")
            ->orderBy('event_date')
            ->limit(8)
            ->get();
        $uListUrl = \App\Filament\Resources\SocialEventResource::getUrl('index', ['tableFilters' => ['urgent' => ['isActive' => true]]], panel: 'admin');
    }
@endphp
@if ($uShow)
    <style>
        .uev { position: relative; display: inline-block; padding-bottom: .5rem; margin-bottom: -.5rem; }
        .uev-btn { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: .625rem; background: #047857; color: #fff; border: 1px solid #065f46; }
        .uev-btn:hover { background: #065f46; }
        .uev-badge { position: absolute; top: -.35rem; right: -.35rem; min-width: 1.25rem; padding: 0 .3rem; border-radius: 999px; background: #dc2626; color: #fff; font-size: .7rem; font-weight: 700; line-height: 1.25rem; text-align: center; }
        .uev-pop { display: none; position: absolute; right: 0; top: 100%; z-index: 80; width: 22rem; max-width: 90vw; background: #fff; color: #1c1917; border: 1px solid #d6d3d1; border-radius: .75rem; box-shadow: 0 12px 30px rgba(0,0,0,.2); overflow: hidden; }
        .uev:hover .uev-pop, .uev:focus-within .uev-pop { display: block; }
        .uev-head { padding: .6rem .8rem; font-size: .8rem; font-weight: 700; background: #f5f5f4; border-bottom: 1px solid #e7e5e4; }
        .uev-item { display: block; padding: .55rem .8rem; border-bottom: 1px solid #f5f5f4; text-decoration: none; color: inherit; font-size: .8rem; }
        .uev-item:hover { background: #ecfdf5; }
        .uev-tag { display: inline-block; padding: 0 .4rem; border-radius: .25rem; font-size: .65rem; font-weight: 700; margin-right: .3rem; background: #fef3c7; color: #92400e; }
        .uev-tag.crit { background: #fee2e2; color: #991b1b; }
        .uev-meta { color: #78716c; font-size: .72rem; margin-top: .1rem; }
        .uev-all { display: block; padding: .6rem .8rem; text-align: center; font-size: .8rem; font-weight: 700; color: #047857; text-decoration: none; }
    </style>
    <div class="uev">
        <a href="{{ $uListUrl }}" class="uev-btn" title="Urgent social events" aria-label="Urgent social events: {{ $uCount }}">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:1.2rem;height:1.2rem;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
            </svg>
            @if ($uCount > 0)<span class="uev-badge">{{ $uCount > 99 ? '99+' : $uCount }}</span>@endif
        </a>
        <div class="uev-pop">
            <div class="uev-head">Urgent social events ({{ $uCount }})</div>
            @forelse ($uEvents as $e)
                <a class="uev-item" href="{{ \App\Filament\Resources\SocialEventResource::getUrl('edit', ['record' => $e->id], panel: 'admin') }}">
                    <span class="uev-tag {{ $e->urgency === 'critical' ? 'crit' : '' }}">{{ strtoupper(\App\Models\SocialEvent::URGENCY_LEVELS[$e->urgency] ?? $e->urgency) }}</span>
                    <strong>{{ $e->title }}</strong>
                    <div class="uev-meta">
                        {{ \App\Models\SocialEvent::EVENT_TYPES[$e->event_type] ?? ucfirst((string) $e->event_type) }}
                        · {{ $e->event_date?->format('M d, H:i') }}
                        · {{ $e->ward?->name }}@if ($e->village), {{ $e->village->name }}@endif
                    </div>
                </a>
            @empty
                <div class="uev-item">No unresolved urgent social events.</div>
            @endforelse
            <a class="uev-all" href="{{ $uListUrl }}">Open the full table @if ($uCount > $uEvents->count())({{ $uCount }})@endif →</a>
        </div>
    </div>
@endif
