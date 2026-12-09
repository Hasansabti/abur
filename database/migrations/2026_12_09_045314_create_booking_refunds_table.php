<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_refunds', function (Blueprint $t) {
            $t->id();
            $t->string('refund_no')->nullable()->unique();          // RV-000012 (سند الصرف) والإشعار الدائن CN-000012
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('agency_id')->index();
            $t->unsignedBigInteger('trip_id')->nullable()->index();
            $t->unsignedBigInteger('booking_seat_id')->nullable();  // اختياري: مسافر معيّن

            $t->string('type', 20);                                 // price_reduction | overpayment
            $t->decimal('amount', 12, 2);                           // المبلغ المرجّع للعميل (شامل الضريبة)
            $t->decimal('price_part', 12, 2)->default(0);           // الجزء المخصوم من سعر الحجز
            $t->decimal('vat_part', 12, 2)->default(0);             // الجزء المخصوم من الضريبة
            $t->decimal('commission_part', 12, 2)->default(0);      // عمولة المنصة المستردة (حجوزات المنصة)

            $t->string('method', 30);                               // cash | bank_transfer | card | pos
            $t->string('reference')->nullable();
            $t->string('receipt_path')->nullable();
            $t->string('reason');
            $t->text('notes')->nullable();

            // لقطة قبل/بعد (للتدقيق وللطباعة)
            $t->decimal('total_before', 12, 2);
            $t->decimal('total_after', 12, 2);
            $t->decimal('paid_before', 12, 2);
            $t->decimal('paid_after', 12, 2);

            $t->string('status', 20)->default('completed');
            $t->string('created_by_name');
            $t->string('idempotency_key', 80)->nullable();
            $t->timestamps();

            $t->unique(['booking_id', 'idempotency_key']);
        });

        Schema::table('bookings', function (Blueprint $t) {
            $t->decimal('refunded_amount', 12, 2)->default(0)->after('cash_paid');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('refunded_amount'));
        Schema::dropIfExists('booking_refunds');
    }
};