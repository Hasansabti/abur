<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>فاتورة R{{ $booking->id }}</title>
    <style>
        body { margin: 0; padding: 12px; background: #eef2fb; color: #0d2b5c; font-family: Tahoma, Arial, sans-serif; font-size: 14px; }
        .card { max-width: 520px; margin: 0 auto 12px; background: #fff; border-radius: 12px; padding: 16px; }
        .center { text-align: center; }
        h1 { margin: 8px 0; font-size: 22px; }
        .row { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; border-bottom: 1px solid #e3eaf8; }
        .row b { text-align: left; }
    </style>
</head>
<body>
    <div class="card center">
        <h1>{{ $agency->name ?? 'وكالة السفر' }}</h1>
        <div>فاتورة رقم R{{ $booking->id }}</div>
        <div>{{ $booking->created_at?->format('d/m/Y') }}</div>
    </div>

    <div class="card">
        <div class="row"><span>العميل</span><b>{{ $booking->customer_name }}</b></div>
        <div class="row"><span>الرحلة</span><b>{{ $trip->title ?? '-' }}</b></div>
        <div class="row"><span>تاريخ السفر</span>
            <b>{{ $trip?->departure_at ? \Carbon\Carbon::parse($trip->departure_at)->format('Y-m-d H:i') : '-' }}</b></div>
    </div>

    <div class="card">
        @foreach ($booking->bookingSeats as $seat)
            @php
                $nid = trim((string) ($seat->passenger_passport ?? $seat->passenger_national_id));
                $half = intdiv(mb_strlen($nid), 2);
                $hidden = $nid === '' || $nid === '0000000000' || str_starts_with($nid, '99000000')
                    ? '-'
                    : mb_substr($nid, 0, $half) . str_repeat('*', mb_strlen($nid) - $half);
                $birth = $seat->passenger_birthdate ?? ($seat->passenger_birth_date ?? ($seat->date_of_birth ?? null));
            @endphp
            <div class="row">
                <span>{{ $seat->passenger_name }}</span>
                <span><bdi dir="ltr">{{ $hidden }}</bdi>
                    @if ($birth) · مواليد {{ \Carbon\Carbon::parse($birth)->format('Y') }} @endif</span>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="row"><span>الإجمالي</span><b>{{ number_format($total, 2) }} ريال</b></div>
        <div class="row"><span>المدفوع</span><b>{{ number_format($paid, 2) }} ريال</b></div>
        <div class="row"><span>المتبقي</span><b>{{ number_format($remaining, 2) }} ريال</b></div>
    </div>
</body>
</html>