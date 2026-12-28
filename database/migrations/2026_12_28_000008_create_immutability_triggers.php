<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Blocks UPDATE and DELETE on financial and log tables. TRUNCATE does not fire triggers,
// so the production database user must also be denied DROP and TRUNCATE.
return new class extends Migration
{
    private const TABLES = ['wallet_transactions', 'ledger_entries', 'audit_logs', 'admin_logs'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            foreach (['update', 'delete'] as $event) {
                DB::unprepared("CREATE TRIGGER {$table}_no_{$event} BEFORE {$event} ON {$table}
                    FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} is append-only'");
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_update");
            DB::unprepared("DROP TRIGGER IF EXISTS {$table}_no_delete");
        }
    }
};
