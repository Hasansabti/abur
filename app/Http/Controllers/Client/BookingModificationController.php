<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingModificationRequest;
use App\Services\BookingModificationService;
use Illuminate\Http\Request;

class BookingModificationController extends Controller
{
    public function __construct(private BookingModificationService $svc) {}

    public function store(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'trip_id'         => ['nullable', 'exists:trips,id'],
            'room_quantities' => ['nullable', 'array'],
            'passenger_meals' => ['nullable', 'array'],
            'extra_services'  => ['nullable', 'array'],
            'note'            => ['nullable', 'string', 'max:1000'],
        ]);

        $req = $this->svc->submit($booking, $request->user(), collect($data)->except('note')->filter()->all(), $data['note'] ?? null);

        return back()->with('success', 'تم إرسال طلب التعديل، بنبلغك أول ما تسعّره الوكالة.');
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