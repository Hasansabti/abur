@php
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
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>سند قبض {{ $no }}</title>
    <style>
        body { margin: 0; padding: 12px; background: #eef2fb; color: #0d2b5c; font-family: Tahoma, Arial, sans-serif; font-size: 14px; }
        .card { max-width: 520px; margin: 0 auto 12px; background: #fff; border-radius: 12px; padding: 16px; }
        .center { text-align: center; }
        h1 { margin: 8px 0; font-size: 20px; }
        .title { background: #0d3672; color: #fff; border-radius: 10px; padding: 10px; font-size: 22px; font-weight: 800; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid #e3eaf8; }
        .row b { text-align: left; overflow-wrap: anywhere; }
        .ok { background: #d9f2e1; color: #14663a; border-radius: 20px; padding: 8px; margin-top: 12px; font-weight: 800; }
    </style>
</head>
<body>
    <div class="card center">
        <h1>{{ $agency->name ?? 'وكالة السفر' }}</h1>
        <div class="title">سند قبض<br><small>Payment Receipt</small></div>
    </div>

    <div class="card">
        <div class="row"><span>رقم السند</span><b dir="ltr">{{ $no }}</b></div>
        <div class="row"><span>تاريخ الإصدار</span><b dir="ltr">{{ $date?->format('d-m-Y h:i A') ?? '-' }}</b></div>
        <div class="row"><span>استلمنا من</span><b>{{ $booking->customer_name }}</b></div>
        <div class="row"><span>المبلغ</span><b>{{ number_format($row['amount'], 2) }} ريال</b></div>
        <div class="row"><span>المبلغ كتابةً</span><b>{{ $words ?: '-' }}</b></div>
        <div class="row"><span>وذلك مقابل</span><b>{{ $row['notes'] ?: 'دفعة حجز ' . ($trip->title ?? 'رحلة سياحية') }} (BK-{{ $booking->id }})</b></div>
        <div class="row"><span>طريقة الاستلام</span><b>{{ $method }}</b></div>
        <div class="row"><span>رقم العملية</span><b>{{ $row['ref'] ?: '-' }}</b></div>
        <div class="ok center">✅ تم الاستلام بنجاح</div>
    </div>

    <div class="card center">صادر إلكترونيًا عبر منصة عبور</div>
</body>
</html>