<?php

namespace App\Services;

use App\Models\Agency\Agency;
use App\Models\Booking\Booking;
use App\Models\Booking\BookingExtraCharge;
use App\Models\Agency\Driver;
use App\Models\Client\PrivateTripRequest;
use App\Models\Agency\Trip;
use App\Models\Agency\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

class AgencyAlertsService
{
    private array $alerts = [];
    private bool $isOwner = true;

    public function build(Agency $agency, bool $isOwner): array
    {
        $this->alerts  = [];
        $this->isOwner = $isOwner;

        $this->account($agency);
        $this->bookings($agency->id);
        $this->trips($agency->id);
        $this->resources($agency->id);

        if ($isOwner) {
            $this->finance($agency);
        }

        $order = ['danger' => 0, 'warning' => 1, 'info' => 2, 'success' => 3];
        usort($this->alerts, fn($a, $b) => $order[$a['level']] <=> $order[$b['level']]);

        return $this->alerts;
    }

    /* ---------------- أدوات مساعدة ---------------- */

    /** $o: route, params, action (تعبير Alpine), cta, count */
    private function add(string $level, string $icon, string $title, string $text, array $o = []): void
    {
        $url = (!empty($o['route']) && Route::has($o['route'])) ? route($o['route'], $o['params'] ?? []) : null;

        $this->alerts[] = [
            'level'  => $level,
            'icon'   => $icon,
            'title'  => $title,
            'text'   => $text,
            'count'  => $o['count'] ?? 0,
            'url'    => $url,
            'action' => $o['action'] ?? null,
            'cta'    => $o['cta'] ?? null,
        ];
    }

    private function daysUntil($date): ?int
    {
        return $date ? (int) Carbon::today()->diffInDays(Carbon::parse($date)->startOfDay(), false) : null;
    }

    private function docExpiry(string $label, $date, array $o = []): void
    {
        $d = $this->daysUntil($date);
        if ($d === null) return;

        if ($d < 0) {
            $this->add('danger', '🚨', "{$label} منتهي", "انتهى منذ " . abs($d) . " يوم، يرجى تحديثه فوراً.", $o);
        } elseif ($d <= 30) {
            $this->add('warning', '⚠️', "{$label} ينتهي قريباً", "متبقي {$d} يوم على الانتهاء.", $o);
        }
    }

    /* ---------------- الحساب والوثائق ---------------- */

    private function account(Agency $agency): void
    {
        $settings = $this->isOwner ? ['action' => "open('settings')", 'cta' => 'تعديل البيانات'] : [];

        if ($agency->status === 'blocked') {
            $this->add('danger', '⛔', 'الحساب محظور', 'تواصل مع الدعم الفني لمعرفة السبب.');
        } elseif ($agency->status === 'pending') {
            $this->add('info', '⏳', 'حسابك قيد المراجعة', 'بعض الميزات تُفعَّل بعد اعتماد الإدارة لحسابك.');
        }

        if ($agency->cr_status === 'pending') {
            $this->add('info', '📄', 'طلب تحديث السجل قيد المراجعة', 'بيانات السجل الجديدة عند الإدارة للتدقيق.');
        } elseif ($agency->cr_status === 'rejected') {
            $reason = $agency->cr_rejection_reason ?? $agency->rejection_reason ?? null;
            $this->add('danger', '❌', 'تم رفض تحديث السجل التجاري', $reason ? "السبب: {$reason}" : 'راجع البيانات وأعد تقديم الطلب.', $settings);
        }

        $this->docExpiry('السجل التجاري', $agency->cr_expiry_date, $settings);

        if (empty($agency->license_number) || empty($agency->license_document_path)) {
            $this->add('warning', '🪪', 'ترخيص المزاولة غير مكتمل', 'أضف رقم الترخيص وتاريخ الانتهاء وصورته.', $settings);
        } else {
            $this->docExpiry('ترخيص المزاولة', $agency->license_expiry_date, $settings);
        }

        if ($agency->bankAccounts()->count() === 0) {
            $this->add('warning', '🏦', 'لا يوجد حساب بنكي', 'أضف حسابك البنكي لاستقبال مستحقاتك.', ['action' => "open('bank')", 'cta' => 'إضافة حساب']);
        }
    }

    /* ---------------- الحجوزات ---------------- */

    private function bookings(int $id): void
{
    $base  = fn() => Booking::whereHas('trip', fn($q) => $q->where('agency_id', $id));
    $route = 'agency.bookings.index'; // عدّله حسب route:list

    $bankPending = $base()->where('status', 'pending')
        ->whereIn('payment_method', ['bank', 'bank_transfer'])
        ->where(fn($q) => $q->whereNull('booked_by_agency')->orWhere('booked_by_agency', false))
        ->count();
    if ($bankPending) {
        $this->add('warning', '🏦', 'حجوزات بانتظار تأكيد التحويل', "{$bankPending} حجز دفع بتحويل بنكي ولم يُؤكَّد بعد.",
            ['count' => $bankPending, 'route' => $route, 'params' => ['bank' => 1, 'status' => 'pending'], 'cta' => 'مراجعة الحجوزات']);
    }

    $refundFailed = $base()->where('payment_status', 'refund_failed')->count();
    if ($refundFailed) {
        $this->add('danger', '↩️', 'استرداد يحتاج معالجة يدوية', "{$refundFailed} حجز ملغى تعذر استرداد مبلغه تلقائياً.",
            ['count' => $refundFailed, 'route' => $route, 'params' => ['payment_status' => 'refund_failed'], 'cta' => 'معالجة']);
    }

    $cancelReq = $base()->where('status', 'requestC')->count();
    if ($cancelReq) {
        $this->add('warning', '🚫', 'طلبات إلغاء من العملاء', "{$cancelReq} طلب إلغاء ينتظر قرارك.",
            ['count' => $cancelReq, 'route' => $route, 'params' => ['status' => 'requestC'], 'cta' => 'عرض الطلبات']);
    }

    $editReq = $base()->whereNotNull('edit_notes')->where('edit_notes', '!=', '')->where('edit_notes', '!=', 'done')->count();
    if ($editReq) {
        $this->add('warning', '✏️', 'طلبات تعديل مفتوحة', "{$editReq} حجز عليه طلب تعديل لم يُغلق.",
            ['count' => $editReq, 'route' => $route, 'params' => ['edit' => 1], 'cta' => 'مراجعة']);
    }

    $notes = $base()->where('agency_note_status', 'pending')->count();
    if ($notes) {
        $this->add('warning', '💬', 'ملاحظات عملاء لم يُرد عليها', "{$notes} حجز عليه ملاحظة من العميل.",
            ['count' => $notes, 'route' => $route, 'params' => ['note' => 1], 'cta' => 'عرض الحجوزات']);
    }

    $unpaidSoon = $base()->where('status', 'confirmed')
        ->whereIn('payment_status', ['partial', 'unpaid'])
        ->whereHas('trip', fn($q) => $q->whereBetween('departure_at', [now(), now()->addDays(3)]))
        ->count();
    if ($unpaidSoon) {
        $this->add('danger', '💸', 'دفع غير مكتمل لرحلات قريبة', "{$unpaidSoon} حجز غير مكتمل الدفع وموعد رحلته خلال 3 أيام.",
            ['count' => $unpaidSoon, 'route' => $route, 'params' => ['soon_unpaid' => 1], 'cta' => 'متابعة']);
    }

    $extra = BookingExtraCharge::where('agency_id', $id)->where('status', 'pending')->count();
    if ($extra) {
        $this->add('info', '🧾', 'فواتير إضافية بانتظار الدفع', "{$extra} رابط دفع لم يُسدَّد بعد.", ['count' => $extra, 'route' => $route]);
    }

    $locked = $base()->where('is_locked', true)->count();
    if ($locked) {
        $this->add('info', '🔒', 'مقاعد مقفولة', "عندك {$locked} حجز قفل مقاعد، لا تنسى تفكها إذا ما احتجتها.",
            ['count' => $locked, 'route' => $route, 'params' => ['locked' => 1]]);
    }
}

    /* ---------------- الرحلات ---------------- */

    private function trips(int $id): void
    {
        $base = Trip::where('agency_id', $id)->where('is_template', false)->where('is_overflow_standby', false);

        $closed = ['draft', 'completed', 'cancelled', 'cancellation_requested', 'تمت الرحلة', 'ملغاة'];

        // رحلات قريبة بدون سائق أو مركبة
        $missing = (clone $base)->whereNotIn('status', $closed)
            ->whereBetween('departure_at', [now(), now()->addDays(14)])
            ->where(fn($q) => $q->whereNull('driver_id')->orWhereNull('vehicle_id'))
            ->get(['id', 'departure_at']);

        $urgent = $missing->filter(fn($t) => Carbon::parse($t->departure_at)->lte(now()->addDays(3)))->count();
        $later  = $missing->count() - $urgent;

        if ($urgent) {
            $this->add('danger', '🚌', 'رحلات خلال 3 أيام بلا سائق/مركبة', "{$urgent} رحلة تحتاج تخصيص الموارد حالاً.", ['count' => $urgent, 'route' => 'agency.trips.index', 'cta' => 'تخصيص الموارد']);
        }
        if ($later > 0) {
            $this->add('warning', '🗓️', 'رحلات قادمة تحتاج تخصيص موارد', "{$later} رحلة خلال 14 يوم ينقصها سائق أو مركبة.", ['count' => $later, 'route' => 'agency.trips.index']);
        }

        // رحلات مشروطة قاربت مهلتها ولم يكتمل الحد الأدنى
        $conditional = (clone $base)->where('is_conditional', true)
            ->whereNotIn('status', $closed)
            ->whereBetween('threshold_deadline_at', [now(), now()->addDays(3)])
            ->withCount('bookingSeats')
            ->get()
            ->filter(fn($t) => $t->booking_seats_count < (int) $t->min_seats_required)
            ->count();
        if ($conditional) {
            $this->add('warning', '👥', 'رحلات مشروطة لم تكتمل', "{$conditional} رحلة قاربت مهلة الحد الأدنى للمسافرين.", ['count' => $conditional, 'route' => 'agency.trips.index']);
        }

        $cancelReq = (clone $base)->where('status', 'cancellation_requested')->count();
        if ($cancelReq) {
            $this->add('info', '📨', 'طلبات إلغاء رحلات قيد المعالجة', "{$cancelReq} رحلة بانتظار قرار الإدارة.", ['count' => $cancelReq]);
        }

        $drafts = (clone $base)->where('status', 'draft')->count();
        if ($drafts) {
            $this->add('info', '📁', 'مسودات غير منشورة', "{$drafts} رحلة محفوظة كمسودة.", ['count' => $drafts, 'route' => 'agency.trips.drafts', 'cta' => 'فتح المسودات']);
        }

        $private = PrivateTripRequest::where(fn($q) => $q->where('agency_id', $id)->orWhereNull('agency_id'))
            ->where('status', 'pending')->count();
        if ($private) {
            $this->add('info', '✨', 'طلبات رحلات خاصة جديدة', "{$private} طلب ينتظر ردك.", ['count' => $private, 'route' => 'agency.private-trips.index', 'cta' => 'عرض الطلبات']);
        }
    }

    /* ---------------- السائقون والمركبات ---------------- */

    private function resources(int $id): void
    {
        $today = Carbon::today();

        $driversExpired = Driver::where('agency_id', $id)->whereNotNull('license_expiry_date')->whereDate('license_expiry_date', '<', $today)->count();
        $driversSoon    = Driver::where('agency_id', $id)->whereBetween('license_expiry_date', [$today, $today->copy()->addDays(30)])->count();

        if ($driversExpired) {
            $this->add('danger', '🪪', 'رخص كباتن منتهية', "{$driversExpired} كابتن رخصته منتهية.", ['count' => $driversExpired]);
        }
        if ($driversSoon) {
            $this->add('warning', '🪪', 'رخص كباتن تنتهي قريباً', "{$driversSoon} كابتن تنتهي رخصته خلال 30 يوم.", ['count' => $driversSoon]);
        }

        // ملاحظة: يفترض أن check_date هو موعد الفحص الدوري القادم
        $vehiclesDue = Vehicle::where('agency_id', $id)->whereNotNull('check_date')
            ->whereDate('check_date', '<=', $today->copy()->addDays(30))->count();
        if ($vehiclesDue) {
            $this->add('warning', '🔧', 'مركبات يحين فحصها الدوري', "{$vehiclesDue} مركبة موعد فحصها خلال 30 يوم أو متأخر.", ['count' => $vehiclesDue]);
        }
    }

    /* ---------------- المالية والاشتراك (للمالك فقط) ---------------- */

    private function finance(Agency $agency): void
    {
        $awaiting = $agency->subscriptions()->where('status', 'awaiting_payment')->latest()->first();
        if ($awaiting) {
            $this->add('warning', '⏳', 'عملية اشتراك لم يكتمل دفعها', 'أكمل الدفع لتفعيل باقتك.', ['route' => 'agency.subscription.pay', 'params' => [$awaiting], 'cta' => 'إكمال الدفع']);
        }

        $left = $agency->currentSubscription()?->daysLeft();
        if ($left !== null && $left <= 7) {
            $this->add('warning', '🎫', 'اشتراكك ينتهي قريباً', "متبقي {$left} يوم.", ['route' => 'agency.subscription.index', 'cta' => 'تجديد الاشتراك']);
        }

        $hasPendingPayout = $agency->payoutRequests()->where('status', 'pending')->exists();
        if ($hasPendingPayout) {
            $this->add('info', '💳', 'طلب سحب قيد المعالجة', 'طلبك عند الإدارة وسيُحوَّل بعد المراجعة.', ['route' => 'agency.wallet.index']);
        } elseif ($agency->available_balance >= 100) {
            $this->add('success', '💰', 'رصيدك متاح للسحب', 'رصيدك المتاح ' . number_format($agency->available_balance, 2) . ' ر.س.', ['route' => 'agency.wallet.index', 'cta' => 'طلب سحب']);
        }

        $wa = $agency->calculateCurrentMonthWhatsappFee();
        if (($wa['extra_messages'] ?? 0) > 0) {
            $this->add('warning', '💬', 'تجاوزت حد رسائل واتساب', "{$wa['extra_messages']} رسالة زائدة، رسوم " . number_format($wa['extra_fee'], 2) . ' ر.س تُخصم عند السحب.');
        }
    }
}