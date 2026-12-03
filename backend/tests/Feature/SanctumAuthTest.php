<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SanctumAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_api_test_route_returns_json(): void
    {
        $response = $this->get('/api/test');

        $response
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'message' => 'API is working',
            ]);
    }

    public function test_protected_sanctum_routes_reject_unauthenticated_requests_as_json(): void
    {
        $this->get('/api/user')->assertUnauthorized();
        $this->get('/api/sanctum-test')->assertUnauthorized();
        $this->get('/api/login')
            ->assertStatus(405)
            ->assertJson(['endpoint' => 'POST /api/login']);
    }

    public function test_login_issues_bearer_token_and_authenticates_sanctum_routes_and_logs_out(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('admin@123'),
        ]);

        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])->assertUnauthorized();

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'admin@123',
            'device_name' => 'phpunit-test',
        ]);

        $loginResponse
            ->assertOk()
            ->assertJsonStructure([
                'message',
                'token_type',
                'token',
                'user' => ['id', 'email'],
            ]);

        $token = (string) $loginResponse->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonFragment(['email' => 'admin@example.com']);

        $this->withToken($token)
            ->getJson('/api/sanctum-test')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'guard' => 'bearer-token',
            ]);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJson(['message' => 'Logged out successfully.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_sanctum_acting_as_grants_access_to_protected_endpoints(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/sanctum-test')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'user' => ['id' => $user->id],
            ]);
    }

    public function test_public_contact_submission_and_protected_workspace_summary(): void
    {
        $this->getJson('/api/workspace/summary')->assertUnauthorized();

        $user = User::factory()->create();

        $contactResponse = $this->postJson('/api/contacts', [
            'name' => 'Test Client',
            'email' => 'client@example.com',
            'subject' => 'Full-Stack Project',
            'message' => 'Interested in working together.',
        ]);

        $contactResponse
            ->assertCreated()
            ->assertJson([
                'ok' => true,
                'contact' => [
                    'email' => 'client@example.com',
                    'status' => 'unread',
                ],
            ]);

        $contactId = (int) $contactResponse->json('contact.id');

        Sanctum::actingAs($user);

        $this->getJson('/api/workspace/summary')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'counts' => ['contacts' => 1, 'unread_contacts' => 1],
            ]);

        $this->patchJson("/api/contacts/{$contactId}", ['status' => 'read'])
            ->assertOk()
            ->assertJson(['ok' => true, 'contact' => ['status' => 'read']]);

        $this->deleteJson("/api/contacts/{$contactId}")
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_authenticated_user_can_update_credentials(): void
    {
        $user = User::factory()->create([
            'name' => 'Owner',
            'email' => 'tongkhaiphort@gmail.com',
            'password' => Hash::make('current-pass-123'),
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/account/credentials', [
            'current_password' => 'wrong-current',
            'email' => 'newowner@example.com',
            'new_password' => 'updated-pass-999',
            'new_password_confirmation' => 'updated-pass-999',
        ])->assertStatus(422);

        $this->putJson('/api/account/credentials', [
            'current_password' => 'current-pass-123',
            'name' => 'Phort Tongkhai',
            'email' => 'newowner@example.com',
            'new_password' => 'updated-pass-999',
            'new_password_confirmation' => 'updated-pass-999',
        ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'user' => [
                    'name' => 'Phort Tongkhai',
                    'email' => 'newowner@example.com',
                ],
            ]);

        $this->postJson('/api/login', [
            'email' => 'newowner@example.com',
            'password' => 'updated-pass-999',
        ])->assertOk();
    }
}
