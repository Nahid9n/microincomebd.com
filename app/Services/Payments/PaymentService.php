<?php

namespace App\Services\Payments;

use App\Exceptions\BusinessRuleException;
use App\Services\Ledger\LedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Manual deposits and withdrawals: a person checks the real bKash/Nagad/bank statement. */
class PaymentService
{
    public function __construct(private LedgerService $ledger) {}

    public function requestDeposit(int $userId, int $gatewayId, string $currency, int $amount, string $reference, ?string $proof): void
    {
        $gateway = $this->gateway($gatewayId, $currency, 'supports_deposit');
        $reference = strtoupper(trim($reference));
        $this->ensure($amount > 0, 'Enter an amount.');
        $this->ensure(! DB::selectOne('SELECT id FROM deposits WHERE gateway_id = ? AND gateway_reference = ?', [$gateway->id, $reference]),
            'This transaction ID has already been used.');

        DB::insert("INSERT INTO deposits (ulid, user_id, gateway_id, currency_code, amount_minor, status, gateway_reference, proof_path, created_at, updated_at)
            VALUES (?,?,?,?,?,'pending',?,?,?,?)",
            [strtolower((string) Str::ulid()), $userId, $gatewayId, $currency, $amount, $reference, $proof, $this->now(), $this->now()]);
    }

    public function reviewDeposit(int $depositId, int $adminId, bool $approve): void
    {
        DB::transaction(function () use ($depositId, $adminId, $approve) {
            $d = DB::selectOne('SELECT * FROM deposits WHERE id = ? FOR UPDATE', [$depositId]);
            $this->ensure($d && $d->status === 'pending', 'This deposit was already handled.');
            $this->ensure($d->user_id != $adminId, 'You cannot approve your own deposit.');

            if ($approve) {
                $this->ledger->post('deposit', "deposit:{$d->id}", [
                    [$this->ledger->systemAccount('gateway_clearing', $d->currency_code), 'debit', (int) $d->amount_minor],
                    [$this->ledger->userAccount($d->user_id, $d->currency_code, 'user_available'), 'credit', (int) $d->amount_minor],
                ], 'App\Models\Deposit', $d->id, $adminId);
            }

            DB::update('UPDATE deposits SET status = ?, reviewed_by = ?, reviewed_at = ?, updated_at = ? WHERE id = ?',
                [$approve ? 'verified' : 'rejected', $adminId, $this->now(), $this->now(), $d->id]);
        }, 3);
    }

    /** The money is locked at once, so it cannot be spent twice while staff pay it out. */
    public function requestWithdrawal(int $userId, int $methodId, string $currency, int $amount, int $minimum): void
    {
        DB::transaction(function () use ($userId, $methodId, $currency, $amount, $minimum) {
            $method = DB::selectOne('SELECT * FROM payment_methods WHERE id = ? AND user_id = ?', [$methodId, $userId]);
            $this->ensure((bool) $method, 'Choose one of your own payout accounts.');
            $this->gateway($method->gateway_id, $currency, 'supports_payout');
            $this->ensure($amount >= $minimum && $amount > 0, 'The amount is below the minimum withdrawal.');

            DB::insert("INSERT INTO withdrawals (ulid, user_id, gateway_id, method_id, currency_code, amount_minor, status, created_at, updated_at)
                VALUES (?,?,?,?,?,?,'requested',?,?)",
                [strtolower((string) Str::ulid()), $userId, $method->gateway_id, $methodId, $currency, $amount, $this->now(), $this->now()]);
            $id = (int) DB::getPdo()->lastInsertId();

            $this->ledger->post('withdrawal_request', "withdrawal:{$id}:request", [
                [$this->ledger->userAccount($userId, $currency, 'user_available'), 'debit', $amount],
                [$this->ledger->userAccount($userId, $currency, 'user_locked'), 'credit', $amount],
            ], 'App\Models\Withdrawal', $id, $userId);
        }, 3);
    }

    public function markPaid(int $withdrawalId, int $adminId, string $reference): void
    {
        DB::transaction(function () use ($withdrawalId, $adminId, $reference) {
            $w = $this->pending($withdrawalId, $adminId);
            $this->ensure(! DB::selectOne('SELECT id FROM withdrawals WHERE gateway_id = ? AND payout_reference = ?', [$w->gateway_id, $reference]),
                'This transaction ID has already been used.');

            $this->ledger->post('withdrawal_paid', "withdrawal:{$w->id}:paid", [
                [$this->ledger->userAccount($w->user_id, $w->currency_code, 'user_locked'), 'debit', (int) $w->amount_minor],
                [$this->ledger->systemAccount('gateway_clearing', $w->currency_code), 'credit', (int) $w->amount_minor],
            ], 'App\Models\Withdrawal', $w->id, $adminId);
            $this->close($w->id, 'paid', $adminId, $reference);
        }, 3);
    }

    public function rejectWithdrawal(int $withdrawalId, int $adminId): void
    {
        DB::transaction(function () use ($withdrawalId, $adminId) {
            $w = $this->pending($withdrawalId, $adminId);
            $this->ledger->post('withdrawal_reversal', "withdrawal:{$w->id}:reverse", [
                [$this->ledger->userAccount($w->user_id, $w->currency_code, 'user_locked'), 'debit', (int) $w->amount_minor],
                [$this->ledger->userAccount($w->user_id, $w->currency_code, 'user_available'), 'credit', (int) $w->amount_minor],
            ], 'App\Models\Withdrawal', $w->id, $adminId);
            $this->close($w->id, 'rejected', $adminId, null);
        }, 3);
    }

    private function pending(int $id, int $adminId): object
    {
        $w = DB::selectOne('SELECT * FROM withdrawals WHERE id = ? FOR UPDATE', [$id]);
        $this->ensure($w && $w->status === 'requested', 'This withdrawal was already handled.');
        $this->ensure($w->user_id != $adminId, 'You cannot handle your own withdrawal.');

        return $w;
    }

    private function close(int $id, string $status, int $adminId, ?string $reference): void
    {
        DB::update('UPDATE withdrawals SET status = ?, payout_reference = ?, reviewed_by = ?, reviewed_at = ?, updated_at = ? WHERE id = ?',
            [$status, $reference, $adminId, $this->now(), $this->now(), $id]);
    }

    private function gateway(int $id, string $currency, string $capability): object
    {
        $g = DB::selectOne('SELECT * FROM payment_gateways WHERE id = ?', [$id]);
        $this->ensure($g && $g->is_active && $g->{$capability} && in_array($currency, json_decode($g->currencies, true), true),
            'This payment method is not available for that currency.');

        return $g;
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
