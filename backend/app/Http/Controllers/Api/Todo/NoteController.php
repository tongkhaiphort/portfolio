<?php

namespace App\Http\Controllers\Api\Todo;

use App\Http\Controllers\Api\Todo\Concerns\InteractsWithTodoResources;
use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class NoteController extends Controller
{
    use InteractsWithTodoResources;

    /**
     * Display a listing of the authenticated user's notes.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Note::query()
            ->where('user_id', $request->user()->id)
            ->with(['category', 'goal', 'project', 'task'])
            ->orderByDesc('is_pinned')
            ->latest('id');

        $this->applyExactFilters($query, $request, ['category_id', 'goal_id', 'project_id', 'task_id']);
        $this->applyBooleanFilters($query, $request, ['is_pinned', 'is_archived', 'is_public']);
        $this->applySearchFilter($query, $request, ['title', 'content']);

        if ($request->filled('tag')) {
            $query->whereJsonContains('tags', $request->string('tag')->toString());
        }

        return response()->json($query->get(), 200);
    }

    /**
     * Store a newly created note in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $this->validatePayload($request, false, $userId);
        $validated['user_id'] = $userId;
        $validated['slug'] = $this->resolveSlug($validated['slug'] ?? $validated['title']);

        $note = Note::create($validated)->refresh();

        return response()->json([
            'message' => 'Note created successfully',
            'data' => $note->load(['category', 'goal', 'project', 'task']),
        ], 201);
    }

    /**
     * Display the specified note owned by the authenticated user.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $note = $this->findOwned(Note::class, $request, $id);

        return response()->json($note->load(['category', 'goal', 'project', 'task']), 200);
    }

    /**
     * Update the specified note in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $note = $this->findOwned(Note::class, $request, $id);
        $validated = $this->validatePayload($request, true, (int) $request->user()->id);

        if (array_key_exists('slug', $validated) && filled($validated['slug'])) {
            $validated['slug'] = $this->resolveSlug($validated['slug']);
        } elseif (array_key_exists('title', $validated)) {
            $validated['slug'] = $this->resolveSlug($validated['title']);
        }

        $note->update($validated);
        $note->refresh()->load(['category', 'goal', 'project', 'task']);

        return response()->json([
            'message' => 'Note updated successfully',
            'data' => $note,
        ], 200);
    }

    /**
     * Remove the specified note from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $note = $this->findOwned(Note::class, $request, $id);
        $note->delete();

        return response()->json([
            'message' => 'Note deleted successfully',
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
            'goal_id' => ['nullable', 'integer', $this->ownedExistsRule('goals', $userId)],
            'project_id' => ['nullable', 'integer', $this->ownedExistsRule('projects', $userId)],
            'task_id' => ['nullable', 'integer', $this->ownedExistsRule('tasks', $userId)],
            'title' => $titleRules,
            'slug' => ['nullable', 'string', 'max:150'],
            'content' => ['nullable', 'string', 'max:100000'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:60'],
            'color' => ['nullable', 'string', 'max:30'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_archived' => ['nullable', 'boolean'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        return $this->stripNullDefaults($validated, ['slug', 'is_pinned', 'is_archived', 'is_public']);
    }

    /**
     * Build a URL-friendly slug with a safe fallback when title has no ASCII slug characters.
     */
    private function resolveSlug(string $source): string
    {
        $slug = Str::slug($source);

        return $slug !== '' ? $slug : 'note-'.Str::lower(Str::random(6));
    }
}
