<?php

namespace Tests\Feature\Panel;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_and_client_views_follow_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
        $user = User::factory()->create()->assignRole('worker');

        $this->actingAs($user)->get('/panel')->assertOk()->assertSee('Jobs for you');
        // Asking for a role you do not have falls back to your own view.
        $this->get('/panel?as=client')->assertOk()->assertSee('Jobs for you');

        $user->assignRole('client');
        $this->get('/panel?as=client')->assertOk()->assertSee('Your latest jobs');
    }
}
