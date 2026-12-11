<?php

namespace App\Models\Booking;


use App\Models\Agency\Trip;
use App\Models\Booking\BookingSeat;

use Illuminate\Database\Eloquent\Model;

class BookingRefund extends Model
{
    protected $fillable = [
        'refund_no', 'booking_id', 'agency_id', 'trip_id', 'booking_seat_id',
        'type', 'amount', 'price_part', 'vat_part', 'commission_part',
        'method', 'reference', 'receipt_path', 'reason', 'notes',
        'total_before', 'total_after', 'paid_before', 'paid_after',
        'status', 'created_by_name', 'idempotency_key',
    ];

    protected $casts = [
        'amount' => 'float', 'price_part' => 'float', 'vat_part' => 'float', 'commission_part' => 'float',
        'total_before' => 'float', 'total_after' => 'float', 'paid_before' => 'float', 'paid_after' => 'float',
    ];

    public function booking() { return $this->belongsTo(Booking::class); }
    public function trip()    { return $this->belongsTo(Trip::class); }
    public function seat()    { return $this->belongsTo(BookingSeat::class, 'booking_seat_id'); }

    public function getCreditNoteNoAttribute(): string
    {
        return 'CN-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getInvoiceNoAttribute(): string
    {
        return 'R' . $this->booking_id;
    }

    public function getMethodLabelAttribute(): string
    {
        return [
            'cash' => 'نقداً', 'bank_transfer' => 'تحويل بنكي',
            'card' => 'بطاقة', 'pos' => 'نقاط بيع',
        ][$this->method] ?? $this->method;
    }
}