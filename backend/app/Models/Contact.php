<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'name',
    'email',
    'phone',
    'company',
    'subject',
    'message',
    'status',
    'ip_address',
    'user_agent',
    'read_at',
    'replied_at',
    'admin_notes',
])]
class Contact extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    /**
     * Get the portfolio owner receiving the contact message.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include unread contact messages.
     */
    public function scopeUnread(Builder $query): void
    {
        $query->where('status', 'unread')->whereNull('read_at');
    }
}
