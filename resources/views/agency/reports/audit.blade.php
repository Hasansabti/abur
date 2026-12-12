@extends('layouts.agency')

@section('content')
    @php
        $cats = config('audit.categories');
        $acts = config('audit.actions');

        // أسماء الكلاسات كاملة هنا (وليس في config) حتى يلتقطها Tailwind
        $tones = [
            'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            'sky'     => 'bg-sky-50 text-sky-700 border-sky-200/60',
            'amber'   => 'bg-amber-50 text-amber-700 border-amber-200/60',
            'rose'    => 'bg-rose-50 text-rose-700 border-rose-200/60',
            'indigo'  => 'bg-indigo-50 text-indigo-700 border-indigo-200/60',
            'violet'  => 'bg-violet-50 text-violet-700 border-violet-200/60',
            'slate'   => 'bg-slate-100 text-slate-700 border-slate-200/60',
        ];

        $catOf = fn($key) => $cats[config('audit.legacy_categories.' . $key, $key)] ?? ['label' => $key ?: 'غير مصنف', 'tone' => 'slate'];
        $actOf = fn($key) => $acts[$key] ?? ['label' => $key ?: 'تعديل', 'tone' => 'sky'];

        $activeCat = config('audit.legacy_categories.' . request('category'), request('category'));
        $totalCount = $categoryCounts->sum();
        $hasFilters = request()->hasAny(['search', 'category', 'action_type', 'trip_id', 'operator', 'from', 'to']);
    @endphp

    <div dir="rtl" class="min-h-screen bg-slate-50/50 p-4 sm:p-6 lg:p-8 font-sans">

        {{-- الهيدر --}}
        <div
            class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="flex items-center gap-4">
                <div
                    class="w-12 h-12 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-600 flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                        </path>
                    </svg>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-slate-800">سجل التدقيق العملياتي والمالي</h1>
                    <p class="text-xs text-slate-500 mt-1">كل التعديلات على الحجوزات والغرف والمحفظة والموظفين والإعدادات، مع
                        من نفّذها ومتى.</p>
                </div>
            </div>
        </div>

        {{-- الإحصائيات --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 mb-1">صافي التدفق المالي (حسب الفلاتر)</p>
                <h3
                    class="text-2xl font-black font-mono {{ $totalMoneyFlow < 0 ? 'text-rose-600' : ($totalMoneyFlow > 0 ? 'text-emerald-600' : 'text-slate-800') }}">
                    {{ $totalMoneyFlow > 0 ? '+' : '' }}{{ number_format($totalMoneyFlow, 2) }}
                    <span class="text-xs font-sans font-normal text-slate-500">ر.س</span>
                </h3>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 mb-1">صافي تغير المقاعد</p>
                <h3
                    class="text-2xl font-black font-mono {{ $totalSeatsFlow < 0 ? 'text-rose-600' : ($totalSeatsFlow > 0 ? 'text-sky-600' : 'text-slate-800') }}">
                    {{ $totalSeatsFlow > 0 ? '+' . $totalSeatsFlow : $totalSeatsFlow }}
                    <span class="text-xs font-sans font-normal text-slate-500">مقعد</span>
                </h3>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
                <p class="text-xs font-semibold text-slate-500 mb-1">عدد الحركات (حسب الفلاتر)</p>
                <h3 class="text-2xl font-black text-slate-800 font-mono">{{ $logs->total() }}</h3>
            </div>
        </div>

        {{-- تبويبات التصنيفات مع العدّادات --}}
        <div class="flex gap-2 overflow-x-auto pb-2 mb-4">
            <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}"
                class="shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ !$activeCat ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300' }}">
                الكل <span class="opacity-70 font-mono">({{ $totalCount }})</span>
            </a>
            @foreach ($categoryCounts as $key => $count)
                @php $c = $catOf($key); @endphp
                <a href="{{ request()->fullUrlWithQuery(['category' => $key, 'page' => null]) }}"
                    class="shrink-0 px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ $activeCat === $key ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:border-indigo-300' }}">
                    {{ $c['label'] }} <span class="opacity-70 font-mono">({{ $count }})</span>
                </a>
            @endforeach
        </div>

        {{-- الفلاتر --}}
        <div class="bg-white p-5 rounded-2xl shadow-sm border border-slate-200/80 mb-6">
            <form method="GET" action="{{ route('agency.reports.audit') }}"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">

                @if ($activeCat)
                    <input type="hidden" name="category" value="{{ $activeCat }}">
                @endif

                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">بحث (بيان، مسؤول، رقم حجز)</label>
                    <div class="relative">
                        <span
                            class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="مثال: #120، أحمد..."
                            class="w-full pr-9 pl-3 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm outline-none bg-slate-50/30">
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">نوع الحركة</label>
                    <select name="action_type"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">كل الحركات</option>
                        @foreach ($acts as $key => $a)
                            <option value="{{ $key }}" @selected(request('action_type') === $key)>{{ $a['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">الرحلة</label>
                    <select name="trip_id"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">كل الرحلات</option>
                        @foreach ($trips as $t)
                            <option value="{{ $t->id }}" @selected(request('trip_id') == $t->id)>{{ $t->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">المسؤول</label>
                    <select name="operator"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm outline-none bg-white focus:ring-2 focus:ring-indigo-500">
                        <option value="">الجميع</option>
                        @foreach ($operators as $op)
                            <option value="{{ $op }}" @selected(request('operator') === $op)>{{ $op }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">من</label>
                    <input type="date" name="from" value="{{ request('from') }}"
                        class="w-full px-2 py-2.5 rounded-xl border border-slate-300 text-xs outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="lg:col-span-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">إلى</label>
                    <input type="date" name="to" value="{{ request('to') }}"
                        class="w-full px-2 py-2.5 rounded-xl border border-slate-300 text-xs outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="lg:col-span-1 flex items-center gap-2">
                    <button type="submit"
                        class="flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-xl shadow-sm transition-colors">
                        تصفية
                    </button>
                    @if ($hasFilters)
                        <a href="{{ route('agency.reports.audit') }}" title="إلغاء الفلاتر"
                            class="p-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- الجدول --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr
                            class="bg-slate-50 border-b border-slate-200 text-slate-500 text-xs font-bold tracking-wider">
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">التاريخ والتوقيت</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">الحركة</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">التصنيف</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">المبلغ</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">المقاعد</th>
                            <th class="py-3.5 px-4 min-w-[300px]">البيان</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">المسؤول</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($logs as $log)
                            @php
                                $a = $actOf($log->action_type);
                                $c = $catOf($log->category);
                                $bookingId = $log->booking_id ?? null;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="block text-xs font-bold text-slate-700 font-mono">{{ $log->created_at->format('Y-m-d') }}</span>
                                    <span
                                        class="block text-[11px] text-slate-400 font-mono mt-0.5">{{ $log->created_at->format('h:i A') }}</span>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-block px-2.5 py-1 border rounded-lg text-xs font-bold {{ $tones[$a['tone']] ?? $tones['slate'] }}">{{ $a['label'] }}</span>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-block px-2.5 py-1 border rounded-md text-xs font-semibold {{ $tones[$c['tone']] ?? $tones['slate'] }}">{{ $c['label'] }}</span>
                                </td>

                                <td class="py-3.5 px-4 text-center font-bold font-mono whitespace-nowrap">
                                    @if ((float) $log->amount_changed != 0)
                                        <span class="{{ $log->amount_changed < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                            {{ $log->amount_changed > 0 ? '+' : '' }}{{ number_format($log->amount_changed, 2) }}
                                            <span class="text-[10px] font-sans font-normal text-slate-400">ر.س</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300 font-normal">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-center font-bold font-mono whitespace-nowrap">
                                    @if ((int) $log->seats_changed != 0)
                                        <span class="{{ $log->seats_changed < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                            {{ $log->seats_changed > 0 ? '+' : '' }}{{ $log->seats_changed }}
                                        </span>
                                    @else
                                        <span class="text-slate-300 font-normal">—</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-xs leading-relaxed">
                                    <div
                                        class="bg-slate-50/80 p-2.5 rounded-xl border border-slate-200/50 text-slate-800 font-medium">
                                        {{ $log->description }}
                                    </div>
                                    @if ($log->trip || $bookingId)
                                        <div class="flex flex-wrap gap-1.5 mt-1.5">
                                            @if ($log->trip)
                                                <a href="{{ request()->fullUrlWithQuery(['trip_id' => $log->trip_id, 'page' => null]) }}"
                                                    class="text-[10px] font-bold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-md hover:bg-indigo-100">
                                                    {{ \Illuminate\Support\Str::limit($log->trip->title, 28) }}
                                                </a>
                                            @endif
                                            @if ($bookingId)
                                                <a href="{{ request()->fullUrlWithQuery(['search' => '#' . $bookingId, 'page' => null]) }}"
                                                    class="text-[10px] font-bold font-mono bg-slate-100 text-slate-600 px-2 py-0.5 rounded-md hover:bg-slate-200">
                                                    حجز #{{ $bookingId }}
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100/80 rounded-lg text-slate-700 text-xs font-semibold border border-slate-200/50">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                        </svg>
                                        <span>{{ $log->operator_name }}</span>
                                    </div>
                                    @if (!empty($log->ip_address))
                                        <span class="block text-[10px] font-mono text-slate-400 mt-1">{{ $log->ip_address }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <span class="text-sm font-semibold text-slate-500">لا توجد سجلات تطابق خيارات البحث.</span>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/50">
                    {{ $logs->appends(request()->query())->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection