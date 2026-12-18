<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['q' => ['nullable', 'string', 'max:150']]);
        $users = User::query()->when($request->input('q'), fn ($query, $search) => $query->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%')))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.form', ['staff' => new User]);
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['staff' => $user]);
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        $this->save($request, new User);

        return redirect()->route('admin.users.index')->with('success', __('Staff account created. Share access details through a secure channel.'));
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        $this->save($request, $user);

        return redirect()->route('admin.users.index')->with('success', __('Staff account updated.'));
    }

    private function save(SaveUserRequest $request, User $user): void
    {
        DB::transaction(function () use ($request, $user) {
            $admins = User::where('role', 'admin')->where('is_active', true)->lockForUpdate()->get();
            abort_unless($admins->contains('id', $request->user()->id), 403);
            if ($user->exists) {
                $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            }
            $removingAdmin = $request->input('role') !== 'admin' || ! $request->boolean('is_active');
            if ($user->id === $request->user()->id && $removingAdmin) {
                throw ValidationException::withMessages(['role' => __('You cannot deactivate or demote your own account.')]);
            }
            if ($user->exists && $user->isAdmin() && $removingAdmin && $admins->count() <= 1) {
                throw ValidationException::withMessages(['role' => __('At least one active admin must remain.')]);
            }
            $data = $request->safe()->except(['current_password', 'password', 'password_confirmation']);
            $data['is_active'] = $request->boolean('is_active');
            if ($request->filled('password')) {
                $data['password'] = $request->input('password');
                $data['remember_token'] = Str::random(60);
            }
            $user->forceFill($data)->save();
            if (! $user->wasRecentlyCreated && ($request->filled('password') || $user->wasChanged(['role', 'is_active']))) {
                DB::table('sessions')->where('user_id', $user->id)
                    ->when($user->id === $request->user()->id, fn ($query) => $query->where('id', '!=', $request->session()->getId()))->delete();
                if ($user->id === $request->user()->id) {
                    $request->session()->regenerate(true);
                }
            }
            AuditLog::record($user->wasRecentlyCreated ? 'staff.created' : 'staff.updated', $user);
        });
    }
}
