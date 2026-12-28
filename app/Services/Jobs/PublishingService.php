<?php

namespace App\Services\Jobs;

use App\Exceptions\BusinessRuleException;
use App\Services\Ledger\LedgerService;
use App\Support\Money;
use Illuminate\Support\Facades\DB;

/** Job lifecycle and the escrow money that goes with it. Lock order: job first, then ledger. */
class PublishingService
{
    public function __construct(private LedgerService $ledger) {}

    /** Draft → pending review. The whole budget moves into escrow. */
    public function publish(int $jobId, int $clientId): void
    {
        DB::transaction(function () use ($jobId, $clientId) {
            $job = $this->lock($jobId);
            $this->ensure($job->client_id == $clientId, 'This is not your job.');
            $this->ensure($job->status === 'draft', 'Only a draft can be published.');
            $this->ensure(! $job->expires_at || $job->expires_at > $this->now(), 'The expiry date has passed. Edit the job first.');
            $this->ensure((bool) DB::selectOne('SELECT id FROM job_requirements WHERE job_id = ? LIMIT 1', [$jobId]),
                'Add at least one proof requirement first (Edit).');

            $bps = $this->commissionBps($job);
            $fee = Money::feeFor((int) $job->reward_minor, $bps);
            $total = ($job->reward_minor + $fee) * $job->slots_total;

            $escrow = $this->ledger->escrowAccount($jobId, $job->currency_code);
            DB::insert('INSERT INTO escrow_accounts (job_id, ledger_account_id, created_at, updated_at) VALUES (?,?,?,?)
                ON DUPLICATE KEY UPDATE job_id = job_id', [$jobId, $escrow, $this->now(), $this->now()]);
            $funded = (int) DB::selectOne('SELECT funded_minor FROM escrow_accounts WHERE job_id = ? FOR UPDATE', [$jobId])->funded_minor;

            // The key includes what was funded before, so republishing after a rejection posts again.
            $this->ledger->post('escrow_fund', "job:{$jobId}:fund:{$funded}", [
                [$this->ledger->userAccount($clientId, $job->currency_code, 'user_available'), 'debit', $total],
                [$escrow, 'credit', $total],
            ], 'App\Models\MicroJob', $jobId, $clientId);

            DB::update("UPDATE escrow_accounts SET funded_minor = funded_minor + ?, status = 'open', updated_at = ? WHERE job_id = ?",
                [$total, $this->now(), $jobId]);
            DB::update("UPDATE jobs SET status = 'pending_review', commission_bps = ?, fee_per_slot_minor = ?, review_note = NULL, updated_at = ?
                WHERE id = ?", [$bps, $fee, $this->now(), $jobId]);
        }, 3);
    }

    public function approve(int $jobId): void
    {
        $this->move($jobId, 'pending_review', 'active');
    }

    /** Back to draft with a full refund. */
    public function reject(int $jobId, string $reason): void
    {
        DB::transaction(function () use ($jobId, $reason) {
            $job = $this->lock($jobId);
            $this->ensure($job->status === 'pending_review', 'This job is not waiting for review.');
            $this->refund($job, ($job->reward_minor + $job->fee_per_slot_minor) * $job->slots_total, 'rejected');
            DB::update("UPDATE jobs SET status = 'draft', review_note = ?, updated_at = ? WHERE id = ?", [$reason, $this->now(), $jobId]);
        }, 3);
    }

    public function pause(int $jobId, int $clientId): void
    {
        $this->move($jobId, 'active', 'paused', $clientId);
    }

    public function resume(int $jobId, int $clientId): void
    {
        $this->move($jobId, 'paused', 'active', $clientId);
    }

    /**
     * Stops new claims and refunds places nobody holds. Places already taken are still
     * reviewed; each is refunded later if it frees up. $clientId is null for expiry.
     */
    public function cancel(int $jobId, ?int $clientId): void
    {
        DB::transaction(function () use ($jobId, $clientId) {
            $job = $this->lock($jobId);
            $this->ensure($clientId === null || $job->client_id == $clientId, 'This is not your job.');
            $this->ensure(in_array($job->status, ['pending_review', 'active', 'paused'], true), 'This job cannot be cancelled.');

            $unused = $job->slots_total - $job->slots_taken;
            if ($unused > 0) {
                $this->refund($job, ($job->reward_minor + $job->fee_per_slot_minor) * $unused, 'cancel');
            }
            DB::update("UPDATE jobs SET status = 'cancelled', updated_at = ? WHERE id = ?", [$this->now(), $jobId]);
        }, 3);
    }

    /** Must run inside a transaction that already locked the job. */
    public function refund(object $job, int $amount, string $reason): void
    {
        $escrow = DB::selectOne('SELECT * FROM escrow_accounts WHERE job_id = ? FOR UPDATE', [$job->id]);

        $this->ledger->post('escrow_refund', "job:{$job->id}:refund:{$reason}:{$escrow->refunded_minor}", [
            [$escrow->ledger_account_id, 'debit', $amount],
            [$this->ledger->userAccount($job->client_id, $job->currency_code, 'user_available'), 'credit', $amount],
        ], 'App\Models\MicroJob', $job->id);

        DB::update('UPDATE escrow_accounts SET refunded_minor = refunded_minor + ?, updated_at = ? WHERE id = ?', [$amount, $this->now(), $escrow->id]);
    }

    private function move(int $jobId, string $from, string $to, ?int $clientId = null): void
    {
        DB::transaction(function () use ($jobId, $from, $to, $clientId) {
            $job = $this->lock($jobId);
            $this->ensure($clientId === null || $job->client_id == $clientId, 'This is not your job.');
            $this->ensure($job->status === $from, 'The job has already changed. Reload the page.');
            DB::update('UPDATE jobs SET status = ?, updated_at = ? WHERE id = ?', [$to, $this->now(), $jobId]);
        }, 3);
    }

    private function commissionBps(object $job): int
    {
        // Most specific active rule wins.
        $row = DB::selectOne('SELECT rate_bps FROM commission_settings
            WHERE (category_id = ? OR category_id IS NULL) AND (currency_code = ? OR currency_code IS NULL)
              AND (starts_at IS NULL OR starts_at <= ?) AND (ends_at IS NULL OR ends_at > ?)
            ORDER BY category_id IS NULL, currency_code IS NULL, id DESC LIMIT 1',
            [$job->category_id, $job->currency_code, $this->now(), $this->now()]);

        return $row ? (int) $row->rate_bps : 1000;
    }

    private function lock(int $jobId): object
    {
        return DB::selectOne('SELECT * FROM jobs WHERE id = ? FOR UPDATE', [$jobId])
            ?? throw new BusinessRuleException('Job not found.');
    }

    private function ensure(bool $condition, string $message): void
    {
        $condition || throw new BusinessRuleException($message);
    }

    private function now(): string
    {
        return now()->format('Y-m-d H:i:s');
    }
}
