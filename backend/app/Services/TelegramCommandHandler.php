<?php

namespace App\Services;

use App\Models\Contact;
use App\Models\Project;
use App\Models\Schedule;
use App\Models\Skill;
use App\Models\Task;
use App\Models\TelegramConnection;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TelegramCommandHandler
{
    private const PENDING_TTL_MINUTES = 15;

    /**
     * Supported bot commands (canonical names used for help & fuzzy suggestions).
     *
     * @var list<string>
     */
    private const KNOWN_COMMANDS = [
        'start',
        'help',
        'add',
        'addmany',
        'plan',
        'today',
        'tomorrow',
        'week',
        'month',
        'tasks',
        'done',
        'starttask',
        'edit',
        'delete',
        'progress',
        'overdue',
        'reschedule',
        'repeat',
        'remind',
        'settings',
        'cancel',
        'attach',
        'files',
        'resetids',
        'schedule',
        'inbox',
        'stats',
        'link',
        'unlink',
    ];

    public function __construct(
        private readonly TelegramBotService $telegram,
        private readonly ?TaskService $taskService = null,
    ) {}

    /**
     * Handle an incoming Telegram Bot update (message or callback_query).
     *
     * @param  array<string, mixed>  $update
     */
    public function handleUpdate(array $update): void
    {
        if (isset($update['callback_query']) && is_array($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);

            return;
        }

        if (! isset($update['message']) || ! is_array($update['message'])) {
            return;
        }

        $message = $update['message'];
        $chatId = (string) ($message['chat']['id'] ?? '');
        if ($chatId === '') {
            return;
        }

        $text = trim((string) ($message['text'] ?? $message['caption'] ?? ''));
        $incomingFile = $this->extractIncomingTelegramFile($message);
        if ($text === '' && $incomingFile === null) {
            return;
        }

        $from = is_array($message['from'] ?? null) ? $message['from'] : [];

        if ($text !== '' && str_starts_with($text, '/')) {
            $parsed = $this->parseCommand($text);

            if ($parsed['command'] === 'start') {
                $this->clearPendingState($chatId);
                $this->handleStartCommand($chatId, $parsed['args'], $from);

                return;
            }

            if ($parsed['command'] === 'link') {
                $this->clearPendingState($chatId);
                $this->handleLinkCommand($chatId, $parsed['args'], $from);

                return;
            }
        }

        $user = $this->resolveLinkedUser($chatId);
        if (! $user) {
            $this->telegram->sendMessage(
                $chatId,
                "🔒 <b>This Telegram chat is not linked yet.</b>\n\nOpen your Dashboard → <b>System Settings → Telegram Bot</b>, generate a link code, and send:\n<code>/link YOUR_CODE</code>"
            );

            return;
        }

        $this->touchInteraction($user);

        if ($incomingFile !== null) {
            $this->handleIncomingFileMessage($chatId, $user, $text, $incomingFile);

            return;
        }

        if (! str_starts_with($text, '/')) {
            $pending = $this->getPendingState($chatId);
            if ($pending !== null) {
                $this->handlePendingInput($chatId, $user, $text, $pending);

                return;
            }

            $this->sendMainMenu(
                $chatId,
                "💬 Tap a button or start with a slash command:\n• <code>/add Learn Laravel</code>\n• <code>/plan nextweek</code>\n• <code>/tasks</code> · <code>/help</code>"
            );

            return;
        }

        $parsed = $this->parseCommand($text);

        if ($parsed['command'] === 'cancel') {
            $this->handleCancel($chatId);

            return;
        }

        // Any explicit new slash command supersedes a previous multi-step prompt.
        $this->clearPendingState($chatId);

        match ($parsed['command']) {
            'unlink', 'disconnect' => $this->handleUnlink($chatId, $user),
            'add', 'new' => $this->handleAddTask($chatId, $user, $parsed['args']),
            'addmany', 'batch' => $this->handleAddMany($chatId, $user, $parsed['args']),
            'plan' => $this->handlePlan($chatId, $user, $parsed['args']),
            'today' => $this->handleToday($chatId, $user),
            'tomorrow', 'tmr' => $this->handleTomorrow($chatId, $user),
            'week', 'weekly' => $this->handleWeek($chatId, $user),
            'month', 'monthly', 'balance', 'review' => $this->handleMonth($chatId, $user, $parsed['args']),
            'tasks', 'task', 'todo', 'todos', 'list', 'tasklist' => $this->handleTasks($chatId, $user),
            'done', 'complete', 'finish' => $this->handleCompleteTask($chatId, $user, $parsed['args']),
            'starttask', 'begin' => $this->handleStartTask($chatId, $user, $parsed['args']),
            'edit', 'rename', 'update' => $this->handleEditTask($chatId, $user, $parsed['args']),
            'delete', 'remove', 'rm', 'del' => $this->handleDeleteTask($chatId, $user, $parsed['args']),
            'progress', 'report' => $this->handleProgress($chatId, $user),
            'overdue', 'late' => $this->handleOverdue($chatId, $user),
            'reschedule', 'move', 'postpone' => $this->handleReschedule($chatId, $user, $parsed['args']),
            'repeat', 'recurring', 'habit' => $this->handleRepeat($chatId, $user, $parsed['args']),
            'remind', 'reminder', 'alert' => $this->handleRemind($chatId, $user, $parsed['args']),
            'attach', 'doc', 'upload' => $this->handleAttachCommand($chatId, $user, $parsed['args']),
            'files', 'docs', 'attachments' => $this->handleFilesCommand($chatId, $user, $parsed['args']),
            'resetids', 'reset' => $this->handleResetIds($chatId, $user),
            'settings', 'setting', 'prefs', 'preferences' => $this->handleSettings($chatId, $user),
            'schedule', 'timetable' => $this->handleSchedule($chatId, $user),
            'inbox', 'messages' => $this->handleInbox($chatId, $user),
            'stats', 'summary' => $this->handleStats($chatId, $user),
            'help', 'commands', 'menu' => $this->sendHelp($chatId),
            default => $this->handleUnknownCommand($chatId, $parsed['raw_command']),
        };
    }

    /**
     * @param  array<string, mixed>  $callback
     */
    private function handleCallbackQuery(array $callback): void
    {
        $callbackId = (string) ($callback['id'] ?? '');
        $data = (string) ($callback['data'] ?? '');
        $chatId = (string) ($callback['message']['chat']['id'] ?? '');

        if ($chatId === '' || $data === '') {
            $this->telegram->answerCallbackQuery($callbackId);

            return;
        }

        $user = $this->resolveLinkedUser($chatId);
        if (! $user) {
            $this->telegram->answerCallbackQuery($callbackId, 'Link your account first via /link CODE');

            return;
        }

        $this->touchInteraction($user);

        if (str_starts_with($data, 'task_done:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_done:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task no longer exists.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, 'Completed!');
            $this->completeTask($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_start:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_start:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $task = $this->tasks()->startTask($task);
            $this->telegram->answerCallbackQuery($callbackId, 'Started task!');
            $this->telegram->sendMessage($chatId, "▶️ Started <b>{$this->telegram->escape($task->title)}</b> (#{$task->id}).");

            return;
        }

        if (str_starts_with($data, 'task_del:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_del:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task already deleted.');

                return;
            }
            $taskId = $task->id;
            $title = $task->title;
            $this->tasks()->deleteTask($task);
            $this->telegram->answerCallbackQuery($callbackId, "Deleted #{$taskId}");
            $this->telegram->sendMessage($chatId, "🗑 Deleted task <b>#{$taskId}</b> ({$this->telegram->escape($title)}).");

            return;
        }

        if (str_starts_with($data, 'task_pillar:')) {
            $this->handleTaskPillarCallback($callbackId, $chatId, $user, $data);

            return;
        }

        if (str_starts_with($data, 'task_pick_edit:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_pick_edit:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, "Editing #{$task->id}");
            $this->promptEditForTask($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_pick_resched:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_pick_resched:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, "Rescheduling #{$task->id}");
            $this->promptRescheduleForTask($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_resched:')) {
            $this->handleTaskRescheduleCallback($callbackId, $chatId, $user, $data);

            return;
        }

        if (str_starts_with($data, 'task_pick_repeat:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_pick_repeat:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, "Repeat #{$task->id}");
            $this->promptRepeatForTask($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_repeat:')) {
            $this->handleTaskRepeatCallback($callbackId, $chatId, $user, $data);

            return;
        }

        if (str_starts_with($data, 'task_pick_remind:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_pick_remind:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, "Remind #{$task->id}");
            $this->promptRemindForTask($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_pick_attach:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_pick_attach:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, "Attach to #{$task->id}");
            $this->promptAttachForTask($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_files:')) {
            $task = $this->tasks()->findOwned($user->id, (int) substr($data, strlen('task_files:')));
            if (! $task) {
                $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId);
            $this->sendTaskFiles($chatId, $task);

            return;
        }

        if (str_starts_with($data, 'task_remind:')) {
            $this->handleTaskRemindCallback($callbackId, $chatId, $user, $data);

            return;
        }

        if (str_starts_with($data, 'plan_horizon:')) {
            $horizon = substr($data, strlen('plan_horizon:'));
            if (! in_array($horizon, ['daily', 'tomorrow', 'weekly', 'nextweek', 'monthly', 'nextmonth'], true)) {
                $this->telegram->answerCallbackQuery($callbackId);

                return;
            }
            $this->telegram->answerCallbackQuery($callbackId, $this->planTargetFor($horizon)['button_toast']);
            $this->promptPlanItems($chatId, $horizon);

            return;
        }

        if (str_starts_with($data, 'pref_toggle:')) {
            $this->handlePreferenceToggle($callbackId, $chatId, $user, substr($data, strlen('pref_toggle:')));

            return;
        }

        if (str_starts_with($data, 'contact_read:')) {
            $contactId = (int) substr($data, strlen('contact_read:'));
            $contact = Contact::query()
                ->where(function ($q) use ($user): void {
                    $q->where('user_id', $user->id)->orWhereNull('user_id');
                })
                ->find($contactId);
            if (! $contact) {
                $this->telegram->answerCallbackQuery($callbackId, 'Message not found.');

                return;
            }
            $contact->update([
                'status' => 'read',
                'read_at' => $contact->read_at ?? now(),
            ]);
            $this->telegram->answerCallbackQuery($callbackId, 'Marked inquiry as read.');
            $this->telegram->sendMessage($chatId, "✅ Inquiry from <b>{$this->telegram->escape($contact->name)}</b> marked as read.");

            return;
        }

        if (str_starts_with($data, 'nav:')) {
            $this->clearPendingState($chatId);
            $target = substr($data, strlen('nav:'));
            $this->telegram->answerCallbackQuery($callbackId);
            match ($target) {
                'tasks' => $this->handleTasks($chatId, $user),
                'today' => $this->handleToday($chatId, $user),
                'tomorrow' => $this->handleTomorrow($chatId, $user),
                'week' => $this->handleWeek($chatId, $user),
                'month' => $this->handleMonth($chatId, $user, ''),
                'progress' => $this->handleProgress($chatId, $user),
                'overdue' => $this->handleOverdue($chatId, $user),
                'inbox' => $this->handleInbox($chatId, $user),
                'settings' => $this->handleSettings($chatId, $user),
                'remind_now' => $this->triggerDeadlineReminderNow($chatId, $user),
                default => $this->sendHelp($chatId),
            };

            return;
        }

        $this->telegram->answerCallbackQuery($callbackId);
    }

    /**
     * @param  array<string, mixed>  $from
     */
    private function handleStartCommand(string $chatId, string $tokenArg, array $from): void
    {
        if ($tokenArg !== '') {
            $this->handleLinkCommand($chatId, $tokenArg, $from);

            return;
        }

        $linked = $this->resolveLinkedUser($chatId);
        if ($linked) {
            $this->sendMainMenu(
                $chatId,
                "👋 Welcome back, <b>{$this->telegram->escape($linked->name)}</b>! PO is synced with your Portfolio & Todo workspace."
            );

            return;
        }

        $this->telegram->sendMessage(
            $chatId,
            implode("\n", [
                '🍊 <b>NovaPortfolio · PO Telegram Bot</b>',
                '',
                'Link this chat to manage todos, Body/Mindset habits, your schedule, and portfolio contact alerts:',
                '1. Open <b>Dashboard → Settings → Telegram Bot</b>',
                '2. Click <b>Generate Link Code</b>',
                '3. Send <code>/link YOUR_CODE</code> here',
            ])
        );
    }

    /**
     * @param  array<string, mixed>  $from
     */
    private function handleLinkCommand(string $chatId, string $rawToken, array $from): void
    {
        $token = strtoupper(trim($rawToken));
        if ($token === '') {
            $this->telegram->sendMessage($chatId, 'Usage: <code>/link YOUR_CODE</code>');

            return;
        }

        $connection = TelegramConnection::query()
            ->whereRaw('UPPER(link_token) = ?', [$token])
            ->first();

        if (! $connection || ($connection->link_token_expires_at && $connection->link_token_expires_at->isPast())) {
            $this->telegram->sendMessage($chatId, '❌ Invalid or expired link code. Generate a new code in Dashboard → System Settings → Telegram Bot.');

            return;
        }

        DB::transaction(function () use ($connection, $chatId, $from): void {
            // Guarantee a Telegram chat is only actively linked to one workspace account at a time.
            TelegramConnection::query()
                ->where('chat_id', $chatId)
                ->where('user_id', '!=', $connection->user_id)
                ->update([
                    'chat_id' => null,
                    'is_active' => false,
                ]);

            $connection->update([
                'chat_id' => $chatId,
                'telegram_user_id' => isset($from['id']) ? (string) $from['id'] : null,
                'telegram_username' => isset($from['username']) ? (string) $from['username'] : null,
                'first_name' => isset($from['first_name']) ? (string) $from['first_name'] : null,
                'link_token' => null,
                'link_token_expires_at' => null,
                'is_active' => true,
                'last_interaction_at' => now(),
            ]);
        });

        $ownerName = $this->telegram->escape($connection->user->name ?? 'Admin');
        $this->sendMainMenu($chatId, "✅ Linked! Connected to <b>{$ownerName}</b>'s NovaPortfolio workspace.");
    }

    private function handleUnlink(string $chatId, User $user): void
    {
        if ($user->telegramConnection) {
            $user->telegramConnection->update([
                'chat_id' => null,
                'is_active' => false,
            ]);
        }

        $this->telegram->sendMessage($chatId, '🔌 Disconnected from your portfolio workspace. Send /start anytime to relink.');
    }

    private function handleCancel(string $chatId): void
    {
        $hadPending = $this->getPendingState($chatId) !== null;
        $this->clearPendingState($chatId);

        $this->telegram->sendMessage(
            $chatId,
            $hadPending
                ? '❌ Cancelled the current operation.'
                : 'ℹ️ No active operation to cancel. Send /help to see available commands.'
        );
    }

    /**
     * @param  array<string, mixed>  $pending
     */
    private function handlePendingInput(string $chatId, User $user, string $text, array $pending): void
    {
        $mode = (string) ($pending['mode'] ?? '');
        $this->clearPendingState($chatId);

        match ($mode) {
            'add' => $this->handleAddTask($chatId, $user, $text),
            'addmany' => $this->handleAddMany($chatId, $user, $text),
            'plan' => $this->createPlanItems(
                $chatId,
                $user,
                (string) ($pending['horizon'] ?? 'weekly'),
                $this->splitMultiItems($text),
                isset($pending['due_date']) ? (string) $pending['due_date'] : null
            ),
            'edit' => $this->applyEditToTask($chatId, $user, (int) ($pending['task_id'] ?? 0), $text),
            'reschedule' => $this->applyRescheduleToTask($chatId, $user, (int) ($pending['task_id'] ?? 0), $text),
            'repeat' => $this->applyRepeatToTask($chatId, $user, (int) ($pending['task_id'] ?? 0), $text),
            'remind' => $this->applyRemindToTask($chatId, $user, (int) ($pending['task_id'] ?? 0), $text),
            default => $this->sendHelp($chatId),
        };
    }

    private function handleTasks(string $chatId, User $user): void
    {
        $totalActive = $this->tasks()->activeTasksCount($user->id);

        if ($totalActive === 0) {
            $this->telegram->sendMessage(
                $chatId,
                "✨ <b>All clear! No active tasks.</b>\n\nAdd one with:\n<code>/add Learn Laravel</code>"
            );

            return;
        }

        $tasks = $this->tasks()->activeTasksForUser($user->id, 12);
        $today = CarbonImmutable::today();
        $header = $totalActive > $tasks->count()
            ? "📋 <b>Active Todos ({$tasks->count()} of {$totalActive})</b>"
            : "📋 <b>Active Todos ({$totalActive})</b>";

        $lines = [$header, ''];
        $keyboard = [];

        foreach ($tasks as $task) {
            $lines[] = $this->formatTaskLine($task, $today);

            if (count($keyboard) < 5) {
                $row = [
                    ['text' => "✅ #{$task->id} Done", 'callback_data' => "task_done:{$task->id}"],
                ];
                if ($task->status !== 'in_progress') {
                    $row[] = ['text' => "▶️ Start #{$task->id}", 'callback_data' => "task_start:{$task->id}"];
                }
                $keyboard[] = $row;
            }
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ]);
    }

    private function handleAddTask(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->setPendingState($chatId, ['mode' => 'add']);
            $this->telegram->sendMessage(
                $chatId,
                implode("\n", [
                    '➕ <b>Add a Single Task</b>',
                    '',
                    'Send the task title now (optional hashtags like <code>#Body</code>, <code>#Mindset</code>, <code>#DailyLife</code>, <code>#Coding</code>):',
                    '• <code>Learn Laravel #Coding</code>',
                    '• <code>Walk 25m #Body</code>',
                    '• <code>Go out with friends #DailyLife</code>',
                    '',
                    'Send /cancel to cancel.',
                ])
            );

            return;
        }

        $titleWithoutTags = trim((string) preg_replace('/#[A-Za-z0-9_]+/', '', $raw));
        if ($titleWithoutTags === '') {
            $this->setPendingState($chatId, ['mode' => 'add']);
            $this->telegram->sendMessage(
                $chatId,
                "⚠️ Please include a task title along with the tag (for example: <code>/add Walk 25m {$this->telegram->escape($raw)}</code>), or send the title now."
            );

            return;
        }

        $created = $this->createTaskFromLine($user, $raw, CarbonImmutable::today()->toDateString());
        $task = $created['task'];
        $primaryTag = $created['primary_tag'];
        $tagBadge = $primaryTag !== '' ? " (<i>{$this->telegram->escape($primaryTag)}</i>)" : '';

        $this->telegram->sendMessage(
            $chatId,
            "📝 Added todo <b>#{$task->id}</b>: {$this->telegram->escape($task->title)}{$tagBadge} · Due Today",
            [
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => '▶️ Start', 'callback_data' => "task_start:{$task->id}"],
                            ['text' => '✅ Complete', 'callback_data' => "task_done:{$task->id}"],
                            ['text' => '📎 Attach', 'callback_data' => "task_pick_attach:{$task->id}"],
                        ],
                        $this->pillarButtonsRow($task->id),
                    ],
                ],
            ]
        );
    }

    private function handleAddMany(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->setPendingState($chatId, ['mode' => 'addmany']);
            $this->telegram->sendMessage(
                $chatId,
                implode("\n", [
                    '📝 <b>Add Multiple Tasks</b>',
                    '',
                    'Send your tasks on separate lines (or separated by <code>;</code>):',
                    '<code>Buy groceries #DailyLife</code>',
                    '<code>30-min gym session #Body</code>',
                    '<code>Learn Laravel #Coding</code>',
                    '',
                    'Send /cancel to cancel.',
                ])
            );

            return;
        }

        $items = $this->splitMultiItems($raw);
        if ($items === []) {
            $this->telegram->sendMessage($chatId, '❌ No valid task titles found. Send one task per line or run <code>/cancel</code>.');

            return;
        }

        $dueDate = CarbonImmutable::today()->toDateString();
        $lines = ['📝 <b>Added '.count($items).' Task'.(count($items) === 1 ? '' : 's').' (Due Today)</b>', ''];

        foreach ($items as $item) {
            $created = $this->createTaskFromLine($user, $item, $dueDate);
            $task = $created['task'];
            $tagSuffix = $created['primary_tag'] !== '' ? " (<i>{$this->telegram->escape($created['primary_tag'])}</i>)" : '';
            $lines[] = "• <b>#{$task->id}</b> {$this->telegram->escape($task->title)}{$tagSuffix}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => '📋 View Tasks', 'callback_data' => 'nav:tasks'],
                        ['text' => '☀️ Today', 'callback_data' => 'nav:today'],
                    ],
                ],
            ],
        ]);
    }

    private function handlePlan(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->telegram->sendMessage(
                $chatId,
                implode("\n", [
                    '📅 <b>Create a Daily, Weekly, or Monthly Plan</b>',
                    '',
                    'Tap a timeframe below or type directly:',
                    '• <code>/plan daily Finish API; 30m workout #Body</code>',
                    '• <code>/plan nextweek Deploy backend; Gym 3x #Body</code>',
                    '• <code>/plan monthly Read 2 books #Mindset</code>',
                ]),
                [
                    'reply_markup' => [
                        'inline_keyboard' => [
                            [
                                ['text' => '☀️ Today (Daily)', 'callback_data' => 'plan_horizon:daily'],
                                ['text' => '🌤️ Tomorrow', 'callback_data' => 'plan_horizon:tomorrow'],
                                ['text' => '🗓️ This Week', 'callback_data' => 'plan_horizon:weekly'],
                            ],
                            [
                                ['text' => '⏭️ Next Week', 'callback_data' => 'plan_horizon:nextweek'],
                                ['text' => '📆 This Month', 'callback_data' => 'plan_horizon:monthly'],
                                ['text' => '📅 Next Month', 'callback_data' => 'plan_horizon:nextmonth'],
                            ],
                        ],
                    ],
                ]
            );

            return;
        }

        $horizon = 'weekly';
        $customDueDate = null;
        $remainder = $raw;

        if (preg_match('/^(next\s+week|nextweek|next\s+month|nextmonth|this\s+week|thisweek|this\s+month|thismonth|daily|today|tomorrow|tmr|weekly|week|monthly|month)(?:\s+([\s\S]+))?$/i', $raw, $m)) {
            $token = strtolower(preg_replace('/\s+/', '', $m[1]));
            $horizon = match ($token) {
                'daily', 'today' => 'daily',
                'tomorrow', 'tmr' => 'tomorrow',
                'nextweek' => 'nextweek',
                'monthly', 'month', 'thismonth' => 'monthly',
                'nextmonth' => 'nextmonth',
                default => 'weekly',
            };
            $remainder = trim((string) ($m[2] ?? ''));
            if ($remainder === '') {
                $this->promptPlanItems($chatId, $horizon);

                return;
            }
        } elseif (preg_match('/^(\d{4}-\d{2}-\d{2})(?:\s+([\s\S]+))?$/', $raw, $m)) {
            $parsedDate = $this->parseNaturalDate($m[1]);
            if ($parsedDate) {
                $horizon = 'custom';
                $customDueDate = $parsedDate->toDateString();
                $remainder = trim((string) ($m[2] ?? ''));
                if ($remainder === '') {
                    $this->promptPlanItems($chatId, 'custom', $customDueDate);

                    return;
                }
            }
        }

        $items = $this->splitMultiItems($remainder);
        if ($items === []) {
            $this->promptPlanItems($chatId, $horizon, $customDueDate);

            return;
        }

        $this->createPlanItems($chatId, $user, $horizon, $items, $customDueDate);
    }

    private function promptPlanItems(string $chatId, string $horizon, ?string $customDueDate = null): void
    {
        $state = ['mode' => 'plan', 'horizon' => $horizon];
        if ($customDueDate !== null) {
            $state['due_date'] = $customDueDate;
        }
        $this->setPendingState($chatId, $state);

        $target = $this->planTargetFor($horizon, $customDueDate);

        $this->telegram->sendMessage(
            $chatId,
            implode("\n", [
                "📅 <b>{$target['prompt_title']}</b>",
                "<b>Target Due:</b> {$target['due_label']}",
                '',
                'Send one or more plan items (one per line or separated by <code>;</code>):',
                '<code>Learn Laravel #Coding</code>',
                '<code>Workout 30m #Body</code>',
                '',
                'Send /cancel to cancel.',
            ])
        );
    }

    /**
     * @param  list<string>  $items
     */
    private function createPlanItems(
        string $chatId,
        User $user,
        string $horizon,
        array $items,
        ?string $customDueDate = null
    ): void {
        if ($items === []) {
            $this->telegram->sendMessage($chatId, '❌ No plan items provided. Send one per line or run <code>/plan</code>.');

            return;
        }

        $target = $this->planTargetFor($horizon, $customDueDate);
        $lines = [$target['heading'], "<b>Target Due:</b> {$target['due_label']}", ''];

        foreach ($items as $item) {
            $created = $this->createTaskFromLine($user, $item, $target['due_date'], ["plan:{$horizon}"]);
            $task = $created['task'];
            $tagSuffix = $created['primary_tag'] !== '' ? " (<i>{$this->telegram->escape($created['primary_tag'])}</i>)" : '';
            $lines[] = "• <b>#{$task->id}</b> {$this->telegram->escape($task->title)}{$tagSuffix}";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => '☀️ Today', 'callback_data' => 'nav:today'],
                        ['text' => '🗓️ This Week', 'callback_data' => 'nav:week'],
                        ['text' => '📆 Month Balance', 'callback_data' => 'nav:month'],
                    ],
                ],
            ],
        ]);
    }

    /**
     * @return array{due_date: string, due_label: string, heading: string, prompt_title: string, button_toast: string}
     */
    private function planTargetFor(string $horizon, ?string $customDueDate = null): array
    {
        $today = CarbonImmutable::today();

        if ($horizon === 'custom' && $customDueDate !== null) {
            $dt = CarbonImmutable::parse($customDueDate);

            return [
                'due_date' => $dt->toDateString(),
                'due_label' => $dt->format('D, M j, Y'),
                'heading' => '📅 <b>Scheduled Plan Created</b>',
                'prompt_title' => 'New Plan ('.$dt->format('M j').')',
                'button_toast' => 'Custom plan',
            ];
        }

        return match ($horizon) {
            'daily' => [
                'due_date' => $today->toDateString(),
                'due_label' => 'Today ('.$today->format('M j').')',
                'heading' => '☀️ <b>Daily Plan Created</b>',
                'prompt_title' => 'New Daily Plan',
                'button_toast' => 'Daily plan',
            ],
            'tomorrow' => [
                'due_date' => $today->addDay()->toDateString(),
                'due_label' => 'Tomorrow ('.$today->addDay()->format('M j').')',
                'heading' => '🌤 <b>Tomorrow’s Plan Created</b>',
                'prompt_title' => 'New Plan for Tomorrow',
                'button_toast' => 'Tomorrow plan',
            ],
            'nextweek' => [
                'due_date' => $today->addWeek()->endOfWeek()->toDateString(),
                'due_label' => $today->addWeek()->startOfWeek()->format('M j').' – '.$today->addWeek()->endOfWeek()->format('M j').' (Next Week)',
                'heading' => '⏭ <b>Next Week’s Plan Created</b>',
                'prompt_title' => 'New Next Week Plan',
                'button_toast' => 'Next week plan',
            ],
            'monthly' => [
                'due_date' => $today->endOfMonth()->toDateString(),
                'due_label' => $today->endOfMonth()->format('M j').' (End of Month)',
                'heading' => '📆 <b>Monthly Plan Created</b>',
                'prompt_title' => 'New Monthly Plan',
                'button_toast' => 'Monthly plan',
            ],
            'nextmonth' => [
                'due_date' => $today->addMonthNoOverflow()->endOfMonth()->toDateString(),
                'due_label' => $today->addMonthNoOverflow()->format('F Y').' (Next Month)',
                'heading' => '📅 <b>Next Month’s Plan Created</b>',
                'prompt_title' => 'New Next Month Plan',
                'button_toast' => 'Next month plan',
            ],
            default => [
                'due_date' => $today->endOfWeek()->toDateString(),
                'due_label' => $today->endOfWeek()->format('M j').' (End of Week)',
                'heading' => '🗓 <b>Weekly Plan Created</b>',
                'prompt_title' => 'New Weekly Plan',
                'button_toast' => 'Weekly plan',
            ],
        };
    }

    private function handleCompleteTask(string $chatId, User $user, string $args): void
    {
        if (trim($args) === '') {
            $this->sendTaskPicker($chatId, $user, '✅ <b>Select a Task to Complete</b>', 'task_done', 'Or send: <code>/done &lt;id or keyword&gt;</code>');

            return;
        }

        $task = $this->tasks()->findByIdOrKeyword($user->id, $args);
        if (! $task) {
            $this->telegram->sendMessage($chatId, '❌ Could not find that todo. Try <code>/tasks</code> to see task IDs.');

            return;
        }

        $this->completeTask($chatId, $task);
    }

    private function completeTask(string $chatId, Task $task): void
    {
        $result = $this->tasks()->completeAndAdvanceRecurrence($task);
        $completed = $result['completed'];
        $nextTask = $result['next_recurring'];

        $message = "✅ Nice work! Completed <b>{$this->telegram->escape($completed->title)}</b> (#{$completed->id}).";
        if ($nextTask) {
            $message .= "\n🔁 Next occurrence scheduled for <b>{$nextTask->due_date->format('D, M j')}</b> (#{$nextTask->id}).";
        }

        $this->telegram->sendMessage($chatId, $message);
    }

    private function handleStartTask(string $chatId, User $user, string $args): void
    {
        if (trim($args) === '') {
            $this->sendTaskPicker($chatId, $user, '▶️ <b>Select a Task to Start</b>', 'task_start', 'Or send: <code>/starttask &lt;id or keyword&gt;</code>');

            return;
        }

        $task = $this->tasks()->findByIdOrKeyword($user->id, $args);
        if (! $task) {
            $this->telegram->sendMessage($chatId, '❌ Could not find that todo. Try <code>/tasks</code> first.');

            return;
        }

        $task = $this->tasks()->startTask($task);

        $this->telegram->sendMessage($chatId, "▶️ Started <b>{$this->telegram->escape($task->title)}</b> (#{$task->id}). Let’s do this!");
    }

    private function handleEditTask(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker($chatId, $user, '✏️ <b>Select a Task to Edit</b>', 'task_pick_edit', 'Or send: <code>/edit &lt;id&gt; &lt;new title&gt;</code>');

            return;
        }

        $parts = preg_split('/\s+/', $raw, 2) ?: [];
        $idToken = ltrim((string) ($parts[0] ?? ''), '#');
        $newTitle = trim((string) ($parts[1] ?? ''));

        if (! ctype_digit($idToken)) {
            $this->telegram->sendMessage($chatId, 'Usage: <code>/edit TASK_ID New title #OptionalTag</code> or run <code>/edit</code> to pick a task.');

            return;
        }

        $task = $this->tasks()->findOwned($user->id, (int) $idToken);
        if (! $task) {
            $this->telegram->sendMessage($chatId, "❌ Task #{$idToken} not found.");

            return;
        }

        if ($newTitle === '') {
            $this->promptEditForTask($chatId, $task);

            return;
        }

        $this->applyEditToTask($chatId, $user, $task->id, $newTitle);
    }

    private function promptEditForTask(string $chatId, Task $task): void
    {
        $this->setPendingState($chatId, ['mode' => 'edit', 'task_id' => $task->id]);
        $this->telegram->sendMessage(
            $chatId,
            "✏️ Editing <b>#{$task->id}</b>: <i>{$this->telegram->escape($task->title)}</i>\n\nSend the new title (you can include <code>#Body</code>, <code>#Mindset</code>, <code>#DailyLife</code>, <code>#Coding</code>), or /cancel."
        );
    }

    private function applyEditToTask(string $chatId, User $user, int $taskId, string $rawTitle): void
    {
        $task = $this->tasks()->findOwned($user->id, $taskId);
        if (! $task) {
            $this->telegram->sendMessage($chatId, "❌ Task #{$taskId} not found.");

            return;
        }

        preg_match_all('/#[A-Za-z0-9_]+/', $rawTitle, $matches);
        $hashTags = $matches[0] ?? [];
        $cleanTitle = trim((string) preg_replace('/#[A-Za-z0-9_]+/', '', $rawTitle));
        if ($cleanTitle === '') {
            $cleanTitle = trim($rawTitle);
        }

        $existingTags = is_array($task->tags) ? $task->tags : [];
        $clearTagRequested = in_array('#none', array_map('mb_strtolower', $hashTags), true)
            || in_array('#clear', array_map('mb_strtolower', $hashTags), true);
        $cleanHashTags = array_values(array_filter(
            $hashTags,
            fn (string $t) => ! in_array(mb_strtolower($t), ['#none', '#clear'], true)
        ));

        if ($clearTagRequested) {
            $tags = array_values(array_filter(
                $existingTags,
                fn ($t) => is_string($t) && ! str_starts_with($t, '#')
            ));
        } elseif ($cleanHashTags !== []) {
            $nonHashTags = array_values(array_filter(
                $existingTags,
                fn ($t) => is_string($t) && ! str_starts_with($t, '#')
            ));
            $tags = array_values(array_unique([...$cleanHashTags, ...$nonHashTags]));
        } else {
            $tags = $existingTags;
        }

        $task = $this->tasks()->updateTask($task, [
            'title' => mb_substr($cleanTitle, 0, 255),
            'tags' => $tags,
        ]);

        $primaryTag = $this->telegram->extractPrimaryTag($task);
        $tagPart = $primaryTag !== '' ? "\nTag: <i>{$this->telegram->escape($primaryTag)}</i>" : '';

        $this->telegram->sendMessage(
            $chatId,
            "✏️ Updated <b>#{$task->id}</b>: {$this->telegram->escape($task->title)}{$tagPart}",
            [
                'reply_markup' => [
                    'inline_keyboard' => [
                        $this->pillarButtonsRow($task->id),
                    ],
                ],
            ]
        );
    }

    private function handleDeleteTask(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker($chatId, $user, '🗑 <b>Select a Task to Delete</b>', 'task_del', 'Or send: <code>/delete &lt;id&gt;</code>');

            return;
        }

        $task = $this->tasks()->findByIdOrKeyword($user->id, $raw);
        if (! $task) {
            $this->telegram->sendMessage($chatId, '❌ Task not found. Try <code>/tasks</code> to see task IDs.');

            return;
        }

        $taskId = $task->id;
        $title = $task->title;
        $this->tasks()->deleteTask($task);

        $this->telegram->sendMessage($chatId, "🗑 Deleted task <b>#{$taskId}</b> ({$this->telegram->escape($title)}).");
    }

    private function handleToday(string $chatId, User $user): void
    {
        $this->telegram->sendDailyDigestForUser($user)
            || $this->telegram->sendMessage($chatId, $this->telegram->buildTodayOverviewMessage($user));
    }

    private function handleTomorrow(string $chatId, User $user): void
    {
        $tomorrow = CarbonImmutable::tomorrow();
        $tomorrowIso = $tomorrow->toDateString();
        $tomorrowDow = (int) $tomorrow->dayOfWeekIso;

        $blocks = Schedule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($q) use ($tomorrowDow, $tomorrowIso): void {
                $q->where('spans_all_days', true)
                    ->orWhere('day_of_week', $tomorrowDow)
                    ->orWhereDate('specific_date', $tomorrowIso);
            })
            ->orderBy('start_time')
            ->get();

        $tasks = $this->tasks()->tomorrowTasksForUser($user->id, $tomorrow, 10);

        $lines = [
            '🌤 <b>Tomorrow — '.$tomorrow->format('D, M j').'</b>',
            '',
            '🗓 <b>Scheduled Blocks</b>',
        ];

        if ($blocks->isEmpty()) {
            $lines[] = '• No classes or blocks scheduled.';
        } else {
            foreach ($blocks as $block) {
                $start = substr((string) $block->start_time, 0, 5);
                $end = substr((string) $block->end_time, 0, 5);
                $lines[] = "• <code>{$start}-{$end}</code> {$this->telegram->escape($block->title)}";
            }
        }

        $lines[] = '';
        $lines[] = '📋 <b>Tasks Due Tomorrow ('.$tasks->count().')</b>';
        $keyboard = [];

        if ($tasks->isEmpty()) {
            $lines[] = '• Nothing due tomorrow yet. Reschedule a task with <code>/reschedule &lt;id&gt; tomorrow</code>.';
        } else {
            foreach ($tasks as $task) {
                $lines[] = $this->formatTaskLine($task, CarbonImmutable::today());
                if (count($keyboard) < 4) {
                    $row = [['text' => "✅ #{$task->id} Done", 'callback_data' => "task_done:{$task->id}"]];
                    if ($task->status !== 'in_progress') {
                        $row[] = ['text' => "▶️ Start #{$task->id}", 'callback_data' => "task_start:{$task->id}"];
                    }
                    $keyboard[] = $row;
                }
            }
        }

        $keyboard[] = [
            ['text' => '☀️ Today', 'callback_data' => 'nav:today'],
            ['text' => '🗓️ This Week', 'callback_data' => 'nav:week'],
        ];

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ]);
    }

    private function handleWeek(string $chatId, User $user): void
    {
        $today = CarbonImmutable::today();
        $weekStart = $today->startOfWeek();
        $weekEnd = $today->endOfWeek();

        $weekTasks = $this->tasks()->weekTasksForUser($user->id, $weekStart, $weekEnd);

        $doneCount = $weekTasks->filter(fn (Task $t) => in_array($t->status, TaskService::DONE_STATUSES, true))->count();
        $activeTasks = $weekTasks->filter(fn (Task $t) => ! in_array($t->status, TaskService::INACTIVE_STATUSES, true))->values();

        $lines = [
            '🗓 <b>This Week ('.$weekStart->format('M j').' – '.$weekEnd->format('M j').')</b>',
            "<b>Progress:</b> {$doneCount}/{$weekTasks->count()} completed · {$activeTasks->count()} remaining",
            '',
        ];

        $keyboard = [];
        if ($activeTasks->isEmpty()) {
            $lines[] = '✨ No remaining tasks scheduled for this week! Use <code>/plan weekly</code> or <code>/plan nextweek</code> to schedule tasks.';
        } else {
            foreach ($activeTasks->take(12) as $task) {
                $lines[] = $this->formatTaskLine($task, $today);
                if (count($keyboard) < 4) {
                    $row = [['text' => "✅ #{$task->id} Done", 'callback_data' => "task_done:{$task->id}"]];
                    if ($task->status !== 'in_progress') {
                        $row[] = ['text' => "▶️ Start #{$task->id}", 'callback_data' => "task_start:{$task->id}"];
                    }
                    $keyboard[] = $row;
                }
            }
        }

        $keyboard[] = [
            ['text' => '☀️ Today', 'callback_data' => 'nav:today'],
            ['text' => '🌤️ Tomorrow', 'callback_data' => 'nav:tomorrow'],
            ['text' => '⚠️ Overdue', 'callback_data' => 'nav:overdue'],
        ];

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ]);
    }

    private function handleMonth(string $chatId, User $user, string $args): void
    {
        $candidate = trim($args);
        if ($candidate !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $candidate)) {
            $this->telegram->sendMessage(
                $chatId,
                '⚠️ Month must be formatted as <code>YYYY-MM</code> (for example <code>/month '.now()->format('Y-m').'</code>).'
            );

            return;
        }

        $month = $candidate !== '' ? $candidate : null;
        $this->telegram->sendMessage($chatId, $this->telegram->buildMonthlyReviewMessage($user, $month));
    }

    private function handleProgress(string $chatId, User $user): void
    {
        $stats = $this->tasks()->progressStatsForUser($user->id, CarbonImmutable::today());
        $monthTasks = $stats['month_tasks'];

        $pillars = [
            'body' => ['label' => '💪 Body', 'done' => 0, 'total' => 0],
            'mindset' => ['label' => '🧠 Mindset', 'done' => 0, 'total' => 0],
            'daily_life' => ['label' => '🌿 Daily Life', 'done' => 0, 'total' => 0],
            'programming' => ['label' => '💻 Coding', 'done' => 0, 'total' => 0],
        ];

        $monthDone = 0;
        $monthTotal = $monthTasks->count();
        foreach ($monthTasks as $task) {
            $tag = $this->telegram->extractPrimaryTag($task);
            $pillar = $this->telegram->classifyPillar($tag, $task->title);
            $pillars[$pillar]['total']++;
            if (in_array($task->status, TaskService::DONE_STATUSES, true)) {
                $monthDone++;
                $pillars[$pillar]['done']++;
            }
        }

        $monthRate = $monthTotal > 0 ? (int) round(($monthDone / $monthTotal) * 100) : 0;
        $streakDays = $stats['streak_days'];

        $lines = [
            '📊 <b>Productivity Progress Report</b>',
            '',
            "• <b>Today:</b> {$stats['done_today']} done · {$stats['due_today_open']} due",
            "• <b>This Week:</b> {$stats['done_week']} completed",
            "• <b>This Month:</b> {$monthDone}/{$monthTotal} done ({$monthRate}%)",
            "• <b>Open Backlog:</b> {$stats['total_active']} active · {$stats['overdue_count']} overdue",
            "• <b>Current Streak:</b> {$streakDays} day".($streakDays === 1 ? '' : 's')." · <b>All-time Done:</b> {$stats['total_done_all_time']}",
            '',
            '<b>Monthly Pillar Breakdown</b>',
        ];

        foreach ($pillars as $stat) {
            $pct = $stat['total'] > 0 ? (int) round(($stat['done'] / $stat['total']) * 100) : 0;
            $lines[] = "{$stat['label']}: {$this->renderBar($pct)} {$stat['done']}/{$stat['total']} ({$pct}%)";
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => '☀️ Today', 'callback_data' => 'nav:today'],
                        ['text' => '⚠️ Overdue', 'callback_data' => 'nav:overdue'],
                        ['text' => '📆 Month Balance', 'callback_data' => 'nav:month'],
                    ],
                ],
            ],
        ]);
    }

    private function handleOverdue(string $chatId, User $user): void
    {
        $today = CarbonImmutable::today();
        $overdue = $this->tasks()->overdueTasksForUser($user->id, $today, 10);

        if ($overdue->isEmpty()) {
            $this->telegram->sendMessage($chatId, '🎉 <b>Zero overdue tasks!</b> You’re completely caught up.');

            return;
        }

        $lines = ['⚠️ <b>Overdue Tasks ('.$overdue->count().')</b>', ''];
        $keyboard = [];

        foreach ($overdue as $task) {
            $daysLate = max(1, (int) $task->due_date->startOfDay()->diffInDays($today));
            $tag = $this->telegram->extractPrimaryTag($task);
            $tagPrefix = $tag !== '' ? "<i>{$this->telegram->escape($tag)}</i> · " : '';
            $lines[] = "• <b>#{$task->id}</b> {$this->telegram->escape($task->title)} ({$tagPrefix}<b>{$daysLate}d overdue</b>)";

            if (count($keyboard) < 4) {
                $keyboard[] = [
                    ['text' => "✅ #{$task->id} Done", 'callback_data' => "task_done:{$task->id}"],
                    ['text' => "📅 Today #{$task->id}", 'callback_data' => "task_resched:{$task->id}:today"],
                    ['text' => "🌤️ Tmr #{$task->id}", 'callback_data' => "task_resched:{$task->id}:tomorrow"],
                ];
            }
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => ['inline_keyboard' => $keyboard],
        ]);
    }

    private function handleReschedule(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker($chatId, $user, '🔄 <b>Select a Task to Reschedule</b>', 'task_pick_resched', 'Or send: <code>/reschedule &lt;id&gt; &lt;today|tomorrow|nextweek|YYYY-MM-DD&gt;</code>');

            return;
        }

        $parts = preg_split('/\s+/', $raw, 2) ?: [];
        $idToken = ltrim((string) ($parts[0] ?? ''), '#');
        $dateArg = trim((string) ($parts[1] ?? ''));

        if (! ctype_digit($idToken)) {
            $this->telegram->sendMessage($chatId, 'Usage: <code>/reschedule TASK_ID tomorrow</code> (or <code>nextweek</code>, <code>YYYY-MM-DD</code>, <code>+3d</code>, <code>friday</code>, <code>clear</code>).');

            return;
        }

        $task = $this->tasks()->findOwned($user->id, (int) $idToken);
        if (! $task) {
            $this->telegram->sendMessage($chatId, "❌ Task #{$idToken} not found.");

            return;
        }

        if ($dateArg === '') {
            $this->promptRescheduleForTask($chatId, $task);

            return;
        }

        $this->applyRescheduleToTask($chatId, $user, $task->id, $dateArg);
    }

    private function promptRescheduleForTask(string $chatId, Task $task): void
    {
        $this->setPendingState($chatId, ['mode' => 'reschedule', 'task_id' => $task->id]);
        $current = $task->due_date ? $task->due_date->format('D, M j') : 'No due date';

        $this->telegram->sendMessage(
            $chatId,
            "🔄 Rescheduling <b>#{$task->id}</b>: <i>{$this->telegram->escape($task->title)}</i>\n<b>Current Due:</b> {$current}\n\nTap a quick option below or type a date (<code>tomorrow</code>, <code>nextweek</code>, <code>friday</code>, <code>+3d</code>, <code>2026-12-15</code>, <code>clear</code>):",
            [
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => '☀️ Today', 'callback_data' => "task_resched:{$task->id}:today"],
                            ['text' => '🌤️ Tomorrow', 'callback_data' => "task_resched:{$task->id}:tomorrow"],
                        ],
                        [
                            ['text' => '📅 +3 Days', 'callback_data' => "task_resched:{$task->id}:plus3"],
                            ['text' => '🗓️ Next Week', 'callback_data' => "task_resched:{$task->id}:nextweek"],
                        ],
                    ],
                ],
            ]
        );
    }

    private function applyRescheduleToTask(string $chatId, User $user, int $taskId, string $dateExpression): void
    {
        $task = $this->tasks()->findOwned($user->id, $taskId);
        if (! $task) {
            $this->telegram->sendMessage($chatId, "❌ Task #{$taskId} not found.");

            return;
        }

        $trimmed = mb_strtolower(trim($dateExpression));
        if (in_array($trimmed, ['clear', 'none', 'unschedule', 'remove'], true)) {
            $this->tasks()->rescheduleTask($task, null);
            $this->telegram->sendMessage($chatId, "🔄 Cleared due date for <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}).");

            return;
        }

        $parsedDate = $this->parseNaturalDate($dateExpression);
        if (! $parsedDate) {
            $this->setPendingState($chatId, ['mode' => 'reschedule', 'task_id' => $task->id]);
            $this->telegram->sendMessage($chatId, '❌ Could not understand that date. Try <code>today</code>, <code>tomorrow</code>, <code>nextweek</code>, <code>+3d</code>, <code>friday</code>, or <code>YYYY-MM-DD</code> (or /cancel).');

            return;
        }

        $this->tasks()->rescheduleTask($task, $parsedDate->toDateString());
        $this->telegram->sendMessage(
            $chatId,
            "🔄 Rescheduled <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}) → <b>{$parsedDate->format('D, M j, Y')}</b>."
        );
    }

    private function handleTaskRescheduleCallback(string $callbackId, string $chatId, User $user, string $data): void
    {
        $parts = explode(':', $data, 3);
        $taskId = (int) ($parts[1] ?? 0);
        $when = (string) ($parts[2] ?? '');

        $date = match ($when) {
            'today' => CarbonImmutable::today(),
            'tomorrow' => CarbonImmutable::tomorrow(),
            'plus3' => CarbonImmutable::today()->addDays(3),
            'nextweek' => CarbonImmutable::today()->addWeek(),
            default => null,
        };

        if (! $date) {
            $this->telegram->answerCallbackQuery($callbackId);

            return;
        }

        $task = $this->tasks()->findOwned($user->id, $taskId);
        if (! $task) {
            $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

            return;
        }

        $this->clearPendingState($chatId);
        $this->tasks()->rescheduleTask($task, $date->toDateString());
        $this->telegram->answerCallbackQuery($callbackId, 'Moved to '.$date->format('M j'));
        $this->telegram->sendMessage(
            $chatId,
            "🔄 Rescheduled <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}) → <b>{$date->format('D, M j, Y')}</b>."
        );
    }

    private function handleRepeat(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker($chatId, $user, '🔁 <b>Select a Task to Set Recurrence</b>', 'task_pick_repeat', "Or send:\n• <code>/repeat &lt;id&gt; daily|weekdays|weekly|monthly|off</code>\n• <code>/repeat Stretch 10m #Body daily</code>");

            return;
        }

        $parts = preg_split('/\s+/', $raw, 2) ?: [];
        $firstToken = ltrim((string) ($parts[0] ?? ''), '#');
        $rest = trim((string) ($parts[1] ?? ''));

        if (ctype_digit($firstToken)) {
            $task = $this->tasks()->findOwned($user->id, (int) $firstToken);
            if (! $task) {
                $this->telegram->sendMessage($chatId, "❌ Task #{$firstToken} not found.");

                return;
            }

            if ($rest === '') {
                $this->promptRepeatForTask($chatId, $task);

                return;
            }

            $this->applyRepeatToTask($chatId, $user, $task->id, $rest);

            return;
        }

        $extracted = $this->extractRecurrenceRuleFromText($raw);
        if ($extracted['rule'] === null || $extracted['title'] === '') {
            $this->telegram->sendMessage($chatId, 'Usage: <code>/repeat TASK_ID daily|weekdays|weekly|monthly|off</code> or <code>/repeat Task title daily</code>.');

            return;
        }

        $created = $this->createTaskFromLine(
            $user,
            $extracted['title'],
            CarbonImmutable::today()->toDateString(),
            [],
            true,
            $extracted['rule']
        );
        $task = $created['task'];

        $tagSuffix = $created['primary_tag'] !== '' ? ' ('.$this->telegram->escape($created['primary_tag']).')' : '';
        $this->telegram->sendMessage(
            $chatId,
            "🔁 Created recurring task <b>#{$task->id}</b>: {$this->telegram->escape($task->title)}\n<b>Schedule:</b> ".ucfirst($extracted['rule']).$tagSuffix
        );
    }

    private function promptRepeatForTask(string $chatId, Task $task): void
    {
        $this->setPendingState($chatId, ['mode' => 'repeat', 'task_id' => $task->id]);
        $current = $task->is_recurring && $task->recurrence_rule ? ucfirst((string) $task->recurrence_rule) : 'One-time';

        $this->telegram->sendMessage(
            $chatId,
            "🔁 Set recurrence for <b>#{$task->id}</b>: <i>{$this->telegram->escape($task->title)}</i>\n<b>Current:</b> {$current}",
            [
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => '🔁 Daily', 'callback_data' => "task_repeat:{$task->id}:daily"],
                            ['text' => '📆 Weekdays', 'callback_data' => "task_repeat:{$task->id}:weekdays"],
                        ],
                        [
                            ['text' => '🗓️ Weekly', 'callback_data' => "task_repeat:{$task->id}:weekly"],
                            ['text' => '🌙 Monthly', 'callback_data' => "task_repeat:{$task->id}:monthly"],
                        ],
                        [
                            ['text' => '⏹ Turn Off Repeat', 'callback_data' => "task_repeat:{$task->id}:off"],
                        ],
                    ],
                ],
            ]
        );
    }

    private function applyRepeatToTask(string $chatId, User $user, int $taskId, string $ruleInput): void
    {
        $task = $this->tasks()->findOwned($user->id, $taskId);
        if (! $task) {
            $this->telegram->sendMessage($chatId, "❌ Task #{$taskId} not found.");

            return;
        }

        $rule = mb_strtolower(trim($ruleInput));
        if (in_array($rule, ['off', 'none', 'stop', 'disable', 'once'], true)) {
            $this->tasks()->setRecurrence($task, null);
            $this->telegram->sendMessage($chatId, "⏹ Turned off repeat for <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}).");

            return;
        }

        if (! in_array($rule, TaskService::VALID_RECURRENCE_RULES, true)) {
            $this->setPendingState($chatId, ['mode' => 'repeat', 'task_id' => $task->id]);
            $this->telegram->sendMessage($chatId, '❌ Invalid repeat interval. Choose <code>daily</code>, <code>weekdays</code>, <code>weekly</code>, <code>monthly</code>, or <code>off</code> (or /cancel).');

            return;
        }

        $this->tasks()->setRecurrence($task, $rule);

        $this->telegram->sendMessage(
            $chatId,
            "🔁 Set <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}) to repeat <b>".ucfirst($rule).'</b>.'
        );
    }

    private function handleTaskRepeatCallback(string $callbackId, string $chatId, User $user, string $data): void
    {
        $parts = explode(':', $data, 3);
        $taskId = (int) ($parts[1] ?? 0);
        $rule = (string) ($parts[2] ?? '');

        $this->clearPendingState($chatId);
        $this->telegram->answerCallbackQuery($callbackId, 'Updated repeat: '.$rule);
        $this->applyRepeatToTask($chatId, $user, $taskId, $rule);
    }

    private function handleRemind(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker(
                $chatId,
                $user,
                '🔔 <b>Select a Task to Set a Reminder Time</b>',
                'task_pick_remind',
                "Or send: <code>/remind &lt;id&gt; &lt;HH:MM or 7pm&gt;</code>",
                [[['text' => '⏰ Send Upcoming Deadline Check Now', 'callback_data' => 'nav:remind_now']]]
            );

            return;
        }

        $parts = preg_split('/\s+/', $raw, 2) ?: [];
        $firstToken = ltrim((string) ($parts[0] ?? ''), '#');
        $rest = trim((string) ($parts[1] ?? ''));

        if (ctype_digit($firstToken)) {
            $task = $this->tasks()->findOwned($user->id, (int) $firstToken);
            if (! $task) {
                $this->telegram->sendMessage($chatId, "❌ Task #{$firstToken} not found.");

                return;
            }

            if ($rest === '') {
                $this->promptRemindForTask($chatId, $task);

                return;
            }

            $this->applyRemindToTask($chatId, $user, $task->id, $rest);

            return;
        }

        $parsed = $this->parseDateTimeExpression($raw);
        if (! $parsed['time'] && ! $parsed['date']) {
            $this->telegram->sendMessage($chatId, 'Usage: <code>/remind TASK_ID 18:30</code> or <code>/remind Call dentist tomorrow 9am</code>.');

            return;
        }

        $titleText = trim($parsed['remainder']);
        if ($titleText === '') {
            $this->telegram->sendMessage($chatId, 'Include a task ID or title, e.g. <code>/remind 7 18:00</code> or <code>/remind Call mom 7pm</code>.');

            return;
        }

        $dueDate = ($parsed['date'] ?? $this->telegram->nowInBotTimezone())->toDateString();
        $dueTime = $parsed['time'] ?? '09:00:00';
        $created = $this->createTaskFromLine($user, $titleText, $dueDate, [], false, null, $dueTime);
        $task = $created['task'];
        $this->ensureDeadlineRemindersEnabled($user);

        $when = $task->due_date->format('D, M j').' at '.substr((string) $task->due_time, 0, 5);
        $tagSuffix = $created['primary_tag'] !== '' ? ' ('.$this->telegram->escape($created['primary_tag']).')' : '';
        $alertHint = $this->formatPreReminderHint($dueDate, $dueTime);
        $this->telegram->sendMessage(
            $chatId,
            "🔔 Added reminder task <b>#{$task->id}</b>: {$this->telegram->escape($task->title)}\n<b>When:</b> {$when}{$tagSuffix}{$alertHint}"
        );
    }

    private function promptRemindForTask(string $chatId, Task $task): void
    {
        $this->setPendingState($chatId, ['mode' => 'remind', 'task_id' => $task->id]);
        $when = ($task->due_date ? $task->due_date->format('M j') : 'Today')
            .($task->due_time ? ' '.substr((string) $task->due_time, 0, 5) : '');

        $this->telegram->sendMessage(
            $chatId,
            "🔔 Reminder for <b>#{$task->id}</b>: <i>{$this->telegram->escape($task->title)}</i>\n<b>Current:</b> {$when}\n\nPick a preset or type a time (e.g. <code>18:30</code>, <code>7pm</code>, <code>tomorrow 9am</code>):",
            [
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => '🌅 Today 09:00', 'callback_data' => "task_remind:{$task->id}:today_0900"],
                            ['text' => '🌤️ Today 14:00', 'callback_data' => "task_remind:{$task->id}:today_1400"],
                        ],
                        [
                            ['text' => '🌙 Today 19:00', 'callback_data' => "task_remind:{$task->id}:today_1900"],
                            ['text' => '☀️ Tomorrow 09:00', 'callback_data' => "task_remind:{$task->id}:tomorrow_0900"],
                        ],
                    ],
                ],
            ]
        );
    }

    private function applyRemindToTask(string $chatId, User $user, int $taskId, string $expr): void
    {
        $task = $this->tasks()->findOwned($user->id, $taskId);
        if (! $task) {
            $this->telegram->sendMessage($chatId, "❌ Task #{$taskId} not found.");

            return;
        }

        $parsed = $this->parseDateTimeExpression($expr);
        if ($parsed['time'] === null && $parsed['date'] === null) {
            $this->setPendingState($chatId, ['mode' => 'remind', 'task_id' => $task->id]);
            $this->telegram->sendMessage($chatId, '❌ Could not read that reminder time. Try <code>18:30</code>, <code>7pm</code>, or <code>tomorrow 09:00</code> (or /cancel).');

            return;
        }

        $dueDate = $parsed['date']?->toDateString()
            ?? $task->due_date?->toDateString()
            ?? $this->telegram->nowInBotTimezone()->toDateString();
        $dueTime = $parsed['time'] ?? ($task->due_time ?: '09:00:00');

        $this->tasks()->setReminder($task, $dueDate, $dueTime);
        $this->ensureDeadlineRemindersEnabled($user);

        $formattedDate = CarbonImmutable::parse($dueDate)->format('D, M j');
        $alertHint = $this->formatPreReminderHint($dueDate, $dueTime);
        $this->telegram->sendMessage(
            $chatId,
            "🔔 Reminder set for <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}) → <b>{$formattedDate} at ".substr($dueTime, 0, 5)."</b>.{$alertHint}"
        );
    }

    private function handleResetIds(string $chatId, User $user): void
    {
        $moved = $this->tasks()->resequenceIdsForUser($user->id);
        $this->telegram->sendMessage(
            $chatId,
            $moved > 0
                ? "🔄 Reset task IDs cleanly starting from <b>#1</b> ({$moved} updated)."
                : '✅ Your task IDs already start cleanly from <b>#1</b>.'
        );
        $this->handleTasks($chatId, $user);
    }

    private function formatPreReminderHint(string $dueDate, string $dueTime): string
    {
        $tz = $this->telegram->botTimezone();
        $dueAt = CarbonImmutable::parse($dueDate.' '.substr($dueTime, 0, 8), $tz);
        $now = $this->telegram->nowInBotTimezone();
        $secondsUntil = $now->diffInSeconds($dueAt, false);

        if ($secondsUntil > 1200) {
            return "\n⏰ You’ll get a Telegram alert 20 min before (at <code>".$dueAt->subMinutes(20)->format('H:i').'</code>).';
        }
        if ($secondsUntil > 0) {
            return "\n⏰ Within 20 min window — notification active!";
        }

        return '';
    }

    private function handleTaskRemindCallback(string $callbackId, string $chatId, User $user, string $data): void
    {
        $parts = explode(':', $data, 3);
        $taskId = (int) ($parts[1] ?? 0);
        $preset = (string) ($parts[2] ?? '');

        $expr = match ($preset) {
            'today_0900' => 'today 09:00',
            'today_1400' => 'today 14:00',
            'today_1900' => 'today 19:00',
            'tomorrow_0900' => 'tomorrow 09:00',
            default => '',
        };

        if ($expr === '') {
            $this->telegram->answerCallbackQuery($callbackId);

            return;
        }

        $this->clearPendingState($chatId);
        $this->telegram->answerCallbackQuery($callbackId, 'Reminder updated');
        $this->applyRemindToTask($chatId, $user, $taskId, $expr);
    }

    private function handleSettings(string $chatId, User $user): void
    {
        $connection = TelegramConnection::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'chat_id' => $chatId,
                'is_active' => true,
                'notify_new_contact' => true,
                'notify_deadlines' => true,
                'notify_daily_summary' => true,
            ]
        );

        $contactOn = $connection->notify_new_contact ? '✅ ON' : '⬜ OFF';
        $deadlinesOn = $connection->notify_deadlines ? '✅ ON' : '⬜ OFF';
        $dailyOn = $connection->notify_daily_summary ? '✅ ON' : '⬜ OFF';

        $text = implode("\n", [
            '⚙️ <b>PO Notification Settings</b>',
            '',
            "• <b>Portfolio Contact Alerts:</b> {$contactOn}",
            "• <b>1–2 Day Deadline Alerts:</b> {$deadlinesOn}",
            "• <b>Daily Schedule &amp; Life Balance Brief:</b> {$dailyOn}",
            '',
            'Tap a button below to toggle any notification:',
        ]);

        $this->telegram->sendMessage($chatId, $text, [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => ($connection->notify_new_contact ? '🔔' : '🔕').' Contact Alerts', 'callback_data' => 'pref_toggle:notify_new_contact'],
                        ['text' => ($connection->notify_deadlines ? '⏰' : '🔕').' Deadlines', 'callback_data' => 'pref_toggle:notify_deadlines'],
                    ],
                    [
                        ['text' => ($connection->notify_daily_summary ? '🌅' : '🔕').' Daily Brief', 'callback_data' => 'pref_toggle:notify_daily_summary'],
                        ['text' => '⏰ Send Reminders Now', 'callback_data' => 'nav:remind_now'],
                    ],
                ],
            ],
        ]);
    }

    private function handlePreferenceToggle(string $callbackId, string $chatId, User $user, string $field): void
    {
        $allowed = ['notify_new_contact', 'notify_deadlines', 'notify_daily_summary'];
        if (! in_array($field, $allowed, true)) {
            $this->telegram->answerCallbackQuery($callbackId);

            return;
        }

        $connection = TelegramConnection::query()->firstOrCreate(['user_id' => $user->id]);
        $nextVal = ! (bool) $connection->{$field};
        $connection->update([$field => $nextVal]);

        $this->telegram->answerCallbackQuery($callbackId, $nextVal ? 'Enabled' : 'Disabled');
        $this->handleSettings($chatId, $user);
    }

    private function triggerDeadlineReminderNow(string $chatId, User $user): void
    {
        $sent = $this->telegram->sendDeadlineRemindersForUser($user);
        if (! $sent) {
            $this->telegram->sendMessage($chatId, '✨ No tasks due in the next 0–2 days (or deadline reminders are turned off in /settings).');
        }
    }

    private function handleSchedule(string $chatId, User $user): void
    {
        $today = now();
        $tomorrow = $today->copy()->addDay();
        $todayDow = (int) $today->dayOfWeekIso;
        $tomorrowDow = (int) $tomorrow->dayOfWeekIso;

        $fetchDay = fn (int $dow, string $dateIso) => Schedule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->where(function ($q) use ($dow, $dateIso): void {
                $q->where('spans_all_days', true)
                    ->orWhere('day_of_week', $dow)
                    ->orWhereDate('specific_date', $dateIso);
            })
            ->orderBy('start_time')
            ->get();

        $todayBlocks = $fetchDay($todayDow, $today->toDateString());
        $tomorrowBlocks = $fetchDay($tomorrowDow, $tomorrow->toDateString());

        $lines = ["🗓 <b>Weekly Schedule</b>\n", '<b>Today ('.$today->format('D M j').')</b>'];
        if ($todayBlocks->isEmpty()) {
            $lines[] = '• Free day — no blocks scheduled.';
        } else {
            foreach ($todayBlocks as $b) {
                $lines[] = '• <code>'.substr($b->start_time, 0, 5).'-'.substr($b->end_time, 0, 5)."</code> {$this->telegram->escape($b->title)}";
            }
        }

        $lines[] = '';
        $lines[] = '<b>Tomorrow ('.$tomorrow->format('D M j').')</b>';
        if ($tomorrowBlocks->isEmpty()) {
            $lines[] = '• No blocks scheduled yet.';
        } else {
            foreach ($tomorrowBlocks as $b) {
                $lines[] = '• <code>'.substr($b->start_time, 0, 5).'-'.substr($b->end_time, 0, 5)."</code> {$this->telegram->escape($b->title)}";
            }
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines));
    }

    private function handleInbox(string $chatId, User $user): void
    {
        $messages = Contact::query()
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)->orWhereNull('user_id');
            })
            ->unread()
            ->latest('id')
            ->limit(5)
            ->get();

        if ($messages->isEmpty()) {
            $this->telegram->sendMessage($chatId, '📭 <b>Portfolio Inbox:</b> All inquiries have been read.');

            return;
        }

        $lines = ['📬 <b>Unread Portfolio Inquiries</b>', ''];
        $buttons = [];

        foreach ($messages as $msg) {
            $subj = $this->telegram->escape((string) ($msg->subject ?: 'Inquiry'));
            $snippet = $this->telegram->escape(mb_strimwidth($msg->message, 0, 90, '…'));
            $lines[] = "• <b>{$this->telegram->escape($msg->name)}</b> ({$this->telegram->escape($msg->email)})\n  <i>{$subj}: {$snippet}</i>";
            $buttons[] = [
                ['text' => '✅ Mark Read: '.mb_strimwidth($msg->name, 0, 20, '…'), 'callback_data' => "contact_read:{$msg->id}"],
            ];
        }

        $this->telegram->sendMessage($chatId, implode("\n", $lines), [
            'reply_markup' => ['inline_keyboard' => $buttons],
        ]);
    }

    private function handleStats(string $chatId, User $user): void
    {
        $projectsCount = Project::query()->where('user_id', $user->id)->count();
        $skillsCount = Skill::query()->where('user_id', $user->id)->count();
        $openTasks = $this->tasks()->activeTasksCount($user->id);
        $doneTasks = Task::query()->where('user_id', $user->id)->whereIn('status', TaskService::DONE_STATUSES)->count();
        $unread = Contact::query()
            ->where(function ($q) use ($user): void {
                $q->where('user_id', $user->id)->orWhereNull('user_id');
            })
            ->unread()
            ->count();

        $text = implode("\n", [
            '📈 <b>NovaPortfolio Workspace Summary</b>',
            '',
            "• <b>Projects:</b> {$projectsCount}",
            "• <b>Skills:</b> {$skillsCount}",
            "• <b>Active Todos:</b> {$openTasks}",
            "• <b>Completed Todos (Live):</b> {$doneTasks}",
            "• <b>Unread Inquiries:</b> {$unread}",
        ]);

        $this->sendMainMenu($chatId, $text);
    }

    private function handleUnknownCommand(string $chatId, string $rawCommand): void
    {
        $clean = ltrim($rawCommand, '/');
        $suggestion = $this->findClosestCommand($clean);

        $lines = [
            "ℹ️ <code>/{$this->telegram->escape($clean)}</code> isn’t an active PO Bot command.",
        ];

        if ($suggestion !== null) {
            $lines[] = "👉 Did you mean <code>/{$suggestion}</code>?";
        }

        $lines[] = '';
        $lines[] = '<b>Quick Examples:</b>';
        $lines[] = '• <code>/add Learn Laravel</code>';
        $lines[] = '• <code>/plan nextweek</code>';
        $lines[] = '• <code>/tasks</code> · <code>/today</code> · <code>/help</code>';

        $this->sendMainMenu($chatId, implode("\n", $lines));
    }

    private function findClosestCommand(string $input): ?string
    {
        $needle = strtolower(str_replace(['-', '_'], '', $input));
        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestScore = 99;
        foreach (self::KNOWN_COMMANDS as $candidate) {
            if (str_starts_with($candidate, $needle) || str_starts_with($needle, $candidate)) {
                return $candidate;
            }
            $distance = levenshtein($needle, $candidate);
            if ($distance <= 2 && $distance < $bestScore) {
                $bestScore = $distance;
                $best = $candidate;
            }
        }

        return $best;
    }

    private function sendHelp(string $chatId, ?string $prefix = null): void
    {
        $lines = array_filter([
            $prefix,
            '🤖 <b>PO Telegram Bot Commands</b>',
            '',
            '<b>Add &amp; Plan</b>',
            '• <code>/add &lt;title&gt;</code> — Add a single task (e.g. <code>/add Learn Laravel</code>)',
            '• <code>/addmany</code> — Add multiple tasks (one per line)',
            '• <code>/plan [daily|tomorrow|weekly|nextweek|monthly]</code> — Create plans',
            '• <code>/repeat</code> — Create or set recurring tasks',
            '',
            '<b>Views &amp; Progress</b>',
            '• <code>/today</code> · <code>/tomorrow</code> · <code>/week</code> · <code>/month</code>',
            '• <code>/tasks</code> — View all active tasks',
            '• <code>/overdue</code> — View overdue tasks',
            '• <code>/progress</code> — Productivity &amp; pillar progress',
            '',
            '<b>Manage &amp; Settings</b>',
            '• <code>/done &lt;id&gt;</code> · <code>/starttask &lt;id&gt;</code> · <code>/edit</code> · <code>/delete &lt;id&gt;</code>',
            '• <code>/reschedule &lt;id&gt; &lt;date&gt;</code> — Change task due dates',
            '• <code>/remind &lt;id&gt; &lt;time&gt;</code> — Set task reminders (alerts 20m before)',
            '• <code>/attach &lt;id&gt;</code> / <code>/files &lt;id&gt;</code> — Attach or download task documents',
            '• <code>/resetids</code> — Compact task IDs back from #1',
            '• <code>/settings</code> — Configure notification alerts',
            '• <code>/cancel</code> — Cancel current operation',
            '',
            '<b>Schedule &amp; Portfolio</b>',
            '• <code>/schedule</code> · <code>/inbox</code> · <code>/stats</code> · <code>/unlink</code>',
        ], fn ($line) => $line !== null);

        $this->sendMainMenu($chatId, implode("\n", $lines));
    }

    private function sendMainMenu(string $chatId, string $text): void
    {
        $this->telegram->sendMessage($chatId, $text, [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => '☀️ Today', 'callback_data' => 'nav:today'],
                        ['text' => '🌤️ Tomorrow', 'callback_data' => 'nav:tomorrow'],
                        ['text' => '📋 Tasks', 'callback_data' => 'nav:tasks'],
                    ],
                    [
                        ['text' => '📊 Progress', 'callback_data' => 'nav:progress'],
                        ['text' => '📆 Month', 'callback_data' => 'nav:month'],
                        ['text' => '⚠️ Overdue', 'callback_data' => 'nav:overdue'],
                    ],
                    [
                        ['text' => '📬 Inbox', 'callback_data' => 'nav:inbox'],
                        ['text' => '⚙️ Settings', 'callback_data' => 'nav:settings'],
                    ],
                ],
            ],
        ]);
    }

    private function handleTaskPillarCallback(string $callbackId, string $chatId, User $user, string $data): void
    {
        $parts = explode(':', $data, 3);
        $taskId = (int) ($parts[1] ?? 0);
        $pillarKey = (string) ($parts[2] ?? '');
        $task = $this->tasks()->findOwned($user->id, $taskId);
        if (! $task) {
            $this->telegram->answerCallbackQuery($callbackId, 'Task not found.');

            return;
        }

        $otherTags = array_values(array_filter(
            is_array($task->tags) ? $task->tags : [],
            fn ($t) => is_string($t) && ! str_starts_with($t, '#'),
        ));

        if ($pillarKey === 'none') {
            $task = $this->tasks()->updateTask($task, ['tags' => $otherTags]);
            $this->telegram->answerCallbackQuery($callbackId, 'Cleared category tag');
            $this->telegram->sendMessage(
                $chatId,
                "🏷 Cleared category tag on <b>#{$task->id}</b> ({$this->telegram->escape($task->title)})"
            );

            return;
        }

        $tagMap = [
            'body' => ['#Body', '💪 Body & Health'],
            'mindset' => ['#Mindset', '🧠 Mindset & Calm'],
            'daily_life' => ['#DailyLife', '🌿 Daily Life'],
            'programming' => ['#Coding', '💻 Programming'],
        ];
        if (! isset($tagMap[$pillarKey])) {
            $this->telegram->answerCallbackQuery($callbackId);

            return;
        }

        [$newTag, $label] = $tagMap[$pillarKey];
        $task = $this->tasks()->updateTask($task, [
            'tags' => array_values(array_unique([$newTag, ...$otherTags])),
        ]);

        $this->telegram->answerCallbackQuery($callbackId, "Moved to {$label}");
        $this->telegram->sendMessage(
            $chatId,
            "🏷 Updated <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}) → <b>{$label}</b> ({$newTag})"
        );
    }

    /**
     * @param  list<array<int, array<string, string>>>  $extraRows
     */
    private function sendTaskPicker(
        string $chatId,
        User $user,
        string $heading,
        string $callbackPrefix,
        string $hint,
        array $extraRows = []
    ): void {
        $tasks = $this->tasks()->activeTasksForUser($user->id, 6);

        if ($tasks->isEmpty()) {
            $this->telegram->sendMessage($chatId, "✨ <b>No active tasks found.</b>\nAdd one first with <code>/add Learn Laravel</code>.");

            return;
        }

        $buttons = [];
        foreach ($tasks as $task) {
            $label = "#{$task->id} ".mb_strimwidth($task->title, 0, 28, '…');
            $buttons[] = [['text' => $label, 'callback_data' => "{$callbackPrefix}:{$task->id}"]];
        }
        foreach ($extraRows as $row) {
            $buttons[] = $row;
        }

        $this->telegram->sendMessage($chatId, "{$heading}\n\n{$hint}", [
            'reply_markup' => ['inline_keyboard' => $buttons],
        ]);
    }

    /**
     * @param  list<string>  $extraTags
     * @return array{task: Task, primary_tag: string, pillar: string}
     */
    private function createTaskFromLine(
        User $user,
        string $rawLine,
        ?string $dueDate,
        array $extraTags = [],
        bool $isRecurring = false,
        ?string $recurrenceRule = null,
        ?string $dueTime = null,
    ): array {
        $raw = trim($rawLine);
        preg_match_all('/#[A-Za-z0-9_]+/', $raw, $matches);
        $hashTags = $matches[0] ?? [];
        $title = trim((string) preg_replace('/#[A-Za-z0-9_]+/', '', $raw));
        if ($title === '') {
            $title = $raw;
        }

        // Category tags are optional: keep plain todos untagged unless the user provided a #tag.
        $primaryTag = $hashTags[0] ?? '';
        $priority = str_contains(mb_strtolower($raw), 'urgent') ? 'urgent' : 'high';
        $allTags = array_values(array_unique(['telegram', ...$hashTags, ...$extraTags]));

        $task = $this->tasks()->createTask($user->id, [
            'title' => mb_substr($title, 0, 255),
            'status' => 'todo',
            'priority' => $priority,
            'due_date' => $dueDate,
            'due_time' => $dueTime,
            'estimated_minutes' => 30,
            'tags' => $allTags,
            'is_recurring' => $isRecurring,
            'recurrence_rule' => $recurrenceRule,
        ]);

        $pillar = $this->telegram->classifyPillar($primaryTag, $task->title);

        return [
            'task' => $task,
            'primary_tag' => $primaryTag,
            'pillar' => $pillar,
        ];
    }

    /**
     * Split multi-line or semicolon-separated input into clean non-empty task titles.
     *
     * @return list<string>
     */
    private function splitMultiItems(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return [];
        }

        $chunks = str_contains($trimmed, "\n")
            ? (preg_split('/\r?\n+/', $trimmed) ?: [])
            : (str_contains($trimmed, ';') ? explode(';', $trimmed) : [$trimmed]);

        $items = [];
        foreach ($chunks as $chunk) {
            $clean = trim((string) preg_replace('/^\s*(?:[-*•]+|\d+[.)])\s*/', '', $chunk));
            if ($clean !== '') {
                $items[] = $clean;
            }
            if (count($items) >= 25) {
                break;
            }
        }

        return $items;
    }

    private function formatTaskLine(Task $task, CarbonImmutable $today): string
    {
        $icon = $task->status === 'in_progress' ? '▶️' : '▫️';
        $tag = $this->telegram->extractPrimaryTag($task);
        $meta = [];
        if ($tag !== '') {
            $meta[] = $this->telegram->escape($tag);
        }

        if ($task->due_date) {
            $dueDay = $task->due_date->startOfDay();
            $diff = (int) $today->diffInDays($dueDay, false);
            $dueStr = match (true) {
                $diff < 0 => '⚠️ Overdue ('.$task->due_date->format('M j').')',
                $diff === 0 => 'Today',
                $diff === 1 => 'Tomorrow',
                default => $task->due_date->format('M j'),
            };
            if ($task->due_time) {
                $dueStr .= ' '.substr((string) $task->due_time, 0, 5);
            }
            $meta[] = $dueStr;
        }

        if ($task->is_recurring && $task->recurrence_rule) {
            $meta[] = '🔁 '.$task->recurrence_rule;
        }

        $attachmentsCount = (int) ($task->attachments_count ?? 0);
        if ($attachmentsCount > 0) {
            $meta[] = '📎 '.$attachmentsCount;
        }

        $metaSuffix = $meta !== [] ? ' (<i>'.implode(' · ', $meta).'</i>)' : '';

        return "{$icon} <b>#{$task->id}</b> {$this->telegram->escape($task->title)}{$metaSuffix}";
    }

    private function handleAttachCommand(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker($chatId, $user, '📎 <b>Select a Task to Attach a Document</b>', 'task_pick_attach', 'Or send a document directly with caption <code>/add Task title</code> or <code>/attach &lt;id&gt;</code>.');

            return;
        }

        $task = $this->tasks()->findByIdOrKeyword($user->id, $raw);
        if (! $task) {
            $this->telegram->sendMessage($chatId, '❌ Task not found. Try <code>/tasks</code> first or send a file with caption <code>/add Task title</code>.');

            return;
        }

        $this->promptAttachForTask($chatId, $task);
    }

    private function promptAttachForTask(string $chatId, Task $task): void
    {
        $this->setPendingState($chatId, ['mode' => 'attach', 'task_id' => $task->id]);
        $this->telegram->sendMessage(
            $chatId,
            "📎 Send the PDF, Word doc, image, or file now to attach it to <b>#{$task->id}</b> (<i>{$this->telegram->escape($task->title)}</i>), or send /cancel."
        );
    }

    private function handleFilesCommand(string $chatId, User $user, string $args): void
    {
        $raw = trim($args);
        if ($raw === '') {
            $this->sendTaskPicker($chatId, $user, '📁 <b>Select a Task to View Documents</b>', 'task_files', 'Or send: <code>/files &lt;id&gt;</code>');

            return;
        }

        $task = $this->tasks()->findByIdOrKeyword($user->id, $raw);
        if (! $task) {
            $this->telegram->sendMessage($chatId, '❌ Task not found. Try <code>/tasks</code> first.');

            return;
        }

        $this->sendTaskFiles($chatId, $task);
    }

    private function sendTaskFiles(string $chatId, Task $task): void
    {
        $attachments = $task->attachments()->get();
        if ($attachments->isEmpty()) {
            $this->telegram->sendMessage(
                $chatId,
                "📭 <b>#{$task->id}</b> ({$this->telegram->escape($task->title)}) has no attached files yet.\nAttach one anytime with <code>/attach {$task->id}</code>."
            );

            return;
        }

        $lines = ["📁 <b>Files on #{$task->id} ({$this->telegram->escape($task->title)})</b>", ''];
        foreach ($attachments as $att) {
            $sizeKb = $att->size_bytes ? ' · '.max(1, (int) round($att->size_bytes / 1024)).' KB' : '';
            $lines[] = "• 📎 <b>{$this->telegram->escape($att->original_name)}</b>{$sizeKb}";
        }
        $this->telegram->sendMessage($chatId, implode("\n", $lines));

        foreach ($attachments as $att) {
            $this->telegram->sendDocument(
                $chatId,
                $att->disk,
                $att->path,
                $att->original_name,
                "📎 #{$task->id}: {$this->telegram->escape($task->title)}"
            );
        }
    }

    /**
     * @param  array<string, mixed>  $message
     * @return array{file_id: string, file_name: string, mime_type: ?string, file_size: int}|null
     */
    private function extractIncomingTelegramFile(array $message): ?array
    {
        if (isset($message['document']) && is_array($message['document'])) {
            $doc = $message['document'];
            $fileId = trim((string) ($doc['file_id'] ?? ''));
            if ($fileId === '') {
                return null;
            }

            return [
                'file_id' => $fileId,
                'file_name' => trim((string) ($doc['file_name'] ?? '')) ?: 'document',
                'mime_type' => isset($doc['mime_type']) ? (string) $doc['mime_type'] : null,
                'file_size' => (int) ($doc['file_size'] ?? 0),
            ];
        }

        if (isset($message['photo']) && is_array($message['photo']) && $message['photo'] !== []) {
            $largest = end($message['photo']);
            if (is_array($largest) && ! empty($largest['file_id'])) {
                return [
                    'file_id' => (string) $largest['file_id'],
                    'file_name' => 'photo_'.now()->format('Ymd_His').'.jpg',
                    'mime_type' => 'image/jpeg',
                    'file_size' => (int) ($largest['file_size'] ?? 0),
                ];
            }
        }

        return null;
    }

    /**
     * @param  array{file_id: string, file_name: string, mime_type: ?string, file_size: int}  $fileMeta
     */
    private function handleIncomingFileMessage(string $chatId, User $user, string $caption, array $fileMeta): void
    {
        if ($fileMeta['file_size'] > 10 * 1024 * 1024) {
            $this->telegram->sendMessage($chatId, '❌ File exceeds the 10 MB Telegram attachment limit.');

            return;
        }

        $targetTask = null;
        $createdNewTask = false;
        $pending = $this->getPendingState($chatId);

        if ($caption !== '' && str_starts_with($caption, '/')) {
            $parsed = $this->parseCommand($caption);
            $this->clearPendingState($chatId);

            if (in_array($parsed['command'], ['attach', 'doc', 'upload'], true)) {
                $targetTask = $this->tasks()->findByIdOrKeyword($user->id, $parsed['args']);
                if (! $targetTask) {
                    $this->telegram->sendMessage($chatId, '❌ Could not find that task ID to attach the file. Use <code>/tasks</code> to see task IDs.');

                    return;
                }
            } elseif (in_array($parsed['command'], ['add', 'new'], true)) {
                $titleInput = trim($parsed['args']) !== ''
                    ? trim($parsed['args'])
                    : (pathinfo($fileMeta['file_name'], PATHINFO_FILENAME) ?: $fileMeta['file_name']);
                $created = $this->createTaskFromLine($user, $titleInput, CarbonImmutable::today()->toDateString());
                $targetTask = $created['task'];
                $createdNewTask = true;
            } else {
                $this->telegram->sendMessage($chatId, '📎 Use caption <code>/add Task title</code> to create a task with this file, or <code>/attach TASK_ID</code>.');

                return;
            }
        } elseif ($pending !== null && ($pending['mode'] ?? '') === 'attach') {
            $this->clearPendingState($chatId);
            $targetTask = $this->tasks()->findOwned($user->id, (int) ($pending['task_id'] ?? 0));
            if (! $targetTask) {
                $this->telegram->sendMessage($chatId, '❌ Target task no longer exists.');

                return;
            }
        } else {
            $this->clearPendingState($chatId);
            $titleInput = $caption !== ''
                ? $caption
                : (pathinfo($fileMeta['file_name'], PATHINFO_FILENAME) ?: $fileMeta['file_name']);
            $created = $this->createTaskFromLine($user, $titleInput, CarbonImmutable::today()->toDateString());
            $targetTask = $created['task'];
            $createdNewTask = true;
        }

        $bytes = $this->telegram->downloadTelegramFile($fileMeta['file_id']);
        if ($bytes === null || $bytes === '') {
            $this->telegram->sendMessage($chatId, '⚠️ Could not download that file from Telegram servers. Please try again.');

            return;
        }

        $attachment = $this->tasks()->storeAttachmentFromBytes(
            $targetTask,
            $user->id,
            $fileMeta['file_name'],
            $bytes,
            $fileMeta['mime_type'],
            'telegram',
            $fileMeta['file_id']
        );

        $actionPrefix = $createdNewTask
            ? "📝 Added todo <b>#{$targetTask->id}</b>: {$this->telegram->escape($targetTask->title)}\n📎 Attached: <b>{$this->telegram->escape($attachment->original_name)}</b>"
            : "📎 Attached <b>{$this->telegram->escape($attachment->original_name)}</b> to <b>#{$targetTask->id}</b> ({$this->telegram->escape($targetTask->title)})";

        $this->telegram->sendMessage($chatId, $actionPrefix, [
            'reply_markup' => [
                'inline_keyboard' => [
                    [
                        ['text' => "▶️ Start #{$targetTask->id}", 'callback_data' => "task_start:{$targetTask->id}"],
                        ['text' => "✅ Done #{$targetTask->id}", 'callback_data' => "task_done:{$targetTask->id}"],
                        ['text' => '📁 Files', 'callback_data' => "task_files:{$targetTask->id}"],
                    ],
                ],
            ],
        ]);
    }

    private function renderBar(int $percent): string
    {
        $filled = (int) round(max(0, min(100, $percent)) / 20);

        return str_repeat('▓', $filled).str_repeat('░', 5 - $filled);
    }

    /**
     * @return array{rule: ?string, title: string}
     */
    private function extractRecurrenceRuleFromText(string $raw): array
    {
        if (preg_match('/^(daily|weekdays|weekly|monthly)\s+(.+)$/i', $raw, $m)) {
            return [
                'rule' => mb_strtolower($m[1]),
                'title' => trim($m[2]),
            ];
        }
        if (preg_match('/^(.+?)\s+(daily|weekdays|weekly|monthly)$/i', $raw, $m)) {
            return [
                'rule' => mb_strtolower($m[2]),
                'title' => trim($m[1]),
            ];
        }

        return ['rule' => null, 'title' => $raw];
    }

    /**
     * @return array{date: ?CarbonImmutable, time: ?string, remainder: string}
     */
    private function parseDateTimeExpression(string $expr): array
    {
        $tokens = preg_split('/\s+/', trim($expr)) ?: [];
        $date = null;
        $time = null;
        $kept = [];

        foreach ($tokens as $i => $token) {
            if (! array_key_exists($i, $tokens)) {
                continue;
            }

            if ($time === null && preg_match('/^\+(\d{1,3})(?:m|min|mins)$/i', $token, $m)) {
                $targetDt = $this->telegram->nowInBotTimezone()->addMinutes((int) $m[1]);
                $date ??= $targetDt;
                $time = $targetDt->format('H:i:00');
                continue;
            }

            if ($time === null && mb_strtolower($token) === 'in' && isset($tokens[$i + 1]) && preg_match('/^(\d{1,3})(?:m|min|mins)$/i', $tokens[$i + 1], $m)) {
                $targetDt = $this->telegram->nowInBotTimezone()->addMinutes((int) $m[1]);
                $date ??= $targetDt;
                $time = $targetDt->format('H:i:00');
                unset($tokens[$i + 1]);
                continue;
            }

            if ($time === null && preg_match('/^(\d{1,2})(?::(\d{2}))?(am|pm)?$/i', $token, $m)) {
                $hasColon = isset($m[2]) && $m[2] !== '';
                $hasMeridiem = isset($m[3]) && $m[3] !== '';
                if ($hasColon || $hasMeridiem) {
                    $hour = (int) $m[1];
                    $minute = $hasColon ? (int) $m[2] : 0;
                    $meridiem = strtolower((string) ($m[3] ?? ''));
                    if ($hasMeridiem && $hour >= 1 && $hour <= 12 && $minute >= 0 && $minute <= 59) {
                        if ($meridiem === 'pm' && $hour < 12) {
                            $hour += 12;
                        } elseif ($meridiem === 'am' && $hour === 12) {
                            $hour = 0;
                        }
                        $time = sprintf('%02d:%02d:00', $hour, $minute);
                        continue;
                    }
                    if (! $hasMeridiem && $hour >= 0 && $hour <= 23 && $minute >= 0 && $minute <= 59) {
                        $time = sprintf('%02d:%02d:00', $hour, $minute);
                        continue;
                    }
                }
            }

            if ($date === null) {
                if (mb_strtolower($token) === 'next' && isset($tokens[$i + 1])) {
                    $pairCandidate = $this->parseNaturalDate($token.' '.$tokens[$i + 1]);
                    if ($pairCandidate) {
                        $date = $pairCandidate;
                        unset($tokens[$i + 1]);
                        continue;
                    }
                }
                $singleDate = $this->parseNaturalDate($token);
                if ($singleDate) {
                    $date = $singleDate;
                    continue;
                }
            }

            $kept[] = $token;
        }

        return [
            'date' => $date,
            'time' => $time,
            'remainder' => implode(' ', $kept),
        ];
    }

    private function parseNaturalDate(string $token): ?CarbonImmutable
    {
        $clean = mb_strtolower(trim($token));
        $today = $this->telegram->nowInBotTimezone()->startOfDay();

        return match ($clean) {
            'today', 'tdy' => $today,
            'tomorrow', 'tmr', 'tmrw' => $today->addDay(),
            'next week', 'nextweek' => $today->addWeek(),
            'next month', 'nextmonth' => $today->addMonth(),
            'mon', 'monday' => $today->next(CarbonImmutable::MONDAY),
            'tue', 'tuesday' => $today->next(CarbonImmutable::TUESDAY),
            'wed', 'wednesday' => $today->next(CarbonImmutable::WEDNESDAY),
            'thu', 'thursday' => $today->next(CarbonImmutable::THURSDAY),
            'fri', 'friday' => $today->next(CarbonImmutable::FRIDAY),
            'sat', 'saturday' => $today->next(CarbonImmutable::SATURDAY),
            'sun', 'sunday' => $today->next(CarbonImmutable::SUNDAY),
            default => (function () use ($clean, $today): ?CarbonImmutable {
                if (preg_match('/^\+(\d{1,3})d$/', $clean, $m)) {
                    return $today->addDays((int) $m[1]);
                }
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $clean)) {
                    $dt = CarbonImmutable::createFromFormat('!Y-m-d', $clean);
                    $errors = CarbonImmutable::getLastErrors();
                    if ($dt && (! is_array($errors) || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                        return $dt;
                    }
                }

                return null;
            })(),
        };
    }

    /**
     * @return list<array{text: string, callback_data: string}>
     */
    private function pillarButtonsRow(int $taskId): array
    {
        return [
            ['text' => '💪 Body', 'callback_data' => "task_pillar:{$taskId}:body"],
            ['text' => '🧠 Mindset', 'callback_data' => "task_pillar:{$taskId}:mindset"],
            ['text' => '🌿 Daily Life', 'callback_data' => "task_pillar:{$taskId}:daily_life"],
            ['text' => '💻 Coding', 'callback_data' => "task_pillar:{$taskId}:programming"],
        ];
    }

    private function ensureDeadlineRemindersEnabled(User $user): void
    {
        $connection = $user->telegramConnection;
        if ($connection && ! $connection->notify_deadlines) {
            $connection->update(['notify_deadlines' => true]);
        }
    }

    private function touchInteraction(User $user): void
    {
        if ($user->telegramConnection) {
            $user->telegramConnection->forceFill(['last_interaction_at' => now()])->save();
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getPendingState(string $chatId): ?array
    {
        $state = Cache::get($this->pendingCacheKey($chatId));

        return is_array($state) ? $state : null;
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function setPendingState(string $chatId, array $state): void
    {
        Cache::put($this->pendingCacheKey($chatId), $state, now()->addMinutes(self::PENDING_TTL_MINUTES));
    }

    private function clearPendingState(string $chatId): void
    {
        Cache::forget($this->pendingCacheKey($chatId));
    }

    private function pendingCacheKey(string $chatId): string
    {
        return "telegram_pending:{$chatId}";
    }

    private function resolveLinkedUser(string $chatId): ?User
    {
        $connection = TelegramConnection::query()
            ->with('user')
            ->where('chat_id', $chatId)
            ->where('is_active', true)
            ->first();

        if ($connection?->user) {
            return $connection->user;
        }

        $defaultChatId = trim((string) config('services.telegram.default_chat_id'));
        if ($defaultChatId !== '' && $defaultChatId === $chatId) {
            return User::query()->first();
        }

        return null;
    }

    private function tasks(): TaskService
    {
        return $this->taskService ?? app(TaskService::class);
    }

    /**
     * @return array{command: string, raw_command: string, args: string}
     */
    private function parseCommand(string $text): array
    {
        $cleaned = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text) ?? $text;
        $cleaned = trim($cleaned);

        if (! str_starts_with($cleaned, '/')) {
            return ['command' => 'help', 'raw_command' => '', 'args' => $cleaned];
        }

        $parts = preg_split('/\s+/', $cleaned, 2) ?: [];
        $head = ltrim((string) ($parts[0] ?? ''), '/');
        // Strip @BotUsername suffix (e.g. /tasks@otpjava_bot) and trailing punctuation like ":"
        $rawCommand = rtrim((string) strtok($head, '@'), ':');
        $normalized = strtolower(str_replace(['-', '_'], '', $rawCommand));

        return [
            'command' => $normalized,
            'raw_command' => strtolower($rawCommand),
            'args' => trim((string) ($parts[1] ?? '')),
        ];
    }
}
