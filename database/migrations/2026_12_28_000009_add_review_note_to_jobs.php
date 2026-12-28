<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->string('review_note')->nullable();
        });

        // Sample jobs from DemoJobsSeeder were "active" with no money behind them.
        DB::statement("UPDATE jobs SET status = 'draft', slots_taken = 0 WHERE status = 'active'
            AND NOT EXISTS (SELECT 1 FROM escrow_accounts e WHERE e.job_id = jobs.id)
            AND NOT EXISTS (SELECT 1 FROM job_submissions s WHERE s.job_id = jobs.id)");
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn('review_note');
        });
    }
};
