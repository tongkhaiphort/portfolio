<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'chat_id',
    'telegram_user_id',
    'telegram_username',
    'first_name',
    'link_token',
    'link_token_expires_at',
    'is_active',
    'notify_new_contact',
    'notify_deadlines',
    'notify_daily_summary',
    'last_interaction_at',
    'last_notified_at',
])]
class TelegramConnection extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_token_expires_at' => 'datetime',
            'is_active' => 'boolean',
            'notify_new_contact' => 'boolean',
            'notify_deadlines' => 'boolean',
            'notify_daily_summary' => 'boolean',
            'last_interaction_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns this Telegram connection.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Determine whether a chat ID is bound and active.
     */
    public function isLinked(): bool
    {
        return ! empty($this->chat_id) && $this->is_active;
    }
}
