@extends('layouts.public')

@php
    $seatLabel = $settings->trans('seat_title') ?: ($settings->seat_label ?? '');
    $areaOfRepresentation = $settings->area_of_representation ?? '';
    $seatAndArea = trim($seatLabel . (filled($areaOfRepresentation) ? ' — ' . $areaOfRepresentation : ''), ' —');
@endphp

@section('title', $settings->candidate_name . (filled($seatAndArea) ? ' — ' . $seatAndArea : ''))

@section('content')
    {{-- Hero Banner --}}
    @if ($heroSlides->isNotEmpty())
        @php $firstSlide = $heroSlides->first(); @endphp
        <section class="relative overflow-hidden bg-stone-900 text-white">
            @php $slideImage = $firstSlide->posterUrl(); @endphp
            @if ($slideImage)
                <img src="{{ $slideImage }}" alt="{{ $firstSlide->trans('headline') }}" class="h-128 w-full object-cover opacity-55">
            @endif
            <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 {{ $slideImage ? 'absolute inset-0 flex flex-col justify-center' : '' }}">
                @if (filled($seatLabel) || filled($areaOfRepresentation))
                    <p class="mb-2 text-xs font-bold uppercase tracking-widest text-amber-300">
                        {{ $seatLabel }}@if(filled($areaOfRepresentation)) • {{ $areaOfRepresentation }}@endif
                    </p>
                @endif
                <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight sm:text-5xl">
                    {{ $firstSlide->trans('headline') }}
                </h1>
                @if ($firstSlide->trans('subheadline'))
                    <p class="mt-4 max-w-2xl text-lg text-stone-200">
                        {{ $firstSlide->trans('subheadline') }}
                    </p>
                @endif
                @if ($firstSlide->trans('cta_primary_text') && $firstSlide->cta_primary_url)
                    <div class="mt-6">
                        <a href="{{ $firstSlide->cta_primary_url }}" class="inline-block rounded-lg px-6 py-3 text-sm font-semibold text-white shadow" style="background-color: var(--brand-primary)">
                            {{ $firstSlide->trans('cta_primary_text') }}
                        </a>
                    </div>
                @endif
            </div>
        </section>
    @else
        <section class="py-16 text-white" style="background: linear-gradient(135deg, var(--brand-primary), #1c1917);">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                @if (filled($seatLabel) || filled($areaOfRepresentation))
                    <p class="mb-2 text-xs font-bold uppercase tracking-widest text-amber-300">
                        {{ $seatLabel }}@if(filled($areaOfRepresentation)) • {{ $areaOfRepresentation }}@endif
                    </p>
                @endif
                <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight sm:text-5xl">
                    {{ $settings->candidate_name }}
                </h1>
                <p class="mt-3 max-w-2xl text-lg text-stone-200">
                    {{ $seatLabel }}@if(filled($areaOfRepresentation)) ({{ $areaOfRepresentation }})@endif @if($settings->trans('slogan')) — "{{ $settings->trans('slogan') }}" @endif
                </p>
                <div class="mt-7 flex flex-wrap gap-4">
                    <a href="{{ route('agenda') }}" class="rounded-lg bg-white px-5 py-3 text-sm font-semibold text-stone-900 shadow">
                        {{ app()->getLocale() === 'sw' ? 'Soma Ajenda Yetu' : 'Read Our Agenda' }}
                    </a>
                    <a href="{{ route('share-views.create') }}" class="rounded-lg border border-white/40 bg-white/10 px-5 py-3 text-sm font-semibold text-white">
                        {{ app()->getLocale() === 'sw' ? 'Toa Maoni Yako' : 'Share Your Views' }}
                    </a>
                </div>
            </div>
        </section>
    @endif

    {{-- Priority Sectors --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-stone-900">
                    {{ app()->getLocale() === 'sw' ? 'Vipaumbele Vyetu' : 'Key Priority Sectors' }}
                </h2>
                <p class="mt-1 text-sm text-stone-600">
                    {{ app()->getLocale() === 'sw' ? 'Mipango madhubuti kwa maendeleo ya wananchi wote.' : 'Practical, measurable plans across every ward and village.' }}
                </p>
            </div>
            <a href="{{ route('agenda') }}" class="text-sm font-semibold" style="color: var(--brand-primary)">
                {{ app()->getLocale() === 'sw' ? 'Sekta Zote →' : 'View Full Agenda →' }}
            </a>
        </div>

        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($featuredSectors as $sector)
                <a href="{{ route('sectors.show', $sector->slug) }}" class="group rounded-xl border border-stone-200 bg-white p-6 shadow-sm transition hover:shadow-md">
                    <h3 class="text-lg font-bold text-stone-900 group-hover:underline">
                        {{ $sector->trans('title') }}
                    </h3>
                    <p class="mt-2 line-clamp-3 text-sm text-stone-600">
                        {{ $sector->trans('summary') }}
                    </p>
                </a>
            @empty
                <p class="col-span-full text-sm text-stone-500">
                    {{ app()->getLocale() === 'sw' ? 'Vipaumbele vitawekwa hivi karibuni.' : 'Priority sectors will appear here once published.' }}
                </p>
            @endforelse
        </div>
    </section>

    {{-- Incumbent Before & After Projects --}}
    @if ($settings->candidate_mode === 'incumbent' && $featuredProjects->isNotEmpty())
        <section class="border-y border-stone-200 bg-white py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between">
                    <h2 class="text-2xl font-bold tracking-tight text-stone-900">
                        {{ app()->getLocale() === 'sw' ? 'Rekodi ya Maendeleo: Kabla na Baada' : 'Track Record: Before & After Projects' }}
                    </h2>
                    <a href="{{ route('projects.index') }}" class="text-sm font-semibold" style="color: var(--brand-primary)">
                        {{ app()->getLocale() === 'sw' ? 'Miradi Yote →' : 'All Projects →' }}
                    </a>
                </div>

                <div class="mt-8 grid gap-8 md:grid-cols-2">
                    @foreach ($featuredProjects as $project)
                        <div class="rounded-xl border border-stone-200 bg-stone-50 p-5">
                            <h3 class="text-lg font-bold text-stone-900">{{ $project->trans('title') }}</h3>
                            <p class="text-xs text-stone-500">
                                {{ $project->ward?->name }} @if($project->village) • {{ $project->village->name }} @endif
                            </p>
                            <div class="mt-4 grid grid-cols-2 gap-3">
                                <div>
                                    <span class="mb-1 inline-block rounded bg-stone-700 px-2 py-0.5 text-xs font-medium text-white">
                                        {{ app()->getLocale() === 'sw' ? 'Kabla' : 'Before' }}
                                    </span>
                                    @if ($project->beforeImageUrl())
                                        <img src="{{ $project->beforeImageUrl() }}" alt="Before" class="h-36 w-full rounded-lg object-cover">
                                    @endif
                                </div>
                                <div>
                                    <span class="mb-1 inline-block rounded px-2 py-0.5 text-xs font-medium text-white" style="background-color: var(--brand-primary)">
                                        {{ app()->getLocale() === 'sw' ? 'Baada' : 'After' }}
                                    </span>
                                    @if ($project->afterImageUrl())
                                        <img src="{{ $project->afterImageUrl() }}" alt="After" class="h-36 w-full rounded-lg object-cover">
                                    @endif
                                </div>
                            </div>
                            <p class="mt-3 text-sm text-stone-700">{{ $project->trans('summary') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Recent Blog & News Updates --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between">
            <h2 class="text-2xl font-bold tracking-tight text-stone-900">
                {{ app()->getLocale() === 'sw' ? 'Habari na Matukio ya Kampeni' : 'Latest News & Campaign Updates' }}
            </h2>
            <a href="{{ route('blog.index') }}" class="text-sm font-semibold" style="color: var(--brand-primary)">
                {{ app()->getLocale() === 'sw' ? 'Habari Zote →' : 'All Updates →' }}
            </a>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-3">
            @forelse ($featuredPosts as $post)
                <article class="overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm">
                    @if ($post->featuredImageUrl())
                        <img src="{{ $post->featuredImageUrl() }}" alt="{{ $post->trans('title') }}" class="h-44 w-full object-cover">
                    @endif
                    <div class="p-5">
                        <p class="text-xs text-stone-500">{{ $post->published_at?->format('M d, Y') }}</p>
                        <h3 class="mt-1 text-lg font-bold text-stone-900">
                            <a href="{{ route('blog.show', $post->slug) }}" class="hover:underline">
                                {{ $post->trans('title') }}
                            </a>
                        </h3>
                        <p class="mt-2 line-clamp-3 text-sm text-stone-600">
                            {{ $post->trans('excerpt') }}
                        </p>
                    </div>
                </article>
            @empty
                <p class="col-span-full text-sm text-stone-500">
                    {{ app()->getLocale() === 'sw' ? 'Hakuna habari zilizochapishwa bado.' : 'No updates published yet.' }}
                </p>
            @endforelse
        </div>
    </section>
@endsection
