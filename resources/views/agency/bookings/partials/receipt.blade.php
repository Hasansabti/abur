@php
    $full = $full ?? false;
    $mask = function ($name) use ($full) {
        $name = trim((string) $name);
        if ($full || $name === '') return $name;
        return explode(' ', $name)[0] . ' ***';
    };

    $date = $row['date'] ? \Carbon\Carbon::parse($row['date'])->setTimezone('Asia/Riyadh') : null;

    $method = match (strtolower((string) $row['method'])) {
        'mada', 'مدى' => 'مدى',
        'balance', 'wallet', 'رصيد', 'المحفظة' => 'رصيد',
        'moyasar', 'card', 'بطاقة' => 'بطاقة',
        'cash', 'نقد', 'نقدي' => 'نقداً',
        'bank', 'bank_transfer', 'transfer', 'تحويل' => 'تحويل بنكي',
        'pos' => 'نقاط بيع',
        'split' => 'دفع متعدد',
        '' => '-',
        default => $row['method'],
    };

    $words = '';
    if (class_exists(\NumberFormatter::class)) {
        $spell = new \NumberFormatter('ar', \NumberFormatter::SPELLOUT);
        [$riyals, $halalas] = array_map('intval', explode('.', number_format($row['amount'], 2, '.', '')));
        $words = $spell->format($riyals) . ' ريال'
            . ($halalas ? ' و' . $spell->format($halalas) . ' هللة' : '')
            . ' فقط لا غير';
    }

    $agName = $agency->name ?? ($trip->agency_name ?? 'وكالة السفر');
    $licenseNo = trim((string) ($agency->license_number ?? ''));
    $crNo = trim((string) ($agency->commercial_id ?? ($agency->commercial_register ?? '')));
    $agencyLogo = null;
    if (!empty($agency?->iconA)) {
        $agencyLogo = str_starts_with($agency->iconA, 'http')
            ? $agency->iconA
            : asset(str_starts_with($agency->iconA, 'storage/') ? $agency->iconA : 'storage/' . $agency->iconA);
    }
    $aburLogo = file_exists(public_path('images/abur-logo.png')) ? asset('images/abur-logo.png') : null;

    $rcRows = [
        ['👤', 'استلمنا من', $mask($booking->customer_name), ''],
        ['💰', 'المبلغ وقدره', number_format($row['amount'], 2) . ' ريال', 'rv-amount'],
        ['📄', 'المبلغ كتابةً', $words ?: '-', ''],
        ['🤝', 'وذلك مقابل', (($full && $row['notes']) ? $row['notes'] : 'دفعة حجز ' . ($trip->title ?? 'رحلة سياحية')) . ' (BK-' . $booking->id . ')', ''],
        ['💵', 'طريقة الاستلام', $method, ''],
    ];

    // حالة السند تُحسب هنا بنفس قاعدة صفحة الحجوزات: المرتجع يوزَّع على الدفعات بالترتيب
    $refunds = $booking->refunds()->where('status', 'completed')->get();
    $refundsTotal = round((float) $refunds->sum('amount'), 2);
    $amount = (float) $row['amount'];
    $isExtra = str_starts_with((string) $no, 'E');
    $isCashReceipt = str_starts_with((string) $no, 'CR-');
    $seq = (int) \Illuminate\Support\Str::afterLast((string) $no, '-');

    $payments = method_exists($booking, 'payments') ? $booking->payments : collect();
    $receiptRows = $booking->cashReceipts->whereNull('extra_charge_id');

    // $base = المدفوع من غير سندات الاستلام النقدي
    $base = 0.0;
    if ($payments->count() > 0) {
        $base = (float) $payments->sum('amount');
    } elseif (
        in_array($booking->payment_status, ['paid', 'paidof']) ||
        ($booking->payment_status === 'refunded' && $refundsTotal > 0 && $receiptRows->isEmpty())
    ) {
        $commission = (float) ($booking->platform_commission ?? 0);
        $agencyAmt = (float) ($booking->agency_amount ?? 0);
        $totalAmt = (float) ($booking->total_amount ?? 0);
        $gross = $agencyAmt > 0
            ? $agencyAmt + $commission
            : ($totalAmt > 0
                ? $totalAmt
                : (float) ($booking->net_amount ?? 0) + $commission + (float) ($booking->cash_paid ?? 0));
        $base = $gross + (float) ($booking->vat_amount ?? 0)
            + (float) $refunds->where('type', 'price_reduction')->sum('amount');
    } else {
        $base = (float) ($booking->cash_paid ?? 0)
            + (float) $refunds->sum(fn($r) => $r->cash_paid_part ?? $r->amount);
    }

    // $before = مجموع الدفعات السابقة لهذا السند، $after = اللاحقة له
    $before = 0.0;
    if ($isCashReceipt) {
        $before = $base + (float) $receiptRows->where('receipt_no', '<', $no)->sum('amount');
    } elseif (!$isExtra && $payments->count() > 0) {
        $before = (float) $payments->where('id', '<', $seq)->sum('amount');
    }
    $after = max(0, $base + (float) $receiptRows->sum('amount') - $before - $amount);

    // «رد مبلغ زائد» من أحدث دفعة، و«تخفيض السعر» من الأقدم
    $over = (float) $refunds->where('type', 'overpayment')->sum('amount');
    $overBack = max(0, min($amount, $over - $after));
    $priceBack = max(0, min($amount - $overBack, ($refundsTotal - $over) - $before));
    $refunded = $isExtra ? 0.0 : round($overBack + $priceBack, 2);

    $status = match (true) {
        $refunded > 0 && $refunded >= $amount - 0.004 => 'refunded',
        $booking->status === 'cancelled' => 'cancelled',
        $refunded > 0 => 'partial',
        default => $status ?? 'valid',
    };

    $statusMap = [
        'valid'     => ['ساري', ''],
        'cancelled' => ['ملغي', 'rv-st-bad'],
        'replaced'  => ['مستبدل', 'rv-st-warn'],
        'partial'   => ['مسترد جزئياً', 'rv-st-warn'],
        'refunded'  => ['مسترد بالكامل', 'rv-st-bad'],
    ];
    [$statusLabel, $statusCls] = $statusMap[$status] ?? $statusMap['valid'];
    $isVoid = in_array($status, ['cancelled', 'refunded']);

    if ($refunded > 0) {
        $rcRows[] = ['↩️', 'المبلغ المسترد', number_format($refunded, 2) . ' ريال', ''];
        $rcRows[] = ['🧾', 'الصافي بعد الاسترداد', number_format($amount - $refunded, 2) . ' ريال', ''];
    }

    // رمز التحقق: يحمل رابطاً فقط (بدون أي بيانات مالية).
    // الرابط الموقّع يُولَّد فقط لمن فتح الصفحة بتوقيع صحيح؛ وإلا يُستخدم الرابط العادي
    // حتى لا تتحول هذه الصفحة إلى مصدر لروابط موقّعة تتجاوز التقنيع.
    $verifyUrl = $full
        ? \Illuminate\Support\Facades\URL::signedRoute('receipts.verify', ['booking' => $booking->id, 'no' => $no])
        : route('receipts.verify', ['booking' => $booking->id, 'no' => $no]);
    $verifyQr = '';
    if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
        try {
            $verifyQr = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                ->encoding('UTF-8')->size(100)->margin(0)->errorCorrection('M')->generate($verifyUrl);
        } catch (\Throwable $e) {
            $verifyQr = '';
        }
    }
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>سند قبض {{ $no }}</title>
    <style>
        body { margin: 0; padding: 8px; background: #eef2fb; direction: rtl; }
        .rc { max-width: 720px; margin: 0 auto; background: #fff; font-family: Tahoma, Arial, sans-serif; line-height: 1.5; }
        /* سند القبض */
        .rc.rc-v {
            padding: 0;
            overflow: hidden;
            color: #0d2b5c;
            font-size: 13px;
            border-radius: 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .rc-v * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rc-v .rv-wave { height: 14px; background: linear-gradient(90deg, #3cc3d6 0%, #0b4f9c 45%, #0d2b5c 100%); }
        .rc-v .rv-wave-top { border-bottom-right-radius: 100% 100%; }
        .rc-v .rv-wave-bottom { border-top-left-radius: 100% 100%; }
        .rc-v .rv-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 28px 6px; }
        .rc-v .rv-agency { display: flex; align-items: center; gap: 12px; }
        .rc-v .rv-agency img { max-width: 80px; max-height: 70px; }
        .rc-v .rv-agency-name { font-size: 18px; font-weight: 800; }
        .rc-v .rv-muted { font-size: 11px; color: #5b6b86; }
        .rc-v .rv-brand { text-align: center; border-right: 2px solid #9db0cf; padding-right: 24px; }
        .rc-v .rv-brand img { max-height: 55px; max-width: 150px; }
        .rc-v .rv-brand-name { font-size: 34px; font-weight: 900; line-height: 1.2; }
        .rc-v .rv-title-wrap { display: flex; align-items: center; gap: 0; padding: 4px 28px 14px; }
        .rc-v .rv-title-wrap::before,
        .rc-v .rv-title-wrap::after { content: ""; flex: 1; border-top: 2px solid #9db0cf; }
        .rc-v .rv-title { background: #0d3672; color: #fff; text-align: center; border-radius: 10px; padding: 8px 60px; }
        .rc-v .rv-title b { display: block; font-size: 28px; }
        .rc-v .rv-title span { font-size: 14px; }
        .rc-v .rv-meta { display: flex; margin: 0 24px 14px; border: 1px solid #cdd8ea; border-radius: 10px; background: #f4f7fd; text-align: center; font-weight: 700; }
        .rc-v .rv-meta > div { flex: 1; padding: 8px 16px; }
        .rc-v .rv-meta > div + div { border-right: 1px solid #9db0cf; }
        .rc-v .rv-pill { background: #e3eaf8; border-radius: 8px; padding: 4px; margin-top: 4px; font-size: 16px; font-weight: 800; white-space: pre-wrap; }
        .rc-v .rv-box { margin: 0 24px; border: 1px solid #cdd8ea; border-radius: 10px; overflow: hidden; }
        .rc-v .rv-row { display: flex; }
        .rc-v .rv-row + .rv-row { border-top: 1px solid #cdd8ea; }
        .rc-v .rv-label { width: 30%; background: #eef2fb; padding: 9px 14px; font-weight: 700; }
        .rc-v .rv-label span { display: inline-block; width: 24px; }
        .rc-v .rv-value { flex: 1; padding: 9px 14px; text-align: center; font-weight: 800; font-size: 15px; overflow-wrap: anywhere; }
        .rc-v .rv-amount { font-size: 21px; }
        .rc-v .rv-status { display: inline-block; background: #d9f2e1; color: #14663a; border-radius: 20px; padding: 2px 48px; }
        .rc-v .rv-bottom { display: flex; align-items: center; margin: 14px 24px; padding-top: 14px; border-top: 2px solid #9db0cf; text-align: center; }
        .rc-v .rv-bottom > div { flex: 1; }
        .rc-v .rv-thanks { font-size: 13px; }
        .rc-v .rv-thanks b { font-size: 16px; }
        .rc-v .rv-stamp-wrap { display: flex; justify-content: center; border-right: 1px solid #9db0cf; border-left: 1px solid #9db0cf; }
        .rc-v .rv-stamp { width: 135px; height: 135px; border: 4px double #1d5bb0; border-radius: 50%; color: #1d5bb0; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .rc-v .rv-stamp b { font-size: 24px; }
        .rc-v .rv-stamp span, .rc-v .rv-stamp small { font-size: 10px; font-weight: 700; }
        .rc-v .rv-st-bad { background: #fde2e2; color: #a11d1d; }
        .rc-v .rv-st-warn { background: #fff1d6; color: #8a5a00; }
        .rc-v .rv-qr svg { width: 100px; height: 100px; }
        .rc-v .rv-qr div { font-size: 11px; font-weight: 700; }
        .rc-v .rv-foot { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px; margin: 0 24px 12px; padding: 8px 14px; background: #eef2fb; border-radius: 8px; font-weight: 700; font-size: 12px; }

        .rc.rc-v { position: relative; }
        .rc-v .rv-watermark { position: absolute; top: 48%; left: 50%; transform: translate(-50%, -50%) rotate(-24deg); font-size: 56px; font-weight: 900; color: rgba(161, 29, 29, .18); border: 6px solid rgba(161, 29, 29, .18); border-radius: 16px; padding: 0 28px; white-space: nowrap; pointer-events: none; z-index: 2; }

        /* شاشة الجوال */
        @@media (max-width: 560px) {
            .rc-v .rv-head { padding: 12px 10px 6px; gap: 8px; }
            .rc-v .rv-agency { gap: 6px; }
            .rc-v .rv-agency img { max-width: 48px; }
            .rc-v .rv-agency-name { font-size: 14px; }
            .rc-v .rv-muted { font-size: 9px; }
            .rc-v .rv-brand { padding-right: 10px; font-size: 11px; }
            .rc-v .rv-brand img { max-width: 90px; }
            .rc-v .rv-brand-name { font-size: 24px; }
            .rc-v .rv-title-wrap { padding: 4px 10px 12px; }
            .rc-v .rv-title { padding: 6px 28px; }
            .rc-v .rv-title b { font-size: 22px; }
            .rc-v .rv-meta, .rc-v .rv-box { margin-left: 8px; margin-right: 8px; }
            .rc-v .rv-meta > div { padding: 6px 4px; font-size: 11px; }
            .rc-v .rv-pill { font-size: 12px; }
            .rc-v .rv-label { width: 38%; padding: 8px 6px; font-size: 11px; }
            .rc-v .rv-label span { width: 18px; }
            .rc-v .rv-value { padding: 8px 6px; font-size: 13px; }
            .rc-v .rv-amount { font-size: 17px; }
            .rc-v .rv-status { padding: 2px 14px; }
            .rc-v .rv-bottom { margin: 12px 8px; gap: 8px; }
            .rc-v .rv-thanks b { font-size: 13px; }
            .rc-v .rv-stamp { width: 115px; height: 115px; }
            .rc-v .rv-foot { margin: 0 8px 10px; justify-content: center; font-size: 10px; }
            .rc-v .rv-watermark { font-size: 34px; border-width: 4px; padding: 0 16px; }
        }
    </style>
</head>
<body>
    <div class="rc rc-v">
        <div class="rv-wave rv-wave-top"></div>
        @if ($isVoid)
            <div class="rv-watermark">{{ $statusLabel }}</div>
        @endif

        <div class="rv-head">
            <div class="rv-agency">
                @if ($agencyLogo)
                    <img src="{{ $agencyLogo }}" alt="">
                @endif
                <div>
                    <div class="rv-agency-name">{{ $agName }}</div>
                    <div>للسياحة والسفر</div>
                    @if ($crNo)
                        <div class="rv-muted">سجل تجاري رقم: {{ $crNo }}</div>
                    @endif
                    @if ($licenseNo)
                        <div class="rv-muted">رقم الترخيص: {{ $licenseNo }}</div>
                    @endif
                </div>
            </div>
            <div class="rv-brand">
                @if ($aburLogo)
                    <img src="{{ $aburLogo }}" alt="عبور">
                @else
                    <div class="rv-brand-name">عبور</div>
                @endif
                <div><b>منصة عبور التقنية</b></div>
                <div class="rv-muted">لإدارة الحجوزات والنقل</div>
            </div>
        </div>

        <div class="rv-title-wrap">
            <div class="rv-title">
                <b>سند قبض</b>
                <span>Payment Receipt</span>
            </div>
        </div>

        <div class="rv-meta">
            <div>
                <div>رقم السند</div>
                <div class="rv-pill" dir="ltr">{{ $no }}</div>
            </div>
            <div>
                <div>تاريخ ووقت الإصدار</div>
                <div class="rv-pill" dir="ltr">{{ $date?->format('d-m-Y  h:i A') ?? '-' }}</div>
            </div>
        </div>

        <div class="rv-box">
            @foreach ($rcRows as [$icon, $label, $value, $cls])
                <div class="rv-row">
                    <div class="rv-label"><span>{{ $icon }}</span> {{ $label }}</div>
                    <div class="rv-value {{ $cls }}">{{ $value }}</div>
                </div>
            @endforeach
            <div class="rv-row">
                <div class="rv-label"><span>✅</span> حالة السند</div>
                <div class="rv-value"><span class="rv-status {{ $statusCls }}">{{ $statusLabel }}</span></div>
            </div>
        </div>

        <div class="rv-bottom">
            <div class="rv-thanks">
                <b>{{ $isVoid ? 'تنبيه: ' . $statusLabel : 'شكرًا لاختياركم منصة عبور' }}</b>
                <div>{{ $isVoid ? 'هذا السند للتوثيق فقط' : 'مع تمنياتنا لكم برحلة آمنة وممتعة' }}</div>
            </div>
            <div class="rv-stamp-wrap">
                <div class="rv-stamp">
                    <b>عبور</b>
                    <span>منصة عبور التقنية</span>
                    <small>★ معتمد إلكترونيًا ★</small>
                </div>
            </div>
            @if ($verifyQr)
                <div class="rv-qr">
                    {!! $verifyQr !!}
                    <div>للتحقق من صحة السند</div>
                    <div dir="ltr">{{ $no }}</div>
                </div>
            @endif
        </div>

        <div class="rv-foot">
            <span>🛡️ تم إصدار هذا السند إلكترونيًا عبر منصة عبور</span>
            <span dir="ltr">🌐 www.abur.sa</span>
        </div>
        <div class="rv-wave rv-wave-bottom"></div>
    </div>
</body>
</html>