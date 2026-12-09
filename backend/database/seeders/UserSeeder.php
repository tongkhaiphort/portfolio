<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = trim((string) config('services.admin.email', 'tongkhaiphort@gmail.com')) ?: 'tongkhaiphort@gmail.com';
        $name = trim((string) config('services.admin.name', 'Owner')) ?: 'Owner';
        $password = (string) config('services.admin.password', '12345678');

        // Use firstOrCreate so re-running seeders on container boots never overwrites updated passwords.
        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );
    }
}
