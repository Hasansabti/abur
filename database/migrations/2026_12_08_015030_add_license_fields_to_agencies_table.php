<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            // ترخيص المزاولة
            $table->string('license_number', 50)->nullable()->after('cr_expiry_date');
            $table->date('license_expiry_date')->nullable()->after('license_number');
            $table->string('license_document_path')->nullable()->after('license_expiry_date');
        });
    }

    public function down(): void
    {
        Schema::table('agencies', function (Blueprint $table) {
            $table->dropColumn([
                'license_number',
                'license_expiry_date',
                'license_document_path',
            ]);
        });
    }
};