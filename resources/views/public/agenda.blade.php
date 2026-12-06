@extends('layouts.public')

@section('title', (app()->getLocale() === 'sw' ? 'Ajenda / Ilani' : 'Manifesto Agenda') . ' — ' . $settings->candidate_name)

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold tracking-tight text-stone-900">
            {{ app()->getLocale() === 'sw' ? 'Ajenda na Sekta za Maendeleo' : 'Manifesto & Agenda Sectors' }}
        </h1>

        @foreach ($groupedSectors as $group => $items)
            <section class="mt-10">
                <h2 class="mb-4 border-b border-stone-200 pb-2 text-xl font-bold capitalize text-stone-800">
                    {{ str_replace('_', ' ', $group) }}
                </h2>
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $sector)
                        <a href="{{ route('sectors.show', $sector->slug) }}"
                            class="rounded-xl border border-stone-200 bg-white p-5 shadow-sm transition hover:shadow-md">
                            <h3 class="text-lg font-bold text-stone-900">{{ $sector->trans('title') }}</h3>
                            <p class="mt-2 text-sm text-stone-600">{{ $sector->trans('summary') }}</p>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection