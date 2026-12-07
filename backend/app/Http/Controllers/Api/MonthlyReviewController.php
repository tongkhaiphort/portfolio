<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MonthlyReview;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonthlyReviewController extends Controller
{
    /**
     * List all saved monthly todo reviews for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $reviews = MonthlyReview::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('month')
            ->get();

        return response()->json($reviews, 200);
    }

    /**
     * Store or update the monthly todo record, ratings, and recommendations snapshot.
     */
    public function upsert(Request $request, string $month): JsonResponse
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return response()->json([
                'message' => 'Month must be formatted as YYYY-MM.',
                'errors' => ['month' => ['Month must be formatted as YYYY-MM.']],
            ], 422);
        }

        $validated = $request->validate([
            'overall_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'pillar_ratings' => ['nullable', 'array'],
            'pillar_ratings.programming' => ['nullable', 'integer', 'min:1', 'max:5'],
            'pillar_ratings.body' => ['nullable', 'integer', 'min:1', 'max:5'],
            'pillar_ratings.mindset' => ['nullable', 'integer', 'min:1', 'max:5'],
            'pillar_ratings.daily_life' => ['nullable', 'integer', 'min:1', 'max:5'],
            'reflection' => ['nullable', 'string', 'max:5000'],
            'recorded_summary' => ['nullable', 'array'],
        ]);

        $review = MonthlyReview::updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'month' => $month,
            ],
            [
                'overall_rating' => $validated['overall_rating'] ?? null,
                'pillar_ratings' => $validated['pillar_ratings'] ?? null,
                'reflection' => $validated['reflection'] ?? null,
                'recorded_summary' => $validated['recorded_summary'] ?? null,
                'recorded_at' => now(),
            ],
        );

        return response()->json([
            'message' => 'Monthly review saved successfully',
            'data' => $review->refresh(),
        ], 200);
    }

    /**
     * Delete a saved monthly review snapshot owned by the authenticated user.
     */
    public function destroy(Request $request, string $month): JsonResponse
    {
        $review = MonthlyReview::query()
            ->where('user_id', $request->user()->id)
            ->where('month', $month)
            ->firstOrFail();

        $review->delete();

        return response()->json([
            'message' => 'Monthly review deleted successfully',
        ], 200);
    }
}
