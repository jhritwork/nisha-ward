<?php

namespace App\Models\Concerns;

use App\Models\Announcement;
use Illuminate\Database\Eloquent\Builder;

trait HasPublication
{
    public function publicationState(): string
    {
        if (! $this->is_published || ! $this->published_at) {
            return 'Draft';
        }
        if ($this->published_at->isFuture()) {
            return 'Scheduled';
        }
        if ($this instanceof Announcement && $this->expires_at && $this->expires_at->lessThanOrEqualTo(now())) {
            return 'Expired';
        }

        return 'Published';
    }

    public function scopePublished(Builder $query): Builder
    {
        $query->where('is_published', true)->whereNotNull('published_at')->where('published_at', '<=', now());
        if ($this instanceof Announcement) {
            $query->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
        }

        return $query;
    }
}
