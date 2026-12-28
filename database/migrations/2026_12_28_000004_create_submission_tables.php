<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_submissions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('job_id')->constrained('jobs');
            $table->foreignId('worker_id')->constrained('users');
            $table->string('status', 20)->default('claimed');
            $table->timestamp('claim_expires_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('review_due_at')->nullable();
            $table->timestamp('release_at')->nullable();
            $table->timestamps();

            $table->unique(['job_id', 'worker_id']);
            $table->index(['status', 'review_due_at']);
            $table->index(['worker_id', 'status']);
        });

        Schema::create('submission_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->constrained('job_submissions');
            $table->unsignedSmallInteger('number');
            $table->text('text_proof')->nullable();
            $table->timestamps();
            $table->unique(['submission_id', 'number']);
        });

        Schema::create('submission_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained('submission_revisions');
            $table->foreignId('requirement_id')->nullable()->constrained('job_requirements')->nullOnDelete();
            $table->string('disk', 30)->default('local');
            $table->string('path');
            $table->string('mime', 100);
            $table->unsignedBigInteger('size');
            $table->char('sha256', 64)->index();
            $table->timestamps();
        });

        Schema::create('submission_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('revision_id')->constrained('submission_revisions');
            $table->foreignId('reviewer_id')->nullable()->constrained('users');
            $table->string('decision', 20);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('job_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('submission_id')->unique()->constrained('job_submissions');
            $table->foreignId('opened_by')->constrained('users');
            $table->text('reason');
            $table->string('status', 20)->default('open')->index();
            $table->string('resolution', 30)->nullable();
            $table->text('resolution_note')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_disputes');
        Schema::dropIfExists('submission_reviews');
        Schema::dropIfExists('submission_files');
        Schema::dropIfExists('submission_revisions');
        Schema::dropIfExists('job_submissions');
    }
};
