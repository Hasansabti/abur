@php
    $statusMap = [
        'upcoming'  => ['قادمة',      '#2563eb', '#dbeafe'],
        'ongoing'   => ['جارية',      '#059669', '#d1fae5'],
        'completed' => ['مكتملة',     '#475569', '#e2e8f0'],
        'cancelled' => ['ملغاة',      '#dc2626', '#fee2e2'],
        'requestC'  => ['طلب إلغاء',  '#d97706', '#fef3c7'],
    ];
    [$stText, $stColor, $stBg] = $statusMap[$latestBooking->status] ?? ['—', '#475569', '#e2e8f0'];
    [$from, $to] = array_pad(explode(' ⬅️ ', $latestBooking->route), 2, '');
@endphp

<div class="bcard" dir="rtl">
    <div class="bcard-top">
        <div>
            <div class="bcard-title">{{ $latestBooking->title }}</div>
            <div class="bcard-ref">حجز #TRP-{{ $latestBooking->id }}</div>
        </div>
        <span class="bcard-status" style="color:{{ $stColor }};background:{{ $stBg }}">{{ $stText }}</span>
    </div>

    <div class="bcard-route">
        <div class="pt"><b>{{ $from }}</b><small>{{ $latestBooking->date }} · {{ $latestBooking->time }}</small></div>
        <div class="line"><span>{{ $latestBooking->type === 'flight' ? '✈️' : '🚌' }}</span></div>
        <div class="pt"><b>{{ $to }}</b>
            <small>{{ $latestBooking->return_date ? 'عودة ' . $latestBooking->return_date . ' · ' . $latestBooking->return_time : 'ذهاب فقط' }}</small>
        </div>
    </div>

    <div class="bcard-grid">
        <div><small>الدفع</small><span class="chip {{ $latestBooking->payment_class }}">{{ $latestBooking->payment_text }}</span></div>
        <div><small>طريقة الدفع</small><b>{{ $latestBooking->payment_method }}</b></div>
        <div>
            <small>الإجمالي</small>
            <b>{{ $latestBooking->price }} ر.س</b>
            @if($latestBooking->extra_paid_raw > 0)
                <em>(الأساسي {{ $latestBooking->base_price }} + إضافي {{ $latestBooking->extra_paid }})</em>
            @endif
        </div>
    </div>

    <div class="bcard-foot">
        <a href="{{ route('client.success', $latestBooking->id) }}" class="nbtn primary">عرض التذكرة</a>
        @if(!in_array($latestBooking->status, ['cancelled','requestC','completed']))
            <a href="{{ route('client.select_seat', $latestBooking->trip_id) }}?booking_id={{ $latestBooking->id }}" class="nbtn ghost">تعديل</a>
        @endif
    </div>
</div>

<style>
.bcard{background:linear-gradient(180deg,#fff,#f8faff);border:1px solid #e3e8f3;border-radius:20px;padding:18px;box-shadow:0 6px 22px rgba(30,58,138,.07);margin-bottom:20px}
.bcard-top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px}
.bcard-title{font-weight:800;font-size:1.05rem}
.bcard-ref{font-size:.74rem;color:#8a93a8;margin-top:2px}
.bcard-status{font-size:.74rem;font-weight:800;padding:5px 12px;border-radius:999px;white-space:nowrap}
.bcard-route{display:flex;align-items:center;gap:10px;margin:18px 0}
.bcard-route .pt{flex:1;display:flex;flex-direction:column;gap:3px}
.bcard-route .pt:last-child{text-align:left}
.bcard-route b{font-size:1rem}
.bcard-route small{font-size:.74rem;color:#6b7690}
.bcard-route .line{flex:1.2;height:2px;background:repeating-linear-gradient(90deg,#c7d2ea 0 6px,transparent 6px 12px);position:relative}
.bcard-route .line span{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);background:#f8faff;padding:0 6px;font-size:1.1rem}
.bcard-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px;background:#f1f4fb;border-radius:14px;padding:12px}
.bcard-grid small{display:block;font-size:.7rem;color:#8a93a8;margin-bottom:4px}
.bcard-grid b{font-size:.9rem}
.bcard-grid em{display:block;font-size:.68rem;color:#8a93a8;font-style:normal;margin-top:2px}
.chip{font-size:.74rem;font-weight:700;padding:3px 10px;border-radius:8px}
.chip.success{background:#d1fae5;color:#047857}.chip.warning{background:#fef3c7;color:#b45309}
.chip.danger{background:#fee2e2;color:#b91c1c}.chip.secondary{background:#e2e8f0;color:#475569}
.bcard-foot{display:flex;gap:8px;margin-top:14px}
</style>