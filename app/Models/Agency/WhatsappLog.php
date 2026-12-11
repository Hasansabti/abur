<?php

namespace App\Models\Agency;


use App\Models\Booking\Booking;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappLog extends Model
{
    protected $fillable = [
        'agency_id', 'booking_id', 'message_type', 'sent_at'
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}