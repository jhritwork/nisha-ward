<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function branding(): array
    {
        return array_replace([
            'party_name' => 'Bharatiya Janata Party',
            'party_abbreviation' => 'BJP',
            'show_party' => true,
            'primary_color' => '#C64F00',
            'secondary_color' => '#176B3A',
            'accent_color' => '#FFB347',
            'site_title' => 'Ward Member',
            'party_logo' => null,
            'site_logo' => null,
            'favicon' => null,
            'leadership_banner' => null,
            'leadership_banner_alt' => null,
            'timezone' => 'Asia/Kolkata',
        ], static::where('key', 'branding')->value('value') ?? []);
    }
}
