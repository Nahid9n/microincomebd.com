<?php

namespace Tests\Feature\Panel;

use App\Models\Category;
use App\Models\MicroJob;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    private function user(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_every_panel_page_renders(): void
    {
        $this->actingAs($this->user('super-admin'));
        foreach (['/panel', '/panel/users', '/panel/categories', '/panel/roles', '/panel/commission'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($this->user('client'));
        foreach (['/panel', '/panel/jobs', '/panel/jobs/create'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_client_saves_and_edits_a_draft(): void
    {
        $client = $this->user('client');
        $data = [
            'title' => 'Test my app', 'category_id' => Category::value('id'), 'currency_code' => 'BDT',
            'reward' => '12.50', 'slots_total' => 10, 'claim_minutes' => 60, 'instructions' => 'Install and test.',
            'countries' => ['BD'], 'requirements' => [['type' => 'text', 'label' => 'What you saw']],
        ];

        $this->actingAs($client)->post('/panel/jobs', $data)->assertSessionHasNoErrors();
        $job = MicroJob::where('client_id', $client->id)->firstOrFail();
        $this->assertSame(1250, $job->reward_minor);
        $this->assertSame(['BD'], $job->countries->pluck('iso2')->all());

        $this->get("/panel/jobs/{$job->ulid}/edit")->assertOk();
        $this->actingAs($this->user('client'))->put("/panel/jobs/{$job->ulid}", $data)->assertForbidden();
    }

    public function test_admin_bans_a_user_with_a_reason(): void
    {
        $worker = $this->user('worker');

        $this->actingAs($this->user('super-admin'))
            ->patch("/panel/users/{$worker->ulid}/status", ['status' => 'banned', 'reason' => 'Fake proof'])
            ->assertSessionHasNoErrors();

        $this->assertSame('banned', $worker->fresh()->status->value);
        $this->assertDatabaseHas('admin_logs', ['action' => 'user.banned', 'reason' => 'Fake proof']);
    }
}
