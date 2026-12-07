<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Todo\Concerns\InteractsWithTodoResources;
use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Database\Seeders\ScheduleSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    use InteractsWithTodoResources;

    /**
     * Display a listing of the authenticated user's schedule entries.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Schedule::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('start_time')
            ->orderBy('day_of_week')
            ->ordered()
            ->latest('id');

        $this->applyExactFilters($query, $request, ['schedule_group', 'day_of_week', 'category', 'color']);
        $this->applyBooleanFilters($query, $request, ['spans_all_days', 'is_active']);
        $this->applySearchFilter($query, $request, ['title', 'subtitle', 'location', 'instructor', 'notes']);

        if ($request->filled('specific_date')) {
            $query->whereDate('specific_date', $request->string('specific_date')->toString());
        }

        return response()->json($query->get(), 200);
    }

    /**
     * Store a newly created schedule block (or batch across multiple weekdays).
     */
    public function store(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $validated = $this->validatePayload($request, false);
        $days = $request->input('days_of_week');

        if (is_array($days) && count($days) > 0 && empty($validated['spans_all_days'])) {
            $created = [];
            foreach ($days as $day) {
                $row = array_merge($validated, [
                    'user_id' => $userId,
                    'day_of_week' => (int) $day,
                ]);
                $created[] = Schedule::create($row)->refresh();
            }

            return response()->json([
                'message' => 'Schedule items created successfully',
                'data' => $created[0],
                'items' => $created,
            ], 201);
        }

        $validated['user_id'] = $userId;
        if (! empty($validated['spans_all_days'])) {
            $validated['day_of_week'] = null;
        }

        $schedule = Schedule::create($validated)->refresh();

        return response()->json([
            'message' => 'Schedule item created successfully',
            'data' => $schedule,
        ], 201);
    }

    /**
     * Display the specified schedule entry owned by the authenticated user.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $schedule = $this->findOwned(Schedule::class, $request, $id);

        return response()->json($schedule, 200);
    }

    /**
     * Update the specified schedule entry in storage.
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $schedule = $this->findOwned(Schedule::class, $request, $id);
        $validated = $this->validatePayload($request, true, $schedule);

        if (! empty($validated['spans_all_days'])) {
            $validated['day_of_week'] = null;
        }

        $schedule->update($validated);

        return response()->json([
            'message' => 'Schedule item updated successfully',
            'data' => $schedule->refresh(),
        ], 200);
    }

    /**
     * Remove the specified schedule entry from storage.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $schedule = $this->findOwned(Schedule::class, $request, $id);
        $schedule->delete();

        return response()->json([
            'message' => 'Schedule item deleted successfully',
        ], 200);
    }

    /**
     * Seed default school timetable and daily routine blocks for the authenticated user.
     */
    public function seedDefaults(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;

        foreach (ScheduleSeeder::defaultEntries() as $entry) {
            Schedule::firstOrCreate(
                [
                    'user_id' => $userId,
                    'title' => $entry['title'],
                    'day_of_week' => $entry['day_of_week'],
                    'start_time' => $entry['start_time'],
                    'schedule_group' => $entry['schedule_group'],
                ],
                array_merge($entry, ['is_active' => true])
            );
        }

        $items = Schedule::query()
            ->where('user_id', $userId)
            ->orderBy('start_time')
            ->orderBy('day_of_week')
            ->ordered()
            ->get();

        return response()->json([
            'message' => 'Default schedule loaded successfully',
            'data' => $items,
        ], 200);
    }

    /**
     * Validate create or partial/full update payloads consistently.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isUpdate, ?Schedule $existing = null): array
    {
        $titleRules = $isUpdate ? ['sometimes', 'required', 'string', 'max:255'] : ['required', 'string', 'max:255'];
        $timeRules = $isUpdate
            ? ['sometimes', 'required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/']
            : ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'];

        $validated = $request->validate([
            'title' => $titleRules,
            'subtitle' => ['nullable', 'string', 'max:255'],
            'schedule_group' => ['nullable', 'string', 'in:school,daily,work,personal'],
            'day_of_week' => ['nullable', 'integer', 'between:1,7'],
            'days_of_week' => ['nullable', 'array'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'start_time' => $timeRules,
            'end_time' => $timeRules,
            'location' => ['nullable', 'string', 'max:255'],
            'instructor' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'color' => ['nullable', 'string', 'in:emerald,blue,amber,violet,rose,cyan,slate'],
            'spans_all_days' => ['nullable', 'boolean'],
            'specific_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        unset($validated['days_of_week']);

        foreach (['start_time', 'end_time'] as $timeField) {
            if (isset($validated[$timeField])) {
                $validated[$timeField] = substr((string) $validated[$timeField], 0, 5);
            }
        }

        $effectiveStart = $validated['start_time'] ?? $existing?->start_time;
        $effectiveEnd = $validated['end_time'] ?? $existing?->end_time;

        if ($effectiveStart !== null && $effectiveEnd !== null && $effectiveEnd <= $effectiveStart) {
            throw ValidationException::withMessages([
                'end_time' => ['The end time must be after the start time.'],
            ]);
        }

        $validated = $this->stripNullDefaults($validated, [
            'schedule_group',
            'color',
            'spans_all_days',
            'is_active',
            'sort_order',
        ]);

        if (! $isUpdate && empty($validated['spans_all_days']) && ! array_key_exists('day_of_week', $validated) && empty($validated['specific_date']) && ! $request->filled('days_of_week')) {
            $validated['day_of_week'] = 1;
        }

        return $validated;
    }
}
