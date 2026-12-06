@extends('layouts.public')

@section('title', $sector->trans('title') . ' — ' . $settings->candidate_name)

@section('content')
    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <a href="{{ route('agenda') }}" class="text-sm font-semibold" style="color: var(--brand-primary)">
            ← {{ app()->getLocale() === 'sw' ? 'Rudi kwenye Sekta' : 'Back to Manifesto Sectors' }}
        </a>

        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 sm:text-4xl">
            {{ $sector->trans('title') }}
        </h1>

        @if ($sector->cover_image)
            <img src="{{ asset('uploads/' . ltrim($sector->cover_image, '/')) }}" alt="{{ $sector->trans('title') }}"
                class="mt-6 h-80 w-full rounded-xl object-cover">
        @endif

        <p class="mt-6 text-lg font-medium text-stone-700">
            {{ $sector->trans('summary') }}
        </p>

        <div class="prose mt-6 max-w-none text-stone-800">
            {!! \App\Support\SafeHtml::clean($sector->trans('body')) !!}
        </div>
    </article>
@endsection