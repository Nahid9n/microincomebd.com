<?php

namespace Tests\Feature;

use App\Models\JobSubmission;
use App\Models\MicroJob;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeding_twice_does_not_duplicate_rows(): void
    {
        $count = fn () => [DB::table('roles')->count(), DB::table('ledger_accounts')->count(), DB::table('categories')->count()];
        $before = $count();
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($before, $count());
    }

    public function test_jobs_cannot_be_oversubscribed(): void
    {
        $job = MicroJob::factory()->create(['slots_total' => 1]);

        $this->expectException(QueryException::class);
        $job->forceFill(['slots_taken' => 2])->save();
    }

    public function test_a_worker_has_one_submission_per_job(): void
    {
        $first = JobSubmission::factory()->create();

        $this->expectException(QueryException::class);
        JobSubmission::factory()->create(['job_id' => $first->job_id, 'worker_id' => $first->worker_id]);
    }

    public function test_wallet_balances_cannot_go_negative(): void
    {
        $wallet = Wallet::create(['user_id' => User::factory()->create()->id, 'currency_code' => 'USD']);

        $this->expectException(QueryException::class);
        DB::table('wallets')->where('id', $wallet->id)->update(['available_minor' => -1]);
    }

    public function test_ledger_transactions_cannot_be_changed_even_with_raw_queries(): void
    {
        $tx = WalletTransaction::create(['type' => 'deposit', 'idempotency_key' => 'test:1']);

        $this->expectException(QueryException::class);
        DB::table('wallet_transactions')->where('id', $tx->id)->update(['description' => 'edited']);
    }

    public function test_permissions_follow_roles_and_account_status(): void
    {
        $user = User::factory()->create();
        $user->assignRole('client');

        $this->assertTrue($user->can('jobs.create'));
        $this->assertFalse($user->can('withdrawals.approve'));

        $user->forceFill(['status' => 'suspended'])->save();
        $this->assertFalse($user->fresh()->can('jobs.create'));
    }
}
