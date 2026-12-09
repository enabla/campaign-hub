<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $settings->candidate_name)</title>
    {{-- Tab icon: the campaign logo in public/logo.ico.jpeg (replace that file to change it). --}}
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.ico.jpeg') }}">
    <link rel="shortcut icon" type="image/jpeg" href="{{ asset('logo.ico.jpeg') }}">
    <link rel="apple-touch-icon" href="{{ asset('logo.ico.jpeg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @php
        $primary = $settings->primary_color ?? '#047857';
        $secondary = $settings->secondary_color ?? '#B45309';
        $seatLabel = $settings->trans('seat_title') ?: ($settings->seat_label ?? '');
        $areaOfRepresentation = $settings->area_of_representation ?? '';
        $groupedNavSectors = \App\Models\Sector::query()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category_group');
        $groupLabels = [
            'agriculture' => app()->getLocale() === 'sw' ? 'Kilimo na Biashara ya Kilimo' : 'Agriculture & Agribusiness',
            'infrastructure' => app()->getLocale() === 'sw' ? 'Miundombinu na Huduma' : 'Infrastructure & Utilities',
            'social' => app()->getLocale() === 'sw' ? 'Huduma za Kijamii' : 'Social Services & Welfare',
            'economy' => app()->getLocale() === 'sw' ? 'Uchumi, Vijana na Ajira' : 'Economy, Youth & Jobs',
        ];
        $isExecutiveUser = auth()->check() && (auth()->user()?->isExecutive() ?? false);
    @endphp
    <style>
        :root {
            --brand-primary: {{ $primary }};
            --brand-secondary: {{ $secondary }};
        }

        [x-cloak] {
            display: none !important;
        }
    </style>
</head>

<body class="bg-stone-50 text-stone-900 antialiased" x-data="{ mobileOpen: false, megaOpen: false }">
    <header class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex flex-col">
                <span class="text-lg font-bold tracking-tight" style="color: var(--brand-primary)">
                    {{ $settings->candidate_name }}
                </span>
                <span class="text-xs font-medium text-stone-600">
                    {{ $seatLabel }}@if(filled($areaOfRepresentation)) • {{ $areaOfRepresentation }}@endif
                </span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium lg:flex">
                <a href="{{ route('home') }}" class="hover:text-emerald-800">
                    {{ app()->getLocale() === 'sw' ? 'Nyumbani' : 'Home' }}
                </a>
                <a href="{{ route('agenda') }}" class="hover:text-emerald-800">
                    {{ app()->getLocale() === 'sw' ? 'Ajenda / Ilani' : 'Manifesto' }}
                </a>

                @if ($settings->candidate_mode === 'incumbent')
                    <a href="{{ route('projects.index') }}" class="hover:text-emerald-800">
                        {{ app()->getLocale() === 'sw' ? 'Miradi' : 'Projects' }}
                    </a>
                @endif

                <a href="{{ route('blog.index') }}" class="hover:text-emerald-800">
                    {{ app()->getLocale() === 'sw' ? 'Blogu na Habari' : 'Blog & Updates' }}
                </a>

                <div class="relative" @mouseenter="megaOpen = true" @mouseleave="megaOpen = false"
                    @keydown.escape.window="megaOpen = false">
                    <button type="button" @click="megaOpen = !megaOpen"
                        class="inline-flex items-center gap-1 hover:text-emerald-800">
                        <span>{{ app()->getLocale() === 'sw' ? 'Sekta Zaidi' : 'More Sectors' }}</span>
                        <span aria-hidden="true">▾</span>
                    </button>

                    <div x-show="megaOpen" x-transition x-cloak
                        class="absolute right-0 z-50 mt-2 w-160 rounded-xl border border-stone-200 bg-white p-6 text-left shadow-xl">
                        <div class="grid grid-cols-2 gap-6">
                            @foreach ($groupLabels as $groupKey => $groupLabel)
                                <div class="min-w-0">
                                    <p class="mb-2 text-xs font-bold uppercase tracking-wider text-stone-500">
                                        {{ $groupLabel }}
                                    </p>
                                    <ul class="space-y-1.5">
                                        @forelse ($groupedNavSectors->get($groupKey, collect()) as $navSector)
                                            <li>
                                                <a href="{{ route('sectors.show', $navSector->slug) }}"
                                                    class="block rounded px-2.5 py-1.5 text-sm font-medium text-stone-800 hover:bg-stone-100">
                                                    {{ $navSector->trans('title') }}
                                                </a>
                                            </li>
                                        @empty
                                            <li class="px-2 py-1 text-xs italic text-stone-400">—</li>
                                        @endforelse
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <a href="{{ url('/share-views') }}" class="rounded-lg px-3.5 py-2 text-white transition"
                    style="background-color: var(--brand-primary)">
                    {{ app()->getLocale() === 'sw' ? 'Toa Maoni Yako' : 'Share Your Views' }}
                </a>

                @if ($isExecutiveUser)
                    <div class="flex items-center gap-2">
                        <a href="{{ url('/admin') }}"
                            class="rounded-lg border border-emerald-700/30 bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-900 hover:bg-emerald-100">
                            {{ app()->getLocale() === 'sw' ? 'Dashibodi' : 'Portal' }}
                        </a>
                        @include('partials.urgent-events-envelope')
                    </div>
                @endif

                <div
                    class="flex items-center rounded-lg border border-stone-300 bg-stone-100 p-0.5 text-xs font-semibold">
                    <a href="{{ route('lang.switch', ['locale' => 'en']) }}"
                        class="rounded-md px-2 py-1 {{ app()->getLocale() === 'en' ? 'bg-white text-stone-900 shadow-sm' : 'text-stone-600' }}">
                        EN
                    </a>
                    <a href="{{ route('lang.switch', ['locale' => 'sw']) }}"
                        class="rounded-md px-2 py-1 {{ app()->getLocale() === 'sw' ? 'bg-white text-stone-900 shadow-sm' : 'text-stone-600' }}">
                        SW
                    </a>
                </div>
            </nav>

            <div class="flex items-center gap-2 lg:hidden">
                @if ($isExecutiveUser)
                    @include('partials.urgent-events-envelope')
                @endif
                <button type="button" @click="mobileOpen = !mobileOpen" class="rounded-lg border border-stone-300 p-2"
                    aria-label="Menu">
                    ☰
                </button>
            </div>
        </div>

        <div x-show="mobileOpen" x-cloak class="border-t border-stone-200 bg-white px-4 py-4 lg:hidden">
            <div class="flex flex-col space-y-3 text-sm font-medium">
                <a href="{{ route('home') }}">{{ app()->getLocale() === 'sw' ? 'Nyumbani' : 'Home' }}</a>
                <a href="{{ route('agenda') }}">{{ app()->getLocale() === 'sw' ? 'Ajenda / Ilani' : 'Manifesto' }}</a>
                @if ($settings->candidate_mode === 'incumbent')
                    <a href="{{ route('projects.index') }}">{{ app()->getLocale() === 'sw' ? 'Miradi' : 'Projects' }}</a>
                @endif
                <a
                    href="{{ route('blog.index') }}">{{ app()->getLocale() === 'sw' ? 'Blogu na Habari' : 'Blog & Updates' }}</a>
                <a href="{{ url('/share-views') }}" class="font-semibold" style="color: var(--brand-primary)">
                    {{ app()->getLocale() === 'sw' ? 'Toa Maoni Yako' : 'Share Your Views' }}
                </a>
                @if ($isExecutiveUser)
                    <a href="{{ url('/admin') }}" class="font-semibold text-emerald-800">
                        {{ app()->getLocale() === 'sw' ? 'Fungua Dashibodi (/admin)' : 'Open Admin Portal (/admin)' }}
                    </a>
                @endif
                <div class="flex items-center gap-2 pt-2">
                    <a href="{{ route('lang.switch', ['locale' => 'en']) }}"
                        class="rounded border px-3 py-1 text-xs">EN</a>
                    <a href="{{ route('lang.switch', ['locale' => 'sw']) }}"
                        class="rounded border px-3 py-1 text-xs">SW</a>
                </div>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="mt-16 border-t border-stone-200 bg-stone-900 text-stone-200">
        <div
            class="mx-auto flex max-w-7xl flex-col justify-between gap-6 px-4 py-10 text-sm sm:px-6 lg:flex-row lg:px-8">
            <div>
                <p class="font-bold text-white">{{ $settings->candidate_name }}</p>
                <p class="text-stone-400">
                    {{ $seatLabel }}@if(filled($areaOfRepresentation)) • {{ $areaOfRepresentation }}@endif
                    @if(filled($settings->party_name)) • {{ $settings->party_name }}@endif
                </p>
                @if ($settings->trans('slogan'))
                    <p class="mt-1 italic text-amber-400">"{{ $settings->trans('slogan') }}"</p>
                @endif
            </div>
            <div class="space-y-1 text-stone-400">
                @if ($settings->contact_email)
                    <p>{{ $settings->contact_email }}</p>
                @endif
                @if ($settings->whatsapp_number)
                    <p>WhatsApp: {{ $settings->whatsapp_number }}</p>
                @endif
            </div>
        </div>
    </footer>

    @livewireScripts
    @include('partials.whatsapp-float')
</body>

</html>
