<?php

namespace App\Services;

use App\Mail\BookingTicketMail;
use App\Models\Agency\AgencyTransaction;
use App\Models\Agency\AuditLog;
use App\Models\Booking\Booking;
use App\Models\Booking\BookingExtraCharge;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class MoyasarPaymentConfirmer
{
    public function __construct(private MoyasarGateway $gateway) {}

    /**
     * @return array{ok: bool, message: string, booking?: Booking}
     */
    public function confirmBooking(Booking $booking, string $paymentId): array
    {
        if ($booking->payment_status === 'paid') {
            return ['ok' => true, 'message' => 'تم تأكيد ومعالجة هذا الحجز مسبقاً.', 'booking' => $booking];
        }

        $payment = $this->fetchPayment($paymentId);
        if ($payment === null) {
            return ['ok' => false, 'message' => 'تعذر التحقق من الدفع الآن، حاول مرة أخرى.'];
        }

        if (($payment['status'] ?? '') !== 'paid') {
            $bankMessage = $payment['source']['message'] ?? 'تم رفض البطاقة من قبل البنك المصدِر.';

            return ['ok' => false, 'message' => 'فشلت عملية الدفع: ' . $bankMessage];
        }

        $expected = (int) round(((float) $booking->total_amount) * 100);
        $paid = (int) ($payment['amount'] ?? 0);
        $currency = strtoupper((string) ($payment['currency'] ?? ''));
        $metadataBooking = (string) ($payment['metadata']['booking_id'] ?? '');

        if ($currency !== 'SAR' || $paid !== $expected || $metadataBooking !== (string) $booking->id) {
            Log::warning("Moyasar booking payment mismatch #{$booking->id} / {$paymentId}");

            return ['ok' => false, 'message' => 'بيانات الدفعة لا تطابق هذا الحجز.'];
        }

        if (in_array($booking->status, ['cancelled', 'requestC'], true)) {
            $refund = $this->gateway->refund($paymentId, (float) $booking->total_amount);
            if ($refund['success']) {
                return ['ok' => false, 'handled' => true, 'message' => 'هذا الحجز ملغى، وتم إرجاع المبلغ إلى البطاقة.'];
            }

            Log::error("Moyasar paid a cancelled booking #{$booking->id} and refund failed: " . ($refund['message'] ?? ''));

            return ['ok' => false, 'message' => 'هذا الحجز ملغى وتعذر إرجاع المبلغ تلقائياً. تواصل مع الدعم.'];
        }

        $usedElsewhere = Booking::where('moyasar_payment_id', $paymentId)
            ->where('id', '!=', $booking->id)
            ->exists();
        if ($usedElsewhere) {
            return ['ok' => false, 'message' => 'رقم الدفعة مستخدم لحجز آخر.'];
        }

        DB::transaction(function () use ($booking, $payment, $paymentId) {
            $locked = Booking::lockForUpdate()->find($booking->id);
            if (!$locked || $locked->payment_status === 'paid') {
                return;
            }

            $locked->update([
                'payment_status'     => 'paid',
                'status'             => 'approved',
                'payment_method'     => 'moyasar',
                'moyasar_payment_id' => $paymentId,
                'card_name'          => $payment['source']['company'] ?? 'Mada/Card',
            ]);

            app(BookingSettlement::class)->settle($locked);
            $this->generateTicketsQrCodes($locked->fresh(['bookingSeats', 'trip']));
        });

        $booking->refresh()->load(['trip', 'bookingSeats']);

        try {
            if (!empty($booking->customer_email)) {
                Mail::to($booking->customer_email)->send(new BookingTicketMail($booking));
            }
        } catch (\Exception $mailEx) {
            Log::error('فشل إرسال إيميل تأكيد الدفع #' . $booking->id . ': ' . $mailEx->getMessage());
        }

        return ['ok' => true, 'message' => 'تم الدفع بنجاح وتأكيد حجزك رقم #BK-' . $booking->id, 'booking' => $booking];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function confirmExtraCharge(BookingExtraCharge $charge, string $paymentId): array
    {
        if ($charge->status === 'paid') {
            return ['ok' => true, 'message' => 'تم دفع هذا المبلغ الإضافي مسبقاً.'];
        }

        if ($charge->status !== 'pending') {
            return ['ok' => false, 'message' => 'طلب الدفع هذا لم يعد صالحاً.'];
        }

        $payment = $this->fetchPayment($paymentId);
        if ($payment === null) {
            return ['ok' => false, 'message' => 'تعذر التحقق من الدفع الآن، حاول مرة أخرى.'];
        }

        if (($payment['status'] ?? '') !== 'paid') {
            $msg = $payment['source']['message'] ?? 'لم تكتمل عملية الدفع.';

            return ['ok' => false, 'message' => 'فشلت عملية الدفع: ' . $msg];
        }

        $expected = (int) round(((float) $charge->amount) * 100);
        $valid = (int) ($payment['amount'] ?? 0) === $expected
            && strtoupper((string) ($payment['currency'] ?? '')) === 'SAR'
            && (string) ($payment['metadata']['token'] ?? '') === (string) $charge->token;

        if (!$valid) {
            Log::warning("Extra charge payment mismatch #{$charge->id} / {$paymentId}");

            return ['ok' => false, 'message' => 'بيانات الدفعة لا تطابق هذا الطلب.'];
        }

        $usedElsewhere = BookingExtraCharge::where('moyasar_payment_id', $paymentId)
            ->where('id', '!=', $charge->id)
            ->exists();
        if ($usedElsewhere) {
            return ['ok' => false, 'message' => 'رقم الدفعة مستخدم لطلب آخر.'];
        }

        DB::transaction(function () use ($charge, $paymentId) {
            $locked = BookingExtraCharge::lockForUpdate()->find($charge->id);
            if (!$locked || $locked->status === 'paid') {
                return;
            }

            $locked->update([
                'status'             => 'paid',
                'paid_at'            => now(),
                'moyasar_payment_id' => $paymentId,
            ]);

            AgencyTransaction::create([
                'agency_id'   => $locked->agency_id,
                'booking_id'  => $locked->booking_id,
                'type'        => 'extra_charge',
                'amount'      => $locked->amount,
                'status'      => 'pending',
                'description' => "دفعة إضافية للحجز #{$locked->booking_id}: {$locked->description}",
            ]);

            AuditLog::create([
                'agency_id'      => $locked->agency_id,
                'trip_id'        => $locked->booking->trip_id,
                'action_type'    => 'increase',
                'category'       => 'money',
                'amount_changed' => $locked->amount,
                'seats_changed'  => 0,
                'description'    => "دفع المسافر مبلغاً إضافياً ({$locked->amount}) ر.س للحجز #{$locked->booking_id}: {$locked->description}",
                'operator_name'  => 'النظام (دفع إلكتروني)',
            ]);
        });

        return ['ok' => true, 'message' => 'تم دفع المبلغ الإضافي بنجاح ✅'];
    }

    private function fetchPayment(string $paymentId): ?array
    {
        try {
            $response = Http::withBasicAuth($this->gateway->secretKey(), '')
                ->timeout(15)
                ->get('https://api.moyasar.com/v1/payments/' . $paymentId);
        } catch (\Throwable $e) {
            Log::error('Moyasar payment fetch error: ' . $e->getMessage());

            return null;
        }

        if (!$response->successful()) {
            Log::error('Moyasar payment fetch error: ' . $response->body());

            return null;
        }

        return $response->json();
    }

    private function generateTicketsQrCodes(Booking $booking): void
    {
        try {
            foreach ($booking->bookingSeats as $bookedSeat) {
                $seatString = is_array($bookedSeat->seat_number)
                    ? implode('-', $bookedSeat->seat_number)
                    : ($bookedSeat->seat_number ?? 'NA');

                $qrPayload = [
                    'ticket_no'     => 'TKT-' . $bookedSeat->id,
                    'booking_no'    => 'BK-' . $booking->id,
                    'trip'          => $booking->trip->title_ar ?? $booking->trip->title ?? $booking->trip->id,
                    'seat'          => $seatString,
                    'passenger'     => $bookedSeat->passenger_name,
                    'passenger_id'  => $bookedSeat->passenger_national_id,
                    'room_assigned' => $bookedSeat->room_type,
                    'date'          => $booking->trip->departure_at ?? $booking->trip->start_date,
                ];

                $qrString = json_encode($qrPayload, JSON_UNESCAPED_UNICODE);
                $image = QrCode::format('svg')->encoding('UTF-8')->size(300)->errorCorrection('H')->generate($qrString);

                $folderPath = 'qrcodes/bookings/' . $booking->id;
                $fileName = 'ticket_' . $bookedSeat->id . '_' . $seatString . '.svg';
                Storage::disk('public')->put($folderPath . '/' . $fileName, $image);
                $bookedSeat->update(['qr_code_path' => $folderPath . '/' . $fileName]);
            }
        } catch (\Exception $qrException) {
            Log::error('فشل إنشاء ملف الـ QR للتذكرة: ' . $qrException->getMessage());
        }
    }
}
