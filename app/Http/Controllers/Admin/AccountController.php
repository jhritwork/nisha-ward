<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.account', ['staff' => $request->user()]);
    }

    public function update(UpdateAccountRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->safe()->except(['current_password', 'password', 'password_confirmation']);
        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
            $data['remember_token'] = Str::random(60);
        }
        DB::transaction(function () use ($request, $user, $data) {
            $user->forceFill($data)->save();
            if ($request->filled('password')) {
                DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
            AuditLog::record('staff.account_updated', $user);
        });
        $request->session()->regenerate(true);

        return back()->with('success', __('Your account has been updated.'));
    }
}
