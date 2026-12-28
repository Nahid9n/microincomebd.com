<?php

namespace App\Services\Ledger;

use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * The only code that moves money. Every movement is one transaction with balanced debit and
 * credit entries. Plain SQL on purpose, so each lock is visible.
 */
class LedgerService
{
    private const WALLET_COLUMNS = [
        'user_available' => 'available_minor',
        'user_pending' => 'pending_minor',
        'user_locked' => 'locked_minor',
    ];

    /** Ledger account id of one of a user's three balances. */
    public function userAccount(int $userId, string $currency, string $type): int
    {
        DB::insert('INSERT INTO wallets (user_id, currency_code, created_at, updated_at) VALUES (?,?,?,?)
            ON DUPLICATE KEY UPDATE user_id = user_id', [$userId, $currency, $this->now(), $this->now()]);
        $wallet = DB::selectOne('SELECT id FROM wallets WHERE user_id = ? AND currency_code = ?', [$userId, $currency]);

        return $this->account("wallet:{$wallet->id}:{$type}", $type, $currency, $wallet->id);
    }

    public function escrowAccount(int $jobId, string $currency): int
    {
        return $this->account("escrow:job:{$jobId}", 'job_escrow', $currency, null);
    }

    public function systemAccount(string $type, string $currency): int
    {
        $row = DB::selectOne('SELECT id FROM ledger_accounts WHERE code = ?', ["system:{$type}:{$currency}"]);

        return $row ? $row->id : throw new LogicException("Missing system account {$type} {$currency}. Run the seeders.");
    }

    private function account(string $code, string $type, string $currency, ?int $walletId): int
    {
        DB::insert('INSERT INTO ledger_accounts (code, type, wallet_id, currency_code, normal_side, balance_minor, created_at, updated_at)
            VALUES (?,?,?,?,?,0,?,?) ON DUPLICATE KEY UPDATE code = code',
            [$code, $type, $walletId, $currency, 'credit', $this->now(), $this->now()]);

        return DB::selectOne('SELECT id FROM ledger_accounts WHERE code = ?', [$code])->id;
    }

    /**
     * @param  list<array{0:int,1:string,2:int}>  $lines  [account id, 'debit'|'credit', amount]
     * @param  string  $key  the same key never posts twice
     */
    public function post(string $type, string $key, array $lines, ?string $refType = null, ?int $refId = null, ?int $by = null): int
    {
        return DB::transaction(function () use ($type, $key, $lines, $refType, $refId, $by) {
            $existing = DB::selectOne('SELECT id FROM wallet_transactions WHERE idempotency_key = ? FOR UPDATE', [$key]);
            if ($existing) {
                return $existing->id;
            }

            $sum = ['debit' => 0, 'credit' => 0];
            foreach ($lines as [, $direction, $amount]) {
                if ($amount <= 0) {
                    throw new LogicException('Ledger amounts must be positive.');
                }
                $sum[$direction] += $amount;
            }
            if ($sum['debit'] !== $sum['credit']) {
                throw new LogicException('Unbalanced transaction.');
            }

            DB::insert('INSERT INTO wallet_transactions (ulid, type, idempotency_key, reference_type, reference_id, created_by)
                VALUES (?,?,?,?,?,?)', [strtolower((string) Str::ulid()), $type, $key, $refType, $refId, $by]);
            $txId = (int) DB::getPdo()->lastInsertId();

            usort($lines, fn ($a, $b) => $a[0] <=> $b[0]); // fixed lock order prevents deadlocks
            $currency = null;

            foreach ($lines as [$accountId, $direction, $amount]) {
                $account = DB::selectOne('SELECT * FROM ledger_accounts WHERE id = ? FOR UPDATE', [$accountId]);
                $currency ??= $account->currency_code;
                if ($account->currency_code !== $currency) {
                    throw new LogicException('One transaction, one currency.');
                }

                $balance = null;
                if ($account->balance_minor !== null) {
                    $balance = $account->balance_minor + ($direction === $account->normal_side ? $amount : -$amount);
                    if ($balance < 0) {
                        throw new BusinessRuleException('Not enough balance.');
                    }
                    DB::update('UPDATE ledger_accounts SET balance_minor = ?, updated_at = ? WHERE id = ?', [$balance, $this->now(), $accountId]);

                    if (isset(self::WALLET_COLUMNS[$account->type])) {
                        $column = self::WALLET_COLUMNS[$account->type];
                        DB::update("UPDATE wallets SET {$column} = ?, updated_at = ? WHERE id = ?", [$balance, $this->now(), $account->wallet_id]);
                    }
                }

                DB::insert('INSERT INTO ledger_entries (transaction_id, account_id, direction, amount_minor, currency_code, balance_after_minor)
                    VALUES (?,?,?,?,?,?)', [$txId, $accountId, $direction, $amount, $currency, $balance]);
            }

            return $txId;
        }, 3);
    }

    /** Problems found by comparing cached balances with the entries. Empty means healthy. */
    public function reconcile(): array
    {
        $problems = [];

        foreach (DB::select("SELECT a.code FROM ledger_accounts a LEFT JOIN ledger_entries e ON e.account_id = a.id
            WHERE a.balance_minor IS NOT NULL GROUP BY a.id, a.code, a.balance_minor, a.normal_side
            HAVING a.balance_minor <> COALESCE(SUM(CASE WHEN e.direction = a.normal_side THEN e.amount_minor ELSE -e.amount_minor END), 0)") as $row) {
            $problems[] = "Balance differs from entries: {$row->code}";
        }

        foreach (DB::select("SELECT transaction_id FROM ledger_entries GROUP BY transaction_id
            HAVING SUM(CASE WHEN direction = 'debit' THEN amount_minor ELSE -amount_minor END) <> 0") as $row) {
            $problems[] = "Unbalanced transaction #{$row->transaction_id}";
        }

        foreach (DB::select("SELECT a.code FROM ledger_accounts a JOIN wallets w ON w.id = a.wallet_id WHERE
            a.balance_minor <> CASE a.type WHEN 'user_available' THEN w.available_minor WHEN 'user_pending' THEN w.pending_minor ELSE w.locked_minor END") as $row) {
            $problems[] = "Wallet differs from ledger: {$row->code}";
        }

        return $problems;
    }

    private function now(): string
    {
        return now()->format('Y-m-d H:i:s');
    }
}
