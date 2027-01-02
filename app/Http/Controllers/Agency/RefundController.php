<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Agency\Agency;
use App\Models\Booking\Booking;
use App\Models\Booking\BookingRefund;
use App\Models\Booking\BookingSeat;
use App\Models\Agency\Trip;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AuditLogger as Audit;


class RefundController extends Controller
{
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


    private function ownsBooking(Booking $booking): bool
    {
        $agencyId = $this->getAgencyId();
        if (!$agencyId) return false;

        $owner = $booking->agency_id ?: Trip::where('id', $booking->trip_id)->value('agency_id');
        return (int) $owner === (int) $agencyId;
    }

    private function hasVatColumn(Booking $b): bool
    {
        return array_key_exists('vat_amount', $b->getAttributes());
    }

    private function vatOf(Booking $b): float
    {
        return $this->hasVatColumn($b) ? (float) $b->vat_amount : 0.0;
    }



    /* ---------- حساب المدفوع الفعلي حالياً (بعد خصم المرتجعات) ---------- */
    private function paidNow(Booking $b): float
    {
        $completed   = BookingRefund::where('booking_id', $b->id)->where('status', 'completed');
        $refundedAll = (float) (clone $completed)->sum('amount');
        $reducedSum  = (float) (clone $completed)->where('type', 'price_reduction')->sum('amount');

        $paymentsSum = (float) $b->payments()->sum('amount');
        // سندات الاستلام النقدي (بدون سندات الفواتير الإضافية) — مثل صفحة الحجوزات
        $receiptsSum = (float) $b->cashReceipts()->whereNull('extra_charge_id')->sum('amount');
        // الجزء الذي خُصم فعلاً من cash_paid (المرتجعات القديمة بدون قيمة تُعتبر كاملة منه)
        $fromCashPaid = (float) (clone $completed)->sum(DB::raw('COALESCE(cash_paid_part, amount)'));

        if ($paymentsSum > 0) {
            $gross = $paymentsSum;                                         // سجل الدفعات لا يتغير
        } elseif (in_array($b->payment_status, ['paid', 'paidof'])) {
            $gross = (float) $b->total_amount + $this->vatOf($b) + $reducedSum;   // السعر الأصلي قبل التخفيض
        } else {
            $gross = (float) $b->cash_paid + $fromCashPaid;
        }

        return max(0, round($gross + $receiptsSum - $refundedAll, 2));
    }

    /* =========================================================
       تنفيذ الاسترجاع
    ========================================================= */
    public function store(Request $request, Booking $booking)
    {
        $agencyId = $this->getAgencyId();
        abort_unless($agencyId && $this->ownsBooking($booking), 403);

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

        try {
            // منع التكرار (ضغط مرتين / إعادة إرسال)
            $dup = BookingRefund::where('booking_id', $booking->id)
                ->where('idempotency_key', $data['idempotency_key'])->first();
            if ($dup) {
                return $this->success($dup, 'تم تسجيل هذه العملية مسبقاً.');
            }

            // بطاقة مدفوعة عبر ميسر: الاسترداد يتم من ميسر قبل تسجيل السند المحلي.
            if ($data['method'] === 'card' && !empty($booking->moyasar_payment_id)) {
                $moyasarRefund = app(\App\Services\MoyasarGateway::class)
                    ->refund((string) $booking->moyasar_payment_id, (float) $data['amount']);

                if (!$moyasarRefund['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'تعذر استرداد المبلغ من ميسر: ' . ($moyasarRefund['message'] ?? 'خطأ غير معروف'),
                    ], 422);
                }

                if (empty($data['reference']) && !empty($moyasarRefund['data']['id'])) {
                    $data['reference'] = (string) $moyasarRefund['data']['id'];
                }
            } elseif ($data['method'] === 'card' && $booking->payment_method === 'moyasar') {
                return response()->json([
                    'success' => false,
                    'message' => 'لا يمكن استرداد بطاقة لهذا الحجز لأن رقم دفعة ميسر غير محفوظ.',
                ], 422);
            }

            $refund = DB::transaction(function () use ($booking, $data, $request, $agencyId) {

                /** @var Booking $b */
                $b = Booking::lockForUpdate()->findOrFail($booking->id);

                if ($b->is_locked || $b->status === 'locked' || $b->payment_status === 'refunded') {
                    throw new \DomainException('لا يمكن إجراء استرجاع على حجز مقفل أو مسترجع بالكامل.');
                }

                $amount = round((float) $data['amount'], 2);
                $type   = $data['type'];

                if (
                    !empty($data['booking_seat_id'])
                    && !BookingSeat::where('id', $data['booking_seat_id'])->where('booking_id', $b->id)->exists()
                ) {
                    throw new \DomainException('المقعد المختار لا يتبع هذا الحجز.');
                }

                $totalBefore = round((float) $b->total_amount + $this->vatOf($b), 2);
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
                    $vatPart   = ($this->vatOf($b) > 0 && $totalBefore > 0)
                        ? round($amount * $this->vatOf($b) / $totalBefore, 2) : 0.0;
                    $pricePart = round($amount - $vatPart, 2);

                    if (!$b->booked_by_agency && (float) $b->platform_commission > 0 && (float) $b->total_amount > 0) {
                        $commissionPart = round((float) $b->platform_commission * $pricePart / (float) $b->total_amount, 2);
                    }

                    $b->total_amount = max(0, round((float) $b->total_amount - $pricePart, 2));
                    if ($this->hasVatColumn($b)) {
                        $b->vat_amount = max(0, round((float) $b->vat_amount - $vatPart, 2));
                    }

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
                $cashPart = round(min($amount, max(0, (float) ($b->cash_paid ?? 0))), 2);
                if ($cashPart > 0) {
                    $b->cash_paid = round((float) $b->cash_paid - $cashPart, 2);
                }
                $paidAfter = round($paidBefore - $amount, 2);

                if ($b->booked_by_agency) {
                    $b->net_amount = max(0, round((float) $b->total_amount - (float) $b->cash_paid, 2));   // نفس منطق destroy()
                } elseif ($type === 'price_reduction' && isset($b->net_amount)) {
                    $b->net_amount = max(0, round((float) $b->net_amount - $pricePart, 2));
                }

                $b->refunded_amount = round((float) ($b->refunded_amount ?? 0) + $amount, 2);

                // حالة الدفع
                $totalAfter = round((float) $b->total_amount + $this->vatOf($b), 2);
                if ($totalAfter <= 0.009) {
                    $b->payment_status = 'refunded';
                } elseif ($b->booked_by_agency) {
                    if ($paidAfter >= $totalAfter - 0.009) {
                        $b->payment_status = in_array($b->payment_status, ['paid', 'paidof']) ? $b->payment_status : 'paidof';
                    } elseif ($paidAfter > 0.009) {
                        $b->payment_status = 'partial';
                    } else {
                        $b->payment_status = 'unpaid';
                    }
                }
                $b->save();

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
                $refund->forceFill([
                    'refund_no' => 'RV-' . str_pad((string) $refund->id, 6, '0', STR_PAD_LEFT),
                    'cash_paid_part' => $cashPart,
                ])->save();

                // حجوزات المنصة: خصم صافي المرتجع من محفظة الوكالة
                if (!$b->booked_by_agency && $type === 'price_reduction' && config('bookings.refund_adjusts_wallet', true)) {
                    $this->debitAgencyWallet($b, $refund);
                }

                Audit::record(
                    'money',
                    'refund',
                    "استرجاع (" . number_format($amount, 2) . " ر.س) للحجز #{$b->id} بسند {$refund->refund_no} - "
                        . ($type === 'price_reduction' ? 'تخفيض سعر' : 'زيادة مدفوعة')
                        . " | الإجمالي: " . number_format($totalBefore, 2) . " -> " . number_format($totalAfter, 2)
                        . " | السبب: {$refund->reason}",
                    ['agency_id' => $agencyId, 'trip_id' => $b->trip_id, 'booking_id' => $b->id, 'amount' => -$amount]
                );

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
        $refund->load(['booking.bookingSeats', 'booking.trip.agency', 'seat']);

        abort_unless($this->ownsBooking($refund->booking), 403);
        abort_if($doc === 'credit_note' && $refund->type !== 'price_reduction', 404);

        return view('agency.bookings.refund_print', [
            'refund' => $refund,
            'doc'    => $doc,
            'b'      => $refund->booking,
            'trip'   => $refund->booking->trip,
            'agency' => $refund->booking->trip?->agency,
        ]);
    }
}