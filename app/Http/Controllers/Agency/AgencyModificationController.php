<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Booking\BookingModificationRequest;

use App\Services\BookingModificationService;
use Illuminate\Http\Request;

use App\Services\AuditLogger as Audit;


class AgencyModificationController extends Controller
{
    public function __construct(private BookingModificationService $svc) {}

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

    public function index()
    {
        $reqs = BookingModificationRequest::with(['booking.trip', 'user'])
            ->where('agency_id', $this->getAgencyId())->latest()->paginate(15);

        return view('agency.modifications.index', compact('reqs'));
    }

    public function quote(Request $request, $id)
    {
        $mod = BookingModificationRequest::where('agency_id', $this->getAgencyId())->findOrFail($id);

        $data = $request->validate([
            'new_total'   => ['required', 'numeric', 'min:0'],
            'agency_note' => ['nullable', 'string', 'max:1000'],
            'valid_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
        ]);

        $this->svc->quote($mod, (float) $data['new_total'], $data['agency_note'] ?? null, $data['valid_hours'] ?? 48);
        Audit::record(
            'booking',
            'update',
            "تسعير طلب تعديل الحجز #{$mod->booking_id} بإجمالي جديد {$data['new_total']} ر.س.",
            ['trip_id' => $mod->booking?->trip_id, 'booking_id' => $mod->booking_id]
        );


        return back()->with('success', 'تم إرسال التسعير للمسافر.');
    }

    public function reject(Request $request, $id)
    {
        $mod = BookingModificationRequest::where('agency_id', $this->getAgencyId())->findOrFail($id);

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->svc->reject($mod, $data['reason']);
        Audit::record(
            'booking',
            'reject',
            "رفض طلب تعديل الحجز #{$mod->booking_id}: {$data['reason']}",
            ['trip_id' => $mod->booking?->trip_id, 'booking_id' => $mod->booking_id]
        );

        return back()->with('success', 'تم رفض طلب التعديل.');
    }

    public function confirmReceipt($id)
    {
        $mod = BookingModificationRequest::where('agency_id', $this->getAgencyId())->findOrFail($id);

        $this->svc->confirmPayment($mod, 'bank_transfer', 'receipt:' . $mod->id);
        Audit::record(
            'money',
            'increase',
            "تأكيد استلام دفع طلب تعديل #{$mod->id} للحجز #{$mod->booking_id}.",
            ['trip_id' => $mod->booking?->trip_id, 'booking_id' => $mod->booking_id]
        );
        return back()->with('success', 'تم تأكيد الدفع وإصدار التذكرة.');
    }
}
