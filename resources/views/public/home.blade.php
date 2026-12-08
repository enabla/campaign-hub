@extends('layouts.public')

@php
    $seatLabel = $settings->trans('seat_title') ?: ($settings->seat_label ?? '');
    $areaOfRepresentation = $settings->area_of_representation ?? '';
    $seatAndArea = trim($seatLabel . (filled($areaOfRepresentation) ? ' — ' . $areaOfRepresentation : ''), ' —');
@endphp

@section('title', $settings->candidate_name . (filled($seatAndArea) ? ' — ' . $seatAndArea : ''))

@section('content')
    {{-- Hero Banner: rotating photos, headline, buttons and the candidate portrait --}}
    @php
        $isSw = app()->getLocale() === 'sw';
        $portrait = $settings->portraitUrl();
        $slides = $heroSlides->values();
        $hasPhoto = $slides->contains(fn ($slide) => (bool) $slide->posterUrl());
        $fallbackHeadline = $settings->candidate_name;
        $slogan = $settings->trans('slogan');
        $defaultPrimary = ['text' => $isSw ? 'Soma Ajenda Yetu' : 'Read Our Agenda', 'url' => route('agenda')];
        $defaultSecondary = ['text' => $isSw ? 'Toa Maoni Yako' : 'Share Your Views', 'url' => route('share-views.create')];
        $slideCount = max(1, $slides->count());
        $seatBadge = collect([$seatLabel, $areaOfRepresentation])->filter(fn ($part) => filled($part))->implode(' • ');
    @endphp

    <style>
        .hero-wrap { background: linear-gradient(135deg, var(--brand-primary), #1c1917); }
        .hero-glow { background: radial-gradient(circle at 70% 40%, rgba(245, 158, 11, .28), transparent 55%); }
        .hero-shade { background: linear-gradient(90deg, var(--brand-primary) 0%, rgba(0, 0, 0, .35) 100%); opacity: .82; }
        .hero-pattern { background-image: radial-gradient(rgba(255, 255, 255, .07) 1px, transparent 1px); background-size: 22px 22px; }
        .hero-portrait-glow { background: radial-gradient(circle, rgba(245, 158, 11, .45), transparent 65%); }
        .reveal { transition: opacity .6s ease, transform .6s ease; }
        .reveal-hidden { opacity: 0; transform: translateY(16px); }
    </style>

    <section class="hero-wrap relative overflow-hidden text-white"
        x-data="{ idx: 0, total: {{ $slideCount }}, timer: null,
            init() {
                if (this.total < 2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                this.timer = setInterval(() => { this.idx = (this.idx + 1) % this.total }, 7000);
            },
            go(i) { this.idx = i; clearInterval(this.timer); } }">

        @if ($hasPhoto)
            @foreach ($slides as $i => $slide)
                @if ($slide->posterUrl())
                    <img src="{{ $slide->posterUrl() }}" alt="" aria-hidden="true"
                        class="absolute inset-0 h-full w-full object-cover transition-opacity duration-1000 {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}"
                        :class="idx === {{ $i }} ? 'opacity-100' : 'opacity-0'"
                        @if ($i > 0) loading="lazy" @endif decoding="async">
                @endif
            @endforeach
            <div class="hero-shade absolute inset-0"></div>
        @else
            <div class="hero-pattern absolute inset-0"></div>
            <div class="hero-glow absolute inset-0"></div>
        @endif

        <div class="relative mx-auto grid max-w-7xl items-center gap-8 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-12 lg:px-8">
            <div class="{{ $portrait ? 'lg:col-span-7' : 'lg:col-span-12' }}">
                @if ($slides->isNotEmpty())
                    @foreach ($slides as $i => $slide)
                        <div @if ($i > 0) style="display:none" @endif x-show="idx === {{ $i }}" x-transition.opacity.duration.500ms>
                            @php
                                $badge = $slide->trans('badge');
                                $priText = $slide->trans('cta_primary_text');
                                $secText = $slide->trans('cta_secondary_text');
                            @endphp
                            <p class="mb-3 inline-block rounded-full border border-amber-300/50 bg-amber-300/10 px-3 py-1 text-xs font-bold uppercase tracking-widest text-amber-300">
                                {{ filled($badge) ? $badge : $seatBadge }}
                            </p>
                            <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight sm:text-5xl">{{ $slide->trans('headline') ?: $fallbackHeadline }}</h1>
                            @if ($slide->trans('subheadline'))
                                <p class="mt-4 max-w-2xl text-lg text-stone-100">{{ $slide->trans('subheadline') }}</p>
                            @endif
                            @if (filled($slogan))
                                <p class="mt-4 max-w-2xl border-l-4 border-amber-400 pl-4 text-base italic text-amber-100">&ldquo;{{ $slogan }}&rdquo;</p>
                            @endif
                            <div class="mt-7 flex flex-wrap gap-4">
                                <a href="{{ filled($priText) && $slide->cta_primary_url ? $slide->cta_primary_url : $defaultPrimary['url'] }}"
                                    class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-stone-900 shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl">
                                    {{ filled($priText) && $slide->cta_primary_url ? $priText : $defaultPrimary['text'] }}
                                </a>
                                <a href="{{ filled($secText) && $slide->cta_secondary_url ? $slide->cta_secondary_url : $defaultSecondary['url'] }}"
                                    class="rounded-full border border-white/50 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                                    {{ filled($secText) && $slide->cta_secondary_url ? $secText : $defaultSecondary['text'] }}
                                </a>
                            </div>
                        </div>
                    @endforeach
                @else
                    @if (filled($seatLabel) || filled($areaOfRepresentation))
                        <p class="mb-3 inline-block rounded-full border border-amber-300/50 bg-amber-300/10 px-3 py-1 text-xs font-bold uppercase tracking-widest text-amber-300">
                            {{ $seatLabel }}@if(filled($areaOfRepresentation)) • {{ $areaOfRepresentation }}@endif
                        </p>
                    @endif
                    <h1 class="max-w-3xl text-3xl font-extrabold tracking-tight sm:text-5xl">{{ $settings->candidate_name }}</h1>
                    @if (filled($slogan))
                        <p class="mt-4 max-w-2xl border-l-4 border-amber-400 pl-4 text-lg italic text-amber-100">&ldquo;{{ $slogan }}&rdquo;</p>
                    @endif
                    <div class="mt-7 flex flex-wrap gap-4">
                        <a href="{{ $defaultPrimary['url'] }}" class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-stone-900 shadow-lg transition hover:-translate-y-0.5 hover:shadow-xl">{{ $defaultPrimary['text'] }}</a>
                        <a href="{{ $defaultSecondary['url'] }}" class="rounded-full border border-white/50 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">{{ $defaultSecondary['text'] }}</a>
                    </div>
                @endif

                @if ($slides->count() > 1)
                    <div class="mt-8 flex gap-2" role="tablist" aria-label="{{ $isSw ? 'Slaidi' : 'Slides' }}">
                        @foreach ($slides as $i => $slide)
                            <button type="button" @click="go({{ $i }})" role="tab"
                                aria-label="{{ ($isSw ? 'Slaidi ' : 'Slide ') . ($i + 1) }}"
                                class="h-2.5 rounded-full transition-all"
                                :class="idx === {{ $i }} ? 'w-8 bg-amber-400' : 'w-2.5 bg-white/50'"></button>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($portrait)
                <div class="relative mx-auto w-full max-w-sm lg:col-span-5 lg:max-w-md">
                    <div class="hero-portrait-glow absolute -inset-6" aria-hidden="true"></div>
                    <img src="{{ $portrait }}" alt="{{ $settings->candidate_name }}" fetchpriority="high" decoding="async"
                        class="relative mx-auto max-h-[28rem] w-auto rounded-2xl object-contain drop-shadow-2xl lg:max-h-[32rem]">
                    @if (filled($seatLabel) || filled($areaOfRepresentation))
                        <div class="absolute bottom-3 left-3 rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-xs font-semibold backdrop-blur-md">
                            {{ $seatLabel }}@if(filled($areaOfRepresentation)) • {{ $areaOfRepresentation }}@endif
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- Priority Sectors --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-stone-900">
                    {{ $isSw ? 'Vipaumbele Vyetu' : 'Key Priority Sectors' }}
                </h2>
                <p class="mt-1 text-sm text-stone-600">
                    {{ $isSw ? 'Mipango madhubuti kwa maendeleo ya wananchi wote.' : 'Practical, measurable plans across every ward and village.' }}
                </p>
            </div>
            <a href="{{ route('agenda') }}" class="shrink-0 text-sm font-semibold" style="color: var(--brand-primary)">
                {{ $isSw ? 'Sekta Zote →' : 'View Full Agenda →' }}
            </a>
        </div>

        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($featuredSectors as $sector)
                @php
                    $icons = [
                        'agriculture' => 'M12 21c0-6 2-9 8-11-1 6-3 9-8 11zm0 0c0-4-2-7-8-8 .5 5 3 7.500 8 8z',
                        'infrastructure' => 'M4 20L8 4m8 0l4 16M12 6v2m0 4v2m0 4v2',
                        'social' => 'M12 21s-7-4.500-7-10a4 4 0 017-2.600A4 4 0 0119 11c0 5.500-7 10-7 10z',
                        'economy' => 'M3 8h18v11H3zM9 8V5h6v3M3 13h18',
                    ];
                    $iconPath = $icons[$sector->category_group] ?? 'M5 12h14M12 5v14';
                @endphp
                <a href="{{ route('sectors.show', $sector->slug) }}"
                    class="reveal group flex flex-col overflow-hidden rounded-xl border border-stone-200 border-t-4 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg"
                    style="border-top-color: var(--brand-primary); transition-delay: {{ $loop->index * 70 }}ms">
                    @if ($sector->cover_image)
                        <img src="{{ asset('uploads/' . ltrim($sector->cover_image, '/')) }}" alt="" loading="lazy" decoding="async" class="h-36 w-full object-cover">
                    @endif
                    <div class="flex flex-1 flex-col p-6">
                        @unless ($sector->cover_image)
                            <span class="mb-3 inline-flex h-11 w-11 items-center justify-center rounded-full bg-emerald-50 text-emerald-800" aria-hidden="true">
                                <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $iconPath }}"/></svg>
                            </span>
                        @endunless
                        <h3 class="text-lg font-bold text-stone-900">{{ $sector->trans('title') }}</h3>
                        <p class="mt-2 line-clamp-3 flex-1 text-sm text-stone-600">{{ $sector->trans('summary') }}</p>
                        <span class="mt-4 text-sm font-semibold" style="color: var(--brand-primary)">
                            {{ $isSw ? 'Soma zaidi →' : 'Learn more →' }}
                        </span>
                    </div>
                </a>
            @empty
                <p class="col-span-full text-sm text-stone-500">
                    {{ $isSw ? 'Vipaumbele vitawekwa hivi karibuni.' : 'Priority sectors will appear here once published.' }}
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

    {{-- Closing call to action --}}
    <section class="px-4 pb-14 sm:px-6 lg:px-8">
        <div class="hero-wrap relative mx-auto max-w-7xl overflow-hidden rounded-2xl px-6 py-10 text-center text-white sm:px-12">
            <div class="hero-pattern absolute inset-0"></div>
            <div class="relative">
                <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">
                    {{ $isSw ? 'Kuwa sehemu ya mabadiliko' : 'Be part of the change' }}
                </h2>
                <p class="mx-auto mt-2 max-w-2xl text-stone-100">
                    {{ $isSw ? 'Tuambie unachofikiria au jiunge nasi kujenga jamii yetu.' : 'Tell us what matters to you, or join us in building our community.' }}
                </p>
                <div class="mt-6 flex flex-wrap justify-center gap-4">
                    <a href="{{ route('share-views.create') }}" class="rounded-full bg-white px-6 py-3 text-sm font-semibold text-stone-900 shadow-lg transition hover:-translate-y-0.5">
                        {{ $isSw ? 'Toa Maoni Yako' : 'Share Your Views' }}
                    </a>
                    @if (filled($settings->whatsapp_number))
                        <a href="https://wa.me/{{ preg_replace('/\D+/', '', $settings->whatsapp_number) }}" rel="noopener"
                            class="rounded-full border border-white/50 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                            {{ $isSw ? 'Wasiliana nasi WhatsApp' : 'Chat with us on WhatsApp' }}
                        </a>
                    @else
                        <a href="{{ route('agenda') }}" class="rounded-full border border-white/50 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                            {{ $isSw ? 'Soma Ajenda Yetu' : 'Read Our Agenda' }}
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <script>
        (function () {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
            var items = document.querySelectorAll('.reveal');
            items.forEach(function (el) { el.classList.add('reveal-hidden'); });
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    if (e.isIntersecting) { e.target.classList.remove('reveal-hidden'); io.unobserve(e.target); }
                });
            }, { threshold: 0.12 });
            items.forEach(function (el) { io.observe(el); });
        })();
    </script>
@endsection
