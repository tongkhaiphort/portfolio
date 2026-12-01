<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'company',
    'company_logo_url',
    'company_url',
    'position',
    'employment_type',
    'location',
    'work_mode',
    'start_date',
    'end_date',
    'is_current',
    'description',
    'highlights',
    'tech_stack',
    'is_published',
    'sort_order',
])]
class Experience extends Model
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
            'highlights' => 'array',
            'tech_stack' => 'array',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Get the user that owns the experience entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
