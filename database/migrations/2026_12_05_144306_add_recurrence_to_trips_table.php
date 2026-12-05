<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // php artisan make:migration add_recurrence_to_trips_table
        Schema::table('trips', function (Blueprint $t) {
            $t->boolean('is_recurring')->default(false);
            $t->boolean('is_template')->default(false)->index();
            $t->enum('recurrence_type', ['daily', 'weekly', 'monthly'])->nullable();
            $t->unsignedSmallInteger('recurrence_interval')->default(1);   // كل كم يوم/أسبوع/شهر
            $t->json('recurrence_days')->nullable();                       // للأسبوعي: [6,1,3] (0=الأحد)
            $t->date('recurrence_ends_on')->nullable();
            $t->unsignedSmallInteger('recurrence_horizon_days')->default(60);
            $t->date('recurrence_generated_until')->nullable();
            $t->foreignId('recurrence_parent_id')->nullable()->constrained('trips')->nullOnDelete();

            $t->unique(['recurrence_parent_id', 'departure_at']);          // يمنع التكرار لو اشتغل الـ command مرتين
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            //
        });
    }
};
