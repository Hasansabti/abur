@extends('layouts.agency')

@section('content')
    @php
        // لو الكنترولر مرّر $showPrices نستخدمه، وإلا نقرأه من الرابط
        $showPrices = $showPrices ?? request('prices', 'with') !== 'without';
        $rowPrice = fn($s) => (float) ($s->meal_options['package_price'] ?? 0)
            + (float) $s->breakfast_price + (float) $s->lunch_price + (float) $s->dinner_price;
        $colCount = $showPrices ? 10 : 9;
    @endphp

    <style>
        @media print {
            .no-print { display: none !important; }
            .print-area { padding: 0 !important; }
            .booking-row { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>

    <div class="p-6 max-w-7xl mx-auto print-area" dir="rtl">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-800">تقرير الوجبات</h1>
                <p class="text-xs text-slate-500 font-bold mt-1">
                    الأشخاص الفعليون فقط — بدون المقاعد الإضافية
                    — <span class="text-indigo-600">{{ $showPrices ? 'كشف بالمبالغ' : 'كشف بدون مبالغ' }}</span>
                </p>
            </div>
            <div class="flex gap-2 no-print">
                <a href="{{ request()->fullUrlWithQuery(['export' => 'xls', 'prices' => $showPrices ? 'with' : 'without']) }}"
                    class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black">تصدير Excel</a>
                <button type="button" onclick="window.print()"
                    class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-black">طباعة</button>
            </div>
        </div>

        <form method="get"
            class="no-print grid grid-cols-2 md:grid-cols-6 gap-3 bg-white p-4 rounded-2xl border border-slate-100 mb-6">
            <select name="trip_id" class="border rounded-xl px-3 py-2 text-xs">
                <option value="">كل الرحلات</option>
                @foreach ($trips as $trip)
                    <option value="{{ $trip->id }}" @selected(request('trip_id') == $trip->id)>{{ $trip->title }}</option>
                @endforeach
            </select>
            <input type="text" name="booking_id" value="{{ request('booking_id') }}" placeholder="رقم الحجز"
                class="border rounded-xl px-3 py-2 text-xs">
            <input type="text" name="hotel" value="{{ request('hotel') }}" placeholder="الفندق"
                class="border rounded-xl px-3 py-2 text-xs">
            <input type="text" name="passenger" value="{{ request('passenger') }}" placeholder="اسم الراكب"
                class="border rounded-xl px-3 py-2 text-xs">
            <select name="meal" class="border rounded-xl px-3 py-2 text-xs">
                <option value="">كل الوجبات</option>
                <option value="breakfast" @selected(request('meal') === 'breakfast')>إفطار</option>
                <option value="lunch" @selected(request('meal') === 'lunch')>غداء</option>
                <option value="dinner" @selected(request('meal') === 'dinner')>عشاء</option>
            </select>
            <select name="prices" class="border rounded-xl px-3 py-2 text-xs">
                <option value="with" @selected($showPrices)>كشف الوجبات بالمبالغ</option>
                <option value="without" @selected(!$showPrices)>كشف الوجبات بدون مبالغ</option>
            </select>
            <button class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-black py-2">تصفية</button>
            <a href="{{ url()->current() }}"
                class="bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-black py-2 text-center">إعادة ضبط</a>
        </form>

        <div class="grid grid-cols-2 {{ $showPrices ? 'md:grid-cols-5' : 'md:grid-cols-4' }} gap-3 mb-6">
            <div class="bg-white p-4 rounded-2xl border">
                <div class="text-[10px] text-slate-400">الأشخاص</div>
                <div class="text-xl font-black">{{ $summary['people'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border">
                <div class="text-[10px] text-slate-400">إفطار</div>
                <div class="text-sm font-black text-emerald-700">مشمول {{ $summary['breakfast'] }}</div>
                <div class="text-sm font-black text-slate-500">غير مشمول {{ $summary['breakfast_excluded'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border">
                <div class="text-[10px] text-slate-400">غداء</div>
                <div class="text-sm font-black text-emerald-700">مشمول {{ $summary['lunch'] }}</div>
                <div class="text-sm font-black text-slate-500">غير مشمول {{ $summary['lunch_excluded'] }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border">
                <div class="text-[10px] text-slate-400">عشاء</div>
                <div class="text-sm font-black text-emerald-700">مشمول {{ $summary['dinner'] }}</div>
                <div class="text-sm font-black text-slate-500">غير مشمول {{ $summary['dinner_excluded'] }}</div>
            </div>
            @if ($showPrices)
                <div class="bg-white p-4 rounded-2xl border">
                    <div class="text-[10px] text-slate-400">إجمالي قيمة الوجبات</div>
                    <div class="text-xl font-black">{{ number_format($summary['value'], 2) }}</div>
                </div>
            @endif
        </div>

        @if (!empty($summary['packages']) && $summary['packages']->count())
            <div class="flex flex-wrap gap-2 mb-6">
                @foreach ($summary['packages'] as $name => $count)
                    <span class="px-3 py-1.5 bg-indigo-50 text-indigo-700 border border-indigo-100 rounded-lg text-[11px] font-black">
                        {{ $name }}: {{ $count }}
                    </span>
                @endforeach
            </div>
        @endif

        <div class="bg-white rounded-2xl border overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="p-3 text-right">التسلسل</th>
                        <th class="p-3 text-right">الحجز</th>
                        <th class="p-3 text-right">الراكب</th>
                        <th class="p-3 text-right">الرحلة</th>
                        <th class="p-3 text-right">الفندق</th>
                        <th class="p-3 text-right">الباقة</th>
                        <th class="p-3 text-right">إفطار</th>
                        <th class="p-3 text-right">غداء</th>
                        <th class="p-3 text-right">عشاء</th>
                        @if ($showPrices)
                            <th class="p-3 text-right">السعر</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $row)
                        <tr class="border-t booking-row" style="background: {{ $bookingColors[(int) $row->booking_id] ?? '#ffffff' }}">
                            <td class="p-3">{{ $i + 1 }}</td>
                            <td class="p-3">#{{ $row->booking_id }}</td>
                            <td class="p-3 font-bold">{{ $row->passenger_name }}</td>
                            <td class="p-3">{{ $row->booking?->trip?->title }}</td>
                            <td class="p-3">{{ $row->booking?->trip?->hotel_name ?? '—' }}</td>
                            <td class="p-3">{{ $row->meal_options['package_name'] ?? '—' }}</td>
                            <td class="p-3">{{ $row->with_breakfast ? 'مشمول' : 'غير مشمول' }}</td>
                            <td class="p-3">{{ $row->with_lunch ? 'مشمول' : 'غير مشمول' }}</td>
                            <td class="p-3">{{ $row->with_dinner ? 'مشمول' : 'غير مشمول' }}</td>
                            @if ($showPrices)
                                <td class="p-3">{{ number_format($rowPrice($row), 2) }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $colCount }}" class="p-8 text-center text-slate-400">لا توجد بيانات</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rows->count())
                    <tfoot class="bg-slate-50 border-t-2">
                        <tr class="font-black">
                            <td class="p-3">{{ $summary['people'] }}</td>
                            <td colspan="8" class="p-3">الإجمالي</td>
                            @if ($showPrices)
                                <td class="p-3">{{ number_format($summary['value'], 2) }}</td>
                            @endif
                        </tr>
                        <tr class="font-black border-t">
                            <td colspan="6" class="p-3">إجمالي المشمول</td>
                            <td class="p-3">{{ $summary['breakfast'] }}</td>
                            <td class="p-3">{{ $summary['lunch'] }}</td>
                            <td class="p-3">{{ $summary['dinner'] }}</td>
                            @if ($showPrices)
                                <td class="p-3"></td>
                            @endif
                        </tr>
                        <tr class="font-black border-t">
                            <td colspan="6" class="p-3">إجمالي غير المشمول</td>
                            <td class="p-3">{{ $summary['breakfast_excluded'] }}</td>
                            <td class="p-3">{{ $summary['lunch_excluded'] }}</td>
                            <td class="p-3">{{ $summary['dinner_excluded'] }}</td>
                            @if ($showPrices)
                                <td class="p-3"></td>
                            @endif
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection