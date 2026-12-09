<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TelegramConnection;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TelegramBotIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.telegram.bot_token', '123456:TEST_BOT_TOKEN');
        config()->set('services.telegram.bot_username', 'po_portfolio_bot');
        config()->set('services.telegram.webhook_secret', 'secret_hook_token_123');
        config()->set('app.url', 'https://portfolio-api.onrender.com');
    }

    public function test_sanctum_endpoints_require_authentication_and_webhook_verifies_secret(): void
    {
        $this->getJson('/api/telegram/status')->assertUnauthorized();
        $this->postJson('/api/telegram/link-token')->assertUnauthorized();

        $this->postJson('/api/telegram/webhook', ['update_id' => 1], [
            'X-Telegram-Bot-Api-Secret-Token' => 'wrong_secret',
        ])->assertForbidden();

        $this->postJson('/api/telegram/webhook', ['update_id' => 2], [
            'X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123',
        ])->assertOk()->assertJson(['ok' => true]);
    }

    public function test_link_flow_todo_commands_month_balance_and_contact_alerts(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 99]], 200),
        ]);

        $owner = User::factory()->create(['name' => 'Phort Tongkhai']);
        Sanctum::actingAs($owner);

        // 1. Unlinked stranger cannot run /tasks
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 10,
            'message' => [
                'chat' => ['id' => 999888],
                'from' => ['id' => 999888, 'first_name' => 'Stranger'],
                'text' => '/tasks',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $this->assertDatabaseCount('tasks', 0);

        // 2. Generate link token and connect owner chat via /link
        $tokenRes = $this->postJson('/api/telegram/link-token');
        $tokenRes->assertOk()->assertJsonPath('ok', true);
        $token = $tokenRes->json('link_token');
        $this->assertNotEmpty($token);

        $this->postJson('/api/telegram/webhook', [
            'update_id' => 11,
            'message' => [
                'chat' => ['id' => 777666],
                'from' => ['id' => 777666, 'username' => 'tongkhai08', 'first_name' => 'Phort'],
                'text' => "/link {$token}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $connection = TelegramConnection::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame('777666', $connection->chat_id);
        $this->assertSame('tongkhai08', $connection->telegram_username);
        $this->assertNull($connection->link_token);

        // 3. Explicit #Body tag is preserved when user provides it
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 12,
            'message' => [
                'chat' => ['id' => 777666],
                'from' => ['id' => 777666, 'username' => 'tongkhai08'],
                'text' => '/add 25-min outdoor walk #Body',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $task = Task::query()->where('user_id', $owner->id)->firstOrFail();
        $this->assertSame('25-min outdoor walk', $task->title);
        $this->assertContains('#Body', $task->tags);

        // 3b. Plain task stays simple (no forced #Coding/#DailyLife tag) and still classifies as Daily Life
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 112,
            'message' => [
                'chat' => ['id' => 777666],
                'from' => ['id' => 777666, 'username' => 'tongkhai08'],
                'text' => '/add go out with my friends',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $socialTask = Task::query()->where('title', 'go out with my friends')->firstOrFail();
        $this->assertSame(['telegram'], $socialTask->tags);
        $this->assertSame('', app(TelegramBotService::class)->extractPrimaryTag($socialTask));
        $this->assertSame('daily_life', app(TelegramBotService::class)->classifyPillar('', $socialTask->title));

        // Optional inline pillar button can add or clear category tags anytime
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 113,
            'callback_query' => [
                'id' => 'cb_pillar_1',
                'from' => ['id' => 777666],
                'message' => ['chat' => ['id' => 777666]],
                'data' => "task_pillar:{$socialTask->id}:mindset",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();
        $this->assertContains('#Mindset', $socialTask->refresh()->tags);

        $this->postJson('/api/telegram/webhook', [
            'update_id' => 114,
            'callback_query' => [
                'id' => 'cb_pillar_clear',
                'from' => ['id' => 777666],
                'message' => ['chat' => ['id' => 777666]],
                'data' => "task_pillar:{$socialTask->id}:none",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();
        $this->assertSame(['telegram'], $socialTask->refresh()->tags);

        // 4. Create schedule item + inspect /today and /month
        Schedule::create([
            'user_id' => $owner->id,
            'title' => 'Algorithms Lecture',
            'schedule_group' => 'school',
            'day_of_week' => (int) now()->dayOfWeekIso,
            'start_time' => '09:00',
            'end_time' => '10:30',
            'color' => 'blue',
        ]);

        $this->postJson('/api/telegram/webhook', [
            'update_id' => 13,
            'message' => [
                'chat' => ['id' => 777666],
                'text' => '/month',
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        // 5. Complete task via inline button callback_query
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 14,
            'callback_query' => [
                'id' => 'cb_done_1',
                'from' => ['id' => 777666],
                'message' => ['chat' => ['id' => 777666]],
                'data' => "task_done:{$task->id}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $this->assertSame('done', $task->refresh()->status);
        $this->assertNotNull($task->completed_at);

        // 6. Public contact form triggers Telegram alert + inline Mark Read marks inquiry as read
        $contactRes = $this->postJson('/api/contacts', [
            'name' => 'Recruiter Jane',
            'email' => 'jane@example.com',
            'company' => 'Acme Labs',
            'subject' => 'Full-Stack Role',
            'message' => 'Would love to chat about a backend & Vue role.',
        ]);
        $contactRes->assertCreated();
        $contactId = $contactRes->json('contact.id');

        Http::assertSent(fn ($req) => str_contains($req->url(), 'sendMessage')
            && str_contains((string) ($req['text'] ?? ''), 'Recruiter Jane'));

        $this->postJson('/api/telegram/webhook', [
            'update_id' => 15,
            'callback_query' => [
                'id' => 'cb_read_1',
                'from' => ['id' => 777666],
                'message' => ['chat' => ['id' => 777666]],
                'data' => "contact_read:{$contactId}",
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $this->assertSame('read', Contact::findOrFail($contactId)->status);

        // 7. Test ping, digest, webhook register, preferences & disconnect
        $this->postJson('/api/telegram/test')->assertOk()->assertJsonPath('ok', true);
        $this->postJson('/api/telegram/digest')->assertOk()->assertJsonPath('ok', true);
        $this->postJson('/api/telegram/webhook/register')->assertOk()
            ->assertJsonPath('webhook_url', 'https://portfolio-api.onrender.com/api/telegram/webhook');

        $this->putJson('/api/telegram/preferences', [
            'notify_deadlines' => false,
        ])->assertOk()->assertJsonPath('connection.notify_deadlines', false);

        $this->artisan('telegram:remind --digest')->assertSuccessful();

        $this->deleteJson('/api/telegram/connection')->assertOk();
        $this->assertFalse($connection->refresh()->isLinked());
    }

    public function test_all_twenty_commands_interactive_flows_and_settings_toggle(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 101]], 200),
        ]);

        $owner = User::factory()->create(['name' => 'Phort Tongkhai']);
        $connection = TelegramConnection::create([
            'user_id' => $owner->id,
            'chat_id' => '555444',
            'is_active' => true,
            'notify_new_contact' => true,
            'notify_deadlines' => true,
            'notify_daily_summary' => true,
        ]);

        $sendWebhook = fn (array $payload) => $this->postJson(
            '/api/telegram/webhook',
            $payload,
            ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123']
        )->assertOk();

        // 1. /addmany interactive prompt -> plain multi-line message
        $sendWebhook([
            'update_id' => 201,
            'message' => ['chat' => ['id' => 555444], 'text' => '/addmany'],
        ]);
        $sendWebhook([
            'update_id' => 202,
            'message' => [
                'chat' => ['id' => 555444],
                'text' => "- Buy coffee #DailyLife\n2. 30-min workout #Body\nRead 10 pages #Mindset",
            ],
        ]);

        $coffeeTask = Task::query()->where('title', 'Buy coffee')->firstOrFail();
        $workoutTask = Task::query()->where('title', '30-min workout')->firstOrFail();
        $readTask = Task::query()->where('title', 'Read 10 pages')->firstOrFail();
        $this->assertContains('#DailyLife', $coffeeTask->tags);
        $this->assertContains('#Body', $workoutTask->tags);
        $this->assertContains('#Mindset', $readTask->tags);

        // 2. /plan monthly & daily
        $sendWebhook([
            'update_id' => 203,
            'message' => ['chat' => ['id' => 555444], 'text' => '/plan monthly Ship portfolio v2; Journal weekly #Mindset'],
        ]);
        $shipTask = Task::query()->where('title', 'Ship portfolio v2')->firstOrFail();
        $this->assertSame(now()->endOfMonth()->toDateString(), $shipTask->due_date->toDateString());
        $this->assertContains('plan:monthly', $shipTask->tags);

        // 3. /edit interactive + direct + /cancel + #none tag removal
        $sendWebhook([
            'update_id' => 204,
            'message' => ['chat' => ['id' => 555444], 'text' => '/edit'],
        ]);
        $sendWebhook([
            'update_id' => 205,
            'message' => ['chat' => ['id' => 555444], 'text' => '/cancel'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'No active operation to cancel'));

        $sendWebhook([
            'update_id' => 206,
            'message' => ['chat' => ['id' => 555444], 'text' => "/edit {$coffeeTask->id}"],
        ]);
        $sendWebhook([
            'update_id' => 207,
            'message' => ['chat' => ['id' => 555444], 'text' => 'Pending edit test'],
        ]);
        $this->assertSame('Pending edit test', $coffeeTask->refresh()->title);

        $sendWebhook([
            'update_id' => 208,
            'message' => ['chat' => ['id' => 555444], 'text' => "/edit {$coffeeTask->id}"],
        ]);
        $sendWebhook([
            'update_id' => 209,
            'message' => ['chat' => ['id' => 555444], 'text' => '/cancel'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Cancelled the current operation'));

        $sendWebhook([
            'update_id' => 210,
            'message' => ['chat' => ['id' => 555444], 'text' => "/edit {$coffeeTask->id} Grab iced coffee #none"],
        ]);
        $this->assertSame('Grab iced coffee', $coffeeTask->refresh()->title);
        $this->assertSame(['telegram'], $coffeeTask->tags);

        // 4. /reschedule -> tomorrow, then check /tomorrow & /week
        $sendWebhook([
            'update_id' => 211,
            'message' => ['chat' => ['id' => 555444], 'text' => "/reschedule {$coffeeTask->id} tomorrow"],
        ]);
        $this->assertSame(now()->addDay()->toDateString(), $coffeeTask->refresh()->due_date->toDateString());

        $sendWebhook([
            'update_id' => 212,
            'message' => ['chat' => ['id' => 555444], 'text' => '/tomorrow'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Tomorrow')
            && str_contains((string) ($req['text'] ?? ''), 'Grab iced coffee'));

        $sendWebhook([
            'update_id' => 213,
            'message' => ['chat' => ['id' => 555444], 'text' => '/week'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'This Week'));

        // 5. /overdue detection
        $lateTask = Task::create([
            'user_id' => $owner->id,
            'title' => 'Renew passport',
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => now()->subDays(3)->toDateString(),
            'tags' => ['telegram'],
        ]);
        $sendWebhook([
            'update_id' => 214,
            'message' => ['chat' => ['id' => 555444], 'text' => '/overdue'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Renew passport')
            && str_contains((string) ($req['text'] ?? ''), '3d overdue'));

        // 6. /repeat & recurring completion spawns next occurrence
        $sendWebhook([
            'update_id' => 215,
            'message' => ['chat' => ['id' => 555444], 'text' => "/repeat {$workoutTask->id} daily"],
        ]);
        $this->assertTrue($workoutTask->refresh()->is_recurring);
        $this->assertSame('daily', $workoutTask->recurrence_rule);

        $sendWebhook([
            'update_id' => 216,
            'message' => ['chat' => ['id' => 555444], 'text' => "/done {$workoutTask->id}"],
        ]);
        $this->assertSame('done', $workoutTask->refresh()->status);
        $nextWorkout = Task::query()
            ->where('user_id', $owner->id)
            ->where('title', '30-min workout')
            ->where('id', '!=', $workoutTask->id)
            ->firstOrFail();
        $this->assertSame('todo', $nextWorkout->status);
        $this->assertSame(now()->addDay()->toDateString(), $nextWorkout->due_date->toDateString());

        // 7. /remind sets due_time & due_date
        $sendWebhook([
            'update_id' => 217,
            'message' => ['chat' => ['id' => 555444], 'text' => "/remind {$readTask->id} 19:30"],
        ]);
        $this->assertSame('19:30:00', $readTask->refresh()->due_time);

        $sendWebhook([
            'update_id' => 218,
            'message' => ['chat' => ['id' => 555444], 'text' => '/remind Call dentist tomorrow 9am'],
        ]);
        $dentistTask = Task::query()->where('title', 'Call dentist')->firstOrFail();
        $this->assertSame(now()->addDay()->toDateString(), $dentistTask->due_date->toDateString());
        $this->assertSame('09:00:00', $dentistTask->due_time);

        // 8. /progress, /settings & pref_toggle callback, /delete
        $sendWebhook([
            'update_id' => 219,
            'message' => ['chat' => ['id' => 555444], 'text' => '/progress'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Productivity Progress Report'));

        $sendWebhook([
            'update_id' => 220,
            'message' => ['chat' => ['id' => 555444], 'text' => '/settings'],
        ]);
        $sendWebhook([
            'update_id' => 221,
            'callback_query' => [
                'id' => 'cb_pref_1',
                'from' => ['id' => 555444],
                'message' => ['chat' => ['id' => 555444]],
                'data' => 'pref_toggle:notify_deadlines',
            ],
        ]);
        $this->assertFalse($connection->refresh()->notify_deadlines);

        $sendWebhook([
            'update_id' => 222,
            'message' => ['chat' => ['id' => 555444], 'text' => "/delete {$lateTask->id}"],
        ]);
        $this->assertDatabaseMissing('tasks', ['id' => $lateTask->id]);

        // 9. syncBotCommands registers all 20 menu commands
        $syncRes = app(TelegramBotService::class)->syncBotCommands();
        $this->assertTrue((bool) ($syncRes['ok'] ?? false));
        Http::assertSent(function ($req) {
            if (! str_contains($req->url(), 'setMyCommands')) {
                return false;
            }
            $commands = collect($req['commands'] ?? [])->pluck('command')->all();

            return count($commands) === 20
                && in_array('addmany', $commands, true)
                && in_array('plan', $commands, true)
                && in_array('tomorrow', $commands, true)
                && in_array('cancel', $commands, true);
        });
    }

    public function test_command_arguments_optional_category_plan_nextweek_and_friendly_errors(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 301]], 200),
        ]);

        $owner = User::factory()->create(['name' => 'Phort Tongkhai']);
        TelegramConnection::create([
            'user_id' => $owner->id,
            'chat_id' => '888333',
            'is_active' => true,
            'notify_new_contact' => true,
            'notify_deadlines' => true,
            'notify_daily_summary' => true,
        ]);

        $sendWebhook = fn (array $payload) => $this->postJson(
            '/api/telegram/webhook',
            $payload,
            ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123']
        )->assertOk();

        // 1. /add Learn Laravel keeps plain todo without forcing #Coding, while balance classification detects programming
        $sendWebhook([
            'update_id' => 301,
            'message' => ['chat' => ['id' => 888333], 'text' => '/add@otpjava_bot Learn Laravel'],
        ]);
        $laravelTask = Task::query()->where('title', 'Learn Laravel')->firstOrFail();
        $this->assertSame(['telegram'], $laravelTask->tags);
        $this->assertSame('programming', app(TelegramBotService::class)->classifyPillar('', $laravelTask->title));

        // /tasks shows plain todo cleanly without injecting #Coding
        $sendWebhook([
            'update_id' => 3011,
            'message' => ['chat' => ['id' => 888333], 'text' => '/tasks'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Learn Laravel')
            && ! str_contains((string) ($req['text'] ?? ''), '#Coding'));

        // 2. /plan nextweek (prompt) -> next plain text adds tasks due next week endOfWeek
        $sendWebhook([
            'update_id' => 302,
            'message' => ['chat' => ['id' => 888333], 'text' => '/plan nextweek'],
        ]);
        $sendWebhook([
            'update_id' => 303,
            'message' => ['chat' => ['id' => 888333], 'text' => "Deploy API v2\nGym 3x #Body"],
        ]);
        $deployTask = Task::query()->where('title', 'Deploy API v2')->firstOrFail();
        $this->assertSame(now()->addWeek()->endOfWeek()->toDateString(), $deployTask->due_date->toDateString());
        $this->assertContains('plan:nextweek', $deployTask->tags);

        // 3. /add #Body (tag without title) rejects empty title safely
        $sendWebhook([
            'update_id' => 304,
            'message' => ['chat' => ['id' => 888333], 'text' => '/add #Body'],
        ]);
        $this->assertDatabaseMissing('tasks', ['title' => '#Body']);

        // 4. Close typo (/taks) gives helpful suggestion instead of bare Unknown command
        $sendWebhook([
            'update_id' => 305,
            'message' => ['chat' => ['id' => 888333], 'text' => '/taks'],
        ]);
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Did you mean')
            && str_contains((string) ($req['text'] ?? ''), '/tasks'));

        // 5. /add_many underscore alias works identically to /addmany without forcing tags
        $sendWebhook([
            'update_id' => 306,
            'message' => ['chat' => ['id' => 888333], 'text' => '/add_many Drink water #Body; Buy milk'],
        ]);
        $waterTask = Task::query()->where('user_id', $owner->id)->where('title', 'Drink water')->firstOrFail();
        $milkTask = Task::query()->where('user_id', $owner->id)->where('title', 'Buy milk')->firstOrFail();
        $this->assertContains('#Body', $waterTask->tags);
        $this->assertSame(['telegram'], $milkTask->tags);

        // 6. All registered view/control commands respond without error
        foreach ([
            '/start',
            '/help',
            '/today',
            '/tomorrow',
            '/week',
            '/month',
            '/tasks',
            '/progress',
            '/overdue',
            '/settings',
            '/cancel',
        ] as $idx => $cmd) {
            $sendWebhook([
                'update_id' => 400 + $idx,
                'message' => ['chat' => ['id' => 888333], 'text' => $cmd],
            ]);
        }
    }

    public function test_twenty_minute_pre_reminder_five_minute_cleanup_and_id_reset(): void
    {
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 501]], 200),
        ]);

        $owner = User::factory()->create(['name' => 'Phort Tongkhai']);
        TelegramConnection::create([
            'user_id' => $owner->id,
            'chat_id' => '999111',
            'is_active' => true,
            'notify_new_contact' => true,
            'notify_deadlines' => true,
            'notify_daily_summary' => true,
        ]);

        $svc = app(TelegramBotService::class);
        $now = $svc->nowInBotTimezone();

        // 1. Task due in 18 minutes triggers 20-min-before alert once (and deduplicates second run)
        $dueSoon = Task::create([
            'user_id' => $owner->id,
            'title' => 'Standup meeting',
            'status' => 'todo',
            'priority' => 'high',
            'due_date' => $now->addMinutes(18)->toDateString(),
            'due_time' => $now->addMinutes(18)->format('H:i:00'),
            'tags' => ['telegram'],
        ]);

        // Task due in 45 minutes should NOT fire yet
        $dueLater = Task::create([
            'user_id' => $owner->id,
            'title' => 'Evening workout',
            'status' => 'todo',
            'priority' => 'medium',
            'due_date' => $now->addMinutes(45)->toDateString(),
            'due_time' => $now->addMinutes(45)->format('H:i:00'),
            'tags' => ['telegram', '#Body'],
        ]);

        $this->artisan('telegram:remind --soon')->assertSuccessful();

        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Standup meeting')
            && str_contains((string) ($req['text'] ?? ''), 'Reminder (in'));
        Http::assertNotSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Evening workout'));

        // Re-running does not send duplicate alert for the same time window
        $this->assertSame(0, $svc->sendUpcomingTimeRemindersForUser($owner, 20));

        // 2. Test /remind +30m relative expression
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 505,
            'message' => ['chat' => ['id' => 999111], 'text' => "/remind {$dueLater->id} +30m"],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();
        $this->assertNotNull($dueLater->refresh()->due_time);

        // 3. Test 5-minute auto-delete of completed tasks + archiving to MonthlyReview + /resetids back to #1
        $expiredDone = Task::create([
            'user_id' => $owner->id,
            'title' => 'Old finished item',
            'status' => 'done',
            'priority' => 'normal',
            'due_date' => now()->toDateString(),
            'completed_at' => now()->subMinutes(6),
            'tags' => ['telegram'],
        ]);

        // Remove the first task (#1) to create an ID gap (tasks #2, #3 remain)
        $dueSoon->delete();

        $this->artisan('telegram:remind --soon')->assertSuccessful();
        $this->assertDatabaseMissing('tasks', ['id' => $expiredDone->id]);

        $review = \App\Models\MonthlyReview::query()
            ->where('user_id', $owner->id)
            ->where('month', now()->subMinutes(6)->format('Y-m'))
            ->first();
        $this->assertNotNull($review);
        $this->assertNotEmpty($review->recorded_summary['items'] ?? []);

        // Now run /resetids -> remaining active task (#2) compacts back to #1
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 506,
            'message' => ['chat' => ['id' => 999111], 'text' => '/resetids'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $reindexed = Task::query()->where('user_id', $owner->id)->where('title', 'Evening workout')->firstOrFail();
        $this->assertSame(1, $reindexed->id);

        // Deleting remaining task resets sequence so next created task is #1 again
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 507,
            'message' => ['chat' => ['id' => 999111], 'text' => '/delete 1'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();
        $this->assertDatabaseCount('tasks', 0);

        $this->postJson('/api/telegram/webhook', [
            'update_id' => 508,
            'message' => ['chat' => ['id' => 999111], 'text' => '/add Fresh start task'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $fresh = Task::query()->where('user_id', $owner->id)->where('title', 'Fresh start task')->firstOrFail();
        $this->assertSame(1, $fresh->id);
    }

    public function test_telegram_document_upload_attach_and_files_commands(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        Http::fake([
            'api.telegram.org/bot*/getFile*' => Http::response([
                'ok' => true,
                'result' => ['file_id' => 'DOC_FILE_1', 'file_path' => 'documents/project_brief.pdf'],
            ], 200),
            'api.telegram.org/file/*' => Http::response('%PDF-1.4 fake pdf bytes', 200),
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 601]], 200),
        ]);

        $owner = User::factory()->create(['name' => 'Phort Tongkhai']);
        TelegramConnection::create([
            'user_id' => $owner->id,
            'chat_id' => '777888',
            'is_active' => true,
        ]);

        // 1. Send document directly with caption "/add Submit assignment"
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 601,
            'message' => [
                'chat' => ['id' => 777888],
                'caption' => '/add Submit assignment',
                'document' => [
                    'file_id' => 'DOC_FILE_1',
                    'file_name' => 'assignment.pdf',
                    'mime_type' => 'application/pdf',
                    'file_size' => 23,
                ],
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $task = Task::query()->where('user_id', $owner->id)->where('title', 'Submit assignment')->firstOrFail();
        $this->assertSame(['telegram'], $task->tags);

        $attachment = $task->attachments()->firstOrFail();
        $this->assertSame('assignment.pdf', $attachment->original_name);
        $this->assertSame('telegram', $attachment->source);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($attachment->path);

        // 2. /tasks shows attachment paperclip indicator
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 602,
            'message' => ['chat' => ['id' => 777888], 'text' => '/tasks'],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();
        Http::assertSent(fn ($req) => str_contains((string) ($req['text'] ?? ''), 'Submit assignment')
            && str_contains((string) ($req['text'] ?? ''), '📎 1'));

        // 3. /files <id> sends document back to Telegram
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 603,
            'message' => ['chat' => ['id' => 777888], 'text' => "/files {$task->id}"],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();
        Http::assertSent(fn ($req) => str_contains($req->url(), 'sendDocument'));

        // 4. Interactive /attach <id> + plain document upload attaches second file
        $this->postJson('/api/telegram/webhook', [
            'update_id' => 604,
            'message' => ['chat' => ['id' => 777888], 'text' => "/attach {$task->id}"],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $this->postJson('/api/telegram/webhook', [
            'update_id' => 605,
            'message' => [
                'chat' => ['id' => 777888],
                'document' => [
                    'file_id' => 'DOC_FILE_1',
                    'file_name' => 'notes.txt',
                    'mime_type' => 'text/plain',
                    'file_size' => 15,
                ],
            ],
        ], ['X-Telegram-Bot-Api-Secret-Token' => 'secret_hook_token_123'])->assertOk();

        $this->assertSame(2, $task->attachments()->count());
    }

    public function test_cron_remind_endpoint_requires_valid_secret_and_dispatches_reminders(): void
    {
        config()->set('services.telegram.webhook_secret', '');
        $this->postJson('/api/telegram/cron/remind')
            ->assertStatus(503)
            ->assertJsonPath('ok', false);

        config()->set('services.telegram.webhook_secret', 'cron_secret_123');
        $this->postJson('/api/telegram/cron/remind')
            ->assertStatus(403)
            ->assertJsonPath('ok', false);

        $this->postJson('/api/telegram/cron/remind', [], ['X-Telegram-Bot-Api-Secret-Token' => 'wrong_secret'])
            ->assertStatus(403)
            ->assertJsonPath('ok', false);

        config()->set('services.telegram.bot_token', 'test_token_123');
        Http::fake([
            'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]]),
        ]);

        $this->postJson('/api/telegram/cron/remind?soon=1', [], ['X-Telegram-Bot-Api-Secret-Token' => 'cron_secret_123'])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
