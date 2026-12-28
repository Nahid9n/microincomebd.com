<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon', 50)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('client_id')->constrained('users');
            $table->foreignId('category_id')->constrained();
            $table->string('title');
            $table->string('slug')->index();
            $table->text('instructions');
            $table->char('currency_code', 3);
            $table->bigInteger('reward_minor');
            $table->bigInteger('fee_per_slot_minor')->default(0);
            $table->unsignedSmallInteger('commission_bps')->default(0);
            $table->unsignedInteger('slots_total');
            $table->unsignedInteger('slots_taken')->default(0);
            $table->unsignedInteger('slots_approved')->default(0);
            $table->unsignedInteger('claim_minutes')->default(60);
            $table->string('status', 20)->default('draft');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies');
            $table->index(['status', 'category_id', 'reward_minor']);
            $table->index(['client_id', 'status']);
            $table->fullText('title');
        });

        DB::statement('ALTER TABLE jobs
            ADD CONSTRAINT jobs_amounts_chk CHECK (reward_minor > 0 AND fee_per_slot_minor >= 0 AND commission_bps < 10000),
            ADD CONSTRAINT jobs_slots_chk CHECK (slots_total > 0 AND slots_taken <= slots_total AND slots_approved <= slots_taken)');

        Schema::create('job_country', function (Blueprint $table) {
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->char('country_code', 2);
            $table->primary(['job_id', 'country_code']);
            $table->foreign('country_code')->references('iso2')->on('countries');
        });

        Schema::create('job_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });

        Schema::create('job_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('label');
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_requirements');
        Schema::dropIfExists('job_attachments');
        Schema::dropIfExists('job_country');
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('categories');
    }
};
