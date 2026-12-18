<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', strtolower($request->string('email')->toString()))->first();

            return $user && $user->isStaff()
                && Hash::check($request->input('password'), $user->password)
                ? $user : null;
        });
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email', '');

            return Limit::perMinute(5)->by((is_string($email) ? strtolower($email) : 'invalid').'|'.$request->ip());
        });
    }
}
