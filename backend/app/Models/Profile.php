<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'full_name',
    'headline',
    'tagline',
    'bio',
    'avatar_url',
    'cover_image_url',
    'resume_url',
    'email',
    'phone',
    'location',
    'website_url',
    'github_url',
    'linkedin_url',
    'twitter_url',
    'social_links',
    'availability_status',
    'years_of_experience',
    'is_public',
])]
class Profile extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'years_of_experience' => 'integer',
            'is_public' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include public profiles.
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }
}
