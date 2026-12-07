<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'month',
    'overall_rating',
    'pillar_ratings',
    'reflection',
    'recorded_summary',
    'recorded_at',
])]
class MonthlyReview extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'overall_rating' => 'integer',
            'pillar_ratings' => 'array',
            'recorded_summary' => 'array',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns this monthly review.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
