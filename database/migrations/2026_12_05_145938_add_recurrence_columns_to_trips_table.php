<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $t) {
            $t->boolean('is_recurring')->default(false);
            $t->boolean('is_template')->default(false)->index();
            $t->enum('recurrence_type', ['daily', 'weekly', 'monthly'])->nullable();
            $t->unsignedSmallInteger('recurrence_interval')->default(1);
            $t->json('recurrence_days')->nullable();
            $t->date('recurrence_ends_on')->nullable();
            $t->unsignedSmallInteger('recurrence_horizon_days')->default(60);
            $t->date('recurrence_generated_until')->nullable();
            $t->foreignId('recurrence_parent_id')->nullable()->constrained('trips')->nullOnDelete();

            $t->unique(['recurrence_parent_id', 'departure_at']);
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $t) {
            $t->dropUnique(['recurrence_parent_id', 'departure_at']);
            $t->dropForeign(['recurrence_parent_id']);
            $t->dropColumn([
                'is_recurring',
                'is_template',
                'recurrence_type',
                'recurrence_interval',
                'recurrence_days',
                'recurrence_ends_on',
                'recurrence_horizon_days',
                'recurrence_generated_until',
                'recurrence_parent_id',
            ]);
        });
    }
};
