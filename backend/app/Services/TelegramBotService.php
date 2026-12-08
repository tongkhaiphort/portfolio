<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\MonthlyReview;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TelegramConnection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class TelegramBotService
{
    public function isConfigured(): bool
    {
        return trim((string) config('services.telegram.bot_token')) !== '';
    }

    public function botUsername(): ?string
    {
        $username = trim((string) config('services.telegram.bot_username'), " \t\n\r\0\x0B@");

        return $username !== '' ? $username : null;
    }

    public function botTimezone(): string
    {
        $tz = trim((string) config('services.telegram.timezone', config('app.timezone', 'UTC')));

        return in_array($tz, timezone_identifiers_list(), true) ? $tz : 'UTC';
    }

    public function nowInBotTimezone(): CarbonImmutable
    {
        return CarbonImmutable::now($this->botTimezone());
    }

    public function resolveChatIdForUser(User $user): ?string
    {
        $connection = $user->telegramConnection;
        if ($connection && $connection->isLinked()) {
            return (string) $connection->chat_id;
        }

        $fallback = trim((string) config('services.telegram.default_chat_id'));

        return $fallback !== '' ? $fallback : null;
    }

    /**
     * Send an HTML-formatted message to a Telegram chat.
     *
     * @param  array<string, mixed>  $options
     */
    public function sendMessage(string|int $chatId, string $text, array $options = []): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $payload = array_merge([
            'chat_id' => (string) $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ], $options);

        $result = $this->callMethod('sendMessage', $payload);

        return (bool) ($result['ok'] ?? false);
    }

    public function sendDocument(string|int $chatId, string $disk, string $path, string $filename, ?string $caption = null): bool
    {
        $token = trim((string) config('services.telegram.bot_token'));
        if ($token === '' || ! Storage::disk($disk)->exists($path)) {
            return false;
        }

        $baseUrl = rtrim((string) config('services.telegram.api_base', 'https://api.telegram.org'), '/');
        $url = "{$baseUrl}/bot{$token}/sendDocument";
        $payload = ['chat_id' => (string) $chatId];
        if ($caption !== null && $caption !== '') {
            $payload['caption'] = mb_substr($caption, 0, 1024);
            $payload['parse_mode'] = 'HTML';
        }

        try {
            $bytes = Storage::disk($disk)->get($path);
            $response = Http::timeout(25)
                ->attach('document', $bytes, $filename)
                ->post($url, $payload);

            $data = $response->json();

            return (bool) ($data['ok'] ?? $response->successful());
        } catch (Throwable $e) {
            Log::warning('Telegram sendDocument failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function downloadTelegramFile(string $fileId): ?string
    {
        $token = trim((string) config('services.telegram.bot_token'));
        if ($token === '' || trim($fileId) === '') {
            return null;
        }

        $meta = $this->callMethod('getFile', ['file_id' => $fileId], 'get');
        $filePath = trim((string) ($meta['result']['file_path'] ?? ''));
        if (empty($meta['ok']) || $filePath === '') {
            return null;
        }

        $baseUrl = rtrim((string) config('services.telegram.api_base', 'https://api.telegram.org'), '/');
        $downloadUrl = "{$baseUrl}/file/bot{$token}/".ltrim($filePath, '/');

        try {
            $response = Http::timeout(25)->get($downloadUrl);

            return $response->successful() ? $response->body() : null;
        } catch (Throwable $e) {
            Log::warning('Telegram downloadTelegramFile failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, ?string $text = null): void
    {
        if (! $this->isConfigured() || $callbackQueryId === '') {
            return;
        }

        $payload = ['callback_query_id' => $callbackQueryId];
        if ($text !== null && $text !== '') {
            $payload['text'] = mb_substr($text, 0, 180);
        }

        $this->callMethod('answerCallbackQuery', $payload);
    }

    /**
     * Register bot commands with Telegram's command menu.
     *
     * @return array<string, mixed>
     */
    public function syncBotCommands(): array
    {
        return $this->callMethod('setMyCommands', [
            'commands' => [
                ['command' => 'start', 'description' => '🤖 Start your PO assistant'],
                ['command' => 'help', 'description' => '📖 Show available commands'],
                ['command' => 'add', 'description' => '➕ Add a single task'],
                ['command' => 'addmany', 'description' => '📝 Add multiple tasks'],
                ['command' => 'plan', 'description' => '📅 Create daily weekly or monthly plans'],
                ['command' => 'today', 'description' => "☀️ View today's tasks"],
                ['command' => 'tomorrow', 'description' => "🌤️ View tomorrow's tasks"],
                ['command' => 'week', 'description' => '🗓️ View weekly tasks'],
                ['command' => 'month', 'description' => '📆 View monthly tasks'],
                ['command' => 'tasks', 'description' => '📋 View all tasks'],
                ['command' => 'done', 'description' => '✅ Complete a task'],
                ['command' => 'edit', 'description' => '✏️ Edit a task'],
                ['command' => 'delete', 'description' => '🗑️ Delete a task'],
                ['command' => 'progress', 'description' => '📊 View productivity progress'],
                ['command' => 'overdue', 'description' => '⚠️ View overdue tasks'],
                ['command' => 'reschedule', 'description' => '🔄 Change task dates'],
                ['command' => 'repeat', 'description' => '🔁 Create recurring tasks'],
                ['command' => 'remind', 'description' => '🔔 Set task reminders'],
                ['command' => 'settings', 'description' => '⚙️ Configure notification settings'],
                ['command' => 'cancel', 'description' => '❌ Cancel current operation'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getMe(): array
    {
        return $this->callMethod('getMe', [], 'get');
    }

    /**
     * @return array<string, mixed>
     */
    public function getWebhookInfo(): array
    {
        return $this->callMethod('getWebhookInfo', [], 'get');
    }

    /**
     * @return array<string, mixed>
     */
    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
        ];
        if ($secretToken !== null && $secretToken !== '') {
            $payload['secret_token'] = $secretToken;
        }

        $response = $this->callMethod('setWebhook', $payload);
        if (! empty($response['ok'])) {
            $this->syncBotCommands();
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteWebhook(bool $dropPending = false): array
    {
        return $this->callMethod('deleteWebhook', [
            'drop_pending_updates' => $dropPending,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUpdates(int $offset = 0, int $timeout = 10): array
    {
        return $this->callMethod('getUpdates', [
            'offset' => $offset,
            'timeout' => $timeout,
            'allowed_updates' => ['message', 'callback_query'],
        ], 'post', max(5, $timeout + 10));
    }

    /**
     * Send an instant Telegram alert when a visitor submits the Public Portfolio contact form.
     */
    public function notifyNewContact(Contact $contact): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $user = $contact->user ?? User::query()->first();
        if (! $user) {
            return false;
        }

        $connection = $user->telegramConnection;
        if ($connection && $connection->chat_id && (! $connection->is_active || ! $connection->notify_new_contact)) {
            return false;
        }

        $chatId = $this->resolveChatIdForUser($user);
        if ($chatId === null) {
            return false;
        }

        $name = $this->escape((string) $contact->name);
        $email = $this->escape((string) $contact->email);
        $company = $contact->company ? ' · '.$this->escape((string) $contact->company) : '';
        $subject = $this->escape((string) ($contact->subject ?: 'Portfolio Inquiry'));
        $preview = $this->escape(mb_strimwidth((string) $contact->message, 0, 420, '...'));

        $text = implode("\n", [
            '📬 <b>New Portfolio Inquiry</b>',
            "<b>From:</b> {$name}{$company}",
            "<b>Email:</b> {$email}",
            "<b>Subject:</b> {$subject}",
            '',
            "<i>{$preview}</i>",
        ]);

        $sent = $this->sendMessage($chatId, $text, [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => '✅ Mark as Read', 'callback_data' => "contact_read:{$contact->id}"],
                        ['text' => '📥 Open Inbox', 'callback_data' => 'nav:inbox'],
                    ],
                ],
            ],
        ]);

        if ($sent && $connection) {
            $connection->forceFill(['last_notified_at' => now()])->save();
        }

        return $sent;
    }

    /**
     * Dispatch 20-minute-before notifications across all linked active Telegram users.
     */
    public function dispatchDueSoonReminders(int $leadMinutes = 20): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $connections = TelegramConnection::query()
            ->with('user')
            ->where('is_active', true)
            ->where('notify_deadlines', true)
            ->whereNotNull('chat_id')
            ->get();

        $totalSent = 0;
        foreach ($connections as $connection) {
            if (! $connection->user) {
                continue;
            }
            $totalSent += $this->sendUpcomingTimeRemindersForUser($connection->user, $leadMinutes);
        }

        return $totalSent;
    }

    /**
     * Notify the user on Telegram for any active tasks starting within the next $leadMinutes (default 20 min).
     */
    public function sendUpcomingTimeRemindersForUser(User $user, int $leadMinutes = 20): int
    {
        if (! $this->isConfigured()) {
            return 0;
        }

        $connection = $user->telegramConnection;
        if ($connection && $connection->chat_id && (! $connection->is_active || ! $connection->notify_deadlines)) {
            return 0;
        }

        $chatId = $this->resolveChatIdForUser($user);
        if ($chatId === null) {
            return 0;
        }

        $tz = $this->botTimezone();
        $now = CarbonImmutable::now($tz);
        $leadSeconds = max(60, $leadMinutes * 60);

        $candidates = Task::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['done', 'completed', 'cancelled'])
            ->whereNotNull('due_date')
            ->whereNotNull('due_time')
            ->whereDate('due_date', '>=', $now->subDay()->toDateString())
            ->whereDate('due_date', '<=', $now->addDay()->toDateString())
            ->orderBy('due_date')
            ->orderBy('due_time')
            ->get();

        $sentCount = 0;
        foreach ($candidates as $task) {
            $timePart = substr((string) $task->due_time, 0, 8);
            if ($timePart === '') {
                continue;
            }

            $dueAt = CarbonImmutable::parse($task->due_date->toDateString().' '.$timePart, $tz);
            $secondsUntil = $now->diffInSeconds($dueAt, false);

            if ($secondsUntil <= 0 || $secondsUntil > $leadSeconds) {
                continue;
            }

            $dedupeKey = "telegram:remind20:{$task->id}:".$dueAt->format('YmdHi');
            if (Cache::has($dedupeKey)) {
                continue;
            }

            $minsLeft = max(1, (int) ceil($secondsUntil / 60));
            $tag = $this->extractPrimaryTag($task);
            $tagPart = $tag !== '' ? " (<i>{$this->escape($tag)}</i>)" : '';
            $timeLabel = $dueAt->format('H:i');

            $text = implode("\n", [
                "⏰ <b>Reminder (in {$minsLeft} min)</b>",
                "• <b>#{$task->id}</b> {$this->escape($task->title)}{$tagPart} — due at <code>{$timeLabel}</code>",
            ]);

            $sent = $this->sendMessage($chatId, $text, [
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => "▶️ Start #{$task->id}", 'callback_data' => "task_start:{$task->id}"],
                            ['text' => "✅ Done #{$task->id}", 'callback_data' => "task_done:{$task->id}"],
                        ],
                    ],
                ],
            ]);

            if ($sent) {
                Cache::put($dedupeKey, true, now()->addHours(2));
                $sentCount++;
            }
        }

        if ($sentCount > 0 && $connection) {
            $connection->forceFill(['last_notified_at' => now()])->save();
        }

        return $sentCount;
    }

    /**
     * Send 1-2 day and due-today task reminders to the user's linked Telegram chat.
     */
    public function sendDeadlineRemindersForUser(User $user): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $connection = $user->telegramConnection;
        if ($connection && $connection->chat_id && (! $connection->is_active || ! $connection->notify_deadlines)) {
            return false;
        }

        $chatId = $this->resolveChatIdForUser($user);
        if ($chatId === null) {
            return false;
        }

        $today = CarbonImmutable::today();
        $inTwoDays = $today->addDays(2);

        $upcoming = Task::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['done', 'completed', 'cancelled'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $today->toDateString())
            ->whereDate('due_date', '<=', $inTwoDays->toDateString())
            ->orderBy('due_date')
            ->limit(10)
            ->get();

        if ($upcoming->isEmpty()) {
            return false;
        }

        $lines = ['⏰ <b>PO Deadline Reminder</b>', ''];
        $buttons = [];

        foreach ($upcoming as $task) {
            $daysLeft = (int) $today->diffInDays($task->due_date->startOfDay(), false);
            $whenLabel = match (true) {
                $daysLeft <= 0 => 'Due today',
                $daysLeft === 1 => 'Due tomorrow',
                default => "Due in {$daysLeft} days",
            };
            if ($task->due_time) {
                $whenLabel .= ' at '.substr((string) $task->due_time, 0, 5);
            }
            $tag = $this->extractPrimaryTag($task);
            $tagPart = $tag !== '' ? " ({$this->escape($tag)})" : '';
            $title = $this->escape($task->title);
            $lines[] = "• <b>{$title}</b>{$tagPart} — <i>{$whenLabel}</i>";

            if (count($buttons) < 4) {
                $buttons[] = [
                    ['text' => "✅ Done: ".mb_strimwidth($task->title, 0, 22, '…'), 'callback_data' => "task_done:{$task->id}"],
                ];
            }
        }

        $sent = $this->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => ['inline_keyboard' => $buttons],
        ]);

        if ($sent && $connection) {
            $connection->forceFill(['last_notified_at' => now()])->save();
        }

        return $sent;
    }

    /**
     * Send a daily summary covering Today's schedule, priority todos, and monthly life balance.
     */
    public function sendDailyDigestForUser(User $user): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $chatId = $this->resolveChatIdForUser($user);
        if ($chatId === null) {
            return false;
        }

        $text = $this->buildTodayOverviewMessage($user);
        $sent = $this->sendMessage($chatId, $text, [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => '📋 Active Todos', 'callback_data' => 'nav:tasks'],
                        ['text' => '📊 1-Month Balance', 'callback_data' => 'nav:month'],
                    ],
                ],
            ],
        ]);

        if ($sent && $user->telegramConnection) {
            $user->telegramConnection->forceFill(['last_notified_at' => now()])->save();
        }

        return $sent;
    }

    public function buildTodayOverviewMessage(User $user): string
    {
        $now = now();
        $todayIso = $now->toDateString();
        $dayOfWeek = (int) $now->dayOfWeekIso; // 1=Mon .. 7=Sun

        $schedules = Schedule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($q) use ($dayOfWeek, $todayIso): void {
                $q->where('spans_all_days', true)
                    ->orWhere('day_of_week', $dayOfWeek)
                    ->orWhereDate('specific_date', $todayIso);
            })
            ->orderBy('start_time')
            ->limit(8)
            ->get();

        $openTasks = Task::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['done', 'completed', 'cancelled'])
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->limit(6)
            ->get();

        $unreadContacts = Contact::query()
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)->orWhereNull('user_id');
            })
            ->unread()
            ->count();

        $lines = [
            '🍊 <b>PO Daily Brief — '.$now->format('D, M j').'</b>',
            '',
            '🗓 <b>Today’s Schedule</b>',
        ];

        if ($schedules->isEmpty()) {
            $lines[] = '• No classes or blocks scheduled today.';
        } else {
            foreach ($schedules as $block) {
                $start = substr((string) $block->start_time, 0, 5);
                $end = substr((string) $block->end_time, 0, 5);
                $cat = $block->category ? " [{$this->escape($block->category)}]" : '';
                $lines[] = "• <code>{$start}-{$end}</code> {$this->escape($block->title)}{$cat}";
            }
        }

        $lines[] = '';
        $lines[] = '✅ <b>Top Active Todos ('.$openTasks->count().')</b>';
        if ($openTasks->isEmpty()) {
            $lines[] = '• Inbox zero! Add one with <code>/add Walk 25m #Body</code>';
        } else {
            foreach ($openTasks as $task) {
                $tag = $this->extractPrimaryTag($task);
                $statusDot = $task->status === 'in_progress' ? '▶️' : '▫️';
                $meta = [];
                if ($tag !== '') {
                    $meta[] = $this->escape($tag);
                }
                if ($task->due_date) {
                    $due = $task->due_date->format('M j');
                    if ($task->due_time) {
                        $due .= ' '.substr((string) $task->due_time, 0, 5);
                    }
                    $meta[] = $due;
                }
                $metaStr = $meta !== [] ? ' (<i>'.implode(' · ', $meta).'</i>)' : '';
                $lines[] = "{$statusDot} <b>#{$task->id}</b> {$this->escape($task->title)}{$metaStr}";
            }
        }

        $overdueCount = Task::query()
            ->where('user_id', $user->id)
            ->whereNotIn('status', ['done', 'completed', 'cancelled'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $todayIso)
            ->count();

        if ($overdueCount > 0) {
            $lines[] = '';
            $lines[] = "⚠️ Overdue tasks: <b>{$overdueCount}</b> (/overdue)";
        }

        if ($unreadContacts > 0) {
            $lines[] = '';
            $lines[] = "📬 Unread portfolio inquiries: <b>{$unreadContacts}</b> (/inbox)";
        }

        return implode("\n", $lines);
    }

    public function buildMonthlyReviewMessage(User $user, ?string $monthIso = null): string
    {
        $monthIso = $monthIso ?: now()->format('Y-m');
        $review = MonthlyReview::query()
            ->where('user_id', $user->id)
            ->where('month', $monthIso)
            ->first();

        $monthStart = CarbonImmutable::createFromFormat('!Y-m', $monthIso)?->startOfMonth()
            ?? CarbonImmutable::today()->startOfMonth();
        $monthEnd = $monthStart->endOfMonth();

        $liveTasks = Task::query()
            ->where('user_id', $user->id)
            ->where(function ($q) use ($monthStart, $monthEnd): void {
                $q->whereBetween('due_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->orWhereBetween('completed_at', [$monthStart->startOfDay()->toDateTimeString(), $monthEnd->endOfDay()->toDateTimeString()]);
            })
            ->get();

        $byId = [];
        if ($review && is_array($review->recorded_summary['items'] ?? null)) {
            foreach ($review->recorded_summary['items'] as $snap) {
                $id = (int) ($snap['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $title = (string) ($snap['title'] ?? 'Todo');
                $tag = (string) ($snap['category_tag'] ?? '#Workspace');
                $byId[$id] = [
                    'status' => (string) ($snap['status'] ?? 'todo'),
                    'pillar' => $this->classifyPillar($tag, $title),
                ];
            }
        }

        foreach ($liveTasks as $task) {
            $tag = $this->extractPrimaryTag($task);
            $byId[$task->id] = [
                'status' => in_array($task->status, ['done', 'completed'], true) ? 'done' : $task->status,
                'pillar' => $this->classifyPillar($tag, $task->title),
            ];
        }

        $counts = [
            'body' => ['total' => 0, 'done' => 0, 'label' => 'Body'],
            'mindset' => ['total' => 0, 'done' => 0, 'label' => 'Mindset'],
            'daily_life' => ['total' => 0, 'done' => 0, 'label' => 'Daily Life'],
            'programming' => ['total' => 0, 'done' => 0, 'label' => 'Programming'],
        ];

        $total = 0;
        $done = 0;
        foreach ($byId as $entry) {
            $p = $entry['pillar'];
            $total++;
            $counts[$p]['total']++;
            if ($entry['status'] === 'done') {
                $done++;
                $counts[$p]['done']++;
            }
        }

        $rate = $total > 0 ? (int) round(($done / $total) * 100) : 0;
        $ratingText = $review && $review->overall_rating ? "{$review->overall_rating}/5 ★" : 'Not rated yet';

        $lines = [
            "📊 <b>1-Month Todo & Life Balance ({$monthIso})</b>",
            "<b>Recorded:</b> {$done}/{$total} done ({$rate}%) · <b>Rating:</b> {$ratingText}",
            '',
        ];

        $missing = [];
        foreach ($counts as $key => $stat) {
            $share = $total > 0 ? (int) round(($stat['total'] / $total) * 100) : 0;
            $lines[] = "• <b>{$stat['label']}</b>: {$stat['done']}/{$stat['total']} ({$share}%)";
            if ($key !== 'programming' && $stat['total'] === 0) {
                $missing[] = $stat['label'];
            }
        }

        $lines[] = '';
        if ($total === 0) {
            $lines[] = '💡 <i>No tasks recorded this month yet. Try adding a quick Body or Mindset habit with /add!</i>';
        } elseif ($missing !== []) {
            $lines[] = '💡 <b>Recommendation:</b> Add more <b>'.$this->escape(implode(', ', $missing)).'</b> tasks so this month isn’t only programming.';
        } else {
            $lines[] = '✨ <b>Recommendation:</b> Great balance across Body, Mindset, Daily Life, and Programming!';
        }

        return implode("\n", $lines);
    }

    public function extractPrimaryTag(Task $task): string
    {
        if (is_array($task->tags)) {
            foreach ($task->tags as $tag) {
                if (is_string($tag) && str_starts_with($tag, '#')) {
                    return $tag;
                }
            }
        }

        return $task->category?->name ? '#'.$task->category->name : '';
    }

    public function classifyPillar(string $tag, string $title): string
    {
        $cleanTag = mb_strtolower(trim($tag));
        $haystack = mb_strtolower("{$tag} {$title}");

        if (in_array($cleanTag, ['#body', '#health', '#fitness', '#workout', '#sport', '#sleep'], true)) {
            return 'body';
        }
        if (in_array($cleanTag, ['#mindset', '#mental', '#meditation', '#journal', '#reading', '#study'], true)) {
            return 'mindset';
        }
        if (in_array($cleanTag, ['#dailylife', '#daily', '#life', '#home', '#social', '#friends', '#family', '#errands', '#finance'], true)) {
            return 'daily_life';
        }
        if (in_array($cleanTag, ['#coding', '#programming', '#frontend', '#backend', '#api', '#security', '#designops', '#assets', '#dev'], true)) {
            return 'programming';
        }

        if (preg_match('/(#body|#health|#fitness|#workout|#sport|\b(workout|exercise|gym|cardio|run|running|jog|walk|steps|swim|bike|cycling|football|badminton|stretch|yoga|pushup|squat|plank|water|hydrat\w*|sleep|nap|vitamin|doctor|dentist|diet|protein|fitness)\b)/i', $haystack)) {
            return 'body';
        }
        if (preg_match('/(#coding|#programming|#frontend|#backend|#api|#security|#designops|#assets|#dev|\b(code|coding|program|programming|dev|bug|debug|api|backend|frontend|laravel|vue|react|typescript|javascript|php|python|java|sql|postgres|postgresql|mysql|docker|deploy|render|vercel|git|github|commit|endpoint|auth|database|migration|schema|phpunit|vite|css|html|ui|ux|portfolio|webhook|server)\b)/i', $haystack)) {
            return 'programming';
        }
        if (preg_match('/(#mindset|#mental|#journal|#meditat\w*|#read\w*|#study|\b(mindset|mental|journal|diary|meditat\w*|breath\w*|gratitude|reflect\w*|mindful\w*|focus|read|reading|book|study|learn|course|calm|relax|detox|unplug|therapy|pray|review)\b)/i', $haystack)) {
            return 'mindset';
        }
        if (preg_match('/(#dailylife|#daily|#life|#home|#social|#friends|#errands|#finance|\b(friend|friends|hangout|hang out|go out|outing|party|dinner|lunch|breakfast|coffee|tea|movie|cinema|date|family|mom|dad|parents|call|visit|home|house|room|clean|tidy|wash|laundry|dish|dishes|trash|cook|meal|food|shop|shopping|buy|market|mall|grocer\w*|errand\w*|bank|bill|bills|budget|pay|rent|haircut|trip|travel|chore|organize)\b)/i', $haystack)) {
            return 'daily_life';
        }

        return 'daily_life';
    }

    public function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Perform a Telegram Bot API call safely via Laravel HTTP client.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function callMethod(string $method, array $payload = [], string $httpMethod = 'post', int $timeoutSeconds = 10): array
    {
        $token = trim((string) config('services.telegram.bot_token'));
        if ($token === '') {
            return ['ok' => false, 'description' => 'TELEGRAM_BOT_TOKEN is not configured.'];
        }

        $baseUrl = rtrim((string) config('services.telegram.api_base', 'https://api.telegram.org'), '/');
        $url = "{$baseUrl}/bot{$token}/{$method}";

        try {
            $pending = Http::timeout($timeoutSeconds)->acceptJson();
            $response = $httpMethod === 'get'
                ? $pending->get($url, $payload)
                : $pending->post($url, $payload);

            $data = $response->json();
            if (is_array($data)) {
                return $data;
            }

            return [
                'ok' => false,
                'status' => $response->status(),
                'description' => 'Unexpected response from Telegram API.',
            ];
        } catch (Throwable $e) {
            Log::warning('Telegram API request failed', [
                'method' => $method,
                'error' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'description' => $e->getMessage(),
            ];
        }
    }
}
