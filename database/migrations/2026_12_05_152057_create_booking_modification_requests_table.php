<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_modification_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('agency_id')->constrained();
            $t->string('status', 30)->default('pending_quote')->index();

            $t->json('requested_changes');
            $t->text('traveler_note')->nullable();

            $t->decimal('old_total', 12, 2)->nullable();
            $t->decimal('new_total', 12, 2)->nullable();
            $t->decimal('price_difference', 12, 2)->nullable();
            $t->text('agency_note')->nullable();
            $t->text('reject_reason')->nullable();
            $t->timestamp('quoted_at')->nullable();
            $t->timestamp('quote_expires_at')->nullable();
            $t->timestamp('accepted_at')->nullable();

            $t->string('payment_method', 30)->nullable();
            $t->string('payment_reference')->nullable();
            $t->string('bank_receipt')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('ticket_issued_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_modification_requests');
    }
};