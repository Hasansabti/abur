<div dir="rtl" style="font-family: Tahoma, Arial, sans-serif; max-width: 560px; margin: auto; padding: 20px; border: 1px solid #e5e7eb; border-radius: 12px;">
    <h2 style="color:#2563eb; margin-top:0;">{{ $subjectLine }}</h2>
    <p>مرحباً {{ $customerName }}،</p>
    @if ($tripTitle)
        <p style="color:#6b7280; font-size:13px;">بخصوص رحلة: <strong>{{ $tripTitle }}</strong></p>
    @endif
    <p style="line-height:1.9;">{!! nl2br(e($bodyText)) !!}</p>
    <p style="color:#6b7280; font-size:12px;">شكراً لاختيارك لنا، نتمنى لك رحلة سعيدة.</p>
</div>