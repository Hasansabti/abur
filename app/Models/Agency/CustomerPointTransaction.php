<?php

namespace App\Models\Agency;


use App\Models\Client\User;
use App\Models\Booking\Booking;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPointTransaction extends Model
{
    protected $fillable = [
        'customer_id',
        'agency_id',
        'booking_id',
        'transaction_type',
        'points',
        'monetary_value',
        'balance_before',
        'balance_after',
        'reference',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'monetary_value' => 'decimal:2',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
