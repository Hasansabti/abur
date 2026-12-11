<?php

namespace App\Models\Booking;


use App\Models\Agency\Agency;



use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingExtraCharge extends Model
{
    protected $fillable = [
        'booking_id',
        'agency_id',
        'amount',
        'description',
        'status',
        'token',
        'moyasar_invoice_id',
        'moyasar_payment_id',
        'payment_url',
        'paid_at',
        'created_by',
        'reject_reason',
        'rejected_at',
        'paid_method'
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }
}