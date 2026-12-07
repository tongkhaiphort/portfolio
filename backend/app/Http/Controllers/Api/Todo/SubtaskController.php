<?php

namespace App\Http\Controllers\Api\Todo;

use App\Http\Controllers\Api\Todo\Concerns\InteractsWithTodoResources;
use App\Http\Controllers\Controller;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubtaskController extends Controller
{
    use InteractsWithTodoResources;

    /**
     * Display subtasks for a specific task or across all tasks owned by the user.
     */
    public function index(Request $request, ?string $task = null): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $taskId = $task ?? ($request->filled('task_id') ? $request->string('task_id')->toString() : null);

        $query = Subtask::query()
            ->whereHas('task', fn ($tasks) => $tasks->where('user_id', $userId))
            ->ordered()
            ->latest('id');

        if ($taskId !== null) {
            $ownedTask = $this->findOwned(Task::class, $request, $taskId);
            $query->where('task_id', $ownedTask->id);
        }

        $this->applyBooleanFilters($query, $request, ['is_completed']);

        return response()->json($query->get(), 200);
    }

    /**
     * Store a newly created subtask under a user-owned task.
     */
    public function store(Request $request, ?string $task = null): JsonResponse
    {
        $userId = (int) $request->user()->id;

        if ($task !== null) {
            $ownedTask = $this->findOwned(Task::class, $request, $task);
            $validated = $this->validatePayload($request, false, $userId, false);
            $validated['task_id'] = $ownedTask->id;
        } else {
            $validated = $this->validatePayload($request, false, $userId, true);
        }

        if (! empty($validated['is_completed']) && ! array_key_exists('completed_at', $validated)) {
            $validated['completed_at'] = now();
        }

        $subtask = Subtask::create($validated)->refresh();

        return response()->json([
            'message' => 'Subtask created successfully',
            'data' => $subtask,
        ], 201);
    }

    /**
     * Display the specified subtask owned by the authenticated user.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $subtask = $this->findOwnedSubtask($request, $id);

        return response()->json($subtask->load('task'), 200);
    }

    /**
     * Update the specified subtask in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $subtask = $this->findOwnedSubtask($request, $id);
        $validated = $this->validatePayload($request, true, (int) $request->user()->id, false);

        if (array_key_exists('is_completed', $validated)) {
            if ($validated['is_completed']) {
                $validated['completed_at'] ??= $subtask->completed_at ?? now();
            } elseif (! array_key_exists('completed_at', $validated)) {
                $validated['completed_at'] = null;
            }
        }

        $subtask->update($validated);

        return response()->json([
            'message' => 'Subtask updated successfully',
            'data' => $subtask->refresh(),
        ], 200);
    }

    /**
     * Toggle a subtask's completion state and timestamp.
     */
    public function toggle(Request $request, string $id): JsonResponse
    {
        $subtask = $this->findOwnedSubtask($request, $id);
        $nextState = ! $subtask->is_completed;

        $subtask->update([
            'is_completed' => $nextState,
            'completed_at' => $nextState ? now() : null,
        ]);

        return response()->json([
            'message' => 'Subtask completion toggled successfully',
            'data' => $subtask->refresh(),
        ], 200);
    }

    /**
     * Remove the specified subtask from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $subtask = $this->findOwnedSubtask($request, $id);
        $subtask->delete();

        return response()->json([
            'message' => 'Subtask deleted successfully',
        ], 200);
    }

    /**
     * Find a subtask whose parent task belongs to the authenticated user.
     */
    private function findOwnedSubtask(Request $request, string $id): Subtask
    {
        return Subtask::query()
            ->whereHas('task', fn ($tasks) => $tasks->where('user_id', $request->user()->id))
            ->findOrFail($id);
    }

    /**
     * Validate create or update payloads for subtasks.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isUpdate, int $userId, bool $requireTaskId): array
    {
        $titleRules = $isUpdate ? ['sometimes', 'required', 'string', 'max:255'] : ['required', 'string', 'max:255'];
        $taskRules = $requireTaskId
            ? ['required', 'integer', $this->ownedExistsRule('tasks', $userId)]
            : ['sometimes', 'required', 'integer', $this->ownedExistsRule('tasks', $userId)];

        $validated = $request->validate([
            'task_id' => $taskRules,
            'title' => $titleRules,
            'is_completed' => ['nullable', 'boolean'],
            'completed_at' => ['nullable', 'date'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return $this->stripNullDefaults($validated, ['is_completed', 'sort_order']);
    }
}
