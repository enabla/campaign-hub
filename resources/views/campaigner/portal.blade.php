@extends('layouts.public')

@section('title', 'Campaigner Field Desk')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    @if (session('status'))
        <div class="mb-6 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            {{ session('status') }}
        </div>
    @endif

    <div class="mb-8 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <h1 class="text-2xl font-bold text-stone-900">Campaigner Field Desk</h1>
        @if ($profile)
            <p class="mt-1 text-sm text-stone-600">
                Territory Level: <strong class="uppercase">{{ $profile->territory_level }}</strong>
                @if ($profile->county) • {{ $profile->county->name }} @endif
                @if ($profile->constituency) • {{ $profile->constituency->name }} @endif
                @if ($profile->ward) • {{ $profile->ward->name }} @endif
                @if ($profile->village) • {{ $profile->village->name }} @endif
                @if ($profile->polling_station_name) • {{ $profile->polling_station_name }} @endif
            </p>
            @if ($profile->interestGroups->isNotEmpty() || filled($profile->group_scope_label))
                <p class="mt-2 text-xs font-medium text-stone-700">
                    Represented Groups:
                    {{ $profile->interestGroups->pluck('name_en')->merge(filled($profile->group_scope_label) ? [$profile->group_scope_label] : [])->filter()->join(', ') }}
                </p>
            @endif
            <p class="mt-2 text-xs {{ $canViewContacts ? 'text-emerald-800' : 'text-amber-800' }}">
                Submitter Contact Access: <strong>{{ $canViewContacts ? 'Enabled' : 'Denied by Default' }}</strong>
                • Issue submissions are <strong>read-only</strong> (cannot be edited or deleted; only triage flags can be set).
            </p>
        @else
            <p class="mt-1 text-sm text-stone-600">No active campaigner territory profile is attached to your account yet.</p>
        @endif
    </div>

    @if ($profile && $profile->territory_level === 'ward' && $profile->ward_id)
        <div class="mb-8 rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-stone-900">Villages in {{ $profile->ward?->name ?? 'Your Ward' }}</h2>
            <p class="mt-1 text-xs text-stone-500">Add village names within your assigned ward.</p>

            <form method="POST" action="{{ route('campaigner.villages.store') }}" class="mt-4 grid gap-4 sm:grid-cols-3">
                @csrf
                <input type="text" name="village_name" required placeholder="Village name" class="rounded-lg border-stone-300 text-sm">
                <input type="text" name="sub_location" placeholder="Sub-location (optional)" class="rounded-lg border-stone-300 text-sm">
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">
                    Add Village
                </button>
            </form>

            <div class="mt-5 flex flex-wrap gap-2">
                @forelse ($wardVillages as $wv)
                    <span class="rounded-full border border-stone-200 bg-stone-100 px-3 py-1 text-xs font-medium text-stone-800">
                        {{ $wv->village_name }}@if($wv->sub_location) ({{ $wv->sub_location }})@endif
                    </span>
                @empty
                    <p class="text-xs text-stone-500">No villages recorded for this ward yet.</p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-stone-900">Issues, Concerns & Suggestions in Your Territory</h2>
                <p class="text-xs text-stone-500">Includes submissions you raised and submissions from your assigned territory. Original text cannot be edited or deleted.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <select name="triage" onchange="this.form.submit()" class="rounded-lg border-stone-300 text-xs">
                    <option value="">All Flags</option>
                    @foreach ($triageFlags as $key => $label)
                        <option value="{{ $key }}" @selected(request('triage') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="mt-6 space-y-4">
            @forelse ($issues as $issue)
                @php $arr = (array) $issue; @endphp
                <div class="rounded-lg border border-stone-200 bg-stone-50 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="space-y-1">
                            <p class="text-sm font-semibold text-stone-900">
                                {{ $arr['subject'] ?? $arr['title'] ?? $arr['category'] ?? 'Citizen Submission #' . ($arr['id'] ?? '') }}
                            </p>
                            <p class="text-sm text-stone-700">
                                {{ $arr['message'] ?? $arr['body'] ?? $arr['details'] ?? $arr['suggestion'] ?? '' }}
                            </p>
                            <p class="text-xs text-stone-500">
                                @if (!empty($arr['polling_station_name'])) Station: {{ $arr['polling_station_name'] }} • @endif
                                Submitter: {{ $arr['citizen_name'] ?? $arr['name'] ?? 'Anonymous' }}
                                @if (!empty($arr['phone'])) • Contact: {{ $arr['phone'] }} @endif
                            </p>
                        </div>

                        <form method="POST" action="{{ route('campaigner.issues.triage', ['issueId' => $arr['id']]) }}" class="flex items-center gap-2">
                            @csrf
                            <select name="triage_flag" class="rounded-lg border-stone-300 text-xs">
                                <option value="">Unflagged</option>
                                @foreach ($triageFlags as $key => $label)
                                    <option value="{{ $key }}" @selected(($arr['triage_flag'] ?? '') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg bg-stone-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-stone-900">
                                Save Flag
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-stone-500">No issues found in your assigned territory.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
