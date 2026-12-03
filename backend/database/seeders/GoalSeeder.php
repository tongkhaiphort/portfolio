<?php

namespace Database\Seeders;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GoalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'tongkhaiphort@gmail.com')->first()
            ?? User::query()->firstOrFail();

        $goals = [
            [
                'title' => 'Master Laravel',
                'description' => 'Learn Laravel backend development.',
                'target_date' => now()->addDays(30)->toDateString(),
                'status' => 'in_progress',
            ],
            [
                'title' => 'Learn Vue.js',
                'description' => 'Build responsive frontend applications.',
                'target_date' => now()->addDays(45)->toDateString(),
                'status' => 'pending',
            ],
            [
                'title' => 'Complete Internship',
                'description' => 'Improve professional development skills.',
                'target_date' => now()->addDays(90)->toDateString(),
                'status' => 'in_progress',
            ],
        ];

        foreach ($goals as $goal) {
            Goal::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'title' => $goal['title'],
                ],
                $goal
            );
        }
    }
}
