<?php

namespace App\Http\Controllers;

use App\Models\CampaignSetting;
use App\Models\HeroSlide;
use App\Models\Post;
use App\Models\Project;
use App\Models\Sector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class PublicCampaignController extends Controller
{
    public function switchLanguage(Request $request, string $locale): RedirectResponse
    {
        $targetLocale = in_array($locale, ['en', 'sw'], true) ? $locale : 'en';

        $request->session()->put('locale', $targetLocale);
        Cookie::queue('locale', $targetLocale, 60 * 24 * 90);

        return redirect()->back(fallback: route('home'));
    }

    public function home(): View
    {
        $settings = CampaignSetting::current();
        $heroSlides = HeroSlide::query()
            ->where('placement', 'home')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $featuredSectors = Sector::query()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->get();

        $featuredPosts = Post::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->take(3)
            ->get();

        $featuredProjects = $settings->candidate_mode === 'incumbent'
            ? Project::query()
                ->where('is_published', true)
                ->with(['sector', 'ward', 'village'])
                ->orderBy('sort_order')
                ->take(4)
                ->get()
            : collect();

        return view('public.home', compact('settings', 'heroSlides', 'featuredSectors', 'featuredPosts', 'featuredProjects'));
    }

    public function agenda(): View
    {
        $settings = CampaignSetting::current();
        $groupedSectors = Sector::query()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category_group');

        return view('public.agenda', compact('settings', 'groupedSectors'));
    }

    public function sector(string $slug): View
    {
        $settings = CampaignSetting::current();
        $sector = Sector::query()->where('slug', $slug)->firstOrFail();
        $sector->increment('views_count');

        return view('public.sector-show', compact('settings', 'sector'));
    }

    public function blog(Request $request): View
    {
        $settings = CampaignSetting::current();
        $query = Post::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with(['sector', 'ward', 'village']);

        $request->validate(['sector' => ['nullable', 'string', 'max:100'], 'ward' => ['nullable', 'string', 'max:100']]);

        if ($request->filled('sector')) {
            $query->whereHas('sector', fn ($q) => $q->where('slug', $request->string('sector')));
        }

        if ($request->filled('ward')) {
            $query->whereHas('ward', fn ($q) => $q->where('slug', $request->string('ward')));
        }

        $posts = $query->orderByDesc('is_featured')->latest('published_at')->paginate(9)->withQueryString();
        $sectors = Sector::query()->orderBy('sort_order')->get();

        return view('public.blog', compact('settings', 'posts', 'sectors'));
    }

    public function post(string $slug): View
    {
        $settings = CampaignSetting::current();
        $post = Post::query()
            ->where('slug', $slug)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->with(['sector', 'ward', 'village'])
            ->firstOrFail();

        $post->increment('views_count');

        return view('public.post-show', compact('settings', 'post'));
    }

    public function projects(Request $request): View
    {
        $settings = CampaignSetting::current();
        abort_unless($settings->candidate_mode === 'incumbent', 404);

        $query = Project::query()
            ->where('is_published', true)
            ->with(['sector', 'ward', 'village']);

        $request->validate(['sector' => ['nullable', 'string', 'max:100'], 'ward' => ['nullable', 'string', 'max:100']]);

        if ($request->filled('sector')) {
            $query->whereHas('sector', fn ($q) => $q->where('slug', $request->string('sector')));
        }

        if ($request->filled('ward')) {
            $query->whereHas('ward', fn ($q) => $q->where('slug', $request->string('ward')));
        }

        $projects = $query->orderBy('sort_order')->latest('completed_at')->paginate(9)->withQueryString();
        $sectors = Sector::query()->orderBy('sort_order')->get();

        return view('public.projects', compact('settings', 'projects', 'sectors'));
    }
}
