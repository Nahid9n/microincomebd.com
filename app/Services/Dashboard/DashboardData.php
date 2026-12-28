<?php

namespace App\Services\Dashboard;

use App\Enums\JobStatus;
use App\Enums\SubmissionStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\EscrowAccount;
use App\Models\JobSubmission;
use App\Models\LedgerEntry;
use App\Models\MicroJob;
use App\Models\Referral;
use App\Models\User;

/** Read-only figures. Everything comes from the database; nothing is a placeholder number. */
class DashboardData
{
    public function worker(User $user): array
    {
        $currency = $this->currency($user);
        $wallet = $user->wallets()->where('currency_code', $currency)->first();

        $counts = $user->submissions()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $open = MicroJob::openFor($user);

        return [
            'currency' => $currency,
            'available' => (int) $wallet?->available_minor,
            'pending' => (int) $wallet?->pending_minor,
            'earned' => (int) LedgerEntry::where('direction', 'credit')
                ->whereHas('transaction', fn ($q) => $q->whereIn('type', [TransactionType::EscrowRelease, TransactionType::ReferralReward]))
                ->whereHas('account.wallet', fn ($q) => $q->where('user_id', $user->id)->where('currency_code', $currency))
                ->sum('amount_minor'),
            'pipeline' => [
                ['In review', 'clock', 'warning', (int) ($counts[SubmissionStatus::Submitted->value] ?? 0)],
                ['Approved', 'circle-check', 'success', (int) ($counts[SubmissionStatus::Approved->value] ?? 0)],
                ['Needs changes', 'refresh-cw', 'primary', (int) ($counts[SubmissionStatus::RevisionRequested->value] ?? 0)],
                ['Rejected', 'circle-x', 'danger', (int) ($counts[SubmissionStatus::Rejected->value] ?? 0)],
            ],
            'openCount' => (clone $open)->count(),
            'openJobs' => $open->with('category')->latest('id')->limit(4)->get(),
            'activity' => $user->submissions()->with('job')->latest('updated_at')->limit(5)->get(),
            'referrers' => Referral::selectRaw('referrer_id, count(*) as total')
                ->where('created_at', '>=', now()->subYear())
                ->groupBy('referrer_id')->orderByDesc('total')->limit(5)->with('referrer')->get(),
            'myReferrals' => $user->referralsMade()->count(),
        ];
    }

    public function client(User $user): array
    {
        $currency = $this->currency($user);
        $wallet = $user->wallets()->where('currency_code', $currency)->first();

        $jobs = $user->postedJobs()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return [
            'currency' => $currency,
            'available' => (int) $wallet?->available_minor,
            'deposited' => (int) $user->deposits()->where('currency_code', $currency)->where('status', 'verified')->sum('amount_minor'),
            'spent' => (int) EscrowAccount::whereHas('job', fn ($q) => $q->where('client_id', $user->id)->where('currency_code', $currency))
                ->sum('released_minor'),
            'pipeline' => [
                ['Drafts', 'file-pen', 'secondary', (int) ($jobs[JobStatus::Draft->value] ?? 0)],
                ['Active', 'briefcase', 'primary', (int) ($jobs[JobStatus::Active->value] ?? 0)],
                ['Completed', 'circle-check', 'success', (int) ($jobs[JobStatus::Completed->value] ?? 0)],
                ['To review', 'clock', 'warning', JobSubmission::where('status', SubmissionStatus::Submitted)
                    ->whereHas('job', fn ($q) => $q->where('client_id', $user->id))->count()],
            ],
            'recentJobs' => $user->postedJobs()->with('category')->latest('id')->limit(5)->get(),
            'categories' => Category::where('is_active', true)->orderBy('sort')->limit(8)->get(),
        ];
    }

    private function currency(User $user): string
    {
        return $user->profile?->country_code === 'BD' ? 'BDT' : 'USD';
    }
}
