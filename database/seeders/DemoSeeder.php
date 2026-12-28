<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MicroJob;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local development only. No wallets or balances: money may only enter through the
 * ledger service, so demo jobs stay in draft until it exists.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $client = $this->user('client@example.test', 'Demo Client', 'client');
        $this->user('worker@example.test', 'Demo Worker', 'worker');

        if ($client->postedJobs()->doesntExist()) {
            MicroJob::factory()->count(12)->create([
                'client_id' => $client->id,
                'category_id' => fn () => Category::inRandomOrder()->value('id'),
            ]);
        }
    }

    private function user(string $email, string $name, string $role): User
    {
        $user = User::where('email', $email)->first()
            ?? User::factory()->create(['email' => $email, 'name' => $name]);
        $user->assignRole($role);

        return $user;
    }
}
