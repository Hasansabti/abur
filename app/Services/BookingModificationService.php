<?php

namespace App\Services;

use App\Models\Booking\Booking;

use App\Models\Booking\BookingModificationRequest as Req;
use App\Models\Client\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingModificationService
{
    // الحقول المسموح تتغير من طلب المسافر (whitelist)
    private const ALLOWED = ['trip_id', 'room_quantities', 'passenger_meals', 'extra_services'];

    /** 1) المسافر يرسل الطلب */
    public function submit(Booking $b, User $u, array $changes, ?string $note): Req
    {
        abort_unless((int) $b->user_id === (int) $u->id, 403);

        if ($b->status === 'cancelled' || $b->trip_completed_at || Carbon::parse($b->trip->departure_at)->isPast()) {
            throw ValidationException::withMessages(['booking' => 'لا يمكن تعديل هذا الحجز.']);
        }
        if ($b->modificationRequests()->whereIn('status', [Req::PENDING_QUOTE, Req::QUOTED, Req::AWAITING_PAY, Req::PAY_REVIEW])->exists()) {
            throw ValidationException::withMessages(['booking' => 'يوجد طلب تعديل قيد المعالجة لهذا الحجز.']);
        }

        $changes = array_intersect_key($changes, array_flip(self::ALLOWED));
        if (empty($changes) && !$note) {
            throw ValidationException::withMessages(['changes' => 'حدد التعديل المطلوب.']);
        }

        // تغيير الرحلة: لازم نفس الوكالة ورحلة منشورة ومو القالب (يتكامل مع الرحلات المجدولة)
        if (isset($changes['trip_id'])) {
            $ok = \App\Models\Trip::alternativesFor($b->trip)
                ->where('id', $changes['trip_id'])
                ->exists();

            abort_unless($ok, 422, 'الرحلة المطلوبة غير متاحة.');
        }

        return Req::create([
            'booking_id' => $b->id,
            'user_id' => $u->id,
            'agency_id' => $b->trip->agency_id,
            'requested_changes' => $changes,
            'traveler_note' => $note,
            'old_total' => $b->total_amount,
            'status' => Req::PENDING_QUOTE,
        ]);
        // TODO: إشعار للوكالة (BookingMessageLog / Notification)
    }

    /** 2) الوكالة تسعّر (وتقدر تعيد التسعير قبل موافقة المسافر) */
    public function quote(Req $r, float $newTotal, ?string $note, int $validHours = 48): Req
    {
        abort_unless(in_array($r->status, [Req::PENDING_QUOTE, Req::QUOTED], true), 422);

        $r->update([
            'old_total' => $r->booking->total_amount,
            'new_total' => $newTotal,
            'price_difference' => round($newTotal - (float) $r->booking->total_amount, 2),
            'agency_note' => $note,
            'quoted_at' => now(),
            'quote_expires_at' => now()->addHours($validHours),
            'status' => Req::QUOTED,
        ]);
        // TODO: إشعار للمسافر بالسعر الجديد
        return $r;
    }

    public function reject(Req $r, string $reason): Req
    {
        abort_unless(in_array($r->status, [Req::PENDING_QUOTE, Req::QUOTED], true), 422);
        $r->update(['status' => Req::REJECTED, 'reject_reason' => $reason]);
        return $r;
    }

    /** 3) المسافر يوافق أو يرفض */
    public function accept(Req $r, User $u): Req
    {
        abort_unless((int) $r->user_id === (int) $u->id && $r->status === Req::QUOTED, 403);

        if ($r->quote_expires_at?->isPast()) {
            $r->update(['status' => Req::EXPIRED]);
            throw ValidationException::withMessages(['quote' => 'انتهت صلاحية عرض السعر. اطلب من الوكالة تسعيراً جديداً.']);
        }

        $r->update(['accepted_at' => now()]);

        if ((float) $r->price_difference <= 0) {
            return $this->apply($r, null, null);        // ما فيه شي يندفع
        }

        $r->update(['status' => Req::AWAITING_PAY]);
        return $r;
    }

    public function decline(Req $r, User $u): Req
{
    abort_unless((int) $r->user_id === (int) $u->id
        && in_array($r->status, [Req::QUOTED, Req::AWAITING_PAY], true), 403);
    $r->update(['status' => Req::DECLINED]);
    return $r;
}

    /** 4أ) تحويل بنكي: المسافر يرفع الإيصال والوكالة تراجع */
    public function submitBankReceipt(Req $r, User $u, $file): Req
    {
    abort_unless((int) $r->user_id === (int) $u->id && $r->status === Req::AWAITING_PAY, 403);
        $r->update([
            'bank_receipt' => $file->store('receipts', 'public'),
            'payment_method' => 'bank_transfer',
            'status' => Req::PAY_REVIEW,
        ]);
        return $r;
    }

    /** 4ب) تأكيد الدفع: يُستدعى من callback البوابة (Moyasar) أو من زر "تأكيد الإيصال" عند الوكالة */
    public function confirmPayment(Req $r, string $method, ?string $reference): Req
    {
        return DB::transaction(function () use ($r, $method, $reference) {
            $r = Req::lockForUpdate()->findOrFail($r->id);

            // idempotent: لو البوابة أرسلت الـ callback مرتين
            if ($r->status === Req::COMPLETED) return $r;
            abort_unless(in_array($r->status, [Req::AWAITING_PAY, Req::PAY_REVIEW], true), 422);

            return $this->apply($r, $method, $reference);
        });
    }

    /** 5) تنفيذ التعديل + تسجيل الدفعة + إصدار التذكرة */
    private function apply(Req $r, ?string $method, ?string $reference): Req
    {
        return DB::transaction(function () use ($r, $method, $reference) {
            $b = $r->booking()->lockForUpdate()->first();
            $c = $r->requested_changes ?? [];
            $diff = (float) $r->price_difference;

            $updates = array_intersect_key($c, array_flip(['room_quantities', 'passenger_meals', 'extra_services']));
            $oldGross = (float) $b->total_amount;
$newGross = (float) $r->new_total;

$updates['total_amount'] = $newGross;
$updates['edit_count']   = (int) $b->edit_count + 1;

if ((float) $b->agency_amount > 0 && $oldGross > 0) {
    $rate          = (float) $b->platform_commission / $oldGross;   // عندك 6%
    $newCommission = round($newGross * $rate, 2);
    $updates['platform_commission'] = $newCommission;
    $updates['agency_amount']       = round($newGross - $newCommission, 2);
}
$b->update($updates);

            if (!empty($c['trip_id']) && (int) $c['trip_id'] !== (int) $b->trip_id) {
                $b->update(['trip_id' => $c['trip_id']]);
                $b->bookingSeats()->update(['trip_id' => $c['trip_id']]);
                // TODO: إعادة تخصيص المقاعد/الغرف في الرحلة الجديدة بنفس منطق الحجز عندك (وتحرير مقاعد الرحلة القديمة)
            }

            if ($diff > 0) {
                $b->payments()->create([
                    'payment_method' => $method,
                    'amount'         => $diff,
                    'reference_id'   => $reference,
                ]);
                $b->update(['cash_paid' => (float) $b->cash_paid + $diff]);
            }

            // TODO: أعد حساب platform_commission / agency_amount / net_amount بنفس منطقك الحالي
            // TODO: سجّل في BookingChangeLog حسب أعمدة الجدول عندك

            $r->update([
                'status' => Req::COMPLETED,
                'payment_method' => $method,
                'payment_reference' => $reference,
                'paid_at' => $diff > 0 ? now() : null,
            ]);

            $this->issueTicket($b->fresh());
            $r->update(['ticket_issued_at' => now()]);

            return $r;
        });
    }

    private function issueTicket(Booking $b): void
    {
        // TODO: استدعِ نفس الكود اللي يولّد qr_code_path لـ BookingSeat ويرسل التذكرة للمسافر،
        // ولازم يلغي/يستبدل QR القديم عشان ما يشتغل بعد التعديل.
    }

    /** يشتغل كل ساعة */
    public function expireStale(): int
    {
        return Req::where('status', Req::QUOTED)->where('quote_expires_at', '<', now())
            ->update(['status' => Req::EXPIRED]);
    }
}
