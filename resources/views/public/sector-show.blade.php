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

        @php
            $gallery = collect((array) $sector->media_gallery)->map(function ($item) {
                $item = (array) $item;
                if (($item['type'] ?? 'image') === 'video_embed') {
                    $embed = \App\Models\Post::embedUrl($item['video_url'] ?? null);

                    return $embed ? ['kind' => 'video', 'src' => $embed, 'caption' => $item['caption'] ?? null] : null;
                }
                $path = $item['path'] ?? null;
                if (is_array($path)) {
                    $path = reset($path) ?: null;
                }

                return filled($path)
                    ? ['kind' => 'image', 'src' => asset('uploads/' . ltrim((string) $path, '/')), 'caption' => $item['caption'] ?? null]
                    : null;
            })->filter()->values();
        @endphp

        @if ($gallery->isNotEmpty())
            <section class="mt-10" aria-label="{{ app()->getLocale() === 'sw' ? 'Picha na video' : 'Photos and videos' }}">
                <h2 class="text-xl font-bold text-stone-900">
                    {{ app()->getLocale() === 'sw' ? 'Picha na Video' : 'Photos & Videos' }}
                </h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($gallery as $item)
                        <figure>
                            @if ($item['kind'] === 'video')
                                <div class="aspect-video w-full overflow-hidden rounded-lg">
                                    <iframe src="{{ $item['src'] }}" class="h-full w-full" loading="lazy" allowfullscreen
                                        referrerpolicy="strict-origin-when-cross-origin" title="{{ $item['caption'] ?: $sector->trans('title') }}"></iframe>
                                </div>
                            @else
                                <img src="{{ $item['src'] }}" alt="{{ $item['caption'] ?: $sector->trans('title') }}"
                                    class="aspect-video w-full rounded-lg object-cover" loading="lazy">
                            @endif
                            @if (! empty($item['caption']))
                                <figcaption class="mt-2 text-sm text-stone-500">{{ $item['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection