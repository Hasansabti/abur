<div dir="rtl" style="font-family: Tahoma, Arial, sans-serif; max-width: 560px; margin: auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 12px;">
    <h2 style="color:#2563eb; margin-top:0;">🚌 تتبع موقع الحافلة</h2>
    <p>مرحباً {{ $booking->customer_name }}،</p>
    <p>يمكنك متابعة موقع حافلة رحلة <strong>{{ $trip->title }}</strong> مباشرة من الرابط التالي:</p>

    @if ($customMessage)
        <p style="background:#f3f4f6; padding:10px; border-radius:8px;">{{ $customMessage }}</p>
    @endif

    <p style="text-align:center; margin:24px 0;">
        <a href="{{ $trackingUrl }}"
           style="background:#2563eb; color:#fff; padding:12px 24px; border-radius:10px; text-decoration:none; font-weight:bold;">
            عرض موقع الحافلة
        </a>
    </p>

    <p style="color:#6b7280; font-size:12px; word-break:break-all;">
        إذا لم يعمل الزر انسخ الرابط: {{ $trackingUrl }}
    </p>
</div>
