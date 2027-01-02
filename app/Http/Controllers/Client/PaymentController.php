<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking\Booking;
use App\Models\Agency\AuditLog;
use App\Models\Agency\AgencyTransaction;
use App\Models\Booking\BookingExtraCharge;

use Illuminate\Support\Facades\Mail;
use App\Mail\BookingTicketMail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Services\MoyasarGateway;
use App\Services\MoyasarPaymentConfirmer;

class PaymentController extends Controller
{
    public function showPaymentpage(Booking $booking)
    {
        abort_unless((int) $booking->user_id === (int) auth()->id(), 403);

        try {
            app(MoyasarGateway::class)->assertReady();
        } catch (\RuntimeException $e) {
            return redirect()->route('client.profile')->with('error', $e->getMessage());
        }

        if ($booking->payment_status === 'paid') {
            // ✅ الحجز مدفوع → نمسح المسودة المؤقتة
            return redirect()->route('client.profile')->with([
                'success' => 'هذا الحجز مدفوع بالفعل',
                'clear_booking_draft' => true,
            ]);
        }

        // التحقق مما إذا كان الحجز ملغياً بالفعل من النظام
        if ($booking->status === 'cancelled') {
            return redirect()->route('client.index')->with('error', 'عذراً، هذا الحجز ملغى. يمكنك إجراء حجز جديد.');
        }

        $expiresAt = $booking->expires_at ?? $booking->created_at->copy()->addMinutes(15);
        $remainingSeconds = max(0, (int) now()->diffInSeconds($expiresAt, false));

        if ($remainingSeconds <= 0) {
            return redirect()->route('client.trips')->with('error', 'انتهت مهلة الدفع لهذا الحجز.');
        }

        return view('client.payment.pay', ['pay' => [
            'kind'         => 'booking',
            'booking_id'   => $booking->id,
            'trip_title'   => $booking->trip->title ?? null,
            'amount'       => (float) $booking->total_amount,
            'callback_url' => route('client.payment.callback', ['booking_id' => $booking->id]),
            'metadata'     => ['booking_id' => (string) $booking->id],
            'expires_in'   => $remainingSeconds,
            'abort_url'    => route('client.payment.abort', $booking->id),
        ]]);
    }
    /**
     * نقطة الدخول من الإيميل/البروفايل: تحوّل العميل لصفحة ميسر الحقيقية.
     * عامة (بدون auth)، والحماية بالتوكن العشوائي.
     */
    public function extraChargePay(string $token)
    {
        $charge = BookingExtraCharge::with('booking.trip')->where('token', $token)->firstOrFail();

        try {
            app(MoyasarGateway::class)->assertReady();
        } catch (\RuntimeException $e) {
            return redirect()->route('client.index')->with('error', $e->getMessage());
        }

        if ($charge->status === 'paid') {
            return redirect()->route('client.profile')->with('success', 'تم دفع هذا المبلغ الإضافي مسبقاً.');
        }
        if ($charge->status !== 'pending') {
            return redirect()->route('client.index')->with('error', 'طلب الدفع هذا لم يعد صالحاً.');
        }

        return view('client.payment.pay', ['pay' => [
            'kind'         => 'extra',
            'booking_id'   => $charge->booking_id,
            'trip_title'   => $charge->booking->trip->title ?? null,
            'amount'       => (float) $charge->amount,
            'description'  => $charge->description,
            'callback_url' => route('client.extra_charge.return', $charge->token),
            'metadata'     => ['booking_id' => (string) $charge->booking_id, 'token' => $charge->token],
            'back_url'     => route('client.profile'),
        ]]);
    }
    public function rejectExtraCharge(Request $request, $id)
{
    $data = $request->validate([
        'reason' => ['nullable', 'string', 'max:255'],
    ]);

    // تحديث ذري: يتم فقط لو الفاتورة pending وتخص حجزاً للمستخدم الحالي
    $updated = \App\Models\Booking\BookingExtraCharge::where('id', $id)
        ->where('status', 'pending')
        ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->id))
        ->update([
            'status'      => 'rejected',
            'reject_reason' => $data['reason'] ?? null,
            'rejected_at' => now(),
        ]);

    if (! $updated) {
        return back()->with('error', 'تعذر رفض الطلب: قد يكون تم دفعه أو إلغاؤه مسبقاً.');
    }

    return back()->with('success', 'تم رفض طلب الدفع الإضافي وإبلاغ الوكالة.');
}

    public function extraChargeReturn(Request $request, string $token)
    {
        $charge = BookingExtraCharge::with('booking')->where('token', $token)->firstOrFail();

        if ($charge->status === 'paid') {
            return redirect()->route('client.profile')->with('success', 'تم دفع هذا المبلغ الإضافي مسبقاً.');
        }
        if ($charge->status !== 'pending') {
            return redirect()->route('client.profile')->with('error', 'طلب الدفع هذا لم يعد صالحاً.');
        }

        $paymentId = $request->query('id');
        if (!$paymentId) {
            return redirect()->route('client.extra_charge.pay', $token)
                ->with('error', 'تم إلغاء عملية الدفع قبل اكتمالها، يمكنك المحاولة مجدداً.');
        }

        $result = app(MoyasarPaymentConfirmer::class)->confirmExtraCharge($charge, $paymentId);

        if ($result['ok']) {
            return redirect()->route('client.profile')->with('success', $result['message']);
        }

        return redirect()->route('client.extra_charge.pay', $token)->with('error', $result['message']);
    }

    public function handleCallback(Request $request)
    {
        $paymentId = $request->query('id');
        $bookingId = $request->query('booking_id');

        //إذا ألغى المستخدم العملية أو أغلق نافذة البنك قبل الإكمال
        if (!$paymentId) {
            return $this->afterPaymentRedirect($bookingId, 'تم إلغاء عملية الدفع قبل اكتمالها، يمكنك المحاولة مجدداً.', false);
        }

        $booking = Booking::find($bookingId);

        if (!$booking) {
            return redirect()->route('client.index')->with('error', 'لم يتم العثور على الحجز المطلوب.');
        }

        try {
            $result = app(MoyasarPaymentConfirmer::class)->confirmBooking($booking, $paymentId);
        } catch (\Throwable $e) {
            Log::error('Exception in Moyasar Callback: ' . $e->getMessage());

            return $this->afterPaymentRedirect($booking->id, 'حدث خطأ أثناء التحقق من الدفع.', false);
        }

        return $this->afterPaymentRedirect($booking->id, $result['message'], $result['ok']);
    }

    private function afterPaymentRedirect($bookingId, string $message, bool $ok)
    {
        if ($ok) {
            if (auth()->check()) {
                return redirect()->route('client.profile')->with([
                    'success' => $message,
                    'clear_booking_draft' => true,
                ]);
            }

            return redirect()->route('client.auth.login')->with('success', $message);
        }

        if (auth()->check() && $bookingId) {
            return redirect()->route('client.payment.pay', $bookingId)->with('error', $message);
        }

        return redirect()->route('client.auth.login')->with('error', $message);
    }

    // الإلغاء من صفحة الدفع: تراجع كامل بدون حفظ بيانات
    public function cancelPayment(Booking $booking)
    {
        abort_unless((int) $booking->user_id === (int) auth()->id(), 403);

        // حجز مدفوع: لا يُلغى من هنا، لأن الإلغاء يشغّل استرداداً تلقائياً عبر ميسر
        if ($booking->payment_status === 'paid' || in_array($booking->status, ['paid', 'confirmed', 'approved'])) {
            return redirect()->route('client.profile')
                ->with('error', 'هذا الحجز مدفوع، يمكنك تقديم طلب إلغاء من صفحة حجوزاتك.');
        }

        // سبق إلغاؤه أو عليه طلب إلغاء
        if (in_array($booking->status, ['cancelled', 'requestC'])) {
            return redirect()->route('client.trips')->with([
                'success' => 'هذا الحجز ملغى بالفعل.',
                'clear_booking_draft' => true,
            ]);
        }

        // غير مدفوع: إلغاء كامل وتحرير المقاعد والغرف فوراً
        $this->cancelAndReleaseSeats($booking, 'تراجع من العميل في صفحة الدفع');

        return redirect()->route('client.trips')->with([
            'success' => 'تم إلغاء الحجز بالكامل وتحرير المقاعد.',
            'clear_booking_draft' => true,
        ]);
    }

    /**
     * دالة مساعدة لتوليد أكواد الـ QR بعد نجاح الدفع
     */
    private function generateTicketsQrCodes(Booking $booking)
    {
        try {
            foreach ($booking->bookingSeats as $bookedSeat) {
                // ✅ 1. معالجة رقم المقعد ليصبح نصاً صالحاً لتسمية الملفات والبيانات
                $seatString = is_array($bookedSeat->seat_number)
                    ? implode('-', $bookedSeat->seat_number)
                    : ($bookedSeat->seat_number ?? 'NA');

                $qrPayload = [
                    'ticket_no'     => 'TKT-' . $bookedSeat->id,
                    'booking_no'    => 'BK-' . $booking->id,
                    'trip'          => $booking->trip->title_ar ?? $booking->trip->title ?? $booking->trip->id,
                    'seat'          => $seatString, // ✅ تم التعديل
                    'passenger'     => $bookedSeat->passenger_name,
                    'passenger_id'  => $bookedSeat->passenger_national_id,
                    'room_assigned' => $bookedSeat->room_type,
                    'date'          => $booking->trip->departure_at ?? $booking->trip->start_date,
                ];

                $qrString = json_encode($qrPayload, JSON_UNESCAPED_UNICODE);
                $image = QrCode::format('svg')->encoding('UTF-8')->size(300)->errorCorrection('H')->generate($qrString);

                $folderPath = 'qrcodes/bookings/' . $booking->id;
                // ✅ 2. استخدام المتغير الآمن في اسم الملف
                $fileName = 'ticket_' . $bookedSeat->id . '_' . $seatString . '.svg';
                $fullPath = $folderPath . '/' . $fileName;

                Storage::disk('public')->put($fullPath, $image);
                $bookedSeat->update(['qr_code_path' => $fullPath]);
            }
        } catch (\Exception $qrException) {
            Log::error('فشل إنشاء ملف الـ QR للتذكرة: ' . $qrException->getMessage());
        }
    }

    /**
     * دالة مساعدة لإلغاء الحجز، استرداد المال عبر ميسر (إن وجد)، وإعادة المقاعد للرحلة
     */
    public function cancelAndReleaseSeats(Booking $booking, $reason = 'فشل عملية الدفع / انتهاء المهلة')
    {
        // 1. التحقق مما إذا كان الحجز ملغى مسبقاً
        if ($booking->status === 'cancelled') {
            return false;
        }

        // تحميل العلاقات المطلوبة إذا لم تكن محملة
        $booking->loadMissing(['seats', 'trip']);

        return DB::transaction(function () use ($booking, $reason) {
            $trip = $booking->trip;

            // حساب المبلغ الأصلي ورقم المعاملة قبل تصفير الحقول
            $originalAmount = floatval($booking->total_amount ?? $booking->total_price ?? $booking->amount ?? 0);
            $deductedAmount = -abs($originalAmount);
            $moyasarPaymentId = $booking->moyasar_payment_id ?? $booking->payment_id ?? null;

            // 🟢 محاولة الاسترداد المالي التلقائي من ميسر إذا كان الحجز مدفوعاً بالفعل
            $paymentStatus = 'failed';
            $refundLogNote = '';

            if ($booking->payment_status === 'paid' && !empty($moyasarPaymentId) && $originalAmount > 0) {
                $refundResult = $this->refundMoyasarPayment($moyasarPaymentId, $originalAmount);

                if ($refundResult['success']) {
                    $paymentStatus = 'refunded';
                    $refundLogNote = " وتم إرجاع مبلغ ({$originalAmount}) ريال تلقائياً لبطاقة العميل عبر ميسر.";
                } else {
                    $paymentStatus = 'refund_failed';
                    $refundLogNote = " وتأجل الإرجاع التلقائي لتعثره: " . ($refundResult['message'] ?? '');
                }
            }
            $extraResult = app(\App\Services\ExtraChargeRefunder::class)->refundAll($booking);
            $refundLogNote .= $extraResult['note'];
            // دعم مسمى العلاقة سواء كانت (seats) أو (bookingSeats)
            $seatsCollection = $booking->seats ?? $booking->bookingSeats;
            $seatsCount = $seatsCollection ? $seatsCollection->count() : 0;

            if ($trip) {
                // أ. جلب مصفوفة الغرف الحالية وتأمينها كمصفوفة
                $roomOptions = is_array($trip->room_options)
                    ? $trip->room_options
                    : (json_decode($trip->room_options, true) ?? []);

                // ب. تحديد طريقة إرجاع مخزون الغرف (من الحجز مباشرة أو عبر حساب المقاعد)
                if (!empty($booking->room_type) && isset($roomOptions[$booking->room_type])) {

                    // [الخيار الأول]: إذا كانت الغرفة مسجلة مباشرة في جدول الحجوزات
                    $roomsToRestore = $booking->rooms_count ?? 1;
                    $roomOptions[$booking->room_type]['count'] += $roomsToRestore;
                } else if ($seatsCollection && $seatsCollection->count() > 0) {

                    // [الخيار الثاني]: حساب الغرف تلقائياً بناءً على مقاعد الركاب ونوع غرفهم
                    $seatsByRoom = $seatsCollection->groupBy(function ($seat) {
                        return explode('_', $seat->room_type ?? 'single')[0];
                    });

                    foreach ($seatsByRoom as $cleanType => $seatsGroup) {
                        if (in_array($cleanType, ['single', 'double', 'triple', 'quad'])) {

                            $capacity = match ($cleanType) {
                                'single' => 1,
                                'double' => 2,
                                'triple' => 3,
                                'quad'   => 4,
                                default  => 1
                            };

                            $roomsToRestore = ceil($seatsGroup->count() / $capacity);

                            if (isset($roomOptions[$cleanType])) {
                                $roomOptions[$cleanType]['count'] += $roomsToRestore;
                            }
                        }
                    }
                }

                // ج. حفظ مصفوفة الغرف المحدثة للرحلة
                $trip->room_options = $roomOptions;

                // د. تحديث مخزون المقاعد المتاحة الكلي للرحلة
                if ($seatsCount > 0) {
                    $trip->available_seats += $seatsCount;
                }

                // حفظ التعديلات على جدول الرحلة
                $trip->save();
            }

            // 2. تحديث حالة الحجز وتصفير العمولة والمبالغ وتحديد حالة الدفع الجديدة (refunded / failed)
            $booking->update([
                'status'              => 'cancelled',
                'payment_status'      => $paymentStatus,
                'platform_commission' => 0,
                'total_amount'        => 0,
                'agency_amount'       => 0,
            ]);

            // 3. تحديث المعاملة المالية للوكالة وإلغائها لتصفير الرصيد المعلق (pending_balance)
            app(\App\Services\BookingSettlement::class)->reverse($booking);

            // 4. تفريغ المقاعد وحذفها من الحجز
            if (method_exists($booking, 'seats') && $booking->seats()) {
                $booking->seats()->delete();
            } elseif (method_exists($booking, 'bookingSeats') && $booking->bookingSeats()) {
                $booking->bookingSeats()->delete();
            }

            // 5. تسجيل عملية الخصم والإلغاء والاسترداد في جدول السجلات (AuditLog)
            $agencyId     = $trip->agency_id ?? auth()->user()->agency_id ?? null;
            $operatorName = method_exists($this, 'getOperatorName') ? $this->getOperatorName() : 'النظام (تلقائي)';
            $logReason    = $reason ? " - السبب: {$reason}" : '';

            AuditLog::create([
                'agency_id'      => $agencyId,
                'trip_id'        => $booking->trip_id,
                'action_type'    => 'cancel_booking',
                'category'       => 'booking',
                'amount_changed' => $deductedAmount,
                'seats_changed'  => -$seatsCount,
                'description'    => "تم إلغاء الحجز رقم (#{$booking->id}) وتصفير العمولة والسجل المالي{$refundLogNote}{$logReason}",
                'operator_name'  => $operatorName,
            ]);

            return true;
        });
    }
    // التراجع الكامل من صفحة الدفع (حجز غير مدفوع فقط)
    public function abortPayment(Booking $booking)
    {
        // حماية: الحجز يخص المستخدم الحالي (عدّل اسم العمود إن كان مختلفاً)
        abort_unless($booking->user_id === auth()->id(), 403);

        // مدفوع: لا يُلغى من هنا
        if ($booking->payment_status === 'paid') {
            return redirect()->route('client.profile')
                ->with('error', 'هذا الحجز مدفوع، يمكنك تقديم طلب إلغاء من صفحة حجوزاتك.');
        }

        if ($booking->status !== 'cancelled') {
            $this->cancelAndReleaseSeats($booking, 'تراجع من العميل في صفحة الدفع');
        }

        return redirect()->route('client.trips')->with([
            'success' => 'تم إلغاء الحجز بالكامل وتحرير المقاعد.',
            'clear_booking_draft' => true,
        ]);
    }

    /**
     * دالة مساعدة للاسترداد التلقائي عبر API ميسر
     */
    private function refundMoyasarPayment($paymentId, $amountInRiyal)
    {
        try {
            return app(MoyasarGateway::class)->refund((string) $paymentId, (float) $amountInRiyal);
        } catch (\Exception $e) {
            Log::error('Moyasar Exception: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
