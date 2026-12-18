<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\CitizenRequest;
use App\Models\Event;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'New requests' => CitizenRequest::where('status', 'new')->count(),
                'In progress' => CitizenRequest::where('status', 'in_progress')->count(),
                'Resolved requests' => CitizenRequest::where('status', 'resolved')->count(),
                'Upcoming events' => Event::published()->where('event_date', '>=', now())->where('status', 'upcoming')->count(),
                'Published activities' => Activity::published()->count(),
            ],
            'recentRequests' => CitizenRequest::latest()->limit(5)->get(),
        ]);
    }
}
