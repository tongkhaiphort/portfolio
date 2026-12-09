<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MonthlyReviewController;
use App\Http\Controllers\Api\PortfolioWorkspaceController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\TelegramBotController;
use App\Http\Controllers\Api\Todo\CategoryController;
use App\Http\Controllers\Api\Todo\GoalController;
use App\Http\Controllers\Api\Todo\NoteController;
use App\Http\Controllers\Api\Todo\SubtaskController;
use App\Http\Controllers\Api\Todo\TaskAttachmentController;
use App\Http\Controllers\Api\Todo\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/test', function () {
    return response()->json([
        'ok' => true,
        'message' => 'API is working',
        'sanctum' => [
            'csrf_cookie' => '/sanctum/csrf-cookie',
            'login' => 'POST /api/login',
            'user' => 'GET /api/user (auth:sanctum)',
            'verify' => 'GET /api/sanctum-test (auth:sanctum)',
            'logout' => 'POST /api/logout (auth:sanctum)',
            'workspace_summary' => 'GET /api/workspace/summary (auth:sanctum)',
        ],
        'todo' => [
            'categories' => '/api/categories',
            'goals' => '/api/goals',
            'tasks' => '/api/tasks',
            'task_toggle' => 'PATCH /api/tasks/{task}/toggle',
            'task_subtasks' => '/api/tasks/{task}/subtasks',
            'subtasks' => '/api/subtasks',
            'subtask_toggle' => 'PATCH /api/subtasks/{subtask}/toggle',
            'notes' => '/api/notes',
            'schedules' => '/api/schedules',
            'schedules_defaults' => 'POST /api/schedules/defaults',
            'monthly_reviews' => '/api/monthly-reviews',
            'telegram_webhook' => 'POST /api/telegram/webhook',
            'telegram_status' => 'GET /api/telegram/status (auth:sanctum)',
        ],
    ]);
});

Route::get('/login', function () {
    return response()->json([
        'ok' => false,
        'message' => 'Use POST /api/login with JSON { "email": "...", "password": "..." } to authenticate via Sanctum.',
        'endpoint' => 'POST /api/login',
        'verify_endpoint' => 'GET /api/sanctum-test',
    ], 405);
});

Route::post('/login', [AuthController::class, 'login']);
Route::post('/contacts', [PortfolioWorkspaceController::class, 'storeContact']);
Route::post('/telegram/webhook', [TelegramBotController::class, 'webhook']);
Route::post('/telegram/cron/remind', [TelegramBotController::class, 'triggerReminders']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/sanctum-test', [AuthController::class, 'verifySanctum']);
    Route::put('/account/credentials', [AuthController::class, 'updateCredentials']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/workspace/summary', [PortfolioWorkspaceController::class, 'summary']);
    Route::patch('/contacts/{contact}', [PortfolioWorkspaceController::class, 'updateContact']);
    Route::delete('/contacts/{contact}', [PortfolioWorkspaceController::class, 'destroyContact']);

    Route::apiResource('/categories', CategoryController::class);
    Route::apiResource('/goals', GoalController::class);
    Route::apiResource('/tasks', TaskController::class);
    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggleComplete'])->name('tasks.toggle');
    Route::apiResource('/tasks.subtasks', SubtaskController::class)->only(['index', 'store']);
    Route::get('/tasks/{task}/attachments', [TaskAttachmentController::class, 'index']);
    Route::post('/tasks/{task}/attachments', [TaskAttachmentController::class, 'store']);
    Route::get('/attachments/{attachment}', [TaskAttachmentController::class, 'download']);
    Route::delete('/attachments/{attachment}', [TaskAttachmentController::class, 'destroy']);
    Route::apiResource('/subtasks', SubtaskController::class);
    Route::patch('/subtasks/{subtask}/toggle', [SubtaskController::class, 'toggle'])->name('subtasks.toggle');
    Route::apiResource('/notes', NoteController::class);
    Route::post('/schedules/defaults', [ScheduleController::class, 'seedDefaults'])->name('schedules.defaults');
    Route::apiResource('/schedules', ScheduleController::class);
    Route::get('/monthly-reviews', [MonthlyReviewController::class, 'index']);
    Route::put('/monthly-reviews/{month}', [MonthlyReviewController::class, 'upsert']);
    Route::delete('/monthly-reviews/{month}', [MonthlyReviewController::class, 'destroy']);

    Route::get('/telegram/status', [TelegramBotController::class, 'status']);
    Route::post('/telegram/link-token', [TelegramBotController::class, 'generateLinkToken']);
    Route::put('/telegram/preferences', [TelegramBotController::class, 'updatePreferences']);
    Route::post('/telegram/test', [TelegramBotController::class, 'sendTest']);
    Route::post('/telegram/digest', [TelegramBotController::class, 'sendDigest']);
    Route::post('/telegram/webhook/register', [TelegramBotController::class, 'registerWebhook']);
    Route::delete('/telegram/connection', [TelegramBotController::class, 'destroy']);
});
