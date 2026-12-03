<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PortfolioWorkspaceController;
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
});
