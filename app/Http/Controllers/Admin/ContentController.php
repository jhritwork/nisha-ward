<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveContentRequest;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\ContentType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function index(Request $request): View
    {
        $kind = $request->route('kind');
        $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $items = ContentType::model($kind)::query()
            ->when($request->input('q'), fn ($q, $search) => $q->where('title', 'like', '%'.$search.'%'))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.content.index', compact('kind', 'items'));
    }

    public function create(Request $request): View
    {
        $kind = $request->route('kind');
        $item = new (ContentType::model($kind));

        return view('admin.content.form', compact('kind', 'item'));
    }

    public function edit(Request $request, string $id): View
    {
        $kind = $request->route('kind');
        $item = ContentType::model($kind)::findOrFail($id);
        if (in_array($kind, ['activities', 'gallery'], true)) {
            $item->load('media');
        }

        return view('admin.content.form', compact('kind', 'item'));
    }

    public function store(SaveContentRequest $request): RedirectResponse
    {
        $kind = $request->route('kind');
        $item = new (ContentType::model($kind));
        $this->save($request, $item);

        return redirect()->route('admin.'.$kind.'.edit', $item->id)->with('success', $this->publicationMessage($item));
    }

    public function update(SaveContentRequest $request, string $id): RedirectResponse
    {
        $item = ContentType::model($request->route('kind'))::findOrFail($id);
        $this->save($request, $item);

        return back()->with('success', $this->publicationMessage($item));
    }

    private function publicationMessage(Model $item): string
    {
        return match ($item->publicationState()) {
            'Draft' => __('Saved as a draft. It is not visible on the public website.'),
            'Scheduled' => __('Scheduled. It will become public at the selected publication time.'),
            'Expired' => __('Saved, but the announcement has expired and is not public.'),
            default => __('Published. This update is now visible on the public website.'),
        };
    }

    public function preview(Request $request, string $id): Response
    {
        $kind = $request->route('kind');
        $item = ContentType::model($kind)::findOrFail($id);
        if (in_array($kind, ['activities', 'gallery'], true)) {
            $item->load('media');
        }

        return response()->view('public.show', ['kind' => $kind, 'item' => $item, 'preview' => true])
            ->header('Cache-Control', 'no-store, private')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function save(SaveContentRequest $request, Model $item): void
    {
        $data = $request->safe()->except(['publication_action', 'cover', 'remove_cover', 'images', 'new_media_alt', 'media_alt', 'media_order', 'remove_media', 'video_url', 'video_alt']);
        $timezone = Setting::branding()['timezone'];
        foreach (['published_at', 'event_date', 'expires_at'] as $date) {
            if (! empty($data[$date])) {
                $data[$date] = Carbon::createFromFormat('!Y-m-d\TH:i', $data[$date], $timezone)->utc();
            }
        }
        $data['is_published'] = $request->boolean('is_published');
        $removePaths = [];
        $newPaths = [];
        try {
            DB::transaction(function () use ($request, $item, $data, &$removePaths, &$newPaths) {
                if ($request->boolean('remove_cover') || $request->hasFile('cover')) {
                    if ($item->cover_image) {
                        $removePaths[] = $item->cover_image;
                    }
                    $data['cover_image'] = null;
                }
                if ($request->hasFile('cover')) {
                    $data['cover_image'] = $request->file('cover')->store('portfolio', 'public');
                    $newPaths[] = $data['cover_image'];
                }
                $item->fill($data)->save();
                if (in_array($request->route('kind'), ['activities', 'gallery'], true)) {
                    foreach ($item->media()->get() as $media) {
                        if (in_array($media->id, array_map('intval', $request->input('remove_media', [])), true)) {
                            if ($media->file_path) {
                                $removePaths[] = $media->file_path;
                            }
                            $media->delete();
                        } else {
                            $media->update([
                                'alt_text' => $request->input('media_alt.'.$media->id, $media->alt_text),
                                'sort_order' => $request->input('media_order.'.$media->id, $media->sort_order),
                            ]);
                        }
                    }
                    foreach ($request->file('images', []) as $index => $image) {
                        $path = $image->store('portfolio', 'public');
                        $newPaths[] = $path;
                        $item->media()->create(['file_path' => $path, 'alt_text' => $request->input('new_media_alt'), 'sort_order' => $index]);
                    }
                    if ($request->route('kind') === 'gallery' && $request->filled('video_url')) {
                        $item->media()->create(['media_type' => 'video_link', 'video_url' => $request->input('video_url'), 'alt_text' => $request->input('video_alt')]);
                    }
                }
                AuditLog::record($item->wasRecentlyCreated ? 'content.created' : 'content.updated', $item);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }
        Storage::disk('public')->delete($removePaths);
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        $request->validate(['confirm_delete' => ['required', 'accepted']]);
        $kind = $request->route('kind');
        $item = ContentType::model($kind)::findOrFail($id);
        DB::transaction(function () use ($item) {
            $item->delete();
            AuditLog::record('content.archived', $item);
        });

        return redirect()->route('admin.'.$kind.'.index')->with('success', __('Content archived and removed from the public website.'));
    }
}
