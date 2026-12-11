<?php

namespace App\Models\Booking;




use App\Models\Booking\BookingExtraCharge;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BookingCashReceipt extends Model
{
    protected $fillable = ['receipt_no','booking_id','agency_id','extra_charge_id','amount','note','received_by','received_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'received_at' => 'datetime'];
    }

    public function booking(): BelongsTo { return $this->belongsTo(Booking::class); }
    public function charge(): BelongsTo { return $this->belongsTo(BookingExtraCharge::class, 'extra_charge_id'); }
}