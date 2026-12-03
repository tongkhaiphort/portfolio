<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'tongkhaiphort@gmail.com')->first()
            ?? User::query()->firstOrFail();

        Profile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => 'Phort Tongkhai',
                'headline' => 'Full-Stack Developer',
                'bio' => 'Passionate about full-stack web development.',
                'email' => $user->email,
                'location' => 'Phnom Penh, Cambodia',
            ]
        );
    }
}
