<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Goal;
use App\Models\Note;
use App\Models\Project;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TodoControllersTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_todo_endpoints_return_401(): void
    {
        $this->getJson('/api/goals')->assertUnauthorized();
        $this->postJson('/api/goals', ['title' => 'Ship API'])->assertUnauthorized();

        $this->getJson('/api/tasks')->assertUnauthorized();
        $this->postJson('/api/tasks', ['title' => 'Write tests'])->assertUnauthorized();

        $this->getJson('/api/subtasks')->assertUnauthorized();
        $this->postJson('/api/subtasks', ['task_id' => 1, 'title' => 'Step 1'])->assertUnauthorized();
        $this->getJson('/api/tasks/1/subtasks')->assertUnauthorized();

        $this->getJson('/api/notes')->assertUnauthorized();
        $this->postJson('/api/notes', ['title' => 'Draft note'])->assertUnauthorized();
    }

    public function test_authenticated_user_can_manage_goals_with_metrics_and_isolation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownerCategory = Category::create([
            'user_id' => $owner->id,
            'name' => 'Engineering',
            'slug' => 'engineering',
            'type' => 'goal',
            'color' => '#F97316',
        ]);

        $otherCategory = Category::create([
            'user_id' => $other->id,
            'name' => 'Other Category',
            'slug' => 'other-category',
            'type' => 'goal',
            'color' => '#000000',
        ]);

        $otherGoal = Goal::create([
            'user_id' => $other->id,
            'title' => 'Secret Other Goal',
        ]);

        Sanctum::actingAs($owner);

        // Linking another user's category fails with 422
        $this->postJson('/api/goals', [
            'title' => 'Invalid Category Goal',
            'category_id' => $otherCategory->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['category_id']);

        // Store auto-computes progress when target_value and current_value are supplied
        $createResponse = $this->postJson('/api/goals', [
            'title' => 'Ship Todo Backend',
            'description' => 'Finish all CRUD controllers and routes.',
            'category_id' => $ownerCategory->id,
            'status' => 'in_progress',
            'priority' => 'high',
            'target_value' => 10,
            'current_value' => 4,
            'unit' => 'endpoints',
            'is_pinned' => true,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJson([
                'message' => 'Goal created successfully',
                'data' => [
                    'user_id' => $owner->id,
                    'title' => 'Ship Todo Backend',
                    'progress' => 40,
                    'is_pinned' => true,
                ],
            ]);

        $goalId = (int) $createResponse->json('data.id');

        // Filter and list returns only owner's goal
        $this->getJson('/api/goals?is_pinned=1&search=Todo')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $goalId);

        // Show owner goal
        $this->getJson("/api/goals/{$goalId}")
            ->assertOk()
            ->assertJsonPath('title', 'Ship Todo Backend');

        // Completing goal sets completed_at and progress=100 automatically
        $updateResponse = $this->patchJson("/api/goals/{$goalId}", [
            'status' => 'completed',
        ]);

        $updateResponse
            ->assertOk()
            ->assertJson([
                'message' => 'Goal updated successfully',
                'data' => [
                    'status' => 'completed',
                    'progress' => 100,
                ],
            ]);
        $this->assertNotNull($updateResponse->json('data.completed_at'));

        // Cannot inspect, edit, or delete another user's goal
        $this->getJson("/api/goals/{$otherGoal->id}")->assertNotFound();
        $this->patchJson("/api/goals/{$otherGoal->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/goals/{$otherGoal->id}")->assertNotFound();

        // Delete owner goal
        $this->deleteJson("/api/goals/{$goalId}")
            ->assertOk()
            ->assertJson(['message' => 'Goal deleted successfully']);
        $this->assertDatabaseMissing('goals', ['id' => $goalId]);
    }

    public function test_authenticated_user_can_manage_tasks_toggle_status_and_filter(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $category = Category::create([
            'user_id' => $owner->id,
            'name' => 'Backend',
            'slug' => 'backend',
            'type' => 'task',
            'color' => '#6366F1',
        ]);

        $goal = Goal::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Backend API Launch',
        ]);

        $project = Project::create([
            'user_id' => $owner->id,
            'title' => 'Portfolio Workspace',
            'slug' => 'portfolio-workspace',
        ]);

        $otherProject = Project::create([
            'user_id' => $other->id,
            'title' => 'Other Project',
            'slug' => 'other-project',
        ]);

        $otherTask = Task::create([
            'user_id' => $other->id,
            'title' => 'Other User Task',
        ]);

        Sanctum::actingAs($owner);

        // Cannot link another user's project
        $this->postJson('/api/tasks', [
            'title' => 'Unauthorized Link',
            'project_id' => $otherProject->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['project_id']);

        // Create task with relations
        $createResponse = $this->postJson('/api/tasks', [
            'title' => 'Implement TaskController',
            'category_id' => $category->id,
            'goal_id' => $goal->id,
            'project_id' => $project->id,
            'status' => 'in_progress',
            'priority' => 'urgent',
            'due_date' => now()->subDays(2)->toDateString(),
            'due_time' => '14:30',
            'estimated_minutes' => 45,
            'tags' => ['api', 'laravel'],
            'sort_order' => 1,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJson([
                'message' => 'Task created successfully',
                'data' => [
                    'user_id' => $owner->id,
                    'title' => 'Implement TaskController',
                    'status' => 'in_progress',
                    'priority' => 'urgent',
                    'tags' => ['api', 'laravel'],
                ],
            ]);

        $taskId = (int) $createResponse->json('data.id');

        // Overdue and search filters match task
        $this->getJson('/api/tasks?overdue=true&priority=urgent&search=TaskController')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $taskId);

        // Toggle task completion on -> done with completed_at
        $toggleDone = $this->patchJson("/api/tasks/{$taskId}/toggle");
        $toggleDone
            ->assertOk()
            ->assertJsonPath('data.status', 'done');
        $this->assertNotNull($toggleDone->json('data.completed_at'));

        // After completion, overdue filter excludes done task
        $this->getJson('/api/tasks?overdue=true')
            ->assertOk()
            ->assertJsonCount(0);

        // Toggle task completion off -> todo with null completed_at
        $toggleTodo = $this->patchJson("/api/tasks/{$taskId}/toggle");
        $toggleTodo
            ->assertOk()
            ->assertJsonPath('data.status', 'todo');
        $this->assertNull($toggleTodo->json('data.completed_at'));

        // Partial update and show
        $this->patchJson("/api/tasks/{$taskId}", [
            'title' => 'Finalize TaskController',
            'actual_minutes' => 50,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Finalize TaskController');

        $this->getJson("/api/tasks/{$taskId}")
            ->assertOk()
            ->assertJsonPath('project.id', $project->id);

        // Cross-user task isolation returns 404
        $this->getJson("/api/tasks/{$otherTask->id}")->assertNotFound();
        $this->patchJson("/api/tasks/{$otherTask->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->patchJson("/api/tasks/{$otherTask->id}/toggle")->assertNotFound();
        $this->deleteJson("/api/tasks/{$otherTask->id}")->assertNotFound();

        // Delete owner task
        $this->deleteJson("/api/tasks/{$taskId}")
            ->assertOk()
            ->assertJson(['message' => 'Task deleted successfully']);
        $this->assertDatabaseMissing('tasks', ['id' => $taskId]);
    }

    public function test_authenticated_user_can_manage_subtasks_nested_and_flat_with_isolation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownerTask = Task::create([
            'user_id' => $owner->id,
            'title' => 'Build Todo Suite',
        ]);

        $otherTask = Task::create([
            'user_id' => $other->id,
            'title' => 'Private Other Task',
        ]);

        $otherSubtask = Subtask::create([
            'task_id' => $otherTask->id,
            'title' => 'Secret Subtask',
        ]);

        Sanctum::actingAs($owner);

        // Nested create under /api/tasks/{task}/subtasks
        $nestedCreate = $this->postJson("/api/tasks/{$ownerTask->id}/subtasks", [
            'title' => 'Define validation rules',
            'sort_order' => 1,
        ]);

        $nestedCreate
            ->assertCreated()
            ->assertJson([
                'message' => 'Subtask created successfully',
                'data' => [
                    'task_id' => $ownerTask->id,
                    'title' => 'Define validation rules',
                    'is_completed' => false,
                ],
            ]);

        $subtask1Id = (int) $nestedCreate->json('data.id');

        // Flat create under /api/subtasks
        $flatCreate = $this->postJson('/api/subtasks', [
            'task_id' => $ownerTask->id,
            'title' => 'Write PHPUnit tests',
            'is_completed' => true,
            'sort_order' => 2,
        ]);

        $flatCreate
            ->assertCreated()
            ->assertJsonPath('data.is_completed', true);
        $this->assertNotNull($flatCreate->json('data.completed_at'));

        // List via nested and flat routes
        $this->getJson("/api/tasks/{$ownerTask->id}/subtasks")
            ->assertOk()
            ->assertJsonCount(2);

        $this->getJson("/api/subtasks?task_id={$ownerTask->id}&is_completed=0")
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $subtask1Id);

        // Toggle completion on subtask 1
        $this->patchJson("/api/subtasks/{$subtask1Id}/toggle")
            ->assertOk()
            ->assertJsonPath('data.is_completed', true);

        // Update subtask title
        $this->patchJson("/api/subtasks/{$subtask1Id}", [
            'title' => 'Refine validation rules',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Refine validation rules');

        // Cross-user isolation
        $this->getJson("/api/tasks/{$otherTask->id}/subtasks")->assertNotFound();
        $this->postJson("/api/tasks/{$otherTask->id}/subtasks", ['title' => 'Sneaky'])->assertNotFound();
        $this->postJson('/api/subtasks', ['task_id' => $otherTask->id, 'title' => 'Sneaky'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['task_id']);

        $this->getJson("/api/subtasks/{$otherSubtask->id}")->assertNotFound();
        $this->patchJson("/api/subtasks/{$otherSubtask->id}/toggle")->assertNotFound();
        $this->deleteJson("/api/subtasks/{$otherSubtask->id}")->assertNotFound();

        // Delete subtask 1
        $this->deleteJson("/api/subtasks/{$subtask1Id}")
            ->assertOk()
            ->assertJson(['message' => 'Subtask deleted successfully']);
        $this->assertDatabaseMissing('subtasks', ['id' => $subtask1Id]);
    }

    public function test_authenticated_user_can_manage_notes_and_filter_with_isolation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $task = Task::create([
            'user_id' => $owner->id,
            'title' => 'Document Todo APIs',
        ]);

        $otherNote = Note::create([
            'user_id' => $other->id,
            'title' => 'Other User Note',
            'slug' => 'other-user-note',
        ]);

        Sanctum::actingAs($owner);

        // Create note with auto-slug generation
        $createResponse = $this->postJson('/api/notes', [
            'task_id' => $task->id,
            'title' => 'Sanctum API Design Notes',
            'content' => 'All endpoints require Bearer token or stateful SPA cookie.',
            'tags' => ['sanctum', 'architecture'],
            'color' => '#F97316',
            'is_pinned' => true,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJson([
                'message' => 'Note created successfully',
                'data' => [
                    'user_id' => $owner->id,
                    'task_id' => $task->id,
                    'title' => 'Sanctum API Design Notes',
                    'slug' => 'sanctum-api-design-notes',
                    'tags' => ['sanctum', 'architecture'],
                    'is_pinned' => true,
                ],
            ]);

        $noteId = (int) $createResponse->json('data.id');

        // Filter by tag, search, and is_pinned
        $this->getJson('/api/notes?tag=sanctum&is_pinned=1&search=Bearer')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $noteId);

        // Update title and archive note
        $this->patchJson("/api/notes/{$noteId}", [
            'title' => 'Updated API Design Notes',
            'is_archived' => true,
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Note updated successfully',
                'data' => [
                    'title' => 'Updated API Design Notes',
                    'slug' => 'updated-api-design-notes',
                    'is_archived' => true,
                ],
            ]);

        // Cross-user isolation returns 404
        $this->getJson("/api/notes/{$otherNote->id}")->assertNotFound();
        $this->patchJson("/api/notes/{$otherNote->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/notes/{$otherNote->id}")->assertNotFound();

        // Delete owner note
        $this->deleteJson("/api/notes/{$noteId}")
            ->assertOk()
            ->assertJson(['message' => 'Note deleted successfully']);
        $this->assertDatabaseMissing('notes', ['id' => $noteId]);
    }

    public function test_authenticated_user_can_upload_download_and_delete_task_document_attachments(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownerTask = Task::create([
            'user_id' => $owner->id,
            'title' => 'Submit project documentation',
            'status' => 'todo',
            'priority' => 'high',
        ]);

        $otherTask = Task::create([
            'user_id' => $other->id,
            'title' => 'Other user task',
            'status' => 'todo',
            'priority' => 'normal',
        ]);

        $this->getJson("/api/tasks/{$ownerTask->id}/attachments")->assertUnauthorized();
        $this->postJson("/api/tasks/{$ownerTask->id}/attachments")->assertUnauthorized();

        Sanctum::actingAs($owner);

        // Disallowed executable file extension fails validation with 422
        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-php');
        $this->post("/api/tasks/{$ownerTask->id}/attachments", [
            'file' => $badFile,
        ], ['Accept' => 'application/json'])->assertUnprocessable();

        // Upload valid PDF document
        $pdfFile = UploadedFile::fake()->create('architecture-spec.pdf', 120, 'application/pdf');
        $uploadRes = $this->post("/api/tasks/{$ownerTask->id}/attachments", [
            'files' => [$pdfFile],
        ], ['Accept' => 'application/json']);

        $uploadRes->assertCreated()
            ->assertJsonPath('data.0.original_name', 'architecture-spec.pdf')
            ->assertJsonPath('data.0.source', 'web');

        $attachmentId = (int) $uploadRes->json('data.0.id');
        $attachment = TaskAttachment::findOrFail($attachmentId);
        Storage::disk('local')->assertExists($attachment->path);

        // Task index includes attachments array & count
        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('0.attachments_count', 1)
            ->assertJsonPath('0.attachments.0.original_name', 'architecture-spec.pdf');

        // Owner can download stored attachment
        $this->get("/api/attachments/{$attachmentId}")
            ->assertOk()
            ->assertHeader('Content-Disposition');

        // Cross-user isolation returns 404
        $this->getJson("/api/tasks/{$otherTask->id}/attachments")->assertNotFound();
        Sanctum::actingAs($other);
        $this->get("/api/attachments/{$attachmentId}")->assertNotFound();
        $this->deleteJson("/api/attachments/{$attachmentId}")->assertNotFound();

        // Owner deletes attachment and file is purged from storage
        Sanctum::actingAs($owner);
        $this->deleteJson("/api/attachments/{$attachmentId}")
            ->assertOk()
            ->assertJson(['message' => 'Attachment deleted successfully']);

        $this->assertDatabaseMissing('task_attachments', ['id' => $attachmentId]);
        Storage::disk('local')->assertMissing($attachment->path);
    }
}
