<?php

namespace App\Observers;

use App\Models\Booking\Booking;
use App\Services\LoyaltyService;

class BookingLoyaltyObserver
{
    public $afterCommit = true;

    public function __construct(private LoyaltyService $loyalty) {}

    public function saved(Booking $booking): void
    {
        if (!$booking->wasRecentlyCreated && !$booking->wasChanged(['status', 'payment_status'])) {
            return;
        }

        // خطأ النقاط لا يجب أن يوقف الدفع أو الإلغاء
        rescue(function () use ($booking) {
            if (in_array($booking->status, ['cancelled', 'ملغي'], true) || $booking->payment_status === 'refunded') {
                $this->loyalty->reverseEarned($booking);
                $this->loyalty->refund($booking, 'system');
            } elseif (in_array($booking->payment_status, ['paid', 'paidof'], true)) {
                $this->loyalty->earn($booking);
            }
        });
    }
}