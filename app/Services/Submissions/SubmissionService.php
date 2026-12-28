<?php

namespace App\Services\Submissions;

use App\Exceptions\BusinessRuleException;
use App\Services\Jobs\PublishingService;
use App\Services\Ledger\LedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * claimed → submitted → approved | rejected | revision_requested. Lock order: job, then submission.
 * On a rejected row, claim_expires_at is the dispute deadline and means the place is still held.
 */
class SubmissionService
{
    public function __construct(private LedgerService $ledger, private PublishingService $publishing) {}

    public function claim(int $jobId, int $workerId): int
    {
        return DB::transaction(function () use ($jobId, $workerId) {
            $job = DB::selectOne('SELECT * FROM jobs WHERE id = ? FOR UPDATE', [$jobId]);
            $this->ensure($job && $job->status === 'active' && (! $job->expires_at || $job->expires_at > $this->now()), 'This job is closed.');
            $this->ensure($job->client_id != $workerId, 'You cannot take your own job.');
            $this->ensure($job->slots_taken < $job->slots_total, 'All places are taken.');
            $this->ensure((bool) DB::selectOne('SELECT id FROM escrow_accounts WHERE job_id = ?', [$jobId]), 'This job is not funded.');

            $allowed = DB::selectOne('SELECT 1 AS ok WHERE NOT EXISTS (SELECT 1 FROM job_country WHERE job_id = ?)
                OR EXISTS (SELECT 1 FROM job_country c JOIN user_profiles p ON p.country_code = c.country_code
                    WHERE c.job_id = ? AND p.user_id = ?)', [$jobId, $jobId, $workerId]);
            $this->ensure((bool) $allowed, 'This job is not open in your country.');
            $this->ensure(! DB::selectOne('SELECT id FROM job_submissions WHERE job_id = ? AND worker_id = ?', [$jobId, $workerId]),
                'You have already taken this job.');

            DB::insert("INSERT INTO job_submissions (ulid, job_id, worker_id, status, claim_expires_at, created_at, updated_at)
                VALUES (?,?,?,'claimed',?,?,?)",
                [strtolower((string) Str::ulid()), $jobId, $workerId, $this->at(now()->addMinutes((int) $job->claim_minutes)), $this->now(), $this->now()]);
            $id = (int) DB::getPdo()->lastInsertId();
            DB::update('UPDATE jobs SET slots_taken = slots_taken + 1, updated_at = ? WHERE id = ?', [$this->now(), $jobId]);

            return $id;
        }, 3);
    }

    /** @param list<array{requirement_id:int,path:string,mime:string,size:int,sha256:string}> $files already stored privately */
    public function submit(int $submissionId, int $workerId, ?string $text, array $files): void
    {
        DB::transaction(function () use ($submissionId, $workerId, $text, $files) {
            [, $s] = $this->lock($submissionId);
            $this->ensure($s->worker_id == $workerId, 'This is not your work.');
            $this->ensure(in_array($s->status, ['claimed', 'revision_requested'], true), 'This work was already sent.');
            $this->ensure($s->claim_expires_at > $this->now(), 'Your time for this job ran out.');

            $number = 1 + (int) DB::selectOne('SELECT COALESCE(MAX(number), 0) AS n FROM submission_revisions WHERE submission_id = ?', [$submissionId])->n;
            DB::insert('INSERT INTO submission_revisions (submission_id, number, text_proof, created_at, updated_at) VALUES (?,?,?,?,?)',
                [$submissionId, $number, $text, $this->now(), $this->now()]);
            $revision = (int) DB::getPdo()->lastInsertId();

            foreach ($files as $f) {
                DB::insert("INSERT INTO submission_files (revision_id, requirement_id, disk, path, mime, size, sha256, created_at, updated_at)
                    VALUES (?,?,'local',?,?,?,?,?,?)",
                    [$revision, $f['requirement_id'], $f['path'], $f['mime'], $f['size'], $f['sha256'], $this->now(), $this->now()]);
            }

            $hours = $this->setting('auto_approve_hours', 72);
            DB::update("UPDATE job_submissions SET status = 'submitted', claim_expires_at = NULL, submitted_at = ?, review_due_at = ?, updated_at = ?
                WHERE id = ?", [$this->now(), $this->at(now()->addHours($hours)), $this->now(), $submissionId]);
        }, 3);
    }

    /** $reviewerId is null for automatic approval; otherwise it must be the job's client. */
    public function approve(int $submissionId, ?int $reviewerId): void
    {
        DB::transaction(function () use ($submissionId, $reviewerId) {
            [$job, $s] = $this->lock($submissionId);
            $this->ensure($reviewerId === null || $job->client_id == $reviewerId, 'This is not your job.');
            $this->ensure($s->status === 'submitted', 'This work is not waiting for review.');
            $this->pay($job, $s, $reviewerId);
        }, 3);
    }

    public function reject(int $submissionId, int $clientId, string $reason): void
    {
        $deadline = $this->at(now()->addHours($this->setting('dispute_window_hours', 72)));
        $this->decide($submissionId, $clientId, 'rejected', $reason, $deadline);
    }

    public function requestRevision(int $submissionId, int $clientId, string $reason): void
    {
        $this->decide($submissionId, $clientId, 'revision_requested', $reason, $this->at(now()->addHours(48)));
    }

    public function dispute(int $submissionId, int $workerId, string $reason): void
    {
        DB::transaction(function () use ($submissionId, $workerId, $reason) {
            [, $s] = $this->lock($submissionId);
            $this->ensure($s->worker_id == $workerId, 'This is not your work.');
            $this->ensure($s->status === 'rejected' && $s->claim_expires_at > $this->now(), 'The time to dispute this has passed.');
            $this->ensure(! DB::selectOne('SELECT id FROM job_disputes WHERE submission_id = ?', [$submissionId]), 'Already disputed.');
            DB::insert("INSERT INTO job_disputes (submission_id, opened_by, reason, status, created_at, updated_at) VALUES (?,?,?,'open',?,?)",
                [$submissionId, $workerId, $reason, $this->now(), $this->now()]);
        }, 3);
    }

    public function resolve(int $disputeId, int $adminId, bool $payWorker, string $note): void
    {
        DB::transaction(function () use ($disputeId, $adminId, $payWorker, $note) {
            $dispute = DB::selectOne('SELECT * FROM job_disputes WHERE id = ?', [$disputeId]);
            $this->ensure((bool) $dispute, 'Dispute not found.');
            [$job, $s] = $this->lock($dispute->submission_id);
            $status = DB::selectOne('SELECT status FROM job_disputes WHERE id = ? FOR UPDATE', [$disputeId])->status;
            $this->ensure($status !== 'resolved', 'Already resolved.');
            $this->ensure($job->client_id != $adminId && $s->worker_id != $adminId, 'You cannot resolve your own dispute.');

            $payWorker ? $this->pay($job, $s, $adminId) : $this->free($job, $s, 'rejected');

            DB::update("UPDATE job_disputes SET status = 'resolved', resolution = ?, resolution_note = ?, resolved_by = ?, resolved_at = ?, updated_at = ?
                WHERE id = ?", [$payWorker ? 'worker_paid' : 'client_upheld', $note, $adminId, $this->now(), $this->now(), $disputeId]);
        }, 3);
    }

    /** Timed work, run every minute. Each item has its own transaction and re-checks under lock. */
    public function tick(): void
    {
        $now = $this->now();

        foreach (DB::select("SELECT id FROM job_submissions WHERE status IN ('claimed','revision_requested') AND claim_expires_at < ?", [$now]) as $row) {
            DB::transaction(function () use ($row, $now) {
                [$job, $s] = $this->lock($row->id);
                if (in_array($s->status, ['claimed', 'revision_requested'], true) && $s->claim_expires_at < $now) {
                    $this->free($job, $s, 'expired');
                }
            }, 3);
        }

        foreach (DB::select("SELECT s.id FROM job_submissions s LEFT JOIN job_disputes d ON d.submission_id = s.id
            WHERE s.status = 'rejected' AND s.claim_expires_at < ? AND d.id IS NULL", [$now]) as $row) {
            DB::transaction(function () use ($row, $now) {
                [$job, $s] = $this->lock($row->id);
                if ($s->status === 'rejected' && $s->claim_expires_at !== null && $s->claim_expires_at < $now) {
                    $this->free($job, $s, 'rejected');
                }
            }, 3);
        }

        foreach (DB::select("SELECT id FROM job_submissions WHERE status = 'submitted' AND review_due_at < ?", [$now]) as $row) {
            DB::transaction(function () use ($row) {
                [$job, $s] = $this->lock($row->id);
                if ($s->status === 'submitted') {
                    $this->pay($job, $s, null);
                }
            }, 3);
        }

        // The holding period is over: pending earnings become withdrawable.
        foreach (DB::select("SELECT id FROM job_submissions WHERE status = 'approved' AND release_at <= ?", [$now]) as $row) {
            DB::transaction(function () use ($row) {
                [$job, $s] = $this->lock($row->id);
                if ($s->release_at === null) {
                    return;
                }
                $this->ledger->post('earning_release', "submission:{$s->id}:release", [
                    [$this->ledger->userAccount($s->worker_id, $job->currency_code, 'user_pending'), 'debit', (int) $job->reward_minor],
                    [$this->ledger->userAccount($s->worker_id, $job->currency_code, 'user_available'), 'credit', (int) $job->reward_minor],
                ], 'App\Models\JobSubmission', $s->id);
                DB::update('UPDATE job_submissions SET release_at = NULL, updated_at = ? WHERE id = ?', [$this->now(), $s->id]);
            }, 3);
        }

        foreach (DB::select("SELECT id FROM jobs WHERE status IN ('pending_review','active','paused') AND expires_at < ?", [$now]) as $row) {
            $this->publishing->cancel($row->id, null);
        }
    }

    private function pay(object $job, object $s, ?int $reviewerId): void
    {
        $reward = (int) $job->reward_minor;
        $fee = (int) $job->fee_per_slot_minor;
        $escrow = DB::selectOne('SELECT * FROM escrow_accounts WHERE job_id = ? FOR UPDATE', [$job->id]);

        $lines = [
            [$escrow->ledger_account_id, 'debit', $reward + $fee],
            [$this->ledger->userAccount($s->worker_id, $job->currency_code, 'user_pending'), 'credit', $reward],
        ];
        if ($fee > 0) {
            $lines[] = [$this->ledger->systemAccount('commission_revenue', $job->currency_code), 'credit', $fee];
        }
        $this->ledger->post('escrow_release', "submission:{$s->id}:payout", $lines, 'App\Models\JobSubmission', $s->id, $reviewerId);

        DB::update('UPDATE escrow_accounts SET released_minor = released_minor + ?, updated_at = ? WHERE id = ?', [$reward + $fee, $this->now(), $escrow->id]);
        DB::update("UPDATE job_submissions SET status = 'approved', claim_expires_at = NULL, release_at = ?, updated_at = ? WHERE id = ?",
            [$this->at(now()->addDays($this->setting('earning_hold_days', 3))), $this->now(), $s->id]);
        $this->review($s->id, $reviewerId, 'approved', null);

        DB::update('UPDATE jobs SET slots_approved = slots_approved + 1, updated_at = ? WHERE id = ?', [$this->now(), $job->id]);
        DB::update("UPDATE jobs SET status = 'completed' WHERE id = ? AND slots_approved = slots_total AND status <> 'cancelled'", [$job->id]);
    }

    /** Gives a held place back. On a cancelled job the money returns to the client. */
    private function free(object $job, object $s, string $status): void
    {
        DB::update('UPDATE job_submissions SET status = ?, claim_expires_at = NULL, updated_at = ? WHERE id = ?', [$status, $this->now(), $s->id]);
        DB::update('UPDATE jobs SET slots_taken = slots_taken - 1, updated_at = ? WHERE id = ?', [$this->now(), $job->id]);

        if ($job->status === 'cancelled') {
            $this->publishing->refund($job, $job->reward_minor + $job->fee_per_slot_minor, 'freed');
        }
    }

    private function decide(int $submissionId, int $clientId, string $status, string $reason, string $deadline): void
    {
        DB::transaction(function () use ($submissionId, $clientId, $status, $reason, $deadline) {
            [$job, $s] = $this->lock($submissionId);
            $this->ensure($job->client_id == $clientId, 'This is not your job.');
            $this->ensure($s->status === 'submitted', 'This work is not waiting for review.');
            DB::update('UPDATE job_submissions SET status = ?, claim_expires_at = ?, review_due_at = NULL, updated_at = ? WHERE id = ?',
                [$status, $deadline, $this->now(), $submissionId]);
            $this->review($submissionId, $clientId, $status, $reason);
        }, 3);
    }

    private function review(int $submissionId, ?int $reviewerId, string $decision, ?string $reason): void
    {
        $revision = DB::selectOne('SELECT id FROM submission_revisions WHERE submission_id = ? ORDER BY number DESC LIMIT 1', [$submissionId]);
        DB::insert('INSERT INTO submission_reviews (revision_id, reviewer_id, decision, reason) VALUES (?,?,?,?)',
            [$revision->id, $reviewerId, $decision, $reason]);
    }

    /** @return array{0: object, 1: object} locked job and submission */
    private function lock(int $submissionId): array
    {
        $ref = DB::selectOne('SELECT job_id FROM job_submissions WHERE id = ?', [$submissionId]);
        $this->ensure((bool) $ref, 'Work not found.');

        return [
            DB::selectOne('SELECT * FROM jobs WHERE id = ? FOR UPDATE', [$ref->job_id]),
            DB::selectOne('SELECT * FROM job_submissions WHERE id = ? FOR UPDATE', [$submissionId]),
        ];
    }

    private function setting(string $key, int $default): int
    {
        $row = DB::selectOne('SELECT value FROM platform_settings WHERE `key` = ?', [$key]);

        return $row ? (int) json_decode($row->value) : $default;
    }

    private function ensure(bool $condition, string $message): void
    {
        $condition || throw new BusinessRuleException($message);
    }

    private function now(): string
    {
        return $this->at(now());
    }

    private function at($time): string
    {
        return $time->format('Y-m-d H:i:s');
    }
}
