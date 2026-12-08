<?php

namespace App\Console\Commands;

use App\Services\TaskService;
use App\Services\TelegramBotService;
use App\Services\TelegramCommandHandler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class TelegramPollCommand extends Command
{
    private const RELOAD_EXIT_CODE = 42;

    private const OFFSET_CACHE_KEY = 'telegram:poll:offset';

    private const MAINTENANCE_INTERVAL_SECONDS = 25;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:poll
        {--once : Process currently pending updates and exit}
        {--worker : Run as an inner polling worker process}
        {--offset=0 : Initial Telegram update offset}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Long-poll Telegram Bot updates for local development without a public HTTPS webhook';

    public function handle(TelegramBotService $telegram, TelegramCommandHandler $handler): int
    {
        if (! $telegram->isConfigured()) {
            $this->error('TELEGRAM_BOT_TOKEN is not set in backend/.env.');

            return self::FAILURE;
        }

        if ($this->option('once') || $this->option('worker')) {
            return $this->runPollLoop($telegram, $handler);
        }

        // Default supervised mode: removes any conflicting webhook, syncs commands,
        // and transparently restarts the PHP worker whenever bot source files change.
        $telegram->deleteWebhook();
        $telegram->syncBotCommands();

        $me = $telegram->getMe();
        $botHandle = ! empty($me['ok']) && isset($me['result']['username'])
            ? '@'.$me['result']['username']
            : 'PO Bot';

        $this->info("Listening for Telegram updates ({$botHandle}) with auto-reload & 20m reminders... Press Ctrl+C to stop.");

        $offset = max(0, (int) $this->option('offset'));
        if ($offset === 0) {
            $offset = max(0, (int) Cache::get(self::OFFSET_CACHE_KEY, 0));
        }

        while (true) {
            $cmd = escapeshellarg(PHP_BINARY).' '
                .escapeshellarg(base_path('artisan')).' '
                .'telegram:poll --worker --offset='.$offset;

            $descriptors = [
                0 => STDIN,
                1 => STDOUT,
                2 => STDERR,
            ];

            $process = proc_open($cmd, $descriptors, $pipes, base_path());
            if (! is_resource($process)) {
                $this->warn('Subprocess reload unavailable; running direct polling loop.');

                return $this->runPollLoop($telegram, $handler);
            }

            $exitCode = proc_close($process);
            $offset = max($offset, (int) Cache::get(self::OFFSET_CACHE_KEY, $offset));

            if ($exitCode !== self::RELOAD_EXIT_CODE) {
                return $exitCode;
            }

            $this->line('['.now()->format('H:i:s').'] Reloaded bot worker to pick up code changes.');
        }
    }

    private function runPollLoop(TelegramBotService $telegram, TelegramCommandHandler $handler): int
    {
        if ($this->option('once')) {
            $telegram->deleteWebhook();
            $telegram->syncBotCommands();
        }

        $offset = max(0, (int) $this->option('offset'));
        if ($offset === 0) {
            $offset = max(0, (int) Cache::get(self::OFFSET_CACHE_KEY, 0));
        }

        $bootStamp = $this->latestSourceMtime();
        $pollTimeout = $this->option('once') ? 1 : 10;
        $lastMaintenanceAt = 0;

        do {
            if (time() - $lastMaintenanceAt >= self::MAINTENANCE_INTERVAL_SECONDS) {
                $lastMaintenanceAt = time();
                $this->runBackgroundMaintenance($telegram);
            }

            $res = $telegram->getUpdates($offset, $pollTimeout);

            if (empty($res['ok'])) {
                $desc = (string) ($res['description'] ?? 'Unknown polling error');
                if (! $this->option('once')) {
                    $this->warn('['.now()->format('H:i:s')."] Telegram getUpdates retry: {$desc}");
                    sleep(2);
                }
            } elseif (is_array($res['result'] ?? null)) {
                foreach ($res['result'] as $update) {
                    if (! is_array($update)) {
                        continue;
                    }

                    $updateId = (int) ($update['update_id'] ?? 0);
                    if ($updateId >= $offset) {
                        $offset = $updateId + 1;
                        Cache::put(self::OFFSET_CACHE_KEY, $offset, now()->addDay());
                    }

                    $summary = $this->describeUpdate($update);
                    try {
                        $handler->handleUpdate($update);
                        $this->line('['.now()->format('H:i:s')."] Handled {$summary}");
                    } catch (Throwable $e) {
                        Log::error('Telegram update processing error', [
                            'update_id' => $updateId,
                            'summary' => $summary,
                            'error' => $e->getMessage(),
                        ]);
                        $this->error('['.now()->format('H:i:s')."] Failed {$summary}: {$e->getMessage()}");
                    }
                }
            }

            if ($this->option('worker') && $this->latestSourceMtime() > $bootStamp) {
                return self::RELOAD_EXIT_CODE;
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }

    private function runBackgroundMaintenance(TelegramBotService $telegram): void
    {
        try {
            $reminded = $telegram->dispatchDueSoonReminders(20);
            if ($reminded > 0) {
                $this->line('['.now()->format('H:i:s')."] Sent {$reminded} 20-min task reminder(s).");
            }

            $pruned = app(TaskService::class)->pruneExpiredCompletedTasks(5);
            if ($pruned > 0) {
                $this->line('['.now()->format('H:i:s')."] Auto-cleared {$pruned} completed task(s) after 5m & synced ID sequence.");
            }
        } catch (Throwable $e) {
            Log::warning('Telegram periodic maintenance failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @param  array<string, mixed>  $update
     */
    private function describeUpdate(array $update): string
    {
        if (isset($update['callback_query']['data'])) {
            return 'callback: '.(string) $update['callback_query']['data'];
        }

        if (isset($update['message']['text'])) {
            return 'message: '.mb_strimwidth((string) $update['message']['text'], 0, 60, '…');
        }

        return 'update #'.(string) ($update['update_id'] ?? '?');
    }

    private function latestSourceMtime(): int
    {
        $paths = [
            app_path('Services/TelegramBotService.php'),
            app_path('Services/TelegramCommandHandler.php'),
            app_path('Services/TaskService.php'),
            app_path('Models/Task.php'),
            app_path('Models/TelegramConnection.php'),
        ];

        $latest = 0;
        foreach ($paths as $path) {
            if (is_file($path)) {
                $mtime = (int) filemtime($path);
                if ($mtime > $latest) {
                    $latest = $mtime;
                }
            }
        }

        return $latest;
    }
}
