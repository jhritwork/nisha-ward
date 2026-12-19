<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveBrandingRequest;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('manage-branding');

        return view('admin.settings', ['settings' => Setting::branding()]);
    }

    public function update(SaveBrandingRequest $request): RedirectResponse
    {
        $data = array_replace(Setting::branding(), $request->safe()->except(['party_logo', 'site_logo', 'favicon', 'leadership_banner', 'remove_party_logo', 'remove_site_logo', 'remove_favicon', 'remove_leadership_banner']));
        $data['show_party'] = $request->boolean('show_party');
        $removePaths = [];
        $newPaths = [];
        try {
            foreach (['party_logo', 'site_logo', 'favicon', 'leadership_banner'] as $field) {
                $oldPath = $data[$field];
                if ($request->boolean('remove_'.$field)) {
                    $data[$field] = null;
                }
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store('branding', 'public');
                    if ($path === false) {
                        throw new \RuntimeException('Unable to store the branding image.');
                    }
                    $data[$field] = $path;
                    $newPaths[] = $path;
                }
                if ($request->boolean('remove_leadership_banner') && ! $request->hasFile('leadership_banner')) {
                    $data['leadership_banner_alt'] = null;
                }
                if ($oldPath && $oldPath !== $data[$field]) {
                    $removePaths[] = $oldPath;
                }
            }
            DB::transaction(function () use ($data) {
                $setting = Setting::updateOrCreate(['key' => 'branding'], ['value' => $data]);
                AuditLog::record('branding.updated', $setting);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($newPaths);
            throw $exception;
        }
        Storage::disk('public')->delete($removePaths);

        return back()->with('success', __('Website branding saved.'));
    }
}
