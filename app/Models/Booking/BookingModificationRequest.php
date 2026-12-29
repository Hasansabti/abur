<?php

namespace App\Models\Booking;



use App\Models\Agency\Agency;
use App\Models\Client\User;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingModificationRequest extends Model
{
        use HasFactory;

    public const PENDING_QUOTE = 'pending_quote';
    public const QUOTED        = 'quoted';
    public const AWAITING_PAY  = 'awaiting_payment';
    public const PAY_REVIEW    = 'payment_review';
    public const COMPLETED     = 'completed';
    public const REJECTED      = 'rejected';
    public const DECLINED      = 'declined';
    public const EXPIRED       = 'expired';

    protected $fillable = [
        'booking_id',
        'user_id',
        'agency_id',
        'status',
        'requested_changes',
        'traveler_note',
        'old_total',
        'new_total',
        'price_difference',
        'agency_note',
        'reject_reason',
        'quoted_at',
        'quote_expires_at',
        'accepted_at',
        'payment_method',
        'payment_reference',
        'bank_receipt',
        'paid_at',
        'ticket_issued_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_changes' => 'array',
            'old_total' => 'decimal:2',
            'new_total' => 'decimal:2',
            'price_difference' => 'decimal:2',
            'quoted_at' => 'datetime',
            'quote_expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'paid_at' => 'datetime',
            'ticket_issued_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }
}