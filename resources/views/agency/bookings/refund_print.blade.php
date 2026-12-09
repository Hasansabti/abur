{{-- resources/views/agency/bookings/refund_print.blade.php --}}
@php
    $isVoucher = $doc === 'voucher';
    $title = $isVoucher ? 'سند صرف' : 'إشعار دائن (فاتورة مرتجع)';
    $docNo = $isVoucher ? $refund->refund_no : $refund->credit_note_no;
    $logo = null;
    if (!empty($agency?->iconA)) {
        $logo = str_starts_with($agency->iconA, 'http')
            ? $agency->iconA
            : asset(str_starts_with($agency->iconA, 'storage/') ? $agency->iconA : 'storage/' . $agency->iconA);
    }
    $seatName = $refund->seat?->passenger_name;
    $typeLabel = $refund->type === 'price_reduction' ? 'تخفيض في سعر الحجز' : 'رد مبلغ زائد عن قيمة الحجز';
@endphp
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <title>{{ $title }} {{ $docNo }}</title>
    <style>
        @@page { size: A4; margin: 10mm }
        body { margin: 0; background: #eee; font-family: Tahoma, Arial, sans-serif; color: #111; }
        .bar { text-align: center; padding: 10px; }
        .bar button { padding: 8px 18px; font-weight: 700; cursor: pointer; }
        .rc { max-width: 820px; margin: 0 auto 20px; background: #fff; padding: 22px 26px; font-size: 12px; line-height: 1.5; }
        .rc table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .rc th, .rc td { border: 1px solid #6b6b6b; padding: 5px 8px; text-align: center; font-size: 11px; }
        .rc th { background: #9d9d9d; font-weight: 700; }
        .rc .empty { background: #fff; }
        .rc .head, .rc .head td, .rc .meta, .rc .meta td, .rc .sign, .rc .sign td { border: none; }
        .rc .head td { vertical-align: top; padding: 0; }
        .rc .contact { text-align: left; font-size: 10px; width: 40%; }
        .rc .ag { text-align: right; }
        .rc .logo { max-height: 70px; max-width: 140px; margin-bottom: 4px; }
        .rc .agname { font-size: 15px; font-weight: 800; }
        .rc .small { font-size: 10px; color: #444; }
        .rc .ttl { text-align: center; font-size: 24px; font-weight: 800; margin: 14px 0 10px; }
        .rc .amount { font-size: 15px; font-weight: 800; }
        .rc .sign td { padding-top: 14px; font-weight: 700; width: 50%; }
        .rc .line { margin-top: 34px; border-top: 1px dashed #6b6b6b; width: 160px; padding-top: 3px; font-size: 10px; font-weight: 400; text-align: center; color: #444; }
        .rc .notes { margin-top: 14px; font-size: 10.5px; }
        .rc .notes ul { margin: 0; padding: 0 18px 0 0; }
        @media print { body { background: #fff } .bar { display: none } .rc { padding: 0; margin: 0; max-width: none } }
    </style>
</head>
<body>
    <div class="bar"><button onclick="window.print()">🖨️ طباعة</button></div>

    <div class="rc">
        <table class="head">
            <tr>
                <td class="contact">
                    @if (!empty($agency?->phone)) <div>أرقام التواصل: <span dir="ltr">{{ $agency->phone }}</span></div> @endif
                    @if (!empty($agency?->email)) <div dir="ltr">{{ $agency->email }}</div> @endif
                    @if (!empty($agency?->address)) <div>{{ $agency->address }}</div> @endif
                </td>
                <td class="ag">
                    @if ($logo) <img src="{{ $logo }}" class="logo" alt=""> @endif
                    <div class="agname">{{ $agency->name ?? 'وكالة السفر' }}</div>
                    @if (!empty($agency?->commercial_register)) <div class="small">السجل التجاري: {{ $agency->commercial_register }}</div> @endif
                    @if (!empty($agency?->vat_number)) <div class="small">الرقم الضريبي: {{ $agency->vat_number }}</div> @endif
                </td>
            </tr>
        </table>

        <div class="ttl">{{ $title }}</div>

        <table class="meta">
            <tr>
                <td style="text-align:right">رقم {{ $isVoucher ? 'السند' : 'الإشعار' }} <b>{{ $docNo }}</b></td>
                <td style="text-align:center">أنشئ بواسطة {{ $refund->created_by_name }}</td>
                <td style="text-align:left">التاريخ <b>{{ $refund->created_at->format('d/m/Y H:i') }}</b></td>
            </tr>
        </table>

        <table>
            <tr>
                <th style="width:16%">{{ $isVoucher ? 'صرفنا إلى السيد/السيدة' : 'السيد/السيدة' }}</th>
                <td colspan="3">{{ $b->customer_name }}</td>
                <th style="width:12%">الهاتف</th>
                <td colspan="2" dir="ltr">{{ $b->customer_phone ?: '-' }}</td>
            </tr>
            <tr>
                <th colspan="2">رقم الحجز</th>
                <th>الفاتورة الأصلية</th>
                <th colspan="2">عن الرحلة</th>
                <th>تاريخ السفر</th>
                <th>المسافر</th>
            </tr>
            <tr>
                <td colspan="2">BK-{{ $b->id }}</td>
                <td>{{ $refund->invoice_no }}</td>
                <td colspan="2">{{ $trip->title ?? '-' }}</td>
                <td>{{ $trip?->departure_at ? \Carbon\Carbon::parse($trip->departure_at)->format('Y-m-d') : '-' }}</td>
                <td>{{ $seatName ?: 'كل الحجز' }}</td>
            </tr>
        </table>

        @if ($isVoucher)
            <table>
                <tr><th colspan="7" style="background:#777;color:#fff">تفاصيل المبلغ المصروف</th></tr>
                <tr>
                    <th colspan="2">طريقة الصرف</th>
                    <th colspan="2">المرجع</th>
                    <th colspan="3">المبلغ المصروف</th>
                </tr>
                <tr>
                    <td colspan="2">{{ $refund->method_label }}</td>
                    <td colspan="2" dir="ltr">{{ $refund->reference ?: '-' }}</td>
                    <td colspan="3" class="amount">{{ number_format($refund->amount, 2) }} ريال</td>
                </tr>
                <tr>
                    <th colspan="2">نوع العملية</th>
                    <td colspan="2">{{ $typeLabel }}</td>
                    <th>السبب</th>
                    <td colspan="2">{{ $refund->reason }}{{ $refund->notes ? ' — ' . $refund->notes : '' }}</td>
                </tr>
                <tr><td colspan="4" class="empty"></td><th>المدفوع قبل</th><td colspan="2">{{ number_format($refund->paid_before, 2) }} ريال</td></tr>
                <tr><td colspan="4" class="empty"></td><th>المدفوع بعد</th><td colspan="2">{{ number_format($refund->paid_after, 2) }} ريال</td></tr>
                <tr><td colspan="4" class="empty"></td><th>إجمالي الحجز بعد الاسترجاع</th><td colspan="2"><b>{{ number_format($refund->total_after, 2) }} ريال</b></td></tr>
            </table>

            <table class="sign">
                <tr>
                    <td style="text-align:right">الصارف: {{ $refund->created_by_name }}<div class="line">التوقيع</div></td>
                    <td style="text-align:left">المستلم: {{ $b->customer_name }}<div class="line">التوقيع</div></td>
                </tr>
            </table>
        @else
            <table>
                <tr><th colspan="5" style="background:#777;color:#fff">بيان الإشعار الدائن</th></tr>
                <tr>
                    <th style="width:5%">#</th>
                    <th>البيان</th>
                    <th style="width:18%">المبلغ بدون ضريبة</th>
                    <th style="width:14%">الضريبة</th>
                    <th style="width:18%">الإجمالي</th>
                </tr>
                <tr>
                    <td>1</td>
                    <td>{{ $typeLabel }} — {{ $refund->reason }} (الفاتورة {{ $refund->invoice_no }})</td>
                    <td>{{ number_format($refund->price_part, 2) }}</td>
                    <td>{{ number_format($refund->vat_part, 2) }}</td>
                    <td><b>{{ number_format($refund->amount, 2) }} ريال</b></td>
                </tr>
                <tr><td colspan="2" class="empty"></td><th>إجمالي الفاتورة قبل</th><td colspan="2">{{ number_format($refund->total_before, 2) }} ريال</td></tr>
                <tr><td colspan="2" class="empty"></td><th>قيمة الإشعار الدائن</th><td colspan="2">- {{ number_format($refund->amount, 2) }} ريال</td></tr>
                <tr><td colspan="2" class="empty"></td><th>إجمالي الفاتورة بعد</th><td colspan="2"><b>{{ number_format($refund->total_after, 2) }} ريال</b></td></tr>
                <tr><td colspan="2" class="empty"></td><th>طريقة رد المبلغ</th><td colspan="2">{{ $refund->method_label }} {{ $refund->reference ? '(' . $refund->reference . ')' : '' }}</td></tr>
            </table>
            <div class="small">مرتبط بسند الصرف رقم {{ $refund->refund_no }}</div>
        @endif

        <div class="notes">
            <b>ملاحظات :</b>
            <ul>
                <li>هذا المستند يثبت رد المبلغ المذكور للعميل، وتم تحديث قيمة الحجز تبعاً لذلك.</li>
                <li>يُرجى الاحتفاظ بالمستند وإبرازه عند الطلب.</li>
            </ul>
        </div>
    </div>
</body>
</html>