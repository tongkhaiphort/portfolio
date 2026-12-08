<?php

namespace App\Console\Commands;

use App\Models\TelegramConnection;
use App\Services\TaskService;
use App\Services\TelegramBotService;
use Illuminate\Console\Command;

class TelegramRemindCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:remind
        {--digest : Also send the daily schedule and active todo summary}
        {--soon : Send 20-minute-before alerts for tasks with due times}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send 20-minute pre-task alerts, 1-2 day deadline reminders, optional daily briefs, and prune completed tasks';

    public function handle(TelegramBotService $telegram, TaskService $tasks): int
    {
        $pruned = $tasks->pruneExpiredCompletedTasks(5);

        if (! $telegram->isConfigured()) {
            $this->warn('TELEGRAM_BOT_TOKEN is not configured; skipping reminders.');

            return self::SUCCESS;
        }

        $connections = TelegramConnection::query()
            ->with('user')
            ->where('is_active', true)
            ->whereNotNull('chat_id')
            ->get();

        $sentCount = 0;
        foreach ($connections as $connection) {
            $user = $connection->user;
            if (! $user) {
                continue;
            }

            if ($connection->notify_deadlines) {
                $sentCount += $telegram->sendUpcomingTimeRemindersForUser($user, 20);
            }

            if ($this->option('soon')) {
                continue;
            }

            if ($this->option('digest') && $connection->notify_daily_summary) {
                if ($telegram->sendDailyDigestForUser($user)) {
                    $sentCount++;
                }
            }

            if ($connection->notify_deadlines) {
                if ($telegram->sendDeadlineRemindersForUser($user)) {
                    $sentCount++;
                }
            }
        }

        $this->info("Dispatched {$sentCount} Telegram notification(s) and auto-cleared {$pruned} completed task(s).");

        return self::SUCCESS;
    }
}
