@extends('layouts.public')

@section('title', (app()->getLocale() === 'sw' ? 'Miradi Iliyotekelezwa' : 'Before & After Projects') . ' — ' . $settings->candidate_name)

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold tracking-tight text-stone-900">
            {{ app()->getLocale() === 'sw' ? 'Kabla na Baada: Miradi ya Maendeleo' : 'Before & After Project Showcase' }}
        </h1>

        <div class="mt-8 grid gap-8 md:grid-cols-2">
            @forelse ($projects as $project)
                <div class="rounded-xl border border-stone-200 bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-xl font-bold text-stone-900">{{ $project->trans('title') }}</h2>
                        <span class="rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold capitalize text-stone-700">
                            {{ $project->status }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-stone-500">
                        {{ $project->sector?->trans('title') }} • {{ $project->ward?->name }} @if($project->village) /
                        {{ $project->village->name }} @endif
                    </p>

                    <div class="mt-4 grid grid-cols-2 gap-4">
                        <div>
                            <span class="mb-1 inline-block rounded bg-stone-800 px-2 py-0.5 text-xs font-semibold text-white">
                                {{ app()->getLocale() === 'sw' ? 'Kabla' : 'Before' }}
                            </span>
                            @if ($project->beforeImageUrl())
                                <img src="{{ $project->beforeImageUrl() }}" alt="Before"
                                    class="h-44 w-full rounded-lg object-cover">
                            @endif
                            @if ($project->trans('before_caption'))
                                <p class="mt-1 text-xs text-stone-600">{{ $project->trans('before_caption') }}</p>
                            @endif
                        </div>
                        <div>
                            <span class="mb-1 inline-block rounded px-2 py-0.5 text-xs font-semibold text-white"
                                style="background-color: var(--brand-primary)">
                                {{ app()->getLocale() === 'sw' ? 'Baada' : 'After' }}
                            </span>
                            @if ($project->afterImageUrl())
                                <img src="{{ $project->afterImageUrl() }}" alt="After" class="h-44 w-full rounded-lg object-cover">
                            @endif
                            @if ($project->trans('after_caption'))
                                <p class="mt-1 text-xs text-stone-600">{{ $project->trans('after_caption') }}</p>
                            @endif
                        </div>
                    </div>

                    <p class="mt-4 text-sm text-stone-700">{{ $project->trans('summary') }}</p>
                    @if ($project->trans('impact_metric'))
                        <p class="mt-2 text-xs font-bold uppercase tracking-wide" style="color: var(--brand-secondary)">
                            {{ $project->trans('impact_metric') }}
                        </p>
                    @endif
                </div>
            @empty
                <p class="col-span-full text-stone-500">
                    {{ app()->getLocale() === 'sw' ? 'Hakuna miradi iliyochapishwa bado.' : 'No published projects yet.' }}
                </p>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $projects->links() }}
        </div>
    </div>
@endsection