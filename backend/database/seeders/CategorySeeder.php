<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'tongkhaiphort@gmail.com')->first()
            ?? User::query()->firstOrFail();

        $categories = [
            ['name' => 'Backend', 'color' => '#6366F1'],
            ['name' => 'Frontend', 'color' => '#3B82F6'],
            ['name' => 'Learning', 'color' => '#F59E0B'],
            ['name' => 'Personal', 'color' => '#10B981'],
            ['name' => 'Internship', 'color' => '#EC4899'],
        ];

        foreach ($categories as $index => $category) {
            Category::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'type' => 'task',
                    'slug' => Str::slug($category['name']),
                ],
                [
                    'name' => $category['name'],
                    'color' => $category['color'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
