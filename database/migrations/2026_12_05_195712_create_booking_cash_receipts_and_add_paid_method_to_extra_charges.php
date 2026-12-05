<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_cash_receipts', function (Blueprint $t) {
            $t->id();
            $t->string('receipt_no')->nullable()->unique();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('agency_id')->index();
            $t->unsignedBigInteger('extra_charge_id')->nullable();
            $t->decimal('amount', 10, 2);
            $t->string('note')->nullable();
            $t->string('received_by')->nullable();
            $t->timestamp('received_at')->useCurrent();
            $t->timestamps();
        });

        Schema::table('booking_extra_charges', function (Blueprint $t) {
            $t->string('paid_method')->nullable()->after('status'); // cash | moyasar
        });
    }

    public function down(): void
    {
        Schema::table('booking_extra_charges', function (Blueprint $t) {
            $t->dropColumn('paid_method');
        });

        Schema::dropIfExists('booking_cash_receipts');
    }
};