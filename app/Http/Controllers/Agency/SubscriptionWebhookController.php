<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Agency\AgencySubscription;
use App\Models\Booking\Booking;
use App\Models\Booking\BookingExtraCharge;
use App\Services\MoyasarGateway;
use App\Services\MoyasarPaymentConfirmer;
use App\Services\SubscriptionPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use App\Services\AuditLogger as Audit;


class SubscriptionWebhookController extends Controller
{
    public function moyasar(
        Request $request,
        SubscriptionPaymentService $payments,
        MoyasarPaymentConfirmer $confirmer,
        MoyasarGateway $gateway
    ) {
        $secret = $gateway->webhookSecret();

        // ميسر يرسل secret_token داخل الـ body
        if ($secret === '' || !hash_equals($secret, (string) $request->input('secret_token'))) {
            abort(403);
        }

        if ($request->input('type') !== 'payment_paid') {
            return response()->json(['ok' => true]);
        }

        $data      = $request->input('data', []);
        $paymentId = $data['id'] ?? null;
        $metadata  = $data['metadata'] ?? [];
        $subId     = $metadata['subscription_id'] ?? null;
        $token     = $metadata['token'] ?? null;
        $bookingId = $metadata['booking_id'] ?? null;

        if (!$paymentId) {
            return response()->json(['ok' => true]);
        }

        if ($subId) {
            if ($subscription = AgencySubscription::find($subId)) {
                $result = $payments->confirm($subscription, $paymentId);

                if ($result['ok']) {
                    Audit::record('subscription', 'approve', "تفعيل اشتراك #{$subId} عبر ويبهوك ميسر (دفعة {$paymentId}).",
                        ['agency_id' => $subscription->agency_id, 'operator' => 'ميسر (ويبهوك)']);
                } else {
                    Log::warning("Moyasar webhook: تعذر تفعيل اشتراك #{$subId} للدفعة {$paymentId}: {$result['message']}");
                    return response()->json(['ok' => false], 500);
                }
            }

            return response()->json(['ok' => true]);
        }

        if ($token) {
            $charge = BookingExtraCharge::where('token', $token)->first();
            if ($charge) {
                $result = $confirmer->confirmExtraCharge($charge, $paymentId);
                if (!$result['ok'] && empty($result['handled'])) {
                    Log::warning("Moyasar webhook: تعذر تأكيد فاتورة إضافية #{$charge->id}: {$result['message']}");
                    return response()->json(['ok' => false], 500);
                }
            }

            return response()->json(['ok' => true]);
        }

        if ($bookingId) {
            $booking = Booking::find($bookingId);
            if ($booking) {
                $result = $confirmer->confirmBooking($booking, $paymentId);
                if (!$result['ok'] && empty($result['handled'])) {
                    Log::warning("Moyasar webhook: تعذر تأكيد الحجز #{$booking->id}: {$result['message']}");
                    return response()->json(['ok' => false], 500);
                }
            }

            return response()->json(['ok' => true]);
        }

        return response()->json(['ok' => true]);
    }
}
