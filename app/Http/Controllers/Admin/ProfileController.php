<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveProfileRequest;
use App\Models\AuditLog;
use App\Models\MemberProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profile', ['member' => MemberProfile::first() ?? new MemberProfile]);
    }

    public function update(SaveProfileRequest $request): RedirectResponse
    {
        $member = MemberProfile::first() ?? new MemberProfile;
        $data = $request->safe()->except(['photo', 'remove_photo', 'banner', 'remove_banner']);
        $data['social_links'] = array_values(array_filter($data['social_links'] ?? []));
        $oldImages = [];
        $storedImages = [];
        try {
            foreach (['photo' => 'profile_photo', 'banner' => 'banner_image'] as $input => $field) {
                $oldImages[$field] = $member->$field;
                if ($request->boolean('remove_'.$input)) {
                    $data[$field] = null;
                }
                if ($request->hasFile($input)) {
                    $path = $request->file($input)->store($input === 'banner' ? 'profile/banners' : 'profile', 'public');
                    if ($path === false) {
                        throw new \RuntimeException('Unable to store the profile image.');
                    }
                    $data[$field] = $path;
                    $storedImages[] = $path;
                }
            }
            if ($request->boolean('remove_banner') && ! $request->hasFile('banner')) {
                $data['banner_alt'] = null;
            }
            DB::transaction(function () use ($member, $data) {
                $member->fill($data)->save();
                AuditLog::record('profile.updated', $member);
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($storedImages);
            throw $exception;
        }
        foreach ($oldImages as $field => $oldImage) {
            if ($oldImage && array_key_exists($field, $data) && $oldImage !== $data[$field]) {
                Storage::disk('public')->delete($oldImage);
            }
        }

        return back()->with('success', __('Member profile saved.'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Gate::authorize('delete-profile');
        $member = MemberProfile::firstOrFail();
        $request->validate(['confirm_delete' => ['required', 'accepted'], 'confirm_name' => ['required', Rule::in([$member->name])]]);
        DB::transaction(function () use ($member) {
            AuditLog::record('profile.deleted', $member);
            $member->delete();
        });
        Storage::disk('public')->delete(array_filter([$member->profile_photo, $member->banner_image]));

        return back()->with('success', __('Member profile removed. Branding and published portfolio records were not changed.'));
    }
}
