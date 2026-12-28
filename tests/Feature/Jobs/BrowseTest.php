<?php

namespace Tests\Feature\Jobs;

use App\Models\MicroJob;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrowseTest extends TestCase
{
    use RefreshDatabase;

    public function test_workers_only_see_jobs_open_to_them(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        $worker = User::factory()->create()->assignRole('worker');
        $worker->profile()->create(['country_code' => 'BD']);

        $open = MicroJob::factory()->create(['title' => 'Open job', 'status' => 'active']);
        $draft = MicroJob::factory()->create(['title' => 'Draft job']);
        $abroad = MicroJob::factory()->create(['title' => 'Abroad job', 'status' => 'active']);
        $abroad->countries()->sync(['US']);

        $this->actingAs($worker)->get('/panel/browse')
            ->assertOk()->assertSee('Open job')->assertDontSee('Draft job')->assertDontSee('Abroad job');

        $this->get("/panel/browse/{$open->ulid}?drawer=1")->assertOk()->assertSee('Open job')->assertDontSee('<html', false);
        $this->get("/panel/browse/{$open->ulid}")->assertOk()->assertSee('<html', false);
        $this->get("/panel/browse/{$draft->ulid}")->assertNotFound();
        $this->get("/panel/browse/{$abroad->ulid}")->assertNotFound();
    }
}
