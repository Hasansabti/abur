<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>تذكرة رقم {{ $booking->id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print { .no-print { display: none !important } body { background: #fff !important } }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-6 px-3" style="font-family: Tahoma, Arial, sans-serif">
    @php
        $full = $full ?? false;
        $mask = function ($name) use ($full) {
            $name = trim((string) $name);
            if ($full || $name === '') return $name;
            return explode(' ', $name)[0] . ' ***';
        };
        $passengerNames = $passengers->isNotEmpty()
            ? $passengers->map(fn ($p) => $mask($p))->implode('، ')
            : $mask($booking->customer_name);
    @endphp

    <div class="max-w-md mx-auto">

        <div class="flex justify-between items-center mb-3 no-print">
            <span class="text-xs font-bold text-slate-500">عرض التذكرة</span>
            <button onclick="window.print()"
                class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold">طباعة</button>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            {{-- رأس التذكرة --}}
            <div class="text-center p-5 border-b border-slate-200">
                <div class="text-lg font-black text-slate-900">{{ $agencyName }}</div>
                <div class="text-[11px] text-slate-500 mt-1">فئة الترخيص: تنظيم الرحلات</div>
                @if ($licenseNo)
                    <div class="text-[11px] text-slate-500">رقم الترخيص: {{ $licenseNo }}</div>
                @endif
                @if ($agencyPhone)
                    <div class="text-[11px] text-slate-500">جوال: <bdi dir="ltr">{{ $agencyPhone }}</bdi></div>
                @endif
                <div class="mt-3 inline-block px-4 py-1.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-black">
                    ✓ تذكرة صالحة — رقم {{ $booking->id }}
                </div>
            </div>

            @php
                $rows = [
                    ['اسم الراكب', $passengerNames],
                    ['صاحب التذكرة', $mask($booking->customer_name)],
                    ['جهة السفر', $route],
                    ['تاريخ السفر', $dep ? ($depHijri ? $depHijri . ' — ' : '') . $dep->format('Y/m/d') : '-'],
                    ['تاريخ العودة', $ret ? ($retHijri ? $retHijri . ' — ' : '') . $ret->format('Y/m/d') : '-'],
                    ['وقت الحضور', $arriveAt ? $arriveAt->format('g:i A') : '-'],
                    ['وقت المغادرة', $dep ? $dep->format('g:i A') : '-'],
                    ['عدد المقاعد', $seatsCount],
                    ['تاريخ الإصدار', ($issueHijri ? $issueHijri . ' — ' : '') . $issue?->format('Y/m/d')],
                ];
            @endphp
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach ($rows as [$label, $value])
                    <div class="flex gap-3 px-5 py-3">
                        <dt class="w-28 shrink-0 text-slate-500 font-bold text-xs pt-0.5">{{ $label }}</dt>
                        <dd class="flex-1 font-black text-slate-800">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="px-5 py-4 bg-amber-50 border-t border-amber-100 text-xs font-bold text-amber-800">
                ملاحظة: الحضور قبل الوقت بـ 30 دقيقة
            </div>
        </div>

        <p class="text-center text-[10px] text-slate-400 mt-4">تم إصدار هذه التذكرة إلكترونيًا عبر منصة عبور</p>
    </div>
</body>
</html>