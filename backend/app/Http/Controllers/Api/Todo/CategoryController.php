<?php

namespace App\Http\Controllers\Api\Todo;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    /**
     * Display a listing of the authenticated user's categories.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Category::query()
            ->where('user_id', $request->user()->id)
            ->ordered()
            ->latest('id');

        if ($request->filled('type')) {
            $query->ofType($request->string('type')->toString());
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return response()->json($query->get(), 200);
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $this->validatePayload($request, false);
        $type = $validated['type'] ?? 'general';
        $slugSource = $validated['slug'] ?? $validated['name'];

        $validated['user_id'] = $userId;
        $validated['type'] = $type;
        $validated['slug'] = $this->resolveUniqueSlug($userId, $type, $slugSource);

        $category = Category::create($validated);

        return response()->json([
            'message' => 'Category created successfully',
            'data' => $category,
        ], 201);
    }

    /**
     * Display the specified category owned by the authenticated user.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $category = $this->findOwnedCategory($request, $id);

        return response()->json($category, 200);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $category = $this->findOwnedCategory($request, $id);
        $validated = $this->validatePayload($request, true);
        $userId = (int) $request->user()->id;
        $type = $validated['type'] ?? $category->type;

        if (array_key_exists('slug', $validated) && filled($validated['slug'])) {
            $validated['slug'] = $this->resolveUniqueSlug($userId, $type, $validated['slug'], $category->id);
        } elseif (array_key_exists('name', $validated) || array_key_exists('type', $validated)) {
            $sourceName = $validated['name'] ?? $category->name;
            $validated['slug'] = $this->resolveUniqueSlug($userId, $type, $sourceName, $category->id);
        }

        $category->update($validated);

        return response()->json([
            'message' => 'Category updated successfully',
            'data' => $category->fresh(),
        ], 200);
    }

    /**
     * Remove the specified category from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $category = $this->findOwnedCategory($request, $id);
        $category->delete();

        return response()->json([
            'message' => 'Category deleted successfully',
        ], 200);
    }

    /**
     * Find a category owned by the authenticated user or fail with 404.
     */
    private function findOwnedCategory(Request $request, string $id): Category
    {
        return Category::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);
    }

    /**
     * Validate create or partial/full update payloads consistently.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isUpdate): array
    {
        $nameRules = $isUpdate ? ['sometimes', 'required', 'string', 'max:255'] : ['required', 'string', 'max:255'];

        $validated = $request->validate([
            'name' => $nameRules,
            'slug' => ['nullable', 'string', 'max:150'],
            'type' => ['nullable', 'string', 'max:30'],
            'color' => ['nullable', 'string', 'max:30'],
            'icon' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        foreach (['slug', 'type', 'sort_order', 'is_active'] as $nonNullableField) {
            if (array_key_exists($nonNullableField, $validated) && $validated[$nonNullableField] === null) {
                unset($validated[$nonNullableField]);
            }
        }

        return $validated;
    }

    /**
     * Build a valid slug and enforce the (user_id, type, slug) uniqueness constraint cleanly.
     */
    private function resolveUniqueSlug(int $userId, string $type, string $source, ?int $ignoreId = null): string
    {
        $slug = Str::slug($source);
        if ($slug === '') {
            $slug = 'category-'.Str::lower(Str::random(6));
        }

        $exists = Category::query()
            ->where('user_id', $userId)
            ->where('type', $type)
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => ["A category with slug '{$slug}' already exists for type '{$type}'."],
            ]);
        }

        return $slug;
    }
}
