<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'task_id',
    'user_id',
    'original_name',
    'disk',
    'path',
    'mime_type',
    'size_bytes',
    'source',
    'telegram_file_id',
])]
class TaskAttachment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'task_id' => 'integer',
            'user_id' => 'integer',
            'size_bytes' => 'integer',
        ];
    }

    /**
     * @var list<string>
     */
    protected $appends = ['download_url'];

    public function getDownloadUrlAttribute(): string
    {
        return '/api/attachments/'.$this->id;
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
