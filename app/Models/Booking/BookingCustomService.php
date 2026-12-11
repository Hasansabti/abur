<?php

namespace App\Models\Booking;


use App\Models\Booking\BookingSeat;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingCustomService extends Model
{
    protected $fillable = [
        'booking_id',
        'booking_seat_id',
        'name',
        'description',
        'quantity',
        'unit_price',
        'total_price',
        'applies_to_booking',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'total_price' => 'decimal:2',
            'applies_to_booking' => 'boolean',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(BookingSeat::class, 'booking_seat_id');
    }
}
