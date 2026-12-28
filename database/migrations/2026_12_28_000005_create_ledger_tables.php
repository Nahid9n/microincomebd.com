<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->char('currency_code', 3);
            $table->bigInteger('available_minor')->default(0);
            $table->bigInteger('pending_minor')->default(0);
            $table->bigInteger('locked_minor')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'currency_code']);
            $table->unique(['id', 'currency_code']); // target of the composite key below
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        DB::statement('ALTER TABLE wallets ADD CONSTRAINT wallets_non_negative_chk
            CHECK (available_minor >= 0 AND pending_minor >= 0 AND locked_minor >= 0)');

        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 100)->unique();
            $table->string('type', 30);
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->char('currency_code', 3);
            $table->string('normal_side', 6);
            $table->bigInteger('balance_minor')->nullable();
            $table->timestamps();

            $table->unique(['wallet_id', 'type']);
            $table->unique(['id', 'currency_code']);
            $table->foreign(['wallet_id', 'currency_code'])->references(['id', 'currency_code'])->on('wallets');
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        // User and escrow accounts must cache a balance, and it can never go below zero.
        DB::statement("ALTER TABLE ledger_accounts
            ADD CONSTRAINT ledger_accounts_balance_chk CHECK (balance_minor IS NULL OR balance_minor >= 0),
            ADD CONSTRAINT ledger_accounts_cached_chk CHECK (
                type NOT IN ('user_available','user_pending','user_locked','job_escrow') OR balance_minor IS NOT NULL)");

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('type', 40)->index();
            $table->string('idempotency_key', 191)->unique();
            $table->nullableMorphs('reference');
            $table->foreignId('reverses_id')->nullable()->unique()->constrained('wallet_transactions');
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->string('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('wallet_transactions');
            $table->unsignedBigInteger('account_id');
            $table->string('direction', 6);
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->bigInteger('balance_after_minor')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['account_id', 'id']);
            // An entry's currency must match its account's currency.
            $table->foreign(['account_id', 'currency_code'])->references(['id', 'currency_code'])->on('ledger_accounts');
        });

        DB::statement("ALTER TABLE ledger_entries ADD CONSTRAINT ledger_entries_chk
            CHECK (amount_minor > 0 AND direction IN ('debit','credit'))");

        Schema::create('escrow_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->unique()->constrained('jobs');
            $table->foreignId('ledger_account_id')->unique()->constrained('ledger_accounts');
            $table->bigInteger('funded_minor')->default(0);
            $table->bigInteger('released_minor')->default(0);
            $table->bigInteger('refunded_minor')->default(0);
            $table->string('status', 20)->default('open');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE escrow_accounts ADD CONSTRAINT escrow_totals_chk CHECK (
            released_minor >= 0 AND refunded_minor >= 0 AND released_minor + refunded_minor <= funded_minor)');

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->char('request_hash', 64);
            $table->json('response')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['user_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('escrow_accounts');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('ledger_accounts');
        Schema::dropIfExists('wallets');
    }
};
