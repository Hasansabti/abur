<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;

use App\Models\Booking\Booking;
use App\Models\Booking\BookingModificationRequest;
use App\Models\Agency\Trip;
use App\Models\Agency\BookingModificationRequest as Req;

use App\Services\BookingModificationService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class BookingModificationController extends Controller
{
    public function __construct(private BookingModificationService $svc) {}

    public function options(Request $request, Booking $booking)
{
    abort_unless($booking->user_id === $request->user()->id, 403);

    $current = $booking->trip;

$trips = Trip::alternativesFor($current)
    ->orderBy('departure_at')
    ->limit(30)
    ->get(['id', 'departure_at', 'available_seats'])
        ->map(fn($t) => [
            'id'    => $t->id,
            'date'  => Carbon::parse($t->departure_at)->locale('ar')->translatedFormat('l j F Y'),
            'time'  => Carbon::parse($t->departure_at)->format('h:i A'),
            'seats' => $t->available_seats,
        ]);

    $open = $booking->modificationRequests()
        ->whereIn('status', [Req::PENDING_QUOTE, Req::QUOTED, Req::AWAITING_PAY, Req::PAY_REVIEW])
        ->latest()->first();

    $labels = [
        Req::PENDING_QUOTE => 'بانتظار تسعير الوكالة',
        Req::QUOTED        => 'وصلك عرض سعر، بانتظار موافقتك',
        Req::AWAITING_PAY  => 'بانتظار الدفع',
        Req::PAY_REVIEW    => 'الإيصال قيد مراجعة الوكالة',
    ];

    return response()->json([
    'trips'        => $trips,
    'open_request' => $open ? [
        'id'          => $open->id,
        'status'      => $open->status,
        'label'       => $labels[$open->status] ?? $open->status,
        'old_total'   => number_format((float) $open->old_total, 2),
        'new_total'   => $open->new_total !== null ? number_format((float) $open->new_total, 2) : null,
        'difference'  => $open->price_difference !== null ? (float) $open->price_difference : null,
        'difference_fmt' => $open->price_difference !== null ? number_format(abs((float) $open->price_difference), 2) : null,
        'agency_note' => $open->agency_note,
        'expires_at'  => $open->quote_expires_at?->locale('ar')->translatedFormat('j F Y h:i A'),
    ] : null,
], 200, [], JSON_UNESCAPED_UNICODE);
}

public function store(Request $request, Booking $booking)
{
    $data = $request->validate([
        'trip_id' => ['nullable', 'integer', 'exists:trips,id'],
        'note'    => ['nullable', 'string', 'max:500'],
    ]);

    if (empty($data['trip_id']) && blank($data['note'] ?? null)) {
        throw ValidationException::withMessages(['note' => 'اختر موعداً جديداً أو اكتب التعديل المطلوب.']);
    }

    if (!empty($data['trip_id']) && (int) $data['trip_id'] === (int) $booking->trip_id) {
        throw ValidationException::withMessages(['trip_id' => 'هذا هو موعد حجزك الحالي.']);
    }

    $changes = empty($data['trip_id']) ? [] : ['trip_id' => (int) $data['trip_id']];

    $this->svc->submit($booking, $request->user(), $changes, $data['note'] ?? null);
    

    $msg = 'تم إرسال طلب التعديل. بنبلغك أول ما تسعّره الوكالة.';

    return $request->expectsJson()
        ? response()->json(['success' => true, 'message' => $msg], 200, [], JSON_UNESCAPED_UNICODE)
        : back()->with('success', $msg);
}

    public function accept(Request $request, BookingModificationRequest $mod)
    {
        $mod = $this->svc->accept($mod, $request->user());
        return back()->with('success', $mod->status === 'completed'
            ? 'تم اعتماد التعديل وإصدار التذكرة.'
            : 'تم اعتماد السعر. أكمل الدفع لإصدار التذكرة.');
    }

    public function decline(Request $request, BookingModificationRequest $mod)
    {
        $this->svc->decline($mod, $request->user());
        return back()->with('success', 'تم إلغاء طلب التعديل.');
    }

    public function uploadReceipt(Request $request, BookingModificationRequest $mod)
    {
        $request->validate(['receipt' => ['required', 'image', 'max:4096']]);
        $this->svc->submitBankReceipt($mod, $request->user(), $request->file('receipt'));
        return back()->with('success', 'تم رفع الإيصال، بتتم المراجعة من الوكالة.');
    }

    // الدفع الإلكتروني: أنشئ الدفعة بقيمة price_difference عبر بوابتك (Moyasar)
    // وفي callback الناجح (بعد التحقق من الدفعة من السيرفر مو من الـ redirect):
    //   $this->svc->confirmPayment($mod, 'moyasar', $moyasarPaymentId);
    // وتأكد أن مبلغ الدفعة المؤكد = $mod->price_difference قبل الاستدعاء.
}