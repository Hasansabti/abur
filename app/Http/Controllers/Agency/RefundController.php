<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\BookingRefund;
use App\Models\BookingSeat;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RefundController extends Controller
{
    /* ---------- نفس هيلبرز BookingController ---------- */
    private function getAgencyId()
    {
        if (auth('agency')->check()) {
            return auth('agency')->id();
        }

        if (auth('employee')->check()) {
            return auth('employee')->user()->agency_id;
        }

        if (session()->has('agency_id')) {
            return session('agency_id');
        }

        return null;
    }

    private function getOperatorName(): string
    {
        if (auth('employee')->check()) {
            return auth('employee')->user()->name . ' (موظف)';
        }

        if (auth('agency')->check()) {
            return auth('agency')->user()->name . ' (مالك الوكالة)';
        }

        if (session()->has('employee_name')) {
            return session('employee_name') . ' (موظف)';
        }

        if (session()->has('agency_name')) {
            return session('agency_name');
        }

        return 'نظام الوكالة الآلي';
    }

    /* ---------- حساب المدفوع الفعلي حالياً (بعد خصم المرتجعات) ---------- */
    private function paidNow(Booking $b): float
    {
        $completed   = BookingRefund::where('booking_id', $b->id)->where('status', 'completed');
        $refundedAll = (float) (clone $completed)->sum('amount');
        $reducedSum  = (float) (clone $completed)->where('type', 'price_reduction')->sum('amount');

        $paymentsSum = (float) $b->payments()->sum('amount');

        if ($paymentsSum > 0) {
            $gross = $paymentsSum;                                         // سجل الدفعات لا يتغير
        } elseif (in_array($b->payment_status, ['paid', 'paidof'])) {
            $gross = (float) $b->total_amount + (float) $b->vat_amount + $reducedSum;   // السعر الأصلي قبل التخفيض
        } else {
            $gross = (float) $b->cash_paid + $refundedAll;                 // cash_paid ينقص مع كل استرجاع
        }

        return max(0, round($gross - $refundedAll, 2));
    }
    class RefundController extends Controller
{
    /* ---------- هيلبرز ---------- */
    private function getAgencyId()
    {
        if (auth('agency')->check()) return auth('agency')->id();
        if (auth('employee')->check()) return auth('employee')->user()->agency_id;
        if (session()->has('agency_id')) return session('agency_id');
        if (auth()->check() && (auth()->user()->agency ?? null)) return auth()->user()->agency->id;
        return null;
    }

    /** هل الحجز يتبع الوكالة الحالية؟ (مباشرة أو عن طريق الرحلة) */
    private function ownsBooking(Booking $booking): bool
    {
        $agencyId = $this->getAgencyId();
        if (!$agencyId) return false;

        $owner = $booking->agency_id ?: Trip::where('id', $booking->trip_id)->value('agency_id');
        return (int) $owner === (int) $agencyId;
    }

    private function getOperatorName(): string
    {
        if (auth('employee')->check()) return auth('employee')->user()->name . ' (موظف)';
        if (auth('agency')->check()) return auth('agency')->user()->name . ' (مالك الوكالة)';
        if (session()->has('employee_name')) return session('employee_name') . ' (موظف)';
        if (session()->has('agency_name')) return session('agency_name');
        return 'نظام الوكالة الآلي';
    }


    /* =========================================================
       تنفيذ الاسترجاع
    ========================================================= */
    public function store(Request $request, Booking $booking)
    {
        $agencyId = $this->getAgencyId();
        abort_unless($this->ownsBooking($booking), 403);
        $data = $request->validate([
            'type'            => 'required|in:price_reduction,overpayment',
            'amount'          => 'required|numeric|min:0.01',
            'method'          => 'required|in:cash,bank_transfer,card,pos',
            'reference'       => 'nullable|string|max:120|required_if:method,bank_transfer',
            'reason'          => 'required|string|max:255',
            'notes'           => 'nullable|string|max:1000',
            'booking_seat_id' => 'nullable|integer',
            'idempotency_key' => 'required|string|max:80',
            'receipt'         => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ], [
            'reference.required_if' => 'رقم مرجع التحويل مطلوب للتحويل البنكي.',
            'reason.required'       => 'سبب الاسترجاع مطلوب للتوثيق.',
        ]);

        // منع التكرار (ضغط مرتين / إعادة إرسال)
        $dup = BookingRefund::where('booking_id', $booking->id)
            ->where('idempotency_key', $data['idempotency_key'])->first();
        if ($dup) {
            return $this->success($dup, 'تم تسجيل هذه العملية مسبقاً.');
        }

        try {
            $refund = DB::transaction(function () use ($booking, $data, $request, $agencyId) {

                /** @var Booking $b */
                $b = Booking::lockForUpdate()->findOrFail($booking->id);

                if ($b->is_locked || in_array($b->status, ['cancelled', 'locked']) || $b->payment_status === 'refunded') {
                    throw new \DomainException('لا يمكن إجراء استرجاع على حجز ملغي أو مقفل أو مسترجع بالكامل.');
                }

                $amount = round((float) $data['amount'], 2);
                $type   = $data['type'];

                if (
                    !empty($data['booking_seat_id'])
                    && !BookingSeat::where('id', $data['booking_seat_id'])->where('booking_id', $b->id)->exists()
                ) {
                    throw new \DomainException('المقعد المختار لا يتبع هذا الحجز.');
                }

                $totalBefore = round((float) $b->total_amount + (float) $b->vat_amount, 2);
                $paidBefore  = $this->paidNow($b);

                // الحد الأعلى المسموح
                $max = $type === 'price_reduction'
                    ? min($paidBefore, $totalBefore)
                    : max(0, $paidBefore - $totalBefore);

                if ($amount > $max + 0.004) {
                    throw new \DomainException('المبلغ أكبر من الحد المسموح للاسترجاع (' . number_format($max, 2) . ' ر.س).');
                }

                $pricePart = $vatPart = $commissionPart = 0.0;

                if ($type === 'price_reduction') {
                    // توزيع المبلغ بين السعر والضريبة بنفس النسبة
                    $vatPart   = ($b->vat_amount > 0 && $totalBefore > 0)
                        ? round($amount * (float) $b->vat_amount / $totalBefore, 2) : 0.0;
                    $pricePart = round($amount - $vatPart, 2);

                    if (!$b->booked_by_agency && (float) $b->platform_commission > 0 && (float) $b->total_amount > 0) {
                        $commissionPart = round((float) $b->platform_commission * $pricePart / (float) $b->total_amount, 2);
                    }

                    $b->total_amount = max(0, round((float) $b->total_amount - $pricePart, 2));
                    $b->vat_amount   = max(0, round((float) $b->vat_amount - $vatPart, 2));

                    if (isset($b->subtotal_amount)) {
                        $b->subtotal_amount = max(0, round((float) $b->subtotal_amount - $pricePart, 2));
                    }
                    if ($commissionPart > 0) {
                        $b->platform_commission = max(0, round((float) $b->platform_commission - $commissionPart, 2));
                    }
                    if ((float) ($b->agency_amount ?? 0) > 0) {
                        $b->agency_amount = max(0, round((float) $b->agency_amount - ($pricePart - $commissionPart), 2));
                    }
                }

                // المبلغ الذي بيد الوكالة ينقص بما تم ردّه
                if ($b->booked_by_agency || (float) ($b->cash_paid ?? 0) > 0) {
                    $b->cash_paid = max(0, round((float) ($b->cash_paid ?? 0) - $amount, 2));
                }

                if ($b->booked_by_agency) {
                    $b->net_amount = max(0, round((float) $b->total_amount - (float) $b->cash_paid, 2));   // نفس منطق destroy()
                } elseif ($type === 'price_reduction' && isset($b->net_amount)) {
                    $b->net_amount = max(0, round((float) $b->net_amount - $pricePart, 2));
                }

                $b->refunded_amount = round((float) ($b->refunded_amount ?? 0) + $amount, 2);

                // حالة الدفع
                $totalAfter = round((float) $b->total_amount + (float) $b->vat_amount, 2);
                if ($totalAfter <= 0.009) {
                    $b->payment_status = 'refunded';
                } elseif ($b->booked_by_agency) {
                    if ((float) $b->cash_paid >= $totalAfter - 0.009) {
                        $b->payment_status = in_array($b->payment_status, ['paid', 'paidof']) ? $b->payment_status : 'paidof';
                    } elseif ((float) $b->cash_paid > 0) {
                        $b->payment_status = 'partial';
                    } else {
                        $b->payment_status = 'unpaid';
                    }
                }
                $b->save();

                $paidAfter = round($paidBefore - $amount, 2);

                $path = $request->hasFile('receipt')
                    ? $request->file('receipt')->store('refund_receipts', 'public') : null;

                $refund = BookingRefund::create([
                    'booking_id'      => $b->id,
                    'agency_id'       => $agencyId,
                    'trip_id'         => $b->trip_id,
                    'booking_seat_id' => $data['booking_seat_id'] ?? null,
                    'type'            => $type,
                    'amount'          => $amount,
                    'price_part'      => $pricePart,
                    'vat_part'        => $vatPart,
                    'commission_part' => $commissionPart,
                    'method'          => $data['method'],
                    'reference'       => $data['reference'] ?? null,
                    'receipt_path'    => $path,
                    'reason'          => $data['reason'],
                    'notes'           => $data['notes'] ?? null,
                    'total_before'    => $totalBefore,
                    'total_after'     => $totalAfter,
                    'paid_before'     => $paidBefore,
                    'paid_after'      => $paidAfter,
                    'status'          => 'completed',
                    'created_by_name' => $this->getOperatorName(),
                    'idempotency_key' => $data['idempotency_key'],
                ]);
                $refund->update(['refund_no' => 'RV-' . str_pad((string) $refund->id, 6, '0', STR_PAD_LEFT)]);

                // حجوزات المنصة: خصم صافي المرتجع من محفظة الوكالة
                if (!$b->booked_by_agency && $type === 'price_reduction' && config('bookings.refund_adjusts_wallet', true)) {
                    $this->debitAgencyWallet($b, $refund);
                }

                AuditLog::create([
                    'agency_id'      => $agencyId,
                    'trip_id'        => $b->trip_id,
                    'action_type'    => 'refund',
                    'category'       => 'booking',
                    'amount_changed' => $amount,
                    'seats_changed'  => 0,
                    'description'    => "↩️ استرجاع مبلغ (" . number_format($amount, 2) . " ر.س) للحجز #{$b->id} بسند {$refund->refund_no} — "
                        . ($type === 'price_reduction' ? 'تخفيض سعر' : 'زيادة مدفوعة')
                        . " | الإجمالي: " . number_format($totalBefore, 2) . " ← " . number_format($totalAfter, 2)
                        . " | السبب: {$refund->reason}",
                    'operator_name'  => $this->getOperatorName(),
                ]);

                app(\App\Services\BookingChangeLogger::class)->log(
                    $b,
                    'refund_issued',
                    ['total' => $totalBefore, 'paid' => $paidBefore],
                    ['total' => $totalAfter, 'paid' => $paidAfter, 'refund_no' => $refund->refund_no, 'amount' => $amount],
                    ['entity_type' => 'booking_refund', 'entity_id' => $refund->id, 'source' => 'agency', 'force' => true]
                );

                return $refund;
            });
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error("فشل استرجاع مبلغ للحجز #{$booking->id}: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'حدث خطأ أثناء تسجيل الاسترجاع، لم يتم تغيير أي شيء.'], 500);
        }

        return $this->success($refund, 'تم تسجيل الاسترجاع وتحديث الحجز بنجاح.');
    }

    /**
     * ⚠️ عدّل أسماء الأعمدة حسب جدول agency transactions عندك.
     * الفكرة: حركة سالبة بقيمة (الجزء المخصوم - عمولة المنصة المستردة) تنقص رصيد المحفظة.
     */
    private function debitAgencyWallet(Booking $b, BookingRefund $refund): void
    {
        $agency = Agency::find($b->agency_id);
        if (!$agency) return;

        $agency->transactions()->create([
            'booking_id'        => $b->id,
            'type'              => 'refund_debit',
            'amount'            => -round($refund->price_part - $refund->commission_part, 2),
            'gross_amount'      => -$refund->price_part,
            'commission_amount' => -$refund->commission_part,
            'passengers_count'  => 0,
            'status'            => 'available',
            'description'       => "استرجاع للعميل بسند {$refund->refund_no} — حجز #{$b->id}",
        ]);
    }

    private function success(BookingRefund $r, string $msg)
    {
        return response()->json([
            'success'         => true,
            'message'         => $msg,
            'refund_no'       => $r->refund_no,
            'voucher_url'     => route('agency.bookings.refunds.print', [$r, 'voucher']),
            'credit_note_url' => $r->type === 'price_reduction'
                ? route('agency.bookings.refunds.print', [$r, 'credit_note']) : null,
        ]);
    }

    /* =========================================================
       طباعة سند الصرف / الإشعار الدائن
    ========================================================= */
    public function print(BookingRefund $refund, string $doc)
    {
        abort_unless(in_array($doc, ['voucher', 'credit_note']), 404);
        abort_unless($this->ownsBooking($refund->booking), 403);
        abort_if($doc === 'credit_note' && $refund->type !== 'price_reduction', 404);

        $refund->load(['booking.bookingSeats', 'booking.trip.agency', 'seat']);

        return view('agency.bookings.refund_print', [
            'refund' => $refund,
            'doc'    => $doc,
            'b'      => $refund->booking,
            'trip'   => $refund->booking->trip,
            'agency' => $refund->booking->trip?->agency,
        ]);
    }
}
