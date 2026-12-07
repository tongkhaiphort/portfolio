<?php

namespace Tests\Feature;

use App\Models\MonthlyReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MonthlyReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/monthly-reviews')->assertUnauthorized();
        $this->putJson('/api/monthly-reviews/2026-12', [
            'overall_rating' => 5,
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_record_update_list_and_delete_monthly_review_with_isolation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        MonthlyReview::create([
            'user_id' => $other->id,
            'month' => '2026-12',
            'overall_rating' => 2,
            'reflection' => 'Other user note',
        ]);

        Sanctum::actingAs($owner);

        // Reject invalid month formats and out-of-range ratings
        $this->putJson('/api/monthly-reviews/2026-13', ['overall_rating' => 4])
            ->assertUnprocessable();

        $this->putJson('/api/monthly-reviews/2026-12', ['overall_rating' => 7])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['overall_rating']);

        // Record new monthly snapshot with pillar ratings
        $saveRes = $this->putJson('/api/monthly-reviews/2026-12', [
            'overall_rating' => 4,
            'pillar_ratings' => [
                'programming' => 5,
                'body' => 2,
                'mindset' => 3,
                'daily_life' => 4,
            ],
            'reflection' => 'Great coding momentum, need more workouts and reading.',
            'recorded_summary' => [
                'total_tasks' => 12,
                'completed_tasks' => 9,
                'score' => 78,
            ],
        ]);

        $saveRes->assertOk()
            ->assertJsonPath('data.month', '2026-12')
            ->assertJsonPath('data.overall_rating', 4)
            ->assertJsonPath('data.pillar_ratings.body', 2)
            ->assertJsonPath('data.recorded_summary.score', 78);

        // Update same month cleanly (upsert)
        $this->putJson('/api/monthly-reviews/2026-12', [
            'overall_rating' => 5,
            'pillar_ratings' => [
                'programming' => 5,
                'body' => 4,
                'mindset' => 4,
                'daily_life' => 4,
            ],
            'reflection' => 'Balanced month overall.',
        ])->assertOk()
            ->assertJsonPath('data.overall_rating', 5)
            ->assertJsonPath('data.pillar_ratings.body', 4);

        // Index only returns owner's monthly reviews
        $indexRes = $this->getJson('/api/monthly-reviews');
        $indexRes->assertOk()->assertJsonCount(1);
        $this->assertEquals('Balanced month overall.', $indexRes->json('0.reflection'));

        // Delete owner's snapshot without touching other user's record
        $this->deleteJson('/api/monthly-reviews/2026-12')->assertOk();
        $this->assertDatabaseMissing('monthly_reviews', [
            'user_id' => $owner->id,
            'month' => '2026-12',
        ]);
        $this->assertDatabaseHas('monthly_reviews', [
            'user_id' => $other->id,
            'month' => '2026-12',
        ]);
    }
}
