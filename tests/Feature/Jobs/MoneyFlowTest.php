<?php

namespace Tests\Feature\Jobs;

use App\Models\Category;
use App\Models\Deposit;
use App\Models\JobSubmission;
use App\Models\MicroJob;
use App\Models\PaymentGateway;
use App\Models\User;
use App\Services\Ledger\LedgerService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MoneyFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_publish_work_and_payment_over_http(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        $client = User::factory()->create()->assignRole('client');
        $worker = User::factory()->create()->assignRole('worker');
        $admin = User::factory()->create()->assignRole('super-admin');

        $this->actingAs($client)->post('/panel/deposits', [
            'gateway_id' => PaymentGateway::where('code', 'bkash')->value('id'), 'currency_code' => 'BDT',
            'amount' => '500', 'reference' => 'ABC123',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/panel/admin-deposits/'.Deposit::first()->ulid, ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->actingAs($client)->post('/panel/jobs', [
            'title' => 'Test', 'category_id' => Category::value('id'), 'currency_code' => 'BDT', 'reward' => '90',
            'slots_total' => 2, 'claim_minutes' => 60, 'instructions' => 'Do it.', 'requirements' => [['type' => 'text', 'label' => 'Answer']],
        ])->assertSessionHasNoErrors();
        $job = MicroJob::firstOrFail();
        $this->post("/panel/jobs/{$job->ulid}/publish")->assertSessionHasNoErrors();
        $this->actingAs($admin)->post("/panel/moderation/{$job->ulid}", ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->actingAs($worker)->post("/panel/browse/{$job->ulid}/claim")->assertSessionHasNoErrors();
        $work = JobSubmission::firstOrFail();
        $requirement = $job->requirements()->value('id');
        $this->post("/panel/work/{$work->ulid}", ['text' => [$requirement => 'Done']])->assertSessionHasNoErrors();
        $this->actingAs($client)->post("/panel/review/{$work->ulid}", ['decision' => 'approve'])->assertSessionHasNoErrors();

        $this->assertSame(9000, $worker->wallets()->first()->pending_minor);
        $this->assertSame(50000 - 20000, $client->wallets()->first()->available_minor);
        $this->assertSame([], app(LedgerService::class)->reconcile());

        foreach (['/panel', '/panel/work', "/panel/work/{$work->ulid}", '/panel/wallet'] as $url) {
            $this->actingAs($worker)->get($url)->assertOk();
        }
        $this->get('/panel/withdrawals')->assertOk();
        foreach (['/panel/review', "/panel/review/{$work->ulid}", '/panel/deposits', '/panel/jobs'] as $url) {
            $this->actingAs($client)->get($url)->assertOk();
        }
        foreach (['/panel/moderation', '/panel/admin-deposits', '/panel/admin-withdrawals', '/panel/disputes', '/panel/gateways'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
