<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Goal;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $user = User::where('email', 'admin@example.com')
            ->firstOrFail();

        $category = Category::where('user_id', $user->id)
            ->where('name', 'Backend')
            ->firstOrFail();

        $goal = Goal::where('user_id', $user->id)
            ->where('title', 'Master Laravel')
            ->firstOrFail();

        $tasks = [
            [
                'title' => 'Install Laravel',
                'priority' => 'high',
                'status' => 'completed',
            ],
            [
                'title' => 'Create database migrations',
                'priority' => 'high',
                'status' => 'completed',
            ],
            [
                'title' => 'Create database seeders',
                'priority' => 'high',
                'status' => 'in_progress',
            ],
            [
                'title' => 'Build authentication API',
                'priority' => 'high',
                'status' => 'pending',
            ],
            [
                'title' => 'Build CRUD API',
                'priority' => 'medium',
                'status' => 'pending',
            ],
        ];

        foreach ($tasks as $task) {
            Task::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'title' => $task['title'],
                ],
                array_merge($task, [
                    'category_id' => $category->id,
                    'goal_id' => $goal->id,
                    'start_date' => now()->toDateString(),
                    'due_date' => now()->addDays(7)->toDateString(),
                    'completed_at' => $task['status'] === 'completed'
                        ? now()
                        : null,
                ])
            );
        }
    }
}
