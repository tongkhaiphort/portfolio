<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Authenticate a user and issue a Sanctum personal access token.
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password',
            ], 401);
        }

        if ($request->hasSession()) {
            Auth::guard('web')->login($user, $request->boolean('remember', true));
            $request->session()->regenerate();
        }

        $deviceName = $credentials['device_name'] ?? ($request->userAgent() ?: 'api-token');
        $token = $user->createToken(substr($deviceName, 0, 120))->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'token_type' => 'Bearer',
            'token' => $token,
            'user' => $user,
        ], 200);
    }

    /**
     * Update the authenticated user's name, email, and/or password.
     */
    public function updateCredentials(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user->id)],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
                'errors' => [
                    'current_password' => ['Current password is incorrect.'],
                ],
            ], 422);
        }

        $emailChanged = $user->email !== $validated['email'];
        $passwordChanged = ! empty($validated['new_password']);

        if (! empty($validated['name'])) {
            $user->name = $validated['name'];
        }
        $user->email = $validated['email'];

        if ($passwordChanged) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        if ($emailChanged || $passwordChanged) {
            $currentToken = $user->currentAccessToken();
            $currentTokenId = $currentToken instanceof PersonalAccessToken ? $currentToken->id : null;
            $user->tokens()
                ->when($currentTokenId, fn ($q) => $q->where('id', '!=', $currentTokenId))
                ->delete();
        }

        return response()->json([
            'ok' => true,
            'message' => 'Account credentials updated successfully.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Verify active Sanctum authentication and inspect token metadata.
     */
    public function verifySanctum(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        return response()->json([
            'ok' => true,
            'message' => 'Sanctum authentication verified.',
            'guard' => $token instanceof PersonalAccessToken ? 'bearer-token' : 'stateful-cookie',
            'token' => $token instanceof PersonalAccessToken ? [
                'id' => $token->id,
                'name' => $token->name,
                'abilities' => $token->abilities,
                'last_used_at' => $token->last_used_at,
            ] : null,
            'user' => $user,
        ]);
    }

    /**
     * Revoke the active Sanctum token (or end stateful session if present).
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Logged out successfully.',
        ], 200);
    }
}
