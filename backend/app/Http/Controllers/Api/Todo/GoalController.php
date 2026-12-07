<?php

namespace App\Http\Controllers\Api\Todo;

use App\Http\Controllers\Api\Todo\Concerns\InteractsWithTodoResources;
use App\Http\Controllers\Controller;
use App\Models\Goal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoalController extends Controller
{
    use InteractsWithTodoResources;

    /**
     * Display a listing of the authenticated user's goals.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Goal::query()
            ->where('user_id', $request->user()->id)
            ->with('category')
            ->withCount(['tasks', 'projects', 'notes'])
            ->orderByDesc('is_pinned')
            ->ordered()
            ->latest('id');

        $this->applyExactFilters($query, $request, ['status', 'priority', 'category_id']);
        $this->applyBooleanFilters($query, $request, ['is_pinned']);
        $this->applySearchFilter($query, $request, ['title', 'description']);

        return response()->json($query->get(), 200);
    }

    /**
     * Store a newly created goal in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $this->validatePayload($request, false, $userId);
        $validated['user_id'] = $userId;
        $validated = $this->syncCompletionFields($validated);

        $goal = Goal::create($validated)->refresh();

        return response()->json([
            'message' => 'Goal created successfully',
            'data' => $goal->load('category')->loadCount(['tasks', 'projects', 'notes']),
        ], 201);
    }

    /**
     * Display the specified goal owned by the authenticated user.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $goal = $this->findOwned(Goal::class, $request, $id);
        $goal->load([
            'category',
            'tasks' => fn ($query) => $query->ordered()->latest('id'),
            'projects' => fn ($query) => $query->ordered(),
            'notes' => fn ($query) => $query->orderByDesc('is_pinned')->latest('id'),
        ]);

        return response()->json($goal, 200);
    }

    /**
     * Update the specified goal in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $goal = $this->findOwned(Goal::class, $request, $id);
        $validated = $this->validatePayload($request, true, (int) $request->user()->id);
        $validated = $this->syncCompletionFields($validated, $goal);

        $goal->update($validated);
        $goal->refresh()->load('category')->loadCount(['tasks', 'projects', 'notes']);

        return response()->json([
            'message' => 'Goal updated successfully',
            'data' => $goal,
        ], 200);
    }

    /**
     * Remove the specified goal from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $goal = $this->findOwned(Goal::class, $request, $id);
        $goal->delete();

        return response()->json([
            'message' => 'Goal deleted successfully',
        ], 200);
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
            'title' => $titleRules,
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'string', 'in:not_started,pending,in_progress,completed,on_hold'],
            'priority' => ['nullable', 'string', 'in:low,normal,medium,high,urgent'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'target_value' => ['nullable', 'numeric', 'min:0'],
            'current_value' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
            'completed_at' => ['nullable', 'date'],
            'is_pinned' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return $this->stripNullDefaults($validated, [
            'status',
            'priority',
            'progress',
            'current_value',
            'is_pinned',
            'sort_order',
        ]);
    }

    /**
     * Keep goal progress and completion timestamps aligned with target metrics and status.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function syncCompletionFields(array $validated, ?Goal $existing = null): array
    {
        $targetValue = array_key_exists('target_value', $validated)
            ? $validated['target_value']
            : $existing?->target_value;
        $currentValue = array_key_exists('current_value', $validated)
            ? $validated['current_value']
            : $existing?->current_value;

        if (
            ! array_key_exists('progress', $validated)
            && $targetValue !== null
            && (float) $targetValue > 0
            && (array_key_exists('current_value', $validated) || array_key_exists('target_value', $validated))
        ) {
            $ratio = ((float) ($currentValue ?? 0)) / (float) $targetValue;
            $validated['progress'] = (int) min(100, max(0, round($ratio * 100)));
        }

        if (array_key_exists('status', $validated)) {
            if ($validated['status'] === 'completed') {
                $validated['completed_at'] ??= $existing?->completed_at ?? now();
                if (! array_key_exists('progress', $validated)) {
                    $validated['progress'] = 100;
                }
            } elseif (! array_key_exists('completed_at', $validated)) {
                $validated['completed_at'] = null;
            }
        }

        return $validated;
    }
}
