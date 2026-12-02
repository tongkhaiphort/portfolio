<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $user = User::where('email', 'admin@example.com')
            ->firstOrFail();

        $categories = [
            ['name' => 'Backend', 'color' => '#6366F1'],
            ['name' => 'Frontend', 'color' => '#3B82F6'],
            ['name' => 'Learning', 'color' => '#F59E0B'],
            ['name' => 'Personal', 'color' => '#10B981'],
            ['name' => 'Internship', 'color' => '#EC4899'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'name' => $category['name'],
                ],
                [
                    'color' => $category['color'],
                ]
            );
        }
    }
}
