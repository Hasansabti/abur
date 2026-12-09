@extends('layouts.agency')

@section('content')
@php
    $agencyUser = $agency ?? auth('agency')->user() ?? auth()->user();

    $perPassenger  = (float) ($agencyUser->commission_per_passenger ?? 0);
    $minCommission = $agencyUser?->min_booking_commission !== null ? (float) $agencyUser->min_booking_commission : null;
    $maxCommission = $agencyUser?->max_booking_commission !== null ? (float) $agencyUser->max_booking_commission : null;

    $commissionExamples = [];
    if ($agencyUser && method_exists($agencyUser, 'calculateBookingCommission')) {
        foreach ([1, 3, 5, 10] as $n) {
            $commissionExamples[$n] = $agencyUser->calculateBookingCommission($n);
        }
    }

    // العرض: all = كل الحركات، trips = كل رحلة لحالها
    $view        = request('view', 'all') === 'trips' ? 'trips' : 'all';
    $tripsSummary     = $tripsSummary ?? collect();
    $tripTransactions = $tripTransactions ?? collect();
    $tripOptions      = $tripOptions ?? collect();

    $tripStatusMap = [
        'active'    => ['منشورة', 'bg-emerald-50 text-emerald-700 border-emerald-100'],
        'pending'   => ['بانتظار الاعتماد', 'bg-amber-50 text-amber-700 border-amber-100'],
        'completed' => ['منتهية', 'bg-slate-100 text-slate-600 border-slate-200'],
        'cancelled' => ['ملغاة', 'bg-rose-50 text-rose-700 border-rose-100'],
        'draft'     => ['مسودة', 'bg-slate-100 text-slate-500 border-slate-200'],
    ];

    // تجهيز بيانات الحركة (تفصيل العمولة) — تُستخدم في الجدولين
    $buildPayload = function ($trx) {
        $net        = (float) $trx->amount;
        $commission = isset($trx->commission_amount) ? (float) $trx->commission_amount : null;
        $gross      = isset($trx->gross_amount) ? (float) $trx->gross_amount : null;
        $legacyRate = null;

        if ($gross === null && $commission !== null) {
            $gross = $net + $commission;
        }
        if ($gross === null && !empty($trx->commission_percentage)) {
            $legacyRate = (float) $trx->commission_percentage;
            $gross = $net / max(0.01, (1 - ($legacyRate / 100)));
        }
        if ($commission === null && $gross !== null) {
            $commission = $gross - $net;
        }

        $tripTitle = $trx->trip_title ?? optional(optional($trx->booking ?? null)->trip)->title;

        return [
            'id'                => (string) $trx->id,
            'date'              => $trx->created_at->format('Y-m-d H:i:s'),
            'type'              => $trx->type,
            'description'       => (string) $trx->description,
            'trip_title'        => $tripTitle,
            'amount'            => number_format($net, 2),
            'amount_raw'        => $net,
            'has_breakdown'     => $trx->type === 'booking_credit' && $gross !== null,
            'gross_amount'      => $gross !== null ? number_format($gross, 2) : null,
            'commission_amount' => $commission !== null ? number_format($commission, 2) : null,
            'commission_raw'    => $commission ?? 0,
            'passengers_count'  => $trx->passengers_count ?? null,
            'legacy_rate'       => $legacyRate,
            'status'            => $trx->status,
        ];
    };

    $typeBadge = function ($type) {
        return match ($type) {
            'booking_credit' => ['إيراد حجز', 'bg-emerald-50 text-emerald-700 border-emerald-100'],
            'payout'         => ['سحب أرباح', 'bg-sky-50 text-sky-700 border-sky-100'],
            'whatsapp_fee'   => ['رسوم واتساب', 'bg-rose-50 text-rose-700 border-rose-100'],
            default          => [$type, 'bg-slate-100 text-slate-700 border-slate-200'],
        };
    };

    $statusBadge = function ($status) {
        return match ($status) {
            'pending'                => ['معلق', 'bg-amber-50 text-amber-700 border-amber-100'],
            'available', 'completed' => ['مكتمل', 'bg-emerald-50 text-emerald-700 border-emerald-100'],
            default                  => [$status, 'bg-slate-100 text-slate-700 border-slate-200'],
        };
    };

    // إجماليات كل الرحلات (لشريط الملخص في عرض الرحلات)
    $sumGross = (float) $tripsSummary->sum('gross');
    $sumComm  = (float) $tripsSummary->sum('commission');
    $sumNet   = (float) $tripsSummary->sum('net');
    $sumPax   = (int) $tripsSummary->sum('passengers_count');
@endphp

<div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6" dir="rtl"
     x-data="{
         showPayoutModal: false,
         showDetailModal: false,
         showCommissionInfo: false,
         selectedTrx: null,
         maxBalance: {{ (float) $availableBalance }},
         payoutAmount: '',
         tripQ: '',
         open: {},
         openTrx(el) { this.selectedTrx = JSON.parse(el.dataset.trx); this.showDetailModal = true; },
         toggleTrip(id) { this.open[id] = !this.open[id]; }
     }">

    {{-- تنبيهات النظام --}}
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-sm font-medium flex items-center justify-between shadow-sm"
             x-data="{ show: true }" x-show="show">
            <span>{{ session('success') }}</span>
            <button @click="show = false" class="text-emerald-500 hover:text-emerald-700 p-1">✕</button>
        </div>
    @endif
    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 text-rose-700 border border-rose-200/80 text-sm font-medium flex items-center justify-between shadow-sm"
             x-data="{ show: true }" x-show="show">
            <span>{{ session('error') }}</span>
            <button @click="show = false" class="text-rose-500 hover:text-rose-700 p-1">✕</button>
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 text-rose-700 border border-rose-200/80 text-sm font-medium shadow-sm">
            <ul class="list-disc pr-5 text-xs space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- الهيدر --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h3 class="text-2xl font-bold text-slate-900 tracking-tight">الإدارة المالية والمحفظة</h3>
                <button type="button" @click="showCommissionInfo = !showCommissionInfo"
                        class="inline-flex flex-wrap items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100/80 hover:bg-indigo-100 transition-colors">
                    <span>عمولة المنصة: {{ number_format($perPassenger, 2) }} ر.س / مسافر</span>
                    @if($minCommission !== null)
                        <span class="text-indigo-400">•</span><span>أدنى {{ number_format($minCommission, 2) }}</span>
                    @endif
                    @if($maxCommission !== null)
                        <span class="text-indigo-400">•</span><span>أعلى {{ number_format($maxCommission, 2) }}</span>
                    @endif
                    <span class="transition-transform inline-block" :class="showCommissionInfo ? 'rotate-180' : ''">⌄</span>
                </button>
            </div>
            <p class="text-xs text-slate-500 mt-1">تتبع الأرباح المتاحة، الحركات المالية، والعمولات المقتطعة عن كل حجز أو كل رحلة.</p>
        </div>

        <div class="flex items-center gap-2.5">
            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
               class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl font-semibold text-xs shadow-sm transition-all">
                <span>تصدير كشف حساب (CSV)</span>
            </a>
            @if(!$hasPendingPayout && $availableBalance >= 100)
                <button @click="showPayoutModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-semibold text-xs shadow-sm shadow-indigo-200 transition-all">
                    <span>＋ طلب سحب أرباح</span>
                </button>
            @endif
        </div>
    </div>

    {{-- شرح العمولة --}}
    <div x-show="showCommissionInfo" x-cloak x-transition
         class="p-4 rounded-2xl bg-indigo-50/60 border border-indigo-100 text-xs text-indigo-900 space-y-3">
        <div class="font-bold text-sm">كيف تُحسب عمولة المنصة؟</div>
        <p class="leading-relaxed text-indigo-800">
            تُحسب العمولة على كل حجز بضرب عدد المسافرين في <strong>{{ number_format($perPassenger, 2) }} ر.س</strong>،
            @if($minCommission !== null) وبحد أدنى <strong>{{ number_format($minCommission, 2) }} ر.س</strong> للحجز الواحد @endif
            @if($maxCommission !== null)
                {{ $minCommission !== null ? 'وبحد أعلى' : 'وبحد أعلى' }} <strong>{{ number_format($maxCommission, 2) }} ر.س</strong> للحجز الواحد.
            @else
                {{ $minCommission === null ? 'بدون حد أدنى أو أعلى.' : 'وبدون حد أعلى.' }}
            @endif
            ويُضاف الباقي لمحفظتك كصافي ربح.
        </p>
        @if(!empty($commissionExamples))
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach($commissionExamples as $n => $value)
                    <div class="p-2.5 bg-white rounded-xl border border-indigo-100 text-center">
                        <div class="text-[10px] text-slate-400">حجز {{ $n }} {{ $n === 1 ? 'مسافر' : 'مسافرين' }}</div>
                        <div class="font-bold font-mono text-indigo-700 mt-0.5">{{ number_format($value, 2) }} <span class="text-[10px] font-normal text-slate-400">ر.س</span></div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- كروت الملخص --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
            <span class="text-slate-500 text-xs font-medium">إجمالي الأرباح الصافية</span>
            <div class="text-2xl font-bold text-slate-800 mt-3 tracking-tight">
                {{ number_format($totalApprovedPayouts ?? 0, 2) }} <span class="text-xs font-normal text-slate-400">ر.س</span>
            </div>
        </div>

        <div class="bg-slate-900 text-white rounded-2xl p-5 shadow-sm relative overflow-hidden flex flex-col justify-between">
            <div>
                <span class="text-slate-400 text-xs font-medium">الرصيد المتاح للسحب</span>
                <div class="text-2xl font-bold mt-3 tracking-tight">
                    {{ number_format($availableBalance, 2) }} <span class="text-xs font-normal text-slate-400">ر.س</span>
                </div>
            </div>
            <div class="mt-4">
                @if($hasPendingPayout)
                    <div class="w-full py-1.5 px-2 bg-amber-500/10 border border-amber-500/20 text-amber-300 rounded-xl text-[11px] text-center">طلب سحب قيد المعالجة</div>
                @else
                    <button @click="showPayoutModal = true" {{ $availableBalance < 100 ? 'disabled' : '' }}
                            class="w-full py-2 px-3 bg-indigo-600 hover:bg-indigo-500 text-white transition-colors rounded-xl font-semibold text-xs shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                        {{ $availableBalance < 100 ? 'الحد الأدنى 100 ر.س' : 'طلب سحب الآن' }}
                    </button>
                @endif
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between shadow-sm">
            <div>
                <span class="text-slate-500 text-xs font-medium">الرصيد المعلق (رحلات قادمة)</span>
                <div class="text-2xl font-bold text-slate-800 mt-3 tracking-tight">
                    {{ number_format($pendingBalance, 2) }} <span class="text-xs font-normal text-slate-400">ر.س</span>
                </div>
            </div>
            <div class="mt-4 text-[11px] text-slate-400">يتحول تلقائياً لإتاحة السحب بعد اكتمال الرحلة</div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col justify-between shadow-sm">
            <div>
                <span class="text-slate-500 text-xs font-medium">إشعارات الواتساب (الشهر)</span>
                <div class="text-2xl font-bold text-slate-800 mt-3">
                    {{ $whatsappUsage['sent_count'] }} <span class="text-slate-400 font-normal text-xs">/ {{ $whatsappUsage['limit'] }} رسالة</span>
                </div>
                @php $percentage = min(100, round(($whatsappUsage['sent_count'] / max(1, $whatsappUsage['limit'])) * 100)); @endphp
                <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                    <div class="h-full {{ $whatsappUsage['extra_messages'] > 0 ? 'bg-rose-500' : 'bg-indigo-600' }}" style="width: {{ $percentage }}%"></div>
                </div>
            </div>
            <div class="mt-3">
                @if($whatsappUsage['extra_messages'] > 0)
                    <span class="inline-flex px-2 py-0.5 rounded-lg text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-100">
                        تجاوز: {{ $whatsappUsage['extra_messages'] }} (+{{ number_format($whatsappUsage['extra_fee'], 2) }} ر.س)
                    </span>
                @else
                    <span class="inline-flex px-2 py-0.5 rounded-lg text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">ضمن الاستخدام العادل</span>
                @endif
            </div>
        </div>
    </div>

    {{-- مبدّل العرض --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex bg-slate-100 p-1 rounded-2xl">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'all', 'transactions_page' => 1]) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $view === 'all' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                📒 كل الحركات
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'trips']) }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition-all {{ $view === 'trips' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                🚌 كل رحلة لحالها
            </a>
        </div>
        @if($view === 'all' && request('trip_id'))
            <a href="{{ request()->fullUrlWithQuery(['trip_id' => null, 'transactions_page' => 1]) }}"
               class="text-xs font-bold text-slate-500 hover:text-rose-600">✕ إلغاء فلتر الرحلة</a>
        @endif
    </div>

    {{-- ═══════════════ العرض 1: كل الحركات ═══════════════ --}}
    @if($view === 'all')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 border-b border-slate-100 bg-slate-50/50 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <h4 class="font-bold text-slate-800 text-sm">سجل الحركات المالية (كشف الحساب)</h4>
                            <span class="px-2 py-0.5 rounded-full bg-slate-200/70 text-slate-600 text-[11px] font-semibold">{{ $transactions->total() }}</span>
                        </div>

                        <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <input type="hidden" name="view" value="all">
                            <input type="hidden" name="type" value="{{ request('type', 'all') }}">
                            <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالوصف..."
                                   class="w-full sm:w-44 px-3 py-1.5 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500">

                            <select name="trip_id" onchange="this.form.submit()" class="max-w-[11rem] px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-600 outline-none">
                                <option value="">كل الرحلات</option>
                                @foreach($tripOptions as $opt)
                                    <option value="{{ $opt->id }}" {{ (string) request('trip_id') === (string) $opt->id ? 'selected' : '' }}>
                                        {{ $opt->title }} — {{ \Carbon\Carbon::parse($opt->departure_at)->format('Y-m-d') }}
                                    </option>
                                @endforeach
                            </select>

                            <select name="date_range" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-xl text-xs text-slate-600 outline-none">
                                <option value="all" {{ request('date_range') == 'all' ? 'selected' : '' }}>كل الأوقات</option>
                                <option value="this_month" {{ request('date_range') == 'this_month' ? 'selected' : '' }}>هذا الشهر</option>
                                <option value="last_month" {{ request('date_range') == 'last_month' ? 'selected' : '' }}>الشهر الماضي</option>
                            </select>
                        </form>
                    </div>

                    <div class="flex items-center gap-1.5 border-t border-slate-200/60 pt-2.5 overflow-x-auto">
                        @foreach (['all' => 'الكل', 'booking_credit' => 'إيرادات الحجز', 'payout' => 'طلب سحب', 'whatsapp_fee' => 'رسوم الواتساب'] as $k => $lbl)
                            <a href="{{ request()->fullUrlWithQuery(['type' => $k, 'transactions_page' => 1]) }}"
                               class="px-3 py-1 rounded-lg text-xs font-medium transition-colors shrink-0 {{ request('type', 'all') == $k ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-200/60' }}">{{ $lbl }}</a>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-right text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-semibold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="px-5 py-3">التاريخ</th>
                                <th class="px-5 py-3">النوع</th>
                                <th class="px-5 py-3">الرحلة / الوصف</th>
                                <th class="px-5 py-3">المبلغ الصافي</th>
                                <th class="px-5 py-3">الحالة</th>
                                <th class="px-5 py-3 text-center">التفاصيل</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($transactions as $trx)
                                @php
                                    $p = $buildPayload($trx);
                                    [$tLabel, $tClass] = $typeBadge($trx->type);
                                    [$sLabel, $sClass] = $statusBadge($trx->status);
                                @endphp
                                <tr class="hover:bg-indigo-50/30 transition-colors cursor-pointer group"
                                    data-trx="{{ json_encode($p, JSON_UNESCAPED_UNICODE) }}" @click="openTrx($el)">
                                    <td class="px-5 py-3.5 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $trx->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $tClass }}">{{ $tLabel }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700 max-w-xs">
                                        @if($p['trip_title'])
                                            <span class="block font-bold text-slate-800 truncate">{{ $p['trip_title'] }}</span>
                                        @endif
                                        <span class="block truncate text-slate-500" title="{{ $trx->description }}">{{ $trx->description }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 font-bold text-xs whitespace-nowrap {{ $trx->amount < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                        {{ $trx->amount > 0 ? '+' : '' }}{{ number_format($trx->amount, 2) }} <span class="font-normal text-[10px] text-slate-400">ر.س</span>
                                        @if($p['has_breakdown'] && $p['commission_raw'] > 0)
                                            <span class="block font-normal text-[10px] text-rose-400">عمولة المنصة: -{{ $p['commission_amount'] }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-medium border {{ $sClass }}">{{ $sLabel }}</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center text-slate-400 group-hover:text-indigo-600">👁</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400 text-xs">لا توجد حركات مالية مسجلة لهذه الفلاتر.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
                {{ $transactions->appends(request()->query())->links() }}
            </div>
        </div>

        {{-- طلبات السحب --}}
        <div class="lg:col-span-4">
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                        <h4 class="font-bold text-slate-800 text-sm">طلبات التحويل البنكي</h4>
                        <span class="text-[11px] text-slate-400">سجل السحوبات</span>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse($payoutRequests as $payout)
                            <li class="px-5 py-3.5 flex items-center justify-between hover:bg-slate-50/60 transition-colors">
                                <div>
                                    <span class="block font-bold text-slate-800 text-xs">{{ number_format($payout->requested_amount, 2) }} <small class="text-slate-400 font-normal">ر.س</small></span>
                                    @if($payout->status === 'approved' && $payout->net_payout_amount !== null && (float) $payout->whatsapp_fee_deducted > 0)
                                        <span class="text-[10px] text-slate-400 block mt-0.5">الصافي المحوّل: {{ number_format($payout->net_payout_amount, 2) }} ر.س (خصم واتساب {{ number_format($payout->whatsapp_fee_deducted, 2) }})</span>
                                    @endif
                                    <span class="text-[10px] text-slate-400 font-mono mt-0.5 block">{{ $payout->created_at->format('Y-m-d') }}</span>
                                </div>
                                @if($payout->status === 'pending')
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-100">قيد المراجعة</span>
                                @elseif($payout->status === 'approved')
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-100">تم التحويل</span>
                                @else
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-100">مرفوض</span>
                                @endif
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-slate-400 text-xs">لا توجد طلبات سحب سابقة.</li>
                        @endforelse
                    </ul>
                </div>
                <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">{{ $payoutRequests->appends(request()->query())->links() }}</div>
            </div>
        </div>
    </div>
    @endif

    {{-- ═══════════════ العرض 2: كل رحلة لحالها ═══════════════ --}}
    @if($view === 'trips')
    <div class="space-y-4">

        {{-- ملخص كل الرحلات --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <div class="text-[11px] text-slate-400">عدد الرحلات</div>
                <div class="text-xl font-bold text-slate-800 mt-1">{{ $tripsSummary->count() }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <div class="text-[11px] text-slate-400">إجمالي المسافرين</div>
                <div class="text-xl font-bold text-slate-800 mt-1">{{ $sumPax }}</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
                <div class="text-[11px] text-slate-400">إجمالي المبيعات / العمولات</div>
                <div class="text-sm font-bold text-slate-800 mt-1.5">
                    {{ number_format($sumGross, 2) }} <span class="text-rose-500 font-semibold text-xs">/ -{{ number_format($sumComm, 2) }}</span>
                </div>
            </div>
            <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-4 shadow-sm">
                <div class="text-[11px] text-emerald-600">صافي كل الرحلات</div>
                <div class="text-xl font-bold text-emerald-700 mt-1">{{ number_format($sumNet, 2) }} <span class="text-xs font-normal">ر.س</span></div>
            </div>
        </div>

        {{-- بحث وترتيب --}}
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" x-model="tripQ" placeholder="🔎 ابحث باسم الرحلة أو المسار..."
                   class="flex-1 min-w-[12rem] px-4 py-2 bg-white border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500">
        </div>

        <div class="space-y-3">
            @forelse($tripsSummary->sortByDesc('departure_at') as $t)
                @php
                    [$stLabel, $stClass] = $tripStatusMap[$t->status] ?? [$t->status, 'bg-slate-100 text-slate-600 border-slate-200'];
                    $dep  = $t->departure_at ? \Carbon\Carbon::parse($t->departure_at) : null;
                    $rows = $tripTransactions->get($t->id, collect());
                    $search = $t->title . ' ' . $t->from_city . ' ' . $t->to_city;
                @endphp

                <article class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden"
                         data-date="{{ $dep?->timestamp ?? 0 }}" data-net="{{ (float) $t->net }}" data-pax="{{ (int) $t->passengers_count }}"
                         x-show="!tripQ.trim() || {{ json_encode($search, JSON_UNESCAPED_UNICODE) }}.includes(tripQ.trim())">

                    <button type="button" @click="toggleTrip({{ $t->id }})"
                            class="w-full p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center gap-4 text-right hover:bg-slate-50/60 transition-colors">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="font-black text-slate-800 text-sm">{{ $t->title }}</h4>
                                <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $stClass }}">{{ $stLabel }}</span>
                                <span class="text-[10px] text-slate-400 font-mono">#{{ $t->id }}</span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $t->from_city }} ⬅️ {{ $t->to_city }}
                                @if($dep) • {{ $dep->format('Y-m-d h:i A') }} @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-4 gap-4 text-center shrink-0">
                            <div>
                                <div class="text-[10px] text-slate-400">الحجوزات</div>
                                <div class="font-bold text-slate-800 text-sm">{{ (int) $t->bookings_count }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400">المسافرون</div>
                                <div class="font-bold text-slate-800 text-sm">{{ (int) $t->passengers_count }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400">عمولة المنصة</div>
                                <div class="font-bold text-rose-500 text-sm">-{{ number_format((float) $t->commission, 2) }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-slate-400">الصافي</div>
                                <div class="font-black text-emerald-600 text-sm">{{ number_format((float) $t->net, 2) }}</div>
                            </div>
                        </div>

                        <span class="text-slate-400 transition-transform shrink-0" :class="open[{{ $t->id }}] ? 'rotate-180' : ''">⌄</span>
                    </button>

                    <div x-show="open[{{ $t->id }}]" x-cloak x-transition class="border-t border-slate-100 bg-slate-50/40 p-4 sm:p-5 space-y-4">

                        {{-- تفصيل مالي للرحلة --}}
                        <div class="grid grid-cols-2 md:grid-cols-5 gap-2.5 text-xs">
                            <div class="p-3 bg-white rounded-xl border border-slate-100">
                                <div class="text-[10px] text-slate-400">إجمالي المبيعات</div>
                                <div class="font-bold text-slate-800 mt-0.5">{{ number_format((float) $t->gross, 2) }} ر.س</div>
                            </div>
                            <div class="p-3 bg-white rounded-xl border border-slate-100">
                                <div class="text-[10px] text-slate-400">عمولة المنصة</div>
                                <div class="font-bold text-rose-500 mt-0.5">-{{ number_format((float) $t->commission, 2) }} ر.س</div>
                            </div>
                            <div class="p-3 bg-white rounded-xl border border-slate-100">
                                <div class="text-[10px] text-slate-400">الصافي</div>
                                <div class="font-bold text-emerald-600 mt-0.5">{{ number_format((float) $t->net, 2) }} ر.س</div>
                            </div>
                            <div class="p-3 bg-amber-50 rounded-xl border border-amber-100">
                                <div class="text-[10px] text-amber-600">معلق (بعد الرحلة)</div>
                                <div class="font-bold text-amber-700 mt-0.5">{{ number_format((float) ($t->pending_net ?? 0), 2) }} ر.س</div>
                            </div>
                            <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-100">
                                <div class="text-[10px] text-emerald-600">متاح للسحب</div>
                                <div class="font-bold text-emerald-700 mt-0.5">{{ number_format((float) ($t->available_net ?? 0), 2) }} ر.س</div>
                            </div>
                        </div>

                        {{-- حركات هذه الرحلة --}}
                        <div class="bg-white border border-slate-100 rounded-xl overflow-hidden">
                            <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-700">حركات هذه الرحلة</span>
                                <a href="{{ request()->fullUrlWithQuery(['view' => 'all', 'trip_id' => $t->id, 'transactions_page' => 1]) }}"
                                   class="text-[11px] font-bold text-indigo-600 hover:underline">عرض الكل في كشف الحساب ←</a>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-right text-xs text-slate-600">
                                    <thead class="bg-slate-50 text-[10px] text-slate-400">
                                        <tr>
                                            <th class="px-4 py-2">التاريخ</th>
                                            <th class="px-4 py-2">الوصف</th>
                                            <th class="px-4 py-2">العمولة</th>
                                            <th class="px-4 py-2">الصافي</th>
                                            <th class="px-4 py-2">الحالة</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                        @forelse($rows as $trx)
                                            @php
                                                $p = $buildPayload($trx);
                                                [$sLabel, $sClass] = $statusBadge($trx->status);
                                            @endphp
                                            <tr class="hover:bg-indigo-50/30 cursor-pointer"
                                                data-trx="{{ json_encode($p, JSON_UNESCAPED_UNICODE) }}" @click="openTrx($el)">
                                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-500 whitespace-nowrap">{{ $trx->created_at->format('Y-m-d H:i') }}</td>
                                                <td class="px-4 py-2.5 max-w-[16rem] truncate">{{ $trx->description }}</td>
                                                <td class="px-4 py-2.5 text-rose-500">{{ $p['has_breakdown'] ? '-' . $p['commission_amount'] : '—' }}</td>
                                                <td class="px-4 py-2.5 font-bold {{ $trx->amount < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $trx->amount > 0 ? '+' : '' }}{{ number_format($trx->amount, 2) }}</td>
                                                <td class="px-4 py-2.5"><span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-medium border {{ $sClass }}">{{ $sLabel }}</span></td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">لا توجد حركات لهذه الرحلة بعد.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="text-center py-16 bg-white border border-slate-200 rounded-2xl text-slate-400 text-sm">لا توجد رحلات بحجوزات حتى الآن.</div>
            @endforelse
        </div>
    </div>
    @endif

    {{-- Modal تفاصيل الحركة --}}
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="showDetailModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block w-full max-w-md p-6 my-8 text-right align-middle bg-white shadow-xl rounded-2xl relative z-10 border border-slate-100"
                 x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
                <template x-if="selectedTrx">
                    <div>
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="text-sm font-bold text-slate-800">تفاصيل الحركة المالية</h3>
                            <button @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
                        </div>

                        <div class="py-4 space-y-3 text-xs">
                            <div class="flex justify-between py-1.5 border-b border-slate-50">
                                <span class="text-slate-400">رقم المرجع:</span>
                                <span class="font-mono font-semibold text-slate-700" x-text="'#TRX-' + selectedTrx.id"></span>
                            </div>
                            <div class="flex justify-between py-1.5 border-b border-slate-50">
                                <span class="text-slate-400">التاريخ والوقت:</span>
                                <span class="font-mono text-slate-700" x-text="selectedTrx.date"></span>
                            </div>
                            <template x-if="selectedTrx.trip_title">
                                <div class="flex justify-between py-1.5 border-b border-slate-50">
                                    <span class="text-slate-400">الرحلة:</span>
                                    <span class="font-bold text-slate-700" x-text="selectedTrx.trip_title"></span>
                                </div>
                            </template>

                            <template x-if="selectedTrx.type === 'booking_credit' && selectedTrx.has_breakdown">
                                <div class="bg-indigo-50/50 p-3 rounded-xl space-y-2 border border-indigo-100/80">
                                    <div class="flex justify-between">
                                        <span class="text-slate-500">سعر الحجز الإجمالي:</span>
                                        <span class="font-semibold text-slate-800" x-text="selectedTrx.gross_amount + ' ر.س'"></span>
                                    </div>
                                    <div class="flex justify-between text-rose-600">
                                        <span class="flex items-center gap-1 flex-wrap">
                                            <span>خصم عمولة المنصة</span>
                                            <template x-if="selectedTrx.passengers_count">
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-[10px] font-bold"
                                                      x-text="selectedTrx.passengers_count + (selectedTrx.passengers_count == 1 ? ' مسافر' : ' مسافرين')"></span>
                                            </template>
                                            <template x-if="selectedTrx.legacy_rate">
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-[10px] font-bold" x-text="selectedTrx.legacy_rate + '% (نظام سابق)'"></span>
                                            </template>
                                        </span>
                                        <span class="font-semibold" x-text="'-' + selectedTrx.commission_amount + ' ر.س'"></span>
                                    </div>
                                    <div class="pt-2 border-t border-indigo-100 flex justify-between font-bold text-emerald-700 text-sm">
                                        <span>الصافي للمحفظة:</span>
                                        <span x-text="'+' + selectedTrx.amount + ' ر.س'"></span>
                                    </div>
                                </div>
                            </template>

                            <template x-if="selectedTrx.type === 'booking_credit' && !selectedTrx.has_breakdown">
                                <div class="bg-indigo-50/50 p-3 rounded-xl space-y-2 border border-indigo-100/80">
                                    <div class="flex justify-between font-bold text-emerald-700 text-sm">
                                        <span>الصافي للمحفظة (بعد خصم العمولة):</span>
                                        <span x-text="'+' + selectedTrx.amount + ' ر.س'"></span>
                                    </div>
                                    <p class="text-[10px] text-slate-400">تفصيل العمولة غير متوفر لهذه الحركة.</p>
                                </div>
                            </template>

                            <template x-if="selectedTrx.type !== 'booking_credit'">
                                <div class="flex justify-between py-1.5 border-b border-slate-50">
                                    <span class="text-slate-400">المبلغ:</span>
                                    <span class="font-bold text-sm text-indigo-600" x-text="selectedTrx.amount + ' ر.س'"></span>
                                </div>
                            </template>

                            <div class="py-1.5">
                                <span class="text-slate-400 block mb-1">الوصف الكامل:</span>
                                <p class="p-2.5 bg-slate-50 rounded-xl text-slate-700 leading-relaxed" x-text="selectedTrx.description"></p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end">
                            <button @click="showDetailModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-semibold hover:bg-slate-200">إغلاق</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Modal طلب السحب --}}
    <div x-show="showPayoutModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showPayoutModal = false"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>

            <div class="inline-block w-full max-w-md p-6 my-8 text-right align-middle bg-white shadow-xl rounded-2xl relative z-10 border border-slate-100">
                <form action="{{ route('agency.wallet.request-payout') }}" method="POST">
                    @csrf
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-bold text-slate-800">تقديم طلب سحب الأرباح</h3>
                        <button type="button" @click="showPayoutModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
                    </div>

                    <div class="py-4 space-y-4">
                        <p class="text-xs text-slate-500 leading-relaxed bg-indigo-50/50 p-3 rounded-xl border border-indigo-100">
                            سيتم إرسال الطلب للفريق المالي بالمنصة، وتطبيق أي خصومات مستحقة لرسائل الواتساب الزائدة إن وجد.
                            عمولة المنصة تم خصمها مسبقاً من كل حجز، فلن تُخصم مرة ثانية عند السحب.
                        </p>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="text-xs font-semibold text-slate-700">المبلغ المطلوب (ر.س)</label>
                                <span class="text-[11px] text-slate-400">المتاح: {{ number_format($availableBalance, 2) }} ر.س</span>
                            </div>
                            <input type="number" step="0.01" min="100" max="{{ $availableBalance }}" name="requested_amount" x-model="payoutAmount"
                                   class="w-full px-3.5 py-2 border border-slate-300 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none text-xs text-slate-800"
                                   placeholder="مثال: 500" required>
                            <div class="flex gap-1.5 mt-2">
                                <button type="button" @click="payoutAmount = (maxBalance * 0.25).toFixed(2)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-[10px]">25%</button>
                                <button type="button" @click="payoutAmount = (maxBalance * 0.50).toFixed(2)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-[10px]">50%</button>
                                <button type="button" @click="payoutAmount = (maxBalance * 0.75).toFixed(2)" class="px-2 py-1 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-[10px]">75%</button>
                                <button type="button" @click="payoutAmount = maxBalance.toFixed(2)" class="px-2 py-1 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg text-[10px] font-semibold">الرصيد كامل</button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                        <button type="button" @click="showPayoutModal = false" class="px-3.5 py-2 border border-slate-300 text-slate-600 rounded-xl text-xs font-medium hover:bg-slate-50">إلغاء</button>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-xl text-xs font-semibold hover:bg-indigo-700 shadow-sm">تأكيد الطلب</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection