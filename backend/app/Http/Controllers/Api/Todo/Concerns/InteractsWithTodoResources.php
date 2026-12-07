<?php

namespace App\Http\Controllers\Api\Todo\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

trait InteractsWithTodoResources
{
    /**
     * Build a validation rule ensuring a referenced foreign key belongs to the authenticated user.
     */
    protected function ownedExistsRule(string $table, int $userId): Exists
    {
        return Rule::exists($table, 'id')->where('user_id', $userId);
    }

    /**
     * Remove explicit null values for non-nullable columns so database defaults stay intact.
     *
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $nonNullableFields
     * @return array<string, mixed>
     */
    protected function stripNullDefaults(array $validated, array $nonNullableFields): array
    {
        foreach ($nonNullableFields as $field) {
            if (array_key_exists($field, $validated) && $validated[$field] === null) {
                unset($validated[$field]);
            }
        }

        return $validated;
    }

    /**
     * Find a user-owned resource by primary key or fail with 404.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $modelClass
     * @return TModel
     */
    protected function findOwned(string $modelClass, Request $request, string $id): Model
    {
        return $modelClass::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);
    }

    /**
     * Apply exact-match filters for any non-empty request query parameters.
     *
     * @param  list<string>  $fields
     */
    protected function applyExactFilters(Builder $query, Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->input($field));
            }
        }
    }

    /**
     * Apply boolean filters for any query parameters explicitly present on the request.
     *
     * @param  list<string>  $fields
     */
    protected function applyBooleanFilters(Builder $query, Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if ($request->has($field)) {
                $query->where($field, $request->boolean($field));
            }
        }
    }

    /**
     * Apply case-insensitive substring search across one or more columns.
     *
     * @param  list<string>  $columns
     */
    protected function applySearchFilter(Builder $query, Request $request, array $columns): void
    {
        if (! $request->filled('search')) {
            return;
        }

        $term = '%'.$request->string('search')->trim()->toString().'%';

        $query->where(function (Builder $nested) use ($columns, $term): void {
            foreach ($columns as $index => $column) {
                if ($index === 0) {
                    $nested->where($column, 'like', $term);
                } else {
                    $nested->orWhere($column, 'like', $term);
                }
            }
        });
    }
}
