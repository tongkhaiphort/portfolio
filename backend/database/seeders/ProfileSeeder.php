<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $user = User::where('email','admin@example.com')->firstOrFail();

       Profile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => 'Admin',
                'title' => 'Backend Developer',
                'bio' => 'Passionate about web development.',
                'location' => 'Phnom Penh, Cambodia',
            ]
        );
    }
}
