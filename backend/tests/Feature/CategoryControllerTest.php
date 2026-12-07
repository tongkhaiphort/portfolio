<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_categories_return_401(): void
    {
        $this->getJson('/api/categories')->assertUnauthorized();
        $this->postJson('/api/categories', ['name' => 'Work', 'color' => '#6366F1'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_create_list_show_update_and_delete_categories(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        Sanctum::actingAs($owner);

        // Store with only name + color (slug auto-generated, defaults applied)
        $createResponse = $this->postJson('/api/categories', [
            'name' => 'Backend Systems',
            'color' => '#6366F1',
            'icon' => 'folder-kanban',
            'type' => 'task',
            'sort_order' => 2,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJson([
                'message' => 'Category created successfully',
                'data' => [
                    'user_id' => $owner->id,
                    'name' => 'Backend Systems',
                    'slug' => 'backend-systems',
                    'type' => 'task',
                    'color' => '#6366F1',
                    'icon' => 'folder-kanban',
                    'sort_order' => 2,
                ],
            ]);

        $categoryId = (int) $createResponse->json('data.id');

        // Creating a second category with lower sort_order and different user isolation
        $this->postJson('/api/categories', [
            'name' => 'Urgent Fixes',
            'color' => '#EF4444',
            'type' => 'project',
            'sort_order' => 1,
        ])->assertCreated();

        Category::create([
            'user_id' => $otherUser->id,
            'name' => 'Other User Category',
            'slug' => 'other-user-category',
            'type' => 'task',
            'color' => '#000000',
        ]);

        // Index returns only authenticated user's categories sorted by sort_order
        $listResponse = $this->getJson('/api/categories');
        $listResponse->assertOk()->assertJsonCount(2);
        $this->assertSame('Urgent Fixes', $listResponse->json('0.name'));
        $this->assertSame('Backend Systems', $listResponse->json('1.name'));

        // Filter by ?type=task
        $this->getJson('/api/categories?type=task')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $categoryId);

        // Show owner category succeeds
        $this->getJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('slug', 'backend-systems');

        // Partial PATCH update keeps existing fields and regenerates slug
        $this->patchJson("/api/categories/{$categoryId}", [
            'name' => 'Core API Engineering',
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Category updated successfully',
                'data' => [
                    'id' => $categoryId,
                    'name' => 'Core API Engineering',
                    'slug' => 'core-api-engineering',
                    'color' => '#6366F1',
                    'is_active' => false,
                ],
            ]);

        // Delete owner category
        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJson(['message' => 'Category deleted successfully']);

        $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
    }

    public function test_duplicate_category_slug_for_same_user_and_type_returns_422_instead_of_500(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/categories', [
            'name' => 'Frontend',
            'type' => 'task',
            'color' => '#3B82F6',
        ])->assertCreated();

        // Duplicate name+type returns 422 validation error
        $this->postJson('/api/categories', [
            'name' => 'Frontend',
            'type' => 'task',
            'color' => '#2563EB',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        // Same name under a different type is allowed
        $this->postJson('/api/categories', [
            'name' => 'Frontend',
            'type' => 'project',
            'color' => '#2563EB',
        ])->assertCreated();
    }

    public function test_user_cannot_view_update_or_delete_another_users_category(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $category = Category::create([
            'user_id' => $owner->id,
            'name' => 'Private Notes',
            'slug' => 'private-notes',
            'type' => 'note',
            'color' => '#10B981',
        ]);

        Sanctum::actingAs($intruder);

        $this->getJson("/api/categories/{$category->id}")->assertNotFound();
        $this->patchJson("/api/categories/{$category->id}", ['name' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/categories/{$category->id}")->assertNotFound();
    }
}
