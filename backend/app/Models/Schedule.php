<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'subtitle',
    'schedule_group',
    'day_of_week',
    'start_time',
    'end_time',
    'location',
    'instructor',
    'category',
    'color',
    'spans_all_days',
    'specific_date',
    'notes',
    'is_active',
    'sort_order',
])]
class Schedule extends Model
{
    use HasSortOrder;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'spans_all_days' => 'boolean',
            'specific_date' => 'date:Y-m-d',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the user that owns the schedule block.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only active schedule items.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
