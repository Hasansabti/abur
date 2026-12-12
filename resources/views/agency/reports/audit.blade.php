@extends('layouts.agency')

@section('content')
    @php
        $cats = config('audit.categories', []);
        $acts = config('audit.actions', []);
        $legacy = config('audit.legacy_categories', []);

        // أسماء الكلاسات كاملة هنا حتى يلتقطها Tailwind
        $tones = [
            'emerald' => 'bg-emerald-50 text-emerald-700',
            'sky' => 'bg-sky-50 text-sky-700',
            'amber' => 'bg-amber-50 text-amber-700',
            'rose' => 'bg-rose-50 text-rose-700',
            'indigo' => 'bg-indigo-50 text-indigo-700',
            'violet' => 'bg-violet-50 text-violet-700',
            'slate' => 'bg-slate-100 text-slate-700',
        ];

        $catOf = fn($k) => $cats[$legacy[$k] ?? $k] ?? ['label' => $k ?: 'غير مصنف', 'tone' => 'slate'];
        $actOf = fn($k) => $acts[$k] ?? ['label' => $k ?: 'تعديل', 'tone' => 'sky'];

        $activeCat = $legacy[request('category')] ?? request('category');
        $url = fn(array $q) => request()->fullUrlWithQuery($q + ['page' => null]);

        $today = now()->toDateString();
        $ranges = [
            'اليوم' => [$today, $today],
            'آخر 7 أيام' => [now()->subDays(6)->toDateString(), $today],
            'هذا الشهر' => [now()->startOfMonth()->toDateString(), $today],
            'كل الفترات' => [null, null],
        ];

        // الفلاتر المفعّلة (تظهر كشارات قابلة للإزالة)
        $chips = [];
        if (request()->filled('search')) $chips['search'] = 'بحث: ' . request('search');
        if (request()->filled('booking')) $chips['booking'] = 'حجز #' . request('booking');
        if (request()->filled('action_type')) $chips['action_type'] = $actOf(request('action_type'))['label'];
        if (request()->filled('trip_id')) $chips['trip_id'] = optional($trips->firstWhere('id', request('trip_id')))->title ?? 'رحلة';
        if (request()->filled('operator')) $chips['operator'] = request('operator');
        if (request()->filled('from')) $chips['from'] = 'من ' . request('from');
        if (request()->filled('to')) $chips['to'] = 'إلى ' . request('to');

        $net = $totals->money_in + $totals->money_out;
        $days = $logs->getCollection()->groupBy(fn($l) => $l->created_at->toDateString());
        $field = 'w-full h-10 px-3 rounded-lg border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500';
    @endphp

    <div dir="rtl" class="min-h-screen bg-slate-50 p-4 sm:p-6 lg:p-8">
        <header class="mb-5 flex flex-col md:flex-row md:items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-black text-slate-900">سجل التدقيق</h1>
                <p class="text-sm text-slate-500 mt-1">من عدّل، وش تغيّر، ومتى.</p>
            </div>
            <nav class="flex flex-wrap gap-1 bg-white border border-slate-200 rounded-xl p-1" aria-label="الفترة">
                @foreach ($ranges as $label => [$from, $to])
                    <a href="{{ $url(['from' => $from, 'to' => $to]) }}"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold {{ request('from') === $from && request('to') === $to ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        {{-- الملخص --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-px bg-slate-200 border border-slate-200 rounded-2xl overflow-hidden mb-5">
            <div class="col-span-2 bg-slate-900 text-white p-5">
                <p class="text-xs text-slate-300">صافي المبالغ حسب الفلاتر</p>
                <p class="text-3xl font-black tabular-nums mt-1">
                    <bdi dir="ltr">{{ $net > 0 ? '+' : '' }}{{ number_format($net, 2) }}</bdi>
                    <span class="text-sm font-normal text-slate-300">ر.س</span>
                </p>
                <div class="flex flex-wrap gap-4 mt-2 text-xs tabular-nums">
                    <span class="text-emerald-300">إضافات {{ number_format($totals->money_in, 2) }}</span>
                    <span class="text-rose-300">خصومات {{ number_format(abs($totals->money_out), 2) }}</span>
                </div>
            </div>
            <div class="bg-white p-5">
                <p class="text-xs text-slate-500">صافي تغيّر المقاعد</p>
                <p class="text-2xl font-black tabular-nums mt-1 text-slate-900">
                    <bdi dir="ltr">{{ $totals->seats > 0 ? '+' : '' }}{{ (int) $totals->seats }}</bdi>
                </p>
            </div>
            <div class="bg-white p-5">
                <p class="text-xs text-slate-500">عدد الحركات</p>
                <p class="text-2xl font-black tabular-nums mt-1 text-slate-900">{{ number_format($logs->total()) }}</p>
            </div>
        </section>

        {{-- التصنيفات --}}
        <div class="flex gap-5 overflow-x-auto border-b border-slate-200 mb-4">
            <a href="{{ $url(['category' => null]) }}"
                class="shrink-0 pb-2.5 text-sm font-bold border-b-2 {{ !$activeCat ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500' }}">
                الكل ({{ $categoryCounts->sum() }})
            </a>
            @foreach ($categoryCounts as $key => $count)
                <a href="{{ $url(['category' => $key]) }}"
                    class="shrink-0 pb-2.5 text-sm font-bold border-b-2 {{ $activeCat === $key ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                    {{ $catOf($key)['label'] }} ({{ $count }})
                </a>
            @endforeach
        </div>

        {{-- الفلاتر --}}
        <form method="GET" action="{{ route('agency.reports.audit') }}" class="grid sm:grid-cols-2 lg:grid-cols-7 gap-2 mb-3">
            @if ($activeCat)
                <input type="hidden" name="category" value="{{ $activeCat }}">
            @endif
            @if (request()->filled('booking'))
                <input type="hidden" name="booking" value="{{ request('booking') }}">
            @endif

            <input type="search" name="search" value="{{ request('search') }}" placeholder="بيان، مسؤول، أو #رقم الحجز"
                aria-label="بحث" class="{{ $field }} lg:col-span-2">
            <select name="action_type" aria-label="نوع الحركة" class="{{ $field }}">
                <option value="">كل الحركات</option>
                @foreach ($acts as $key => $a)
                    <option value="{{ $key }}" @selected(request('action_type') === $key)>{{ $a['label'] }}</option>
                @endforeach
            </select>
            <select name="trip_id" aria-label="الرحلة" class="{{ $field }}">
                <option value="">كل الرحلات</option>
                @foreach ($trips as $t)
                    <option value="{{ $t->id }}" @selected(request('trip_id') == $t->id)>{{ $t->title }}</option>
                @endforeach
            </select>
            <select name="operator" aria-label="المسؤول" class="{{ $field }}">
                <option value="">كل المسؤولين</option>
                @foreach ($operators as $op)
                    <option value="{{ $op }}" @selected(request('operator') === $op)>{{ $op }}</option>
                @endforeach
            </select>
            <div class="grid grid-cols-2 gap-2 lg:col-span-2">
                <input type="date" name="from" value="{{ request('from') }}" aria-label="من تاريخ" title="من تاريخ" class="{{ $field }}">
                <input type="date" name="to" value="{{ request('to') }}" aria-label="إلى تاريخ" title="إلى تاريخ" class="{{ $field }}">
            </div>
            <button class="h-10 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold sm:col-span-2 lg:col-span-7 lg:w-40 lg:justify-self-end">
                تطبيق الفلاتر
            </button>
        </form>

        @if ($chips)
            <div class="flex flex-wrap items-center gap-2 mb-4">
                @foreach ($chips as $param => $label)
                    <a href="{{ $url([$param => null]) }}" aria-label="إزالة {{ $label }}"
                        class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-800 text-xs font-semibold hover:bg-rose-50 hover:text-rose-700">{{ $label }} ✕</a>
                @endforeach
                <a href="{{ route('agency.reports.audit') }}" class="text-xs font-bold text-slate-500 underline">مسح الكل</a>
            </div>
        @endif

        {{-- السجل مجمّع حسب اليوم --}}
        @forelse ($days as $date => $items)
            @php $d = $items->first()->created_at; @endphp
            <h2 class="text-sm font-bold text-slate-700 mt-5 mb-2">
                {{ $d->isToday() ? 'اليوم' : ($d->isYesterday() ? 'أمس' : $d->copy()->locale('ar')->translatedFormat('l j F')) }}
                <span class="font-normal text-slate-400 tabular-nums">{{ $date }}</span>
            </h2>

            <ul class="bg-white border border-slate-200 rounded-2xl divide-y divide-slate-100 overflow-hidden">
                @foreach ($items as $log)
                    @php
                        $a = $actOf($log->action_type);
                        $c = $catOf($log->category);
                        $money = (float) $log->amount_changed;
                        $seats = (int) $log->seats_changed;
                        $edge = $money < 0 ? 'border-rose-400' : ($money > 0 ? 'border-emerald-400' : 'border-transparent');
                    @endphp
                    <li class="grid gap-3 p-4 border-r-4 {{ $edge }} lg:grid-cols-[11rem_1fr_9rem_10rem] hover:bg-slate-50">
                        <div>
                            <span class="inline-block px-2 py-1 rounded-md text-xs font-bold {{ $tones[$a['tone']] ?? $tones['slate'] }}">{{ $a['label'] }}</span>
                            <p class="text-xs text-slate-500 mt-1.5">
                                {{ $c['label'] }}، <bdi dir="ltr" class="tabular-nums">{{ $log->created_at->format('h:i A') }}</bdi>
                            </p>
                        </div>

                        <div class="min-w-0">
                            <p class="text-sm text-slate-800 leading-relaxed break-words">{{ $log->description }}</p>
                            <div class="flex flex-wrap gap-3 mt-1.5 text-xs font-bold">
                                @if ($log->trip)
                                    <a href="{{ $url(['trip_id' => $log->trip_id]) }}" class="text-indigo-700 hover:underline">{{ \Illuminate\Support\Str::limit($log->trip->title, 40) }}</a>
                                @endif
                                @if ($log->booking_id ?? null)
                                    <a href="{{ $url(['booking' => $log->booking_id]) }}" class="text-slate-500 hover:underline">كل حركات الحجز #{{ $log->booking_id }}</a>
                                @endif
                            </div>
                        </div>

                        <div class="text-sm font-bold tabular-nums lg:text-left">
                            @if ($money != 0)
                                <p class="{{ $money < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    <bdi dir="ltr">{{ $money > 0 ? '+' : '' }}{{ number_format($money, 2) }}</bdi> ر.س
                                </p>
                            @endif
                            @if ($seats != 0)
                                <p class="text-slate-600 text-xs mt-1"><bdi dir="ltr">{{ $seats > 0 ? '+' : '' }}{{ $seats }}</bdi> مقعد</p>
                            @endif
                        </div>

                        <div class="text-xs">
                            <a href="{{ $url(['operator' => $log->operator_name]) }}" class="font-bold text-slate-700 hover:underline">{{ $log->operator_name ?: 'النظام' }}</a>
                            @if (!empty($log->ip_address))
                                <p class="text-slate-400 mt-1"><bdi dir="ltr">{{ $log->ip_address }}</bdi></p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @empty
            <div class="bg-white border border-dashed border-slate-300 rounded-2xl py-12 text-center">
                <p class="text-sm font-bold text-slate-700">ما فيه حركات تطابق الفلاتر</p>
                <a href="{{ route('agency.reports.audit') }}" class="inline-block mt-2 text-sm text-indigo-700 underline">عرض كل السجل</a>
            </div>
        @endforelse

        @if ($logs->hasPages())
            <div class="mt-5">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
