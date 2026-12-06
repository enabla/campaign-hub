{{-- resources/views/public/blog.blade.php --}}
@extends('layouts.public')

@section('title', (app()->getLocale() === 'sw' ? 'Blogu na Habari' : 'Blog & Updates') . ' — ' . $settings->candidate_name)

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <h1 class="text-3xl font-extrabold tracking-tight text-stone-900">
                {{ app()->getLocale() === 'sw' ? 'Blogu na Sasisho za Kampeni' : 'Blog & Campaign Updates' }}
            </h1>
            <form method="GET" action="{{ route('blog.index') }}" class="flex flex-wrap gap-2">
                <select name="sector" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                    <option value="">{{ app()->getLocale() === 'sw' ? 'Sekta Zote' : 'All Sectors' }}</option>
                    @foreach ($sectors as $sec)
                        <option value="{{ $sec->slug }}" @selected(request('sector') === $sec->slug)>
                            {{ $sec->trans('title') }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white"
                    style="background-color: var(--brand-primary)">
                    {{ app()->getLocale() === 'sw' ? 'Chuja' : 'Filter' }}
                </button>
            </form>
        </div>

        <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($posts as $post)
                <a href="{{ route('blog.show', $post->slug) }}"
                    class="group overflow-hidden rounded-xl border border-stone-200 bg-white shadow-sm transition hover:shadow-md">
                    @if ($post->featuredImageUrl())
                        <img src="{{ $post->featuredImageUrl() }}" alt="{{ $post->trans('title') }}"
                            class="h-48 w-full object-cover">
                    @endif
                    <div class="p-5">
                        @if ($post->published_at)
                            <p class="text-xs text-stone-500">{{ $post->published_at->format('M d, Y') }}</p>
                        @endif
                        <h2 class="mt-1 text-lg font-bold text-stone-900 group-hover:underline">
                            {{ $post->trans('title') }}
                        </h2>
                        @if ($post->trans('excerpt'))
                            <p class="mt-2 line-clamp-3 text-sm text-stone-600">{{ $post->trans('excerpt') }}</p>
                        @endif
                    </div>
                </a>
            @empty
                <p class="col-span-full text-stone-500">
                    {{ app()->getLocale() === 'sw' ? 'Hakuna makala zilizochapishwa bado.' : 'No published updates yet.' }}
                </p>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $posts->links() }}
        </div>
    </div>
@endsection