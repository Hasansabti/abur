<div dir="rtl" style="font-family: Tahoma, Arial, sans-serif; max-width: 560px; margin: auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 12px;">
    <h2 style="color:#059669; margin-top:0;">✅ تم تأكيد حجزك</h2>
    <p>مرحباً {{ $booking->customer_name }}،</p>
    <p>
        تم استلام دفعتك (التحويل البنكي) وتأكيد حجزك رقم
        <strong>BK-{{ $booking->id }}</strong>
        @if ($booking->trip)
            في رحلة <strong>{{ $booking->trip->title }}</strong>
        @endif
        بنجاح.
    </p>
    <p>المبلغ الإجمالي: <strong>{{ number_format($booking->total_amount, 2) }} ر.س</strong></p>
    <p style="color:#6b7280; font-size:12px;">شكراً لاختيارك لنا، نتمنى لك رحلة سعيدة.</p>
</div>
