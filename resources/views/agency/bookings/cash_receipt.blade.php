<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <title>سند قبض {{ $receipt->receipt_no }}</title>
    <style>
        body { font-family: Tahoma, Arial, sans-serif; margin: 0; background: #f3f4f6; }
        .sheet { max-width: 720px; margin: 20px auto; background: #fff; padding: 28px; border: 1px solid #ccc; font-size: 13px; }
        h1 { text-align: center; margin: 10px 0 18px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #777; padding: 8px; text-align: right; }
        th { background: #ddd; width: 30%; }
        .amount { font-size: 20px; font-weight: 800; }
        .sign { display: flex; justify-content: space-between; margin-top: 40px; }
        .no-print { text-align: center; margin: 14px; }
        @media print { body { background: #fff; } .sheet { border: 0; margin: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">🖨️ طباعة</button></div>
    <div class="sheet">
        <div style="font-weight:800;font-size:16px">{{ $receipt->booking->trip->agency->name ?? 'وكالة السفر' }}</div>
        <h1>سند قبض</h1>
        <table>
            <tr><th>رقم السند</th><td>{{ $receipt->receipt_no }}</td></tr>
            <tr><th>التاريخ</th><td>{{ $receipt->received_at->format('Y-m-d H:i') }}</td></tr>
            <tr><th>استلمنا من السيد/ة</th><td>{{ $receipt->booking->customer_name }}</td></tr>
            <tr><th>الهاتف</th><td dir="ltr" style="text-align:right">{{ $receipt->booking->customer_phone ?: '-' }}</td></tr>
            <tr><th>المبلغ</th><td class="amount">{{ number_format($receipt->amount, 2) }} ريال (نقداً)</td></tr>
            <tr><th>وذلك عن</th>
                <td>
                    حجز BK-{{ $receipt->booking_id }} — {{ $receipt->booking->trip->title ?? '' }}
                    @if ($receipt->charge) <br>فاتورة إضافية: {{ $receipt->charge->description }} @endif
                    @if ($receipt->note) <br>{{ $receipt->note }} @endif
                </td></tr>
            <tr><th>المستلم</th><td>{{ $receipt->received_by }}</td></tr>
        </table>
        <div class="sign"><div>توقيع المستلم: ____________</div><div>توقيع المسافر: ____________</div></div>
    </div>
</body>
</html>