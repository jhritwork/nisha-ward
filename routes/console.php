<?php

use App\Support\PortfolioBackup;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('backup.enabled')
    && is_string(config('backup.password'))
    && strlen(config('backup.password')) >= 16) {
    Schedule::command('portfolio:backup')->daily()->withoutOverlapping()
        ->when(fn (): bool => app(PortfolioBackup::class)->retentionDays() !== null);
}
