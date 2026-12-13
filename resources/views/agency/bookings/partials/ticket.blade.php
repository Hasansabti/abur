<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>تذكرة رقم {{ $booking->id }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Tahoma, Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        /* فاصل التذكرة المقصوص: نصف دائرتين على الجانبين + خط متقطع */
        .tk-tear { position: relative; border-top: 2px dashed #cbd5e1; margin: 0 14px; }
        .tk-tear::before, .tk-tear::after {
            content: ""; position: absolute; top: -11px; width: 22px; height: 22px;
            border-radius: 9999px; background: #f1f5f9; border: 1px solid #e2e8f0;
        }
        .tk-tear::before { right: -25px; }
        .tk-tear::after { left: -25px; }
        @media print {
            .no-print { display: none !important }
            body { background: #fff !important; padding: 0 !important }
            .tk-tear::before, .tk-tear::after { background: #fff }
            .tk-card { box-shadow: none !important }
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-6 px-3">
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

        // تاريخ: هجري — ميلادي (الأرقام لاتينية فتُعزل بـ bdi لتبقى مرتبة داخل النص العربي)
        $fmtDate = fn ($d, $h) => $d ? ($h ? $h . ' — ' : '') . $d->format('Y/m/d') : '-';

        $groups = [
            'بيانات الراكب' => [
                ['اسم الراكب', $passengerNames],
                ['صاحب التذكرة', $mask($booking->customer_name)],
                ['عدد المقاعد', $seatsCount],
            ],
            'بيانات الرحلة' => [
                ['جهة السفر', $route],
                ['تاريخ السفر', $fmtDate($dep, $depHijri)],
                ['تاريخ العودة', $fmtDate($ret, $retHijri)],
            ],
            'المواعيد' => [
                ['وقت الحضور', $arriveAt ? $arriveAt->format('g:i A') : '-'],
                ['وقت المغادرة', $dep ? $dep->format('g:i A') : '-'],
                ['تاريخ الإصدار', $fmtDate($issue ?? null, $issueHijri ?? null)],
            ],
        ];
    @endphp

    <div class="max-w-md mx-auto">

        <div class="flex justify-between items-center mb-3 no-print">
            <span class="text-xs font-bold text-slate-500">عرض التذكرة</span>
            <button onclick="window.print()"
                class="px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold">طباعة</button>
        </div>

        <div class="tk-card bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">

            {{-- رأس التذكرة --}}
            <div class="bg-slate-900 text-white text-center px-5 pt-6 pb-5">
                <div class="text-lg font-black leading-snug">{{ $agencyName }}</div>
                <div class="mt-2 space-y-0.5 text-[11px] text-slate-300">
                    <div>فئة الترخيص: تنظيم الرحلات</div>
                    @if ($licenseNo)
                        <div>رقم الترخيص: <bdi dir="ltr">{{ $licenseNo }}</bdi></div>
                    @endif
                    @if ($agencyPhone)
                        <div>جوال: <bdi dir="ltr">{{ $agencyPhone }}</bdi></div>
                    @endif
                </div>
                <div class="mt-4 inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full bg-emerald-500 text-white text-xs font-black">
                    <span>✓</span>
                    <span>تذكرة صالحة — رقم <bdi dir="ltr">{{ $booking->id }}</bdi></span>
                </div>
            </div>

            {{-- بيانات التذكرة (مجموعات) --}}
            <div class="px-5 py-4 space-y-4">
                @foreach ($groups as $title => $rows)
                    <section>
                        <h3 class="text-[11px] font-black text-slate-400 mb-1.5">{{ $title }}</h3>
                        <dl class="rounded-xl border border-slate-200 divide-y divide-slate-100 overflow-hidden text-sm">
                            @foreach ($rows as [$label, $value])
                                <div class="flex items-start gap-3 px-4 py-2.5">
                                    <dt class="w-24 shrink-0 text-slate-500 font-bold text-xs pt-0.5">{{ $label }}</dt>
                                    <dd class="flex-1 min-w-0 font-black text-slate-800 break-words">{{ $value }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </section>
                @endforeach
            </div>

            <div class="tk-tear"></div>

            {{-- ملاحظة --}}
            <div class="px-5 py-4 text-center text-xs font-bold text-amber-800 bg-amber-50">
                ⏰ ملاحظة: الحضور قبل الوقت بـ 30 دقيقة
            </div>
        </div>

        <p class="text-center text-[10px] text-slate-400 mt-4">تم إصدار هذه التذكرة إلكترونيًا عبر منصة عبور</p>
    </div>
</body>
</html>