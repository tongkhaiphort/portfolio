<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait Publishable
{
    /**
     * Scope a query to only include published records.
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }
}
