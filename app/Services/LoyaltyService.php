<?php

namespace App\Services;

use App\Models\Booking\Booking;
use App\Models\Client\Loyalty\LoyaltySetting;

use App\Models\Agency\CustomerPointTransaction;
use App\Models\Client\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LoyaltyService
{
    public function balance(User $user): int
    {
        return (int) ($user->loyalty_points ?? 0);
    }

    public function redeem(User $user, Booking $booking, int $points, string $notes, string $actor, string $reference = null): CustomerPointTransaction
    {
        if ($points <= 0) {
            throw new \InvalidArgumentException('عدد النقاط غير صالح.');
        }

        $settings = LoyaltySetting::current();
        if (!$settings->enabled) {
            throw new \InvalidArgumentException('نظام النقاط غير مفعّل حالياً.');
        }
        if ((int) $booking->user_id !== (int) $user->id) {
            throw new \InvalidArgumentException('الحجز لا يخص هذا المسافر.');
        }

        $value = Money::toFloat(Money::mul($points, $settings->sar_per_point));

        return DB::transaction(function () use ($user, $booking, $points, $value, $notes, $actor, $reference, $settings) {
            // قفل الحجز ثم التحقق من قيمته الحالية
            $booking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $balance = (int) $lockedUser->loyalty_points;
            if ($points > $balance) {
                throw new \InvalidArgumentException('رصيد النقاط غير كافٍ.');
            }

            $ref = $reference ?: ('PTS-' . $booking->id . '-' . Str::uuid());
            if (CustomerPointTransaction::where('reference', $ref)->exists()) {
                return CustomerPointTransaction::where('reference', $ref)->firstOrFail();
            }

            if (in_array($booking->status, ['cancelled', 'ملغي', 'requestC'], true)
                || in_array($booking->payment_status, ['paid', 'paidof', 'refunded'], true)) {
                throw new \InvalidArgumentException('لا يمكن صرف النقاط على حجز مدفوع بالكامل أو ملغي.');
            }

            // الحد: نسبة من الحجز، ولا يتجاوز المبلغ المتبقي
            $remaining = max(0, (float) $booking->total_amount - (float) $booking->cash_paid);
            $original = (float) $booking->total_amount + (float) $booking->points_value;
            $allowed = min($remaining, $original * $settings->max_redeem_percent / 100 - (float) $booking->points_value);
            if (Money::gt($value, max(0, $allowed))) {
                throw new \InvalidArgumentException('تجاوز الحد. المسموح صرفه: ' . (int) floor(max(0, $allowed) / $settings->sar_per_point) . ' نقطة.');
            }

            $lockedUser->loyalty_points = $balance - $points;
            $lockedUser->save();

            $tx = CustomerPointTransaction::create([
                'customer_id' => $lockedUser->id,
                'agency_id' => $booking->agency_id,
                'booking_id' => $booking->id,
                'transaction_type' => 'redeem',
                'points' => -$points,
                'monetary_value' => $value,
                'balance_before' => $balance,
                'balance_after' => $lockedUser->loyalty_points,
                'reference' => $ref,
                'notes' => $notes,
                'created_by' => $actor,
            ]);

            $booking->points_redeemed = (int) $booking->points_redeemed + $points;
            $booking->points_value = Money::toFloat(Money::add($booking->points_value, $value));
            $booking->total_amount = Money::max(0, Money::sub($booking->total_amount, $value));
            if (!Money::gt($remaining, $value)) {
                $booking->payment_status = $booking->booked_by_agency ? 'paidof' : 'paid';
            }
            if ($booking->net_amount !== null) {
                $booking->net_amount = max(0, $remaining - $value);
            }
            $booking->save();

            return $tx;
        });
    }

    public function refund(Booking $booking, string $actor): ?CustomerPointTransaction
    {
        if (!config('bookings.loyalty.refund_on_cancel', true) || (int) $booking->points_redeemed <= 0 || !$booking->user_id) {
            return null;
        }

        $user = User::find($booking->user_id);
        if (!$user) {
            return null;
        }

        return DB::transaction(function () use ($user, $booking, $actor) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();
            $points = (int) $booking->points_redeemed;
            $ref = 'PTS-REFUND-' . $booking->id;
            if (CustomerPointTransaction::where('reference', $ref)->exists()) {
                return CustomerPointTransaction::where('reference', $ref)->first();
            }

            $before = (int) $lockedUser->loyalty_points;
            $lockedUser->loyalty_points = $before + $points;
            $lockedUser->save();

            return CustomerPointTransaction::create([
                'customer_id' => $lockedUser->id,
                'agency_id' => $booking->agency_id,
                'booking_id' => $booking->id,
                'transaction_type' => 'refund',
                'points' => $points,
                'monetary_value' => $booking->points_value,
                'balance_before' => $before,
                'balance_after' => $lockedUser->loyalty_points,
                'reference' => $ref,
                'notes' => 'استرجاع نقاط عند إلغاء الحجز',
                'created_by' => $actor,
            ]);
        });
    }

    /** منح النقاط عند اكتمال دفع الحجز (مرة واحدة لكل حجز) */
    public function earn(Booking $booking): ?CustomerPointTransaction
    {
        $settings = LoyaltySetting::current();
        $points = (int) floor((float) $booking->total_amount / 100 * $settings->points_per_100);
        if (!$settings->enabled || $points <= 0 || !$booking->user_id) {
            return null;
        }

        return $this->move($booking, 'earn', 'PTS-EARN-' . $booking->id, $points, 'نقاط حجز مدفوع');
    }

    /** سحب النقاط المكتسبة عند الإلغاء (بدون أن يصبح الرصيد سالباً) */
    public function reverseEarned(Booking $booking): ?CustomerPointTransaction
    {
        $earned = CustomerPointTransaction::where('reference', 'PTS-EARN-' . $booking->id)->first();
        if (!$earned || !$booking->user_id) {
            return null;
        }

        return $this->move($booking, 'reverse', 'PTS-REVERSE-' . $booking->id, -(int) $earned->points, 'سحب نقاط حجز ملغي');
    }

    private function move(Booking $booking, string $type, string $ref, int $points, string $notes): CustomerPointTransaction
    {
        return DB::transaction(function () use ($booking, $type, $ref, $points, $notes) {
            $user = User::where('id', $booking->user_id)->lockForUpdate()->firstOrFail();
            if ($existing = CustomerPointTransaction::where('reference', $ref)->first()) {
                return $existing;
            }

            $before = (int) $user->loyalty_points;
            $after = max(0, $before + $points);
            $user->loyalty_points = $after;
            $user->save();

            return CustomerPointTransaction::create([
                'customer_id' => $user->id,
                'agency_id' => $booking->agency_id,
                'booking_id' => $booking->id,
                'transaction_type' => $type,
                'points' => $after - $before,
                'monetary_value' => 0,
                'balance_before' => $before,
                'balance_after' => $after,
                'reference' => $ref,
                'notes' => $notes,
                'created_by' => 'system',
            ]);
        });
    }
}