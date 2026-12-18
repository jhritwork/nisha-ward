<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CitizenRequest extends Model
{
    public const CATEGORIES = ['Road / pothole', 'Water supply', 'Street light', 'Garbage / cleanliness', 'Drainage', 'Park / public space', 'Other'];

    public const STATUSES = ['new', 'in_progress', 'resolved', 'closed'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['privacy_consent_at' => 'datetime', 'received_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function updates(): HasMany
    {
        return $this->hasMany(RequestUpdate::class)->orderByDesc('id');
    }
}
