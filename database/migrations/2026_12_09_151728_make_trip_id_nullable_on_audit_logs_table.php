<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audit_logs') && Schema::hasColumn('audit_logs', 'trip_id')) {
            DB::statement('ALTER TABLE audit_logs MODIFY trip_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_logs') && Schema::hasColumn('audit_logs', 'trip_id')) {
            // يفشل لو فيه سجلات trip_id فيها NULL، احذفها أو عبّئها قبل التراجع
            DB::statement('ALTER TABLE audit_logs MODIFY trip_id BIGINT UNSIGNED NOT NULL');
        }
    }
};
