<?php

namespace Tests\Feature;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_to_schedules_return_401(): void
    {
        $this->getJson('/api/schedules')->assertUnauthorized();
        $this->postJson('/api/schedules', [
            'title' => 'Mathematics',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_manage_weekly_and_daily_schedules_with_isolation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $otherSchedule = Schedule::create([
            'user_id' => $other->id,
            'title' => 'Private Seminar',
            'schedule_group' => 'school',
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '10:00',
            'color' => 'blue',
        ]);

        Sanctum::actingAs($owner);

        // End time must be strictly after start time
        $this->postJson('/api/schedules', [
            'title' => 'Invalid Block',
            'start_time' => '10:00',
            'end_time' => '09:00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['end_time']);

        // Create single schedule block
        $createResponse = $this->postJson('/api/schedules', [
            'title' => 'Mathematics',
            'subtitle' => 'Room 101',
            'location' => 'Room 101',
            'schedule_group' => 'school',
            'day_of_week' => 1,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'color' => 'emerald',
        ]);

        $createResponse
            ->assertCreated()
            ->assertJson([
                'message' => 'Schedule item created successfully',
                'data' => [
                    'user_id' => $owner->id,
                    'title' => 'Mathematics',
                    'day_of_week' => 1,
                    'start_time' => '08:00',
                    'end_time' => '09:00',
                    'color' => 'emerald',
                ],
            ]);

        $scheduleId = (int) $createResponse->json('data.id');

        // Batch create across Mon/Wed/Fri + full-week break
        $this->postJson('/api/schedules', [
            'title' => 'English',
            'subtitle' => 'Room 105',
            'schedule_group' => 'school',
            'days_of_week' => [1, 3, 5],
            'start_time' => '09:00',
            'end_time' => '10:00',
            'color' => 'amber',
        ])
            ->assertCreated()
            ->assertJsonCount(3, 'items');

        $this->postJson('/api/schedules', [
            'title' => 'Lunch Break',
            'schedule_group' => 'school',
            'spans_all_days' => true,
            'start_time' => '12:00',
            'end_time' => '13:00',
            'color' => 'slate',
        ])
            ->assertCreated()
            ->assertJsonPath('data.spans_all_days', true);

        // List and filter
        $this->getJson('/api/schedules?schedule_group=school&search=Room%20101')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $scheduleId);

        // Update block
        $this->patchJson("/api/schedules/{$scheduleId}", [
            'title' => 'Advanced Calculus',
            'location' => 'Room 109',
            'subtitle' => 'Room 109',
            'color' => 'blue',
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Schedule item updated successfully',
                'data' => [
                    'title' => 'Advanced Calculus',
                    'location' => 'Room 109',
                    'color' => 'blue',
                ],
            ]);

        // Cross-user isolation returns 404
        $this->getJson("/api/schedules/{$otherSchedule->id}")->assertNotFound();
        $this->patchJson("/api/schedules/{$otherSchedule->id}", ['title' => 'Hacked'])->assertNotFound();
        $this->deleteJson("/api/schedules/{$otherSchedule->id}")->assertNotFound();

        // Delete block
        $this->deleteJson("/api/schedules/{$scheduleId}")
            ->assertOk()
            ->assertJson(['message' => 'Schedule item deleted successfully']);
        $this->assertDatabaseMissing('schedules', ['id' => $scheduleId]);

        // Seed defaults creates school + daily blocks idempotently
        $seedResponse = $this->postJson('/api/schedules/defaults');
        $seedResponse->assertOk();
        $this->assertGreaterThanOrEqual(40, count($seedResponse->json('data')));
    }
}
