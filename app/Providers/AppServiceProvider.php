<?php

namespace App\Providers;

use App\Models\AuditLog;
use App\Models\MemberProfile;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Gate::define('manage-branding', fn (User $user) => $user->isAdmin());
        Gate::define('delete-citizen-data', fn (User $user) => $user->isAdmin());
        Gate::define('delete-profile', fn (User $user) => $user->isAdmin());
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Event::listen(Login::class, function ($event) {
            AuditLog::record('staff.signed_in', $event->user);
        });
        Event::listen(Logout::class, function ($event) {
            if ($event->user) {
                AuditLog::record('staff.signed_out', $event->user);
            }
        });
        View::composer('*', function ($view) {
            $context = request()->attributes->get('website_context');
            if ($context === null) {
                $context = [
                    'profile' => MemberProfile::first() ?? new MemberProfile,
                    'branding' => Setting::branding(),
                ];
                request()->attributes->set('website_context', $context);
            }
            $view->with($context);
        });
        RateLimiter::for('citizen-submissions', fn (Request $request) => [
            Limit::perMinute(3)->by($request->ip()),
            Limit::perDay(20)->by($request->ip()),
        ]);
    }
}
