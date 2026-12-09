<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TelegramConnection;
use App\Services\TelegramBotService;
use App\Services\TelegramCommandHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

class TelegramBotController extends Controller
{
    public function __construct(
        private readonly TelegramBotService $telegram,
        private readonly TelegramCommandHandler $commandHandler,
    ) {}

    /**
     * Public Telegram webhook receiver protected by X-Telegram-Bot-Api-Secret-Token.
     */
    public function webhook(Request $request): JsonResponse
    {
        $configuredSecret = trim((string) config('services.telegram.webhook_secret'));
        if ($configuredSecret !== '') {
            $incomingSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if ($incomingSecret === '' || ! hash_equals($configuredSecret, $incomingSecret)) {
                return response()->json(['ok' => false, 'message' => 'Invalid webhook secret token.'], 403);
            }
        }

        $payload = $request->all();
        if (is_array($payload) && $payload !== []) {
            $this->commandHandler->handleUpdate($payload);
        }

        return response()->json(['ok' => true], 200);
    }

    /**
     * Trigger scheduled Telegram reminders/digests from an external cron runner on free hosts.
     */
    public function triggerReminders(Request $request): JsonResponse
    {
        $configuredSecret = trim((string) config('services.telegram.webhook_secret'));
        if ($configuredSecret === '') {
            return response()->json([
                'ok' => false,
                'message' => 'TELEGRAM_WEBHOOK_SECRET must be configured before using the cron reminder endpoint.',
            ], 503);
        }

        $incomingSecret = (string) ($request->header('X-Telegram-Bot-Api-Secret-Token')
            ?: $request->header('X-Cron-Secret', ''));

        if ($incomingSecret === '' || ! hash_equals($configuredSecret, $incomingSecret)) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid cron secret token.',
            ], 403);
        }

        $options = [];
        if ($request->boolean('soon')) {
            $options['--soon'] = true;
        }
        if ($request->boolean('digest')) {
            $options['--digest'] = true;
        }

        Artisan::call('telegram:remind', $options);

        return response()->json([
            'ok' => true,
            'message' => trim(Artisan::output()) ?: 'Telegram reminders executed.',
        ], 200);
    }

    /**
     * Return Telegram Bot status and current user's connection settings.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $connection = TelegramConnection::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'is_active' => true,
                'notify_new_contact' => true,
                'notify_deadlines' => true,
                'notify_daily_summary' => true,
            ],
        );

        $botUsername = $this->telegram->botUsername();
        $activeToken = ($connection->link_token && $connection->link_token_expires_at?->isFuture())
            ? $connection->link_token
            : null;

        $appUrl = rtrim((string) config('app.url'), '/');

        return response()->json([
            'ok' => true,
            'bot_configured' => $this->telegram->isConfigured(),
            'bot_username' => $botUsername,
            'webhook_endpoint' => $appUrl !== '' ? "{$appUrl}/api/telegram/webhook" : '/api/telegram/webhook',
            'connection' => [
                'linked' => $connection->isLinked(),
                'chat_id' => $connection->chat_id,
                'telegram_username' => $connection->telegram_username,
                'first_name' => $connection->first_name,
                'is_active' => $connection->is_active,
                'notify_new_contact' => $connection->notify_new_contact,
                'notify_deadlines' => $connection->notify_deadlines,
                'notify_daily_summary' => $connection->notify_daily_summary,
                'last_interaction_at' => $connection->last_interaction_at?->toIso8601String(),
                'last_notified_at' => $connection->last_notified_at?->toIso8601String(),
                'link_token' => $activeToken,
                'link_command' => $activeToken ? "/link {$activeToken}" : null,
                'deep_link' => ($activeToken && $botUsername) ? "https://t.me/{$botUsername}?start={$activeToken}" : null,
            ],
        ], 200);
    }

    /**
     * Generate a short-lived single-use /link code for connecting Telegram.
     */
    public function generateLinkToken(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = strtoupper(Str::random(10));
        $expiresAt = now()->addMinutes(30);

        TelegramConnection::updateOrCreate(
            ['user_id' => $user->id],
            [
                'link_token' => $token,
                'link_token_expires_at' => $expiresAt,
            ],
        );

        $botUsername = $this->telegram->botUsername();

        return response()->json([
            'ok' => true,
            'link_token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
            'link_command' => "/link {$token}",
            'deep_link' => $botUsername ? "https://t.me/{$botUsername}?start={$token}" : null,
        ], 200);
    }

    /**
     * Update Telegram notification preferences or manual chat ID.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'chat_id' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^-?\d{5,20}$/'],
            'is_active' => ['sometimes', 'boolean'],
            'notify_new_contact' => ['sometimes', 'boolean'],
            'notify_deadlines' => ['sometimes', 'boolean'],
            'notify_daily_summary' => ['sometimes', 'boolean'],
        ], [
            'chat_id.regex' => 'Chat ID must be numeric digits (e.g. 123456789). Send /link CODE inside the Telegram app instead.',
        ]);

        $connection = TelegramConnection::firstOrCreate(['user_id' => $request->user()->id]);
        $connection->fill($validated);
        $connection->save();

        return response()->json([
            'ok' => true,
            'message' => 'Telegram preferences updated.',
            'connection' => $connection->refresh(),
        ], 200);
    }

    /**
     * Send a verification test message to the user's linked Telegram chat.
     */
    public function sendTest(Request $request): JsonResponse
    {
        if (! $this->telegram->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Set TELEGRAM_BOT_TOKEN in backend environment variables first.',
            ], 422);
        }

        $chatId = $this->telegram->resolveChatIdForUser($request->user());
        if ($chatId === null) {
            return response()->json([
                'ok' => false,
                'message' => 'No Telegram chat linked yet. Generate a link code and send /link in Telegram.',
            ], 422);
        }

        $sent = $this->telegram->sendMessage(
            $chatId,
            "🍊 <b>PO Test Ping!</b>\nYour Telegram Bot is connected to <b>NovaPortfolio</b>.\nTry <code>/today</code>, <code>/tasks</code>, or <code>/month</code>!"
        );

        return response()->json([
            'ok' => $sent,
            'message' => $sent ? 'Test message sent to Telegram.' : 'Telegram API did not accept the message. Check bot token & chat ID.',
        ], $sent ? 200 : 502);
    }

    /**
     * Manually push a daily brief + upcoming deadline alerts to Telegram.
     */
    public function sendDigest(Request $request): JsonResponse
    {
        if (! $this->telegram->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'Set TELEGRAM_BOT_TOKEN in backend environment variables first.',
            ], 422);
        }

        $user = $request->user();
        if ($this->telegram->resolveChatIdForUser($user) === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Link your Telegram chat before sending digests.',
            ], 422);
        }

        $digestSent = $this->telegram->sendDailyDigestForUser($user);
        $remindersSent = $this->telegram->sendDeadlineRemindersForUser($user);

        return response()->json([
            'ok' => $digestSent || $remindersSent,
            'digest_sent' => $digestSent,
            'reminders_sent' => $remindersSent,
            'message' => ($digestSent || $remindersSent)
                ? 'Sent workspace digest to Telegram.'
                : 'Could not deliver digest to Telegram.',
        ], ($digestSent || $remindersSent) ? 200 : 502);
    }

    /**
     * Register the backend webhook URL with Telegram Bot API (for production HTTPS like Render).
     */
    public function registerWebhook(Request $request): JsonResponse
    {
        if (! $this->telegram->isConfigured()) {
            return response()->json([
                'ok' => false,
                'message' => 'TELEGRAM_BOT_TOKEN is missing.',
            ], 422);
        }

        $validated = $request->validate([
            'url' => ['sometimes', 'nullable', 'url', 'max:300'],
        ]);

        $appUrl = rtrim((string) config('app.url'), '/');
        $targetUrl = trim((string) ($validated['url'] ?? '')) ?: "{$appUrl}/api/telegram/webhook";

        if (! str_starts_with($targetUrl, 'https://')) {
            return response()->json([
                'ok' => false,
                'message' => 'Telegram webhooks require an HTTPS URL (use php artisan telegram:poll for local HTTP dev).',
            ], 422);
        }

        $secret = trim((string) config('services.telegram.webhook_secret')) ?: null;
        $result = $this->telegram->setWebhook($targetUrl, $secret);

        return response()->json([
            'ok' => (bool) ($result['ok'] ?? false),
            'webhook_url' => $targetUrl,
            'telegram_response' => $result,
        ], ! empty($result['ok']) ? 200 : 502);
    }

    /**
     * Disconnect the user's Telegram chat link.
     */
    public function destroy(Request $request): JsonResponse
    {
        $connection = TelegramConnection::query()
            ->where('user_id', $request->user()->id)
            ->first();

        if ($connection) {
            $connection->update([
                'chat_id' => null,
                'telegram_user_id' => null,
                'telegram_username' => null,
                'first_name' => null,
                'link_token' => null,
                'link_token_expires_at' => null,
                'is_active' => false,
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Telegram connection removed.',
        ], 200);
    }
}
