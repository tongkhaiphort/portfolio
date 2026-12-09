<?php

namespace App\Services;

use App\Models\MonthlyReview;
use App\Models\Task;
use App\Models\TaskAttachment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class TaskService
{
    /**
     * Statuses representing completed tasks.
     *
     * @var list<string>
     */
    public const DONE_STATUSES = ['done', 'completed'];

    /**
     * Statuses excluded from active task views.
     *
     * @var list<string>
     */
    public const INACTIVE_STATUSES = ['done', 'completed', 'cancelled'];

    /**
     * Valid recurring task intervals.
     *
     * @var list<string>
     */
    public const VALID_RECURRENCE_RULES = ['daily', 'weekdays', 'weekly', 'monthly'];

    /**
     * Create a new task and synchronize completion timestamps consistently.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createTask(int $userId, array $attributes): Task
    {
        $payload = $attributes;
        $payload['user_id'] = $userId;
        $payload = $this->syncCompletedAt($payload);

        return Task::create($payload)->refresh();
    }

    /**
     * Update an existing task and synchronize completion timestamps.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateTask(Task $task, array $attributes): Task
    {
        $payload = $this->syncCompletedAt($attributes, $task);
        $task->update($payload);

        return $task->refresh();
    }

    /**
     * Toggle a task between `todo` and `done`.
     */
    public function toggleComplete(Task $task): Task
    {
        $isCurrentlyDone = in_array($task->status, self::DONE_STATUSES, true);

        $task->update([
            'status' => $isCurrentlyDone ? 'todo' : 'done',
            'completed_at' => $isCurrentlyDone ? null : now(),
        ]);

        return $task->refresh();
    }

    /**
     * Complete a task and automatically spawn the next occurrence if it is recurring.
     *
     * @return array{completed: Task, next_recurring: ?Task}
     */
    public function completeAndAdvanceRecurrence(Task $task): array
    {
        $task->update([
            'status' => 'done',
            'completed_at' => now(),
        ]);
        $completed = $task->refresh();

        $nextRecurring = null;
        if ($completed->is_recurring && $completed->recurrence_rule) {
            $nextDate = $this->computeNextRecurrenceDate(
                $completed->due_date ? CarbonImmutable::parse($completed->due_date) : null,
                (string) $completed->recurrence_rule
            );

            $nextRecurring = Task::create([
                'user_id' => $completed->user_id,
                'category_id' => $completed->category_id,
                'goal_id' => $completed->goal_id,
                'project_id' => $completed->project_id,
                'title' => $completed->title,
                'description' => $completed->description,
                'status' => 'todo',
                'priority' => $completed->priority,
                'due_date' => $nextDate->toDateString(),
                'due_time' => $completed->due_time,
                'estimated_minutes' => $completed->estimated_minutes,
                'tags' => $completed->tags,
                'is_recurring' => true,
                'recurrence_rule' => $completed->recurrence_rule,
            ])->refresh();
        }

        return [
            'completed' => $completed,
            'next_recurring' => $nextRecurring,
        ];
    }

    public function startTask(Task $task): Task
    {
        $task->update([
            'status' => 'in_progress',
            'completed_at' => null,
        ]);

        return $task->refresh();
    }

    public function rescheduleTask(Task $task, ?string $dueDate): Task
    {
        $task->update(['due_date' => $dueDate]);

        return $task->refresh();
    }

    public function setRecurrence(Task $task, ?string $rule): Task
    {
        if ($rule === null) {
            $task->update([
                'is_recurring' => false,
                'recurrence_rule' => null,
            ]);
        } else {
            $task->update([
                'is_recurring' => true,
                'recurrence_rule' => $rule,
                'due_date' => $task->due_date ?? CarbonImmutable::today()->toDateString(),
            ]);
        }

        return $task->refresh();
    }

    public function setReminder(Task $task, string $dueDate, string $dueTime): Task
    {
        $task->update([
            'due_date' => $dueDate,
            'due_time' => $dueTime,
        ]);

        return $task->refresh();
    }

    public function deleteTask(Task $task): void
    {
        $this->purgeAttachmentFilesForTaskIds([$task->id]);
        $task->delete();
        $this->syncAutoIncrementSequence();
    }

    private function attachmentDisk(): string
    {
        return (string) config('filesystems.default', 'local') ?: 'local';
    }

    public function storeAttachmentFromUploadedFile(Task $task, UploadedFile $file, int $userId): TaskAttachment
    {
        $disk = $this->attachmentDisk();
        $originalName = $this->sanitizeAttachmentFilename($file->getClientOriginalName() ?: 'document');
        $storageName = Str::uuid()->toString().'_'.$originalName;
        $storedPath = $file->storeAs("task-attachments/{$task->id}", $storageName, $disk);

        return TaskAttachment::create([
            'task_id' => $task->id,
            'user_id' => $userId,
            'original_name' => $originalName,
            'disk' => $disk,
            'path' => (string) $storedPath,
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'size_bytes' => $file->getSize() ?: strlen((string) @file_get_contents($file->getRealPath())),
            'source' => 'web',
        ])->refresh();
    }

    public function storeAttachmentFromBytes(
        Task $task,
        int $userId,
        string $originalName,
        string $bytes,
        ?string $mimeType = null,
        string $source = 'telegram',
        ?string $telegramFileId = null,
    ): TaskAttachment {
        $disk = $this->attachmentDisk();
        $safeName = $this->sanitizeAttachmentFilename($originalName);
        $path = "task-attachments/{$task->id}/".Str::uuid()->toString().'_'.$safeName;

        Storage::disk($disk)->put($path, $bytes);

        return TaskAttachment::create([
            'task_id' => $task->id,
            'user_id' => $userId,
            'original_name' => $safeName,
            'disk' => $disk,
            'path' => $path,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($bytes),
            'source' => $source,
            'telegram_file_id' => $telegramFileId,
        ])->refresh();
    }

    public function deleteAttachment(TaskAttachment $attachment): void
    {
        if ($attachment->path !== '' && Storage::disk($attachment->disk)->exists($attachment->path)) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }

        $attachment->delete();
    }

    /**
     * @param  list<int>  $taskIds
     */
    private function purgeAttachmentFilesForTaskIds(array $taskIds): void
    {
        if ($taskIds === []) {
            return;
        }

        $attachments = TaskAttachment::query()->whereIn('task_id', $taskIds)->get();
        foreach ($attachments as $attachment) {
            if ($attachment->path !== '' && Storage::disk($attachment->disk)->exists($attachment->path)) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }
        }
    }

    private function sanitizeAttachmentFilename(string $rawName): string
    {
        $base = basename(str_replace('\\', '/', trim($rawName)));
        $clean = preg_replace('/[^A-Za-z0-9._-]+/', '_', $base) ?: 'document';

        return mb_substr(ltrim($clean, '.'), 0, 180) ?: 'document';
    }

    /**
     * Delete completed tasks older than $graceMinutes while preserving them in MonthlyReview snapshots,
     * and reset the tasks sequence whenever the table becomes empty or tail tasks are cleared.
     */
    public function pruneExpiredCompletedTasks(int $graceMinutes = 5): int
    {
        $cutoff = now()->subMinutes(max(1, $graceMinutes));

        $expired = Task::query()
            ->whereIn('status', self::DONE_STATUSES)
            ->whereNotNull('completed_at')
            ->where('completed_at', '<=', $cutoff)
            ->get();

        if ($expired->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($expired): void {
            $grouped = $expired->groupBy(function (Task $task): string {
                $month = $task->completed_at
                    ? CarbonImmutable::parse($task->completed_at)->format('Y-m')
                    : now()->format('Y-m');

                return "{$task->user_id}|{$month}";
            });

            foreach ($grouped as $key => $batch) {
                [$userIdStr, $month] = explode('|', $key, 2);
                $userId = (int) $userIdStr;

                $review = MonthlyReview::query()
                    ->where('user_id', $userId)
                    ->where('month', $month)
                    ->first();

                $summary = is_array($review?->recorded_summary) ? $review->recorded_summary : [];
                $existingItems = is_array($summary['items'] ?? null) ? $summary['items'] : [];
                $byId = [];

                foreach ($existingItems as $item) {
                    if (is_array($item) && isset($item['id'])) {
                        $byId[(int) $item['id']] = $item;
                    }
                }

                foreach ($batch as $task) {
                    $hashTag = '';
                    if (is_array($task->tags)) {
                        foreach ($task->tags as $tag) {
                            if (is_string($tag) && str_starts_with($tag, '#')) {
                                $hashTag = $tag;
                                break;
                            }
                        }
                    }

                    $byId[$task->id] = [
                        'id' => $task->id,
                        'title' => $task->title,
                        'status' => 'done',
                        'priority' => $task->priority,
                        'category_tag' => $hashTag ?: ($task->category?->name ? '#'.$task->category->name : ''),
                        'date' => $task->due_date?->toDateString() ?? $task->completed_at?->toDateString(),
                        'completed_at' => $task->completed_at?->toIso8601String(),
                        'isArchivedSnapshotOnly' => true,
                    ];
                }

                $summary['items'] = array_values($byId);

                MonthlyReview::updateOrCreate(
                    ['user_id' => $userId, 'month' => $month],
                    [
                        'recorded_summary' => $summary,
                        'recorded_at' => $review?->recorded_at ?? now(),
                    ]
                );
            }

            $this->purgeAttachmentFilesForTaskIds($expired->pluck('id')->all());
            Task::query()->whereIn('id', $expired->pluck('id')->all())->delete();
        });

        $this->syncAutoIncrementSequence();

        return $expired->count();
    }

    /**
     * Compact a user's remaining task IDs sequentially from #1 upward, preserving child FKs cleanly.
     */
    public function resequenceIdsForUser(int $userId): int
    {
        $userTasks = DB::table('tasks')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        if ($userTasks->isEmpty()) {
            $this->syncAutoIncrementSequence();

            return 0;
        }

        $otherIds = array_flip(
            DB::table('tasks')->where('user_id', '!=', $userId)->pluck('id')->all()
        );

        $moves = [];
        $nextTarget = 1;
        foreach ($userTasks as $row) {
            while (isset($otherIds[$nextTarget])) {
                $nextTarget++;
            }
            if ((int) $row->id !== $nextTarget) {
                $moves[] = ['row' => $row, 'old' => (int) $row->id, 'new' => $nextTarget];
            }
            $nextTarget++;
        }

        if ($moves === []) {
            $this->syncAutoIncrementSequence();

            return 0;
        }

        DB::transaction(function () use ($moves): void {
            $maxId = (int) (DB::table('tasks')->max('id') ?? 0);
            $tempBase = $maxId + 10000;

            // Phase 1: copy moving rows to safe non-conflicting temporary IDs and repoint FKs
            foreach ($moves as $idx => $move) {
                $tempId = $tempBase + $idx;
                $data = (array) $move['row'];
                $data['id'] = $tempId;
                DB::table('tasks')->insert($data);
                DB::table('subtasks')->where('task_id', $move['old'])->update(['task_id' => $tempId]);
                DB::table('notes')->where('task_id', $move['old'])->update(['task_id' => $tempId]);
                DB::table('task_attachments')->where('task_id', $move['old'])->update(['task_id' => $tempId]);
                $moves[$idx]['temp'] = $tempId;
            }

            // Delete original rows
            DB::table('tasks')->whereIn('id', array_column($moves, 'old'))->delete();

            // Phase 2: copy from temp IDs into clean sequential 1..N target IDs
            foreach ($moves as $move) {
                $data = (array) $move['row'];
                $data['id'] = $move['new'];
                DB::table('tasks')->insert($data);
                DB::table('subtasks')->where('task_id', $move['temp'])->update(['task_id' => $move['new']]);
                DB::table('notes')->where('task_id', $move['temp'])->update(['task_id' => $move['new']]);
                DB::table('task_attachments')->where('task_id', $move['temp'])->update(['task_id' => $move['new']]);
            }

            // Delete temporary rows
            DB::table('tasks')->whereIn('id', array_column($moves, 'temp'))->delete();
        });

        $this->syncAutoIncrementSequence();

        return count($moves);
    }

    /**
     * Synchronize the `tasks.id` auto-increment sequence to `MAX(id) + 1` (back to `1` when empty).
     */
    public function syncAutoIncrementSequence(): void
    {
        try {
            $maxId = (int) (DB::table('tasks')->max('id') ?? 0);
            $driver = DB::getDriverName();

            if ($driver === 'pgsql') {
                if ($maxId === 0) {
                    DB::statement("SELECT setval(pg_get_serial_sequence('tasks', 'id'), 1, false)");
                } else {
                    DB::statement("SELECT setval(pg_get_serial_sequence('tasks', 'id'), ?, true)", [$maxId]);
                }
            } elseif ($driver === 'sqlite') {
                $hasSeq = DB::selectOne("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'sqlite_sequence'");
                if ($hasSeq) {
                    DB::statement("UPDATE sqlite_sequence SET seq = ? WHERE name = 'tasks'", [$maxId]);
                }
            }
        } catch (Throwable) {
            // Sequence maintenance should never break task deletion if restricted.
        }
    }

    public function findOwned(int $userId, int $taskId): ?Task
    {
        if ($taskId <= 0) {
            return null;
        }

        return Task::query()->where('user_id', $userId)->find($taskId);
    }

    public function findByIdOrKeyword(int $userId, string $needle): ?Task
    {
        $trimmed = trim($needle);
        if ($trimmed === '') {
            return null;
        }

        $idCandidate = ltrim($trimmed, '#');
        if (ctype_digit($idCandidate)) {
            $byId = $this->findOwned($userId, (int) $idCandidate);
            if ($byId) {
                return $byId;
            }
        }

        return Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->whereRaw('LOWER(title) LIKE ?', ['%'.mb_strtolower($trimmed).'%'])
            ->latest('id')
            ->first();
    }

    /**
     * @return Collection<int, Task>
     */
    public function activeTasksForUser(int $userId, int $limit = 12): Collection
    {
        return Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->withCount('attachments')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END, due_date ASC')
            ->limit($limit)
            ->get();
    }

    public function activeTasksCount(int $userId): int
    {
        return Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->count();
    }

    /**
     * @return Collection<int, Task>
     */
    public function tomorrowTasksForUser(int $userId, CarbonImmutable $tomorrow, int $limit = 10): Collection
    {
        return Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->withCount('attachments')
            ->whereDate('due_date', $tomorrow->toDateString())
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderBy('due_time')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Task>
     */
    public function weekTasksForUser(int $userId, CarbonImmutable $weekStart, CarbonImmutable $weekEnd): Collection
    {
        return Task::query()
            ->where('user_id', $userId)
            ->withCount('attachments')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $weekStart->toDateString())
            ->whereDate('due_date', '<=', $weekEnd->toDateString())
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->get();
    }

    /**
     * @return Collection<int, Task>
     */
    public function overdueTasksForUser(int $userId, CarbonImmutable $today, int $limit = 10): Collection
    {
        return Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->withCount('attachments')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today->toDateString())
            ->orderBy('due_date')
            ->limit($limit)
            ->get();
    }

    /**
     * Retrieve tasks due or completed within a month using PostgreSQL-safe date bounds.
     *
     * @return Collection<int, Task>
     */
    public function tasksForMonth(int $userId, CarbonImmutable $monthStart): Collection
    {
        $monthEnd = $monthStart->endOfMonth();
        $dateFrom = $monthStart->toDateString();
        $dateTo = $monthEnd->toDateString();
        $tsFrom = $monthStart->startOfDay()->toDateTimeString();
        $tsTo = $monthEnd->endOfDay()->toDateTimeString();

        return Task::query()
            ->where('user_id', $userId)
            ->where(function ($q) use ($dateFrom, $dateTo, $tsFrom, $tsTo): void {
                $q->whereBetween('due_date', [$dateFrom, $dateTo])
                    ->orWhereBetween('completed_at', [$tsFrom, $tsTo]);
            })
            ->get();
    }

    /**
     * Aggregate live productivity and pillar progress stats from PostgreSQL/SQLite.
     *
     * @return array{
     *     done_today: int,
     *     due_today_open: int,
     *     done_week: int,
     *     total_active: int,
     *     overdue_count: int,
     *     total_done_all_time: int,
     *     streak_days: int,
     *     month_tasks: Collection<int, Task>
     * }
     */
    public function progressStatsForUser(int $userId, CarbonImmutable $today): array
    {
        $weekStart = $today->startOfWeek();
        $monthStart = $today->startOfMonth();

        $doneToday = Task::query()
            ->where('user_id', $userId)
            ->whereIn('status', self::DONE_STATUSES)
            ->whereDate('completed_at', $today->toDateString())
            ->count();

        $dueTodayOpen = Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->whereDate('due_date', $today->toDateString())
            ->count();

        $doneWeek = Task::query()
            ->where('user_id', $userId)
            ->whereIn('status', self::DONE_STATUSES)
            ->whereDate('completed_at', '>=', $weekStart->toDateString())
            ->count();

        $totalActive = $this->activeTasksCount($userId);

        $overdueCount = Task::query()
            ->where('user_id', $userId)
            ->whereNotIn('status', self::INACTIVE_STATUSES)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today->toDateString())
            ->count();

        $totalDoneAllTime = Task::query()
            ->where('user_id', $userId)
            ->whereIn('status', self::DONE_STATUSES)
            ->count();

        return [
            'done_today' => $doneToday,
            'due_today_open' => $dueTodayOpen,
            'done_week' => $doneWeek,
            'total_active' => $totalActive,
            'overdue_count' => $overdueCount,
            'total_done_all_time' => $totalDoneAllTime,
            'streak_days' => $this->calculateCompletionStreakDays($userId, $today),
            'month_tasks' => $this->tasksForMonth($userId, $monthStart),
        ];
    }

    public function computeNextRecurrenceDate(?CarbonImmutable $baseDate, string $rule): CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $anchor = ($baseDate && $baseDate->greaterThan($today)) ? $baseDate : $today;

        return match (mb_strtolower($rule)) {
            'weekly' => $anchor->addWeek(),
            'monthly' => $anchor->addMonth(),
            'weekdays' => (function () use ($anchor): CarbonImmutable {
                $next = $anchor->addDay();
                while ($next->isWeekend()) {
                    $next = $next->addDay();
                }

                return $next;
            })(),
            default => $anchor->addDay(),
        };
    }

    private function calculateCompletionStreakDays(int $userId, CarbonImmutable $today): int
    {
        $dates = Task::query()
            ->where('user_id', $userId)
            ->whereIn('status', self::DONE_STATUSES)
            ->whereNotNull('completed_at')
            ->orderByDesc('completed_at')
            ->limit(120)
            ->pluck('completed_at')
            ->map(fn ($dt) => CarbonImmutable::parse($dt)->toDateString())
            ->unique()
            ->flip();

        if ($dates->isEmpty()) {
            return 0;
        }

        $cursor = $dates->has($today->toDateString()) ? $today : $today->subDay();
        $streak = 0;

        while ($dates->has($cursor->toDateString())) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /**
     * Synchronize `completed_at` when status enters or leaves a finished state.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function syncCompletedAt(array $attributes, ?Task $existing = null): array
    {
        if (! array_key_exists('status', $attributes)) {
            return $attributes;
        }

        if (in_array($attributes['status'], self::DONE_STATUSES, true)) {
            $attributes['completed_at'] ??= $existing?->completed_at ?? now();
        } elseif (! array_key_exists('completed_at', $attributes)) {
            $attributes['completed_at'] = null;
        }

        return $attributes;
    }
}
