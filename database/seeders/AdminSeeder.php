<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('marketplace.admin.email');
        $password = config('marketplace.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL or ADMIN_PASSWORD not set: no admin created.');

            return;
        }

        $admin = User::firstOrCreate(['email' => $email], ['name' => 'Super Admin', 'password' => $password]);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $admin->assignRole('super-admin');
    }
}
