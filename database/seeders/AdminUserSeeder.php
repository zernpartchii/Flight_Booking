<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Creates the first administrator. Set ADMIN_EMAIL / ADMIN_PASSWORD in .env,
     * otherwise a random password is generated and printed once.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@flightbooking.test');

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Administrator {$email} already exists.");

            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(14, symbols: false);

        $admin = new User(['name' => 'Administrator', 'email' => $email, 'password' => Hash::make($password)]);
        $admin->role = User::ROLE_ADMIN;
        $admin->email_verified_at = now();
        $admin->save();

        $this->command?->warn("Administrator created: {$email}" . (env('ADMIN_PASSWORD') ? '' : " / password: {$password}"));
    }
}
