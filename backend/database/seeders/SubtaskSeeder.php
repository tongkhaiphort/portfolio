<?php

namespace Database\Seeders;

use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SubtaskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'tongkhaiphort@gmail.com')->first()
            ?? User::query()->firstOrFail();
        $task = Task::where('user_id', $user->id)
            ->where('title', 'Build authentication API')
            ->firstOrFail();
        $subtasks = [
             'Install Laravel Sanctum',
            'Create AuthController',
            'Create login API',
            'Create logout API',
            'Create authentication middleware configuration',
            'Test authentication with Postman',
        ];
        foreach ($subtasks as $title) {
            Subtask::firstOrCreate(
                [
                    'task_id' => $task->id,
                    'title' => $title,
                ],
                [
                    'is_completed' => false,
                ]
            );
        }


    }
}
