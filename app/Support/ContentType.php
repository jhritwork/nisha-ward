<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\Gallery;

class ContentType
{
    public const MODELS = [
        'activities' => Activity::class,
        'events' => Event::class,
        'announcements' => Announcement::class,
        'gallery' => Gallery::class,
    ];

    public const LABELS = ['activities' => 'My Work', 'events' => 'Events', 'announcements' => 'Announcements', 'gallery' => 'Gallery'];

    public static function model(string $kind): string
    {
        abort_unless(isset(self::MODELS[$kind]), 404);

        return self::MODELS[$kind];
    }
}
