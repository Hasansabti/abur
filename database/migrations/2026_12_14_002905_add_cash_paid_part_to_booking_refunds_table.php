<?php

use App\Models\Booking\BookingRefund;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table((new BookingRefund)->getTable(), function (Blueprint $table) {
            $table->decimal('cash_paid_part', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table((new BookingRefund)->getTable(), function (Blueprint $table) {
            $table->dropColumn('cash_paid_part');
        });
    }
};