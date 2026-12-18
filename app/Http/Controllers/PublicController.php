<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MemberProfile;
use App\Support\ContentType;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PublicController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'member' => MemberProfile::first() ?? new MemberProfile,
            'activities' => Activity::published()->latest('published_at')->limit(3)->get(),
            'highlights' => Activity::published()->where('status', 'completed')->latest('activity_date')->limit(3)->get(),
            'events' => Event::published()->where('event_date', '>=', now())->orderBy('event_date')->limit(3)->get(),
            'announcements' => Announcement::published()->latest('published_at')->limit(3)->get(),
            'albums' => Gallery::published()->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function page(string $page): View
    {
        abort_unless(in_array($page, ['about', 'contact', 'privacy'], true), 404);

        return view('public.'.$page, ['member' => MemberProfile::first() ?? new MemberProfile]);
    }

    public function index(Request $request): View
    {
        $kind = $request->route('kind');
        $query = ContentType::model($kind)::published();
        $request->validate(['q' => ['nullable', 'string', 'max:150'], 'period' => ['nullable', 'in:upcoming,past']]);
        if ($search = $request->input('q')) {
            $query->where('title', 'like', '%'.$search.'%');
        }
        if ($kind === 'events') {
            $past = $request->input('period') === 'past';
            $query->where('event_date', $past ? '<' : '>=', now())->orderBy('event_date', $past ? 'desc' : 'asc');
        } else {
            $query->latest('published_at');
        }

        return view('public.index', ['kind' => $kind, 'items' => $query->paginate(9)->withQueryString()]);
    }

    public function show(Request $request, string $slug): View
    {
        $kind = $request->route('kind');
        $item = ContentType::model($kind)::published()->where('slug', $slug)->firstOrFail();
        if (in_array($kind, ['activities', 'gallery'], true)) {
            $item->load('media');
        }

        return view('public.show', compact('kind', 'item'));
    }

    public function sitemap(): Response
    {
        $urls = collect(['home', 'about', 'activities.index', 'events.index', 'announcements.index', 'gallery.index', 'contact', 'privacy'])
            ->map(fn ($name) => ['loc' => route($name), 'lastmod' => null]);
        foreach (ContentType::MODELS as $kind => $model) {
            foreach ($model::published()->get(['slug', 'updated_at']) as $item) {
                $urls->push(['loc' => route($kind.'.show', $item->slug), 'lastmod' => $item->updated_at->toAtomString()]);
            }
        }

        return response()->view('public.sitemap', compact('urls'))->header('Content-Type', 'application/xml');
    }
}
