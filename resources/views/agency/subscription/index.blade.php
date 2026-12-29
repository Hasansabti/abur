@extends('layouts.agency')

@section('content')
    @php
        $statusMap = [
            'awaiting_payment' => ['بانتظار الدفع', 'bg-amber-50 text-amber-700 border-amber-200'],
            'pending'   => ['قيد المراجعة', 'bg-amber-50 text-amber-700 border-amber-200'],
            'active'    => ['نشط', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
            'expired'   => ['منتهي', 'bg-slate-100 text-slate-600 border-slate-200'],
            'cancelled' => ['ملغي', 'bg-rose-50 text-rose-700 border-rose-200'],
            'rejected'  => ['مرفوض', 'bg-rose-50 text-rose-700 border-rose-200'],
        ];
        $cycleMap = ['monthly' => 'شهري', 'yearly' => 'سنوي'];

        $limits = [
            ['الرحلات النشطة', 'max_active_trips', 'trips'],
            ['المركبات', 'max_vehicles', 'vehicles'],
            ['السائقون', 'max_drivers', 'drivers'],
            ['الموظفون', 'max_employees', 'employees'],
        ];

        $plansJson = $plans->map(fn($p) => [
            'id'      => $p->id,
            'name'    => $p->name,
            'monthly' => (float) $service->priceFor($p, 'monthly'),
            'yearly'  => (float) $service->priceFor($p, 'yearly'),
        ])->keyBy('id');

        $daysLeft = $current?->daysLeft();

        // أقرب باقة أغلى من الحالية (للإبراز)
        $currentPrice = (float) ($plan->monthly_price ?? 0);
        $nextPlanId = $plans->filter(fn($p) => !$p->is_default && $p->monthly_price > $currentPrice)
            ->sortBy('monthly_price')->first()?->id;

        // أعلى نسبة توفير في الدفع السنوي
        $maxSaving = (int) $plans->where('monthly_price', '>', 0)
            ->map(fn($p) => floor((1 - $service->priceFor($p, 'yearly') / ($p->monthly_price * 12)) * 100))
            ->max();

        $atLimit = collect($limits)->contains(
            fn($l) => $plan?->{$l[1]} !== null && ($usage[$l[2]] ?? 0) >= $plan?->{$l[1]}
        );
    @endphp

    <div class="p-4 sm:p-6 lg:p-8 max-w-6xl mx-auto space-y-6" dir="rtl"
        @keydown.escape.window="requestModal = false"
        x-data="{ requestModal: false, chosen: null, cycle: 'monthly', plansMap: @js($plansJson),
            currentPlanId: @js($current?->plan_id),
            open(id) { this.chosen = this.plansMap[id]; this.requestModal = true; },
            money(v) { return Number(v).toLocaleString('en-US'); },
            get price() { return this.chosen ? this.chosen[this.cycle] : 0; } }">

        <div>
            <h3 class="text-2xl font-bold text-slate-900 tracking-tight">الاشتراك والباقات</h3>
            <p class="text-xs text-slate-500 mt-1">باقتك الحالية، استهلاكك من الحدود، وترقية أو تجديد الاشتراك.</p>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-sm font-medium">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 text-rose-700 border border-rose-200/80 text-sm font-medium">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 text-rose-700 border border-rose-200/80 text-sm font-medium">
                <ul class="list-disc pr-5 text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- تنبيه قرب الانتهاء --}}
        @if ($current && $daysLeft !== null && $daysLeft <= 7)
            <div class="p-4 rounded-2xl bg-amber-50 text-amber-800 border border-amber-200 text-sm font-bold">
                ⏳ ينتهي اشتراكك خلال {{ $daysLeft }} {{ $daysLeft === 1 ? 'يوم' : 'أيام' }}. جدّد قبل الانتهاء لتبقى مميزات باقتك.
            </div>
        @endif

        {{-- عملية اشتراك لم يكتمل دفعها --}}
        @if ($awaiting)
            <div class="p-4 rounded-2xl bg-sky-50 border border-sky-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                <p class="text-xs font-bold text-sky-800">
                    ⏳ عندك عملية اشتراك لم يكتمل دفعها: باقة ({{ $awaiting->plan->name }} - {{ $cycleMap[$awaiting->billing_cycle] }})
                    بمبلغ {{ number_format($awaiting->price_paid, 2) }} ر.س.
                </p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('agency.subscription.pay', $awaiting) }}"
                        class="px-3 py-1.5 bg-sky-600 hover:bg-sky-700 text-white rounded-lg text-[11px] font-bold">إكمال الدفع</a>
                    <form method="POST" action="{{ route('agency.subscription.cancel-checkout', $awaiting) }}"
                        onsubmit="return confirm('إلغاء عملية الاشتراك؟')">
                        @csrf @method('DELETE')
                        <button class="px-3 py-1.5 border border-sky-300 text-sky-700 hover:bg-sky-100 rounded-lg text-[11px] font-bold">إلغاء</button>
                    </form>
                </div>
            </div>
        @endif

        {{-- الباقات المتاحة --}}
        <section class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h4 class="text-xl font-black text-slate-900">كبّر وكالتك بالباقة اللي تناسبك</h4>
                    <p class="text-sm mt-1 {{ $atLimit ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                        {{ $atLimit ? 'وصلت لأحد حدود باقتك. رقّها عشان تكمل الإضافة.' : 'قارن الحدود والعمولة، وغيّر باقتك وقت ما تحتاج.' }}
                    </p>
                </div>
                <div class="inline-flex self-start sm:self-auto p-1 bg-slate-100 rounded-full text-xs font-bold">
                    <button type="button" @click="cycle = 'monthly'" :aria-pressed="cycle === 'monthly'"
                        class="px-4 py-2 rounded-full" :class="cycle === 'monthly' ? 'bg-white shadow text-slate-900' : 'text-slate-500'">شهري</button>
                    <button type="button" @click="cycle = 'yearly'" :aria-pressed="cycle === 'yearly'"
                        class="px-4 py-2 rounded-full" :class="cycle === 'yearly' ? 'bg-white shadow text-slate-900' : 'text-slate-500'">
                        سنوي
                        @if ($maxSaving > 0)
                            <span class="text-emerald-600">وفّر حتى {{ $maxSaving }}%</span>
                        @endif
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-stretch">
                @foreach ($plans as $p)
                    @php
                        $isCurrent = $plan && $plan->id === $p->id;
                        $isNext = $p->id === $nextPlanId;
                        $paid = $p->monthly_price > 0 && !$p->is_default;
                        $yearly = $service->priceFor($p, 'yearly');
                        $saving = $p->monthly_price * 12 - $yearly;
                        $commissionDrop = $plan ? $plan->commission_per_passenger - $p->commission_per_passenger : 0;
                        $muted = $isNext ? 'text-slate-300' : 'text-slate-500';
                        $features = [
                            ['رحلات نشطة', $p->max_active_trips ?? 'غير محدود'],
                            ['مركبات', $p->max_vehicles ?? 'غير محدود'],
                            ['سائقون', $p->max_drivers ?? 'غير محدود'],
                            ['موظفون', $p->max_employees ?? 'غير محدود'],
                            ['رسائل واتساب شهرياً', number_format($p->whatsapp_monthly_limit)],
                            ['الباص الثاني الاحتياطي', $p->allows_overflow_bus ? 'متاح' : 'غير متاح'],
                        ];
                    @endphp
                    <div class="relative flex flex-col gap-4 rounded-3xl p-6 border
                        {{ $isNext ? 'bg-slate-900 text-white border-slate-900 shadow-xl' : 'bg-white text-slate-900 border-slate-200' }}
                        {{ $isCurrent ? 'ring-2 ring-indigo-500' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <h5 class="text-lg font-black">{{ $p->name }}</h5>
                            @if ($isCurrent)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700">باقتك الحالية</span>
                            @elseif ($isNext)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-400 text-slate-900">خطوتك التالية</span>
                            @endif
                        </div>
                        <p class="text-xs leading-relaxed {{ $muted }}">{{ $p->description }}</p>

                        <div>
                            @if ($p->monthly_price > 0)
                                <span class="text-4xl font-black" x-text="money(plansMap[{{ $p->id }}][cycle])">{{ number_format($p->monthly_price) }}</span>
                                <span class="text-xs {{ $muted }}" x-text="cycle === 'yearly' ? 'ر.س / سنة' : 'ر.س / شهر'">ر.س / شهر</span>
                                @if ($saving > 0)
                                    <p x-show="cycle === 'yearly'" x-cloak class="text-xs font-bold text-emerald-500 mt-1">توفّر {{ number_format($saving) }} ر.س عن الدفع الشهري</p>
                                @endif
                            @else
                                <span class="text-4xl font-black">مجاناً</span>
                            @endif
                        </div>

                        <div class="rounded-2xl p-3 {{ $isNext ? 'bg-white/10' : 'bg-slate-50' }}">
                            <p class="text-sm font-bold">عمولة {{ number_format($p->commission_per_passenger, 2) }} ر.س لكل مسافر</p>
                            @if ($commissionDrop > 0)
                                <p class="text-xs font-bold text-emerald-500 mt-1">أقل من عمولتك الحالية بـ {{ number_format($commissionDrop, 2) }} ر.س</p>
                            @endif
                            @if ($p->min_booking_commission !== null || $p->max_booking_commission !== null)
                                <p class="text-[11px] mt-1 {{ $muted }}">
                                    @if ($p->min_booking_commission !== null) أدنى للحجز {{ number_format($p->min_booking_commission, 2) }} @endif
                                    @if ($p->max_booking_commission !== null) أعلى للحجز {{ number_format($p->max_booking_commission, 2) }} @endif
                                </p>
                            @endif
                        </div>

                        <ul class="flex-1 text-xs divide-y {{ $isNext ? 'divide-white/10' : 'divide-slate-100' }}">
                            @foreach ($features as [$label, $value])
                                <li class="flex justify-between gap-3 py-2">
                                    <span class="{{ $muted }}">{{ $label }}</span>
                                    <strong>{{ $value }}</strong>
                                </li>
                            @endforeach
                        </ul>

                        @if ($paid)
                            <button type="button" @click="open({{ $p->id }})"
                                class="w-full py-3 rounded-2xl text-sm font-bold transition-colors focus:outline-none focus:ring-4 focus:ring-indigo-300
                                    {{ $isNext ? 'bg-amber-400 hover:bg-amber-300 text-slate-900' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}">
                                {{ $current && $current->plan_id === $p->id ? 'جدّد الاشتراك' : 'اشترك في ' . $p->name }}
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 text-center">الدفع بمدى أو فيزا أو ماستركارد عبر بوابة ميسر، ويتفعّل الاشتراك بعد نجاح الدفع.</p>
        </section>

        {{-- الباقة الحالية + الاستهلاك --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-slate-900 text-white rounded-2xl p-6 shadow-sm flex flex-col justify-between gap-4">
                <div>
                    <span class="text-slate-400 text-xs font-medium">باقتك الحالية</span>
                    <div class="text-2xl font-black mt-1">{{ $plan->name ?? 'غير محددة' }}</div>
                    @if ($current)
                        <p class="text-xs text-slate-300 mt-2">
                            {{ $cycleMap[$current->billing_cycle] }} • تنتهي في
                            <span class="font-mono">{{ $current->ends_at->format('Y-m-d') }}</span>
                            ({{ $daysLeft }} يوم)
                        </p>
                    @else
                        <p class="text-xs text-slate-300 mt-2">الباقة المجانية الافتراضية (بدون اشتراك مدفوع)</p>
                    @endif
                </div>
                @if ($plan)
                    <ul class="text-[11px] text-slate-300 space-y-1 border-t border-white/10 pt-3">
                        <li>💰 عمولة المنصة: {{ number_format($plan->commission_per_passenger, 2) }} ر.س/مسافر
                            @if ($plan->min_booking_commission !== null) • أدنى {{ number_format($plan->min_booking_commission, 2) }} @endif
                            @if ($plan->max_booking_commission !== null) • أعلى {{ number_format($plan->max_booking_commission, 2) }} @endif
                        </li>
                        <li>💬 واتساب: {{ $plan->whatsapp_monthly_limit }} رسالة/شهر</li>
                        <li>🚌➕ الباص الثاني: {{ $plan->allows_overflow_bus ? 'متاح' : 'غير متاح' }}</li>
                    </ul>
                @endif
            </div>

            <div class="lg:col-span-2 bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
                <h4 class="font-bold text-slate-800 text-sm mb-4">استهلاكك من حدود الباقة</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    @foreach ($limits as [$label, $key, $usageKey])
                        @php
                            $max = $plan?->{$key};
                            $used = $usage[$usageKey] ?? 0;
                            $pct = ($max === null || $max == 0) ? 0 : min(100, round(($used / $max) * 100));
                            $barColor = $pct >= 100 ? 'bg-rose-500' : ($pct >= 80 ? 'bg-amber-500' : 'bg-indigo-600');
                        @endphp
                        <div>
                            <div class="flex justify-between text-xs mb-1.5">
                                <span class="font-bold text-slate-700">{{ $label }}</span>
                                <span class="font-mono text-slate-500">{{ $used }} / {{ $max === null ? '∞' : $max }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                                <div class="h-full {{ $barColor }} rounded-full transition-all" style="width: {{ $max === null ? 8 : $pct }}%"></div>
                            </div>
                            @if ($max !== null && $pct >= 100)
                                <p class="text-[10px] text-rose-500 font-bold mt-1">وصلت للحد، رقّ باقتك للإضافة.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- سجل الاشتراكات --}}
        @if ($history->isNotEmpty())
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/50">
                    <h4 class="font-bold text-slate-800 text-sm">سجل الاشتراكات</h4>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-right text-xs text-slate-600">
                        <thead class="bg-slate-50 text-[11px] font-semibold text-slate-400 border-b border-slate-100">
                            <tr>
                                <th class="px-4 py-3">الباقة</th>
                                <th class="px-4 py-3">المبلغ</th>
                                <th class="px-4 py-3">الفترة</th>
                                <th class="px-4 py-3">الحالة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($history as $h)
                                <tr>
                                    <td class="px-4 py-3 font-bold text-slate-800">{{ $h->plan->name }}
                                        <span class="text-[10px] font-normal text-slate-400">({{ $cycleMap[$h->billing_cycle] }})</span></td>
                                    <td class="px-4 py-3 font-bold">{{ number_format($h->price_paid, 2) }} <span class="font-normal text-[10px] text-slate-400">ر.س</span></td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-500">
                                        {{ $h->starts_at ? $h->starts_at->format('Y-m-d') . ' ← ' . $h->ends_at?->format('Y-m-d') : '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-medium border {{ $statusMap[$h->status][1] ?? '' }}">
                                            {{ $statusMap[$h->status][0] ?? $h->status }}
                                        </span>
                                        @if ($h->status === 'rejected' && $h->admin_notes)
                                            <span class="block text-[10px] text-rose-500 mt-1">{{ $h->admin_notes }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- مودال بدء الاشتراك (ينقلك لصفحة الدفع الآمن عبر ميسر) --}}
        <div x-show="requestModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="requestModal = false"></div>
                <div class="relative z-10 w-full max-w-md p-6 my-8 text-right bg-white shadow-xl rounded-2xl border border-slate-100">
                    <form method="POST" action="{{ route('agency.subscription.checkout') }}">
                        @csrf
                        <input type="hidden" name="plan_id" :value="chosen ? chosen.id : ''">

                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="text-sm font-bold text-slate-800">الاشتراك في باقة <span x-text="chosen ? chosen.name : ''"></span></h3>
                            <button type="button" @click="requestModal = false" class="text-slate-400 hover:text-slate-600">✕</button>
                        </div>

                        <div class="py-4 space-y-4">
                            <div class="grid grid-cols-2 gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" name="billing_cycle" value="monthly" x-model="cycle" class="sr-only peer">
                                    <span class="block text-center p-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:border-indigo-600">
                                        شهري<br><span class="font-mono" x-text="chosen ? money(chosen.monthly) : ''"></span> ر.س
                                    </span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="billing_cycle" value="yearly" x-model="cycle" class="sr-only peer">
                                    <span class="block text-center p-3 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:border-indigo-600">
                                        سنوي<br><span class="font-mono" x-text="chosen ? money(chosen.yearly) : ''"></span> ر.س
                                    </span>
                                </label>
                            </div>

                            <div class="p-3 bg-indigo-50/60 rounded-xl border border-indigo-100 text-xs text-indigo-900 space-y-1">
                                <p class="font-bold">المبلغ المستحق: <span class="font-mono" x-text="money(price)"></span> ر.س</p>
                                <p>💳 الدفع بالبطاقة (مدى / فيزا / ماستركارد) عبر بوابة ميسر الآمنة، ويتفعّل اشتراكك فور نجاح الدفع.</p>
                            </div>
                        </div>

                        @if ($current)
                            <p x-show="chosen && chosen.id !== currentPlanId" class="mb-4 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-800">
                                تنبيه: الباقة الجديدة تبدأ فوراً وتلغي باقتك الحالية، بدون استرجاع أو خصم للأيام المتبقية ({{ $daysLeft }} يوم).
                            </p>
                            <p x-show="chosen && chosen.id === currentPlanId" class="mb-4 text-xs text-slate-500">
                                التجديد يبدأ بعد نهاية اشتراكك الحالي، فما تضيع أيامك المدفوعة.
                            </p>
                        @endif

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button type="button" @click="requestModal = false"
                                class="px-4 py-2 border border-slate-200 text-slate-600 rounded-xl text-xs font-medium hover:bg-slate-50">إلغاء</button>
                            <button type="submit"
                                class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow-sm">المتابعة للدفع</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection