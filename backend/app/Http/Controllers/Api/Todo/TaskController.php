<?php

namespace App\Http\Controllers\Api\Todo;

use App\Http\Controllers\Api\Todo\Concerns\InteractsWithTodoResources;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    use InteractsWithTodoResources;

    /**
     * Statuses that represent a finished task.
     *
     * @var list<string>
     */
    private const DONE_STATUSES = ['done', 'completed'];

    /**
     * Display a listing of the authenticated user's tasks.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Task::query()
            ->where('user_id', $request->user()->id)
            ->with([
                'category',
                'goal',
                'project',
                'subtasks' => fn ($subtasks) => $subtasks->ordered()->latest('id'),
            ])
            ->withCount(['subtasks', 'notes'])
            ->ordered()
            ->latest('id');

        $this->applyExactFilters($query, $request, ['status', 'priority', 'category_id', 'goal_id', 'project_id']);
        $this->applyBooleanFilters($query, $request, ['is_recurring']);
        $this->applySearchFilter($query, $request, ['title', 'description']);

        if ($request->filled('due_date')) {
            $query->whereDate('due_date', $request->string('due_date')->toString());
        }

        if ($request->filled('due_from')) {
            $query->whereDate('due_date', '>=', $request->string('due_from')->toString());
        }

        if ($request->filled('due_to')) {
            $query->whereDate('due_date', '<=', $request->string('due_to')->toString());
        }

        if ($request->boolean('overdue')) {
            $query->whereNotNull('due_date')
                ->whereDate('due_date', '<', now()->toDateString())
                ->whereNotIn('status', [...self::DONE_STATUSES, 'cancelled']);
        }

        return response()->json($query->get(), 200);
    }

    /**
     * Store a newly created task in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $this->validatePayload($request, false, $userId);
        $validated['user_id'] = $userId;
        $validated = $this->syncCompletedAt($validated);

        $task = Task::create($validated)->refresh();

        return response()->json([
            'message' => 'Task created successfully',
            'data' => $this->loadRelations($task),
        ], 201);
    }

    /**
     * Display the specified task owned by the authenticated user.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $task = $this->findOwned(Task::class, $request, $id);
        $task->load([
            'category',
            'goal',
            'project',
            'subtasks' => fn ($subtasks) => $subtasks->ordered()->latest('id'),
            'notes' => fn ($notes) => $notes->orderByDesc('is_pinned')->latest('id'),
        ])->loadCount(['subtasks', 'notes']);

        return response()->json($task, 200);
    }

    /**
     * Update the specified task in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $task = $this->findOwned(Task::class, $request, $id);
        $validated = $this->validatePayload($request, true, (int) $request->user()->id);
        $validated = $this->syncCompletedAt($validated, $task);

        $task->update($validated);

        return response()->json([
            'message' => 'Task updated successfully',
            'data' => $this->loadRelations($task->refresh()),
        ], 200);
    }

    /**
     * Toggle a task between active (`todo`) and completed (`done`) states.
     */
    public function toggleComplete(Request $request, string $id): JsonResponse
    {
        $task = $this->findOwned(Task::class, $request, $id);
        $isCurrentlyDone = in_array($task->status, self::DONE_STATUSES, true);

        $task->update([
            'status' => $isCurrentlyDone ? 'todo' : 'done',
            'completed_at' => $isCurrentlyDone ? null : now(),
        ]);

        return response()->json([
            'message' => 'Task status toggled successfully',
            'data' => $this->loadRelations($task->refresh()),
        ], 200);
    }

    /**
     * Remove the specified task from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $task = $this->findOwned(Task::class, $request, $id);
        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully',
        ], 200);
    }

    /**
     * Load standard relations and counts on a task instance.
     */
    private function loadRelations(Task $task): Task
    {
        return $task->load([
            'category',
            'goal',
            'project',
            'subtasks' => fn ($subtasks) => $subtasks->ordered()->latest('id'),
        ])->loadCount(['subtasks', 'notes']);
    }

    /**
     * Validate create or partial/full update payloads consistently.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isUpdate, int $userId): array
    {
        $titleRules = $isUpdate ? ['sometimes', 'required', 'string', 'max:255'] : ['required', 'string', 'max:255'];

        $validated = $request->validate([
            'category_id' => ['nullable', 'integer', $this->ownedExistsRule('categories', $userId)],
            'goal_id' => ['nullable', 'integer', $this->ownedExistsRule('goals', $userId)],
            'project_id' => ['nullable', 'integer', $this->ownedExistsRule('projects', $userId)],
            'title' => $titleRules,
            'description' => ['nullable', 'string', 'max:10000'],
            'status' => ['nullable', 'string', 'in:todo,pending,in_progress,review,done,completed,cancelled'],
            'priority' => ['nullable', 'string', 'in:low,normal,medium,high,urgent'],
            'due_date' => ['nullable', 'date'],
            'due_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'estimated_minutes' => ['nullable', 'integer', 'min:0'],
            'actual_minutes' => ['nullable', 'integer', 'min:0'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:60'],
            'is_recurring' => ['nullable', 'boolean'],
            'recurrence_rule' => ['nullable', 'string', 'max:100'],
            'completed_at' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return $this->stripNullDefaults($validated, [
            'status',
            'priority',
            'is_recurring',
            'sort_order',
        ]);
    }

    /**
     * Synchronize completed_at when status transitions into or out of a done state.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function syncCompletedAt(array $validated, ?Task $existing = null): array
    {
        if (! array_key_exists('status', $validated)) {
            return $validated;
        }

        if (in_array($validated['status'], self::DONE_STATUSES, true)) {
            $validated['completed_at'] ??= $existing?->completed_at ?? now();
        } elseif (! array_key_exists('completed_at', $validated)) {
            $validated['completed_at'] = null;
        }

        return $validated;
    }
}
