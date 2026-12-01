<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table(name: 'education')]
#[Fillable([
    'user_id',
    'institution',
    'institution_logo_url',
    'institution_url',
    'degree',
    'field_of_study',
    'location',
    'grade',
    'start_date',
    'end_date',
    'is_current',
    'description',
    'activities',
    'is_published',
    'sort_order',
])]
class Education extends Model
{
    use HasSortOrder, Publishable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
            'activities' => 'array',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the user that owns the education entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
