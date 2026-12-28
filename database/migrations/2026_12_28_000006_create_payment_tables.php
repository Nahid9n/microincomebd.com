<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('driver', 40);
            $table->boolean('supports_deposit')->default(true);
            $table->boolean('supports_payout')->default(false);
            $table->json('currencies');
            $table->json('limits')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('gateway_id')->constrained('payment_gateways');
            $table->string('label');
            $table->text('details'); // encrypted by the model cast; never card data
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('gateway_id')->constrained('payment_gateways');
            $table->char('currency_code', 3);
            $table->bigInteger('amount_minor');
            $table->bigInteger('fee_minor')->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->string('gateway_reference', 191)->nullable();
            $table->string('proof_path')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway_id', 'gateway_reference']);
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('gateway_id')->constrained('payment_gateways');
            $table->foreignId('method_id')->constrained('payment_methods');
            $table->char('currency_code', 3);
            $table->bigInteger('amount_minor');
            $table->bigInteger('fee_minor')->default(0);
            $table->string('status', 20)->default('requested')->index();
            $table->string('payout_reference', 191)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway_id', 'payout_reference']);
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        foreach (['deposits', 'withdrawals'] as $name) {
            DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_amount_chk
                CHECK (amount_minor > 0 AND fee_minor >= 0 AND fee_minor < amount_minor)");
        }

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_id')->constrained('payment_gateways');
            $table->string('event_id', 191);
            $table->json('payload');
            $table->boolean('signature_valid')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway_id', 'event_id']);
        });

        Schema::create('commission_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->cascadeOnDelete();
            $table->char('currency_code', 3)->nullable();
            $table->unsignedSmallInteger('rate_bps');
            $table->bigInteger('fixed_minor')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
            $table->index(['currency_code', 'starts_at', 'ends_at']);
            $table->foreign('currency_code')->references('code')->on('currencies');
        });

        DB::statement('ALTER TABLE commission_settings ADD CONSTRAINT commission_rate_chk
            CHECK (rate_bps < 10000 AND fixed_minor >= 0)');

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->char('from_code', 3);
            $table->char('to_code', 3);
            $table->decimal('rate', 18, 8);
            $table->timestamp('effective_at')->useCurrent();
            $table->foreignId('set_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['from_code', 'to_code', 'effective_at']);
            $table->foreign('from_code')->references('code')->on('currencies');
            $table->foreign('to_code')->references('code')->on('currencies');
        });

        DB::statement('ALTER TABLE exchange_rates ADD CONSTRAINT exchange_rate_chk CHECK (rate > 0)');

        Schema::create('currency_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('rate_id')->constrained('exchange_rates');
            $table->char('from_code', 3);
            $table->char('to_code', 3);
            $table->bigInteger('from_amount_minor');
            $table->bigInteger('to_amount_minor');
            $table->foreignId('debit_transaction_id')->unique()->constrained('wallet_transactions');
            $table->foreignId('credit_transaction_id')->unique()->constrained('wallet_transactions');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['currency_conversions', 'exchange_rates', 'commission_settings', 'payment_webhook_events',
            'withdrawals', 'deposits', 'payment_methods', 'payment_gateways'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
