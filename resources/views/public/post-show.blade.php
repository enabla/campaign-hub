@extends('layouts.public')

@section('title', $post->trans('title') . ' — ' . $settings->candidate_name)

@section('content')
    <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <a href="{{ route('blog.index') }}" class="text-sm font-semibold text-stone-600 hover:underline">
            &larr; {{ app()->getLocale() === 'sw' ? 'Rudi kwenye Blogu' : 'Back to Blog & Updates' }}
        </a>

        <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 sm:text-4xl">{{ $post->trans('title') }}</h1>

        <p class="mt-2 text-xs text-stone-500">
            {{ $post->published_at?->format('j M Y') }}
            @if ($post->sector) • {{ $post->sector->trans('title') }} @endif
            @if ($post->ward) • {{ $post->ward->name }}@if ($post->village) / {{ $post->village->name }}@endif @endif
        </p>

        @if ($post->trans('excerpt'))
            <p class="mt-4 text-lg text-stone-700">{{ $post->trans('excerpt') }}</p>
        @endif

        @if ($post->card_media_type === 'video_embed' && \App\Models\Post::embedUrl($post->featured_video))
            <div class="mt-6 aspect-video overflow-hidden rounded-xl">
                <iframe src="{{ \App\Models\Post::embedUrl($post->featured_video) }}" class="h-full w-full" allowfullscreen loading="lazy" referrerpolicy="no-referrer"></iframe>
            </div>
        @elseif ($post->card_media_type === 'video_file' && $post->featuredVideoUrl())
            <video src="{{ $post->featuredVideoUrl() }}" controls class="mt-6 w-full rounded-xl"></video>
        @elseif ($post->featuredImageUrl())
            <img src="{{ $post->featuredImageUrl() }}" alt="{{ $post->trans('title') }}" class="mt-6 w-full rounded-xl object-cover">
        @endif

        <div class="mt-8 space-y-6">
            @foreach ($post->activeBlocks() as $block)
                @php
                    $type = $block['type'] ?? '';
                    $data = $block['data'] ?? [];
                @endphp

                @if ($type === 'text')
                    <div class="prose max-w-none text-stone-800">{!! \App\Models\Post::safeHtml($data['body'] ?? '') !!}</div>
                @elseif ($type === 'image' && ! empty($data['path']))
                    <figure>
                        <img src="{{ asset('uploads/' . ltrim($data['path'], '/')) }}" alt="{{ $data['caption'] ?? '' }}" class="w-full rounded-xl" loading="lazy">
                        @if (! empty($data['caption']))
                            <figcaption class="mt-2 text-sm text-stone-500">{{ $data['caption'] }}</figcaption>
                        @endif
                    </figure>
                @elseif ($type === 'gallery' && ! empty($data['images']))
                    <figure>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ((array) $data['images'] as $img)
                                <img src="{{ asset('uploads/' . ltrim($img, '/')) }}" alt="" class="aspect-square w-full rounded-lg object-cover" loading="lazy">
                            @endforeach
                        </div>
                        @if (! empty($data['caption']))
                            <figcaption class="mt-2 text-sm text-stone-500">{{ $data['caption'] }}</figcaption>
                        @endif
                    </figure>
                @elseif ($type === 'video_file' && ! empty($data['path']))
                    <figure>
                        <video src="{{ asset('uploads/' . ltrim($data['path'], '/')) }}" controls class="w-full rounded-xl"></video>
                        @if (! empty($data['caption']))
                            <figcaption class="mt-2 text-sm text-stone-500">{{ $data['caption'] }}</figcaption>
                        @endif
                    </figure>
                @elseif ($type === 'video_embed' && \App\Models\Post::embedUrl($data['url'] ?? null))
                    <figure>
                        <div class="aspect-video overflow-hidden rounded-xl">
                            <iframe src="{{ \App\Models\Post::embedUrl($data['url']) }}" class="h-full w-full" allowfullscreen loading="lazy" referrerpolicy="no-referrer"></iframe>
                        </div>
                        @if (! empty($data['caption']))
                            <figcaption class="mt-2 text-sm text-stone-500">{{ $data['caption'] }}</figcaption>
                        @endif
                    </figure>
                @elseif ($type === 'quote' && ! empty($data['quote']))
                    <blockquote class="border-l-4 pl-4 text-xl italic text-stone-800" style="border-color: var(--brand-primary)">
                        {{ $data['quote'] }}
                        @if (! empty($data['attribution']))
                            <footer class="mt-2 text-sm not-italic text-stone-500">— {{ $data['attribution'] }}</footer>
                        @endif
                    </blockquote>
                @endif
            @endforeach
        </div>
    </article>
@endsection
