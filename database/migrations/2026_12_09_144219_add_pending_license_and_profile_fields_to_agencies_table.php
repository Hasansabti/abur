<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            // الترخيص
            if (!Schema::hasColumn('agencies', 'pending_license_number')) {
                $table->string('pending_license_number', 50)->nullable();
            }
            if (!Schema::hasColumn('agencies', 'pending_license_expiry_date')) {
                $table->date('pending_license_expiry_date')->nullable();
            }
            if (!Schema::hasColumn('agencies', 'pending_license_document_path')) {
                $table->string('pending_license_document_path')->nullable();
            }
            if (!Schema::hasColumn('agencies', 'license_status')) {
                $table->string('license_status', 20)->default('approved'); // approved|pending|rejected
            }
            if (!Schema::hasColumn('agencies', 'license_rejection_reason')) {
                $table->text('license_rejection_reason')->nullable();
            }

            // البيانات الأساسية
            if (!Schema::hasColumn('agencies', 'pending_profile')) {
                $table->json('pending_profile')->nullable();
            }
            if (!Schema::hasColumn('agencies', 'profile_status')) {
                $table->string('profile_status', 20)->default('approved');
            }
            if (!Schema::hasColumn('agencies', 'profile_rejection_reason')) {
                $table->text('profile_rejection_reason')->nullable();
            }

            // سبب رفض السجل
            if (!Schema::hasColumn('agencies', 'cr_rejection_reason')) {
                $table->text('cr_rejection_reason')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $columns = [
                'pending_license_number',
                'pending_license_expiry_date',
                'pending_license_document_path',
                'license_status',
                'license_rejection_reason',
                'pending_profile',
                'profile_status',
                'profile_rejection_reason',
                'cr_rejection_reason',
            ];

            foreach ($columns as $col) {
                if (Schema::hasColumn('agencies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
