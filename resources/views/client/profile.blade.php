@extends('layouts.client')

@section('content')
    @php
        $companionsList = collect($companions ?? []);
        $paymentsHistory = collect($paymentsHistory ?? []);
        $totalPaid = $totalPaid ?? 0;
        $extraPaidTotal = $extraPaidTotal ?? 0;
        $verified = is_null($user->is_verified) ? 0 : (int) $user->is_verified; // 0 لم يرفع | 1 موثق | 2 مرفوض | غير ذلك قيد المراجعة

        // بيانات خفيفة للمرافقين (بدل تمرير الموديل كاملاً إلى الواجهة)
        $companionsData = $companionsList
            ->map(
                fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'national_id' => $c->national_id,
                    'relationship' => $c->relationship ?? ($c->relation ?? 'مرافق'),
                    'gender' => in_array($c->gender ?? '', ['female', 'أنثى']) ? 'female' : 'male',
                    'birth_date' => !empty($c->birth_date) ? \Carbon\Carbon::parse($c->birth_date)->format('Y-m-d') : '',
                    'verified' => !(empty($c->id_document_path) && empty($c->id_image)),
                ],
            )
            ->values();
        $unverifiedCount = $companionsData->where('verified', false)->count();

        $ratingItems = [
            'accommodation' => 'السكن',
            'meals' => 'الوجبات',
            'staff' => 'الكادر والمشرفون',
            'organization' => 'التنظيم والالتزام',
            'price_value' => 'السعر مقابل الخدمة',
            'transport' => 'جودة النقل',
            'services' => 'الخدمات الإضافية',
        ];

        // كلاسات مشتركة
        $card = 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl';
        $input =
            'w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-800 dark:text-slate-100 outline-none transition focus:bg-white dark:focus:bg-slate-800 focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10';
        $btnPrimary =
            'inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-sky-700 active:scale-[.98] disabled:cursor-not-allowed disabled:bg-slate-300 dark:disabled:bg-slate-700';
        $btnGhost =
            'inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-4 py-2.5 text-sm font-bold text-slate-700 dark:text-slate-200 transition hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-[.98]';
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-6 sm:py-8" x-data="{
        tab: 'bookings',
        showPayments: false,
        openRating: false,
        openEditModal: false,
        editBookingId: null,
        editNotes: '',
        editLoading: false,
        selectedTrip: {},
        idUploaded: false,
        setTab(t) { this.tab = t; history.replaceState(null, '', '#' + t); },
        init() {
            const h = location.hash.replace('#', '');
            if (['bookings', 'companions', 'settings'].includes(h)) this.tab = h;
        }
    }">

        {{-- ================= الهيدر ================= --}}
        <header class="{{ $card }} p-5 sm:p-6 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                <div class="relative shrink-0 self-start sm:self-auto">
                    <img src="{{ $user->avatar ? asset($user->avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=0ea5e9&color=fff' }}"
                        alt="{{ $user->name }}" loading="lazy"
                        class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200 dark:ring-slate-700">
                    @if ($verified === 1)
                        <span
                            class="absolute -bottom-1 -left-1 flex h-6 w-6 items-center justify-center rounded-full bg-emerald-500 text-white ring-2 ring-white dark:ring-slate-900"
                            title="حساب موثق">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd"
                                    d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 111.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z"
                                    clip-rule="evenodd" />
                            </svg>
                        </span>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white truncate">
                            {{ $user->name }}</h1>
                        @if ($verified === 1)
                            <span
                                class="rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">حساب
                                موثق</span>
                        @else
                            <span
                                class="rounded-full bg-amber-50 dark:bg-amber-500/10 px-2.5 py-0.5 text-[11px] font-bold text-amber-700 dark:text-amber-400">غير
                                موثق</span>
                        @endif
                    </div>
                    <div
                        class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span dir="ltr">{{ $user->phone }}</span>
                        <span>{{ $user->national_id }}</span>
                        <span class="truncate">{{ $user->email }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:w-64 shrink-0">
                    <div class="rounded-xl bg-slate-50 dark:bg-slate-800 px-4 py-3 text-center">
                        <p class="text-2xl font-black text-slate-900 dark:text-white">{{ $user->trips_count }}</p>
                        <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">الرحلات</p>
                    </div>
                    <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 px-4 py-3 text-center">
                        <p class="text-2xl font-black text-amber-600 dark:text-amber-400">{{ $user->points ?? 0 }}</p>
                        <p class="text-[11px] font-semibold text-amber-700/80 dark:text-amber-300/80">النقاط</p>
                    </div>
                </div>
            </div>
        </header>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">

            {{-- ================= المحتوى الرئيسي ================= --}}
            <main class="lg:col-span-8 min-w-0">

                {{-- التبويبات --}}
                <nav class="mb-5 flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800"
                    role="tablist">
                    @foreach ([['bookings', 'التذكرة الفعالة'], ['companions', 'المرافقون'], ['settings', 'بيانات الحساب']] as [$key, $label])
                        <button type="button" role="tab" @click="setTab('{{ $key }}')"
                            :aria-selected="tab === '{{ $key }}'"
                            :class="tab === '{{ $key }}' ?
                                'border-sky-600 text-sky-700 dark:text-sky-400' :
                                'border-transparent text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
                            class="relative -mb-px whitespace-nowrap border-b-2 px-4 py-3 text-sm font-bold transition">
                            {{ $label }}
                            @if ($key === 'companions' && $unverifiedCount > 0)
                                <span
                                    class="mr-1.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500 px-1.5 text-[10px] font-black text-white">{{ $unverifiedCount }}</span>
                            @endif
                        </button>
                    @endforeach
                </nav>

                {{-- ===== التبويب 1: التذكرة ===== --}}
                <section x-show="tab === 'bookings'" x-transition.opacity.duration.200ms>
                    @if ($latestBooking)
                        @php
                            $booking = $latestBooking;
                            $isFlight = $booking->type === 'flight';
                            $isRound = in_array($booking->typetrip ?? '', ['round_trip', 'ذهاب وعودة']);
                            [$from, $to] = array_pad(explode(' ⬅️ ', $booking->route), 2, '');

                            $stMap = [
                                'upcoming' => ['قادمة', 'bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-400'],
                                'ongoing' => ['جارية', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400'],
                                'completed' => ['مكتملة', 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'],
                                'requestC' => ['طلب إلغاء قيد المراجعة', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400'],
                                'cancelled' => ['ملغاة', 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'],
                            ];
                            [$stText, $stClass] = $stMap[$booking->status] ?? ['—', 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'];

                            $payClass = match ($booking->payment_class) {
                                'success' => 'text-emerald-600 dark:text-emerald-400',
                                'warning' => 'text-amber-600 dark:text-amber-400',
                                'danger' => 'text-rose-600 dark:text-rose-400',
                                default => 'text-slate-700 dark:text-slate-200',
                            };
                        @endphp

                        <article class="{{ $card }} overflow-hidden">
                            <div class="flex items-start justify-between gap-3 p-5">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-slate-400">
                                        {{ $isFlight ? 'رحلة طيران' : 'رحلة برية' }} · <span
                                            class="font-mono">#TRP-{{ $booking->id }}</span></p>
                                    <h2 class="mt-1 truncate text-base font-black text-slate-900 dark:text-white">
                                        {{ $booking->title }}</h2>
                                </div>
                                <span
                                    class="shrink-0 rounded-full px-3 py-1 text-[11px] font-bold {{ $stClass }}">{{ $stText }}</span>
                            </div>

                            {{-- المسار --}}
                            <div class="mx-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 p-4">
                                <div class="flex items-center gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-lg font-black text-slate-900 dark:text-white">
                                            {{ $from }}</p>
                                        <p class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ $booking->date }} · <span dir="ltr"
                                                class="inline-block">{{ $booking->time }}</span></p>
                                    </div>
                                    <div class="flex w-14 shrink-0 items-center gap-1 sm:w-20" aria-hidden="true">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-300 dark:bg-slate-600"></span>
                                        <span
                                            class="flex-1 border-t-2 border-dashed border-slate-300 dark:border-slate-600"></span>
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-700 dark:bg-slate-300"></span>
                                    </div>
                                    <div class="min-w-0 flex-1 text-left">
                                        <p class="truncate text-lg font-black text-slate-900 dark:text-white">
                                            {{ $to }}</p>
                                        <p class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                            {{ $isRound && $booking->return_date ? 'العودة ' . $booking->return_date : 'ذهاب فقط' }}
                                        </p>
                                    </div>
                                </div>
                                @if ($isRound && $booking->return_date)
                                    <p
                                        class="mt-3 border-t border-slate-200 dark:border-slate-700 pt-3 text-xs font-medium text-slate-600 dark:text-slate-300">
                                        رحلة العودة: {{ $booking->return_date }} · <span dir="ltr"
                                            class="inline-block">{{ $booking->return_time }}</span></p>
                                @endif
                            </div>

                            {{-- الدفع --}}
                            <dl class="mx-5 mt-4 grid grid-cols-3 gap-3 text-sm">
                                <div>
                                    <dt class="text-[11px] font-semibold text-slate-400">الإجمالي</dt>
                                    <dd class="mt-0.5 font-black text-slate-900 dark:text-white">
                                        {{ $booking->price }} <span class="text-[10px] text-slate-400">ر.س</span></dd>
                                    @if (($booking->extra_paid_raw ?? 0) > 0)
                                        <dd class="text-[10px] font-semibold text-amber-600">
                                            {{ $booking->base_price }} + {{ $booking->extra_paid }} إضافي</dd>
                                    @endif
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold text-slate-400">حالة الدفع</dt>
                                    <dd class="mt-0.5 text-xs font-black {{ $payClass }}">
                                        {{ $booking->payment_text }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold text-slate-400">طريقة الدفع</dt>
                                    <dd class="mt-0.5 text-xs font-bold text-slate-700 dark:text-slate-200">
                                        {{ $booking->payment_method }}</dd>
                                </div>
                            </dl>

                            {{-- الأزرار --}}
                            <div
                                class="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 dark:border-slate-800 px-5 py-4">
                                @if ($booking->has_ended && $booking->status === 'completed' && $booking->payment_status === 'paid')
                                    <button type="button"
                                        @click="openRating = true; selectedTrip = {id: {{ $booking->id }}, route: @js($booking->route)}"
                                        class="rounded-xl bg-amber-400 px-4 py-2 text-xs font-black text-amber-950 transition hover:bg-amber-500 active:scale-[.98]">قيّم
                                        رحلتك</button>
                                @endif

                                @if ($booking->status === 'upcoming' && $booking->is_upcoming)
                                    <form action="{{ route('client.cancel', $booking->id) }}" method="POST"
                                        onsubmit="return confirm('هل أنت متأكد من رغبتك في طلب إلغاء هذا الحجز؟');">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="rounded-xl px-4 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-50 dark:hover:bg-rose-500/10">إلغاء
                                            الحجز</button>
                                    </form>
                                @endif

                                @if ($booking->status === 'upcoming')
                                    <button type="button"
                                        @click="openEditModal = true; editBookingId = {{ $booking->id }}; editNotes = ''"
                                        class="{{ $btnGhost }} !py-2 !text-xs">طلب تعديل</button>
                                @endif

                                @if (
                                    ($booking->trip_id ?? null) &&
                                        in_array($booking->payment_status, ['unpaid', 'pending', 'failed']) &&
                                        !in_array($booking->status, ['cancelled', 'completed']))
                                    <a href="{{ route('client.select_seat', ['id' => $booking->trip_id, 'booking_id' => $booking->id]) }}"
                                        class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-black text-white transition hover:bg-amber-600 active:scale-[.98]">إكمال
                                        الحجز</a>
                                @endif

                                @if (in_array($booking->status, ['confirmed', 'completed']) || $booking->payment_status === 'paid')
                                    <a href="{{ route('client.success', ['id' => $booking->id]) }}"
                                        class="{{ $btnPrimary }} !py-2 !text-xs">عرض التذكرة</a>
                                @endif
                            </div>
                        </article>
                    @else
                        <div class="{{ $card }} border-dashed px-6 py-14 text-center">
                            <h3 class="text-base font-black text-slate-800 dark:text-slate-100">لا توجد تذكرة فعالة
                                حالياً</h3>
                            <p class="mx-auto mt-1 mb-5 max-w-sm text-xs text-slate-500 dark:text-slate-400">استكشف
                                الرحلات والوجهات المتاحة عبر منصة عبور وابدأ رحلتك.</p>
                            <a href="{{ route('client.trips') }}" class="{{ $btnPrimary }}">احجز رحلتك الآن</a>
                        </div>
                    @endif
                </section>

                {{-- ===== التبويب 2: المرافقون ===== --}}
                <section x-show="tab === 'companions'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="{{ $card }} p-5 sm:p-6">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-black text-slate-900 dark:text-white">المرافقون الدائمون</h2>
                                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">احفظ بيانات مرافقيك لتسريع
                                    الحجز القادم.</p>
                            </div>
                            <button type="button" @click="$dispatch('open-companion', null)"
                                class="{{ $btnPrimary }}">+ مرافق جديد</button>
                        </div>

                        @if ($companionsData->count() > 0)
                            @if ($unverifiedCount > 0)
                                <div
                                    class="mb-5 rounded-xl border border-rose-200 dark:border-rose-500/30 bg-rose-50 dark:bg-rose-500/10 p-3.5 text-xs leading-relaxed text-rose-800 dark:text-rose-300">
                                    <strong class="font-black">التوثيق إجباري:</strong>
                                    {{ $unverifiedCount }} من {{ $companionsData->count() }} مرافقين بحاجة لرفع صورة
                                    الهوية أو الإقامة.
                                </div>
                            @else
                                <div
                                    class="mb-5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3 text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                    جميع المرافقين ({{ $companionsData->count() }}) موثقون
                                </div>
                            @endif
                        @endif

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @forelse ($companionsData as $c)
                                <div
                                    class="rounded-xl border p-4 transition {{ $c['verified'] ? 'border-slate-200 dark:border-slate-800 hover:border-sky-300 dark:hover:border-sky-700' : 'border-rose-300 dark:border-rose-500/40 bg-rose-50/40 dark:bg-rose-500/5' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3
                                                class="truncate text-sm font-black text-slate-900 dark:text-white">
                                                {{ $c['name'] }}</h3>
                                            <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                                <span
                                                    class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:text-slate-300">{{ $c['relationship'] }}</span>
                                                <span
                                                    class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $c['verified'] ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300' }}">{{ $c['verified'] ? 'موثق' : 'غير موثق' }}</span>
                                            </div>
                                        </div>
                                        <div class="flex shrink-0 items-center">
                                            <button type="button" @click="$dispatch('open-companion', @js($c))"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-sky-600"
                                                title="تعديل" aria-label="تعديل">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15H9v-2.8l8.6-8.6z" />
                                                </svg>
                                            </button>
                                            @if (Route::has('client.companions.destroy'))
                                                <form action="{{ route('client.companions.destroy', $c['id']) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('هل أنت متأكد من حذف هذا المرافق؟');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600"
                                                        title="حذف" aria-label="حذف">
                                                        <svg class="h-4 w-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.87 12.14A2 2 0 0116.14 21H7.86a2 2 0 01-2-1.86L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>

                                    <dl
                                        class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-100 dark:border-slate-800 pt-3 text-xs">
                                        <div>
                                            <dt class="text-[10px] text-slate-400">رقم الهوية / الإقامة</dt>
                                            <dd class="font-mono font-bold text-slate-800 dark:text-slate-200">
                                                {{ $c['national_id'] }}</dd>
                                        </div>
                                        @if ($c['birth_date'])
                                            <div>
                                                <dt class="text-[10px] text-slate-400">تاريخ الميلاد</dt>
                                                <dd class="font-mono font-bold text-slate-800 dark:text-slate-200">
                                                    {{ $c['birth_date'] }}</dd>
                                            </div>
                                        @endif
                                    </dl>

                                    @unless ($c['verified'])
                                        <button type="button" @click="$dispatch('open-companion', @js($c))"
                                            class="mt-3 w-full rounded-lg bg-rose-600 py-2 text-xs font-black text-white transition hover:bg-rose-700 active:scale-[.98]">وثّق
                                            الآن</button>
                                    @endunless
                                </div>
                            @empty
                                <div
                                    class="col-span-full rounded-xl border-2 border-dashed border-slate-200 dark:border-slate-800 py-10 text-center">
                                    <p class="text-xs font-bold text-slate-500">لا يوجد مرافقون مسجلون حالياً</p>
                                    <button type="button" @click="$dispatch('open-companion', null)"
                                        class="mt-2 text-xs font-bold text-sky-600 hover:underline">+ أضف مرافقك
                                        الأول</button>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </section>

                {{-- ===== التبويب 3: بيانات الحساب ===== --}}
                <section x-show="tab === 'settings'" x-cloak x-transition.opacity.duration.200ms>
                    <div class="{{ $card }} p-5 sm:p-6">
                        <h2 class="mb-5 text-base font-black text-slate-900 dark:text-white">بيانات المسافر</h2>

                        <form action="{{ route('client.profile.update') }}" method="POST" class="space-y-5">
                            @csrf @method('PUT')
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">الاسم
                                        الكامل <span class="text-rose-500">*</span></label>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                        class="{{ $input }}">
                                </div>
                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">تاريخ
                                        الميلاد</label>
                                    <input type="date" name="birth_date"
                                        value="{{ old('birth_date', $user->birth_date) }}" class="{{ $input }}">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">الجنس
                                        <span class="text-rose-500">*</span></label>
                                    @php $g = old('gender', $user->gender); @endphp
                                    <select name="gender" required class="{{ $input }}">
                                        <option value="">اختر الجنس</option>
                                        <option value="male" @selected(in_array($g, ['male', 'ذكر']))>ذكر</option>
                                        <option value="female" @selected(in_array($g, ['female', 'أنثى']))>أنثى</option>
                                    </select>
                                </div>
                                <div>
                                    <label
                                        class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">المدينة</label>
                                    <input type="text" name="city" value="{{ old('city', $user->city ?? '') }}"
                                        placeholder="مثال: الرياض" class="{{ $input }}">
                                </div>
                            </div>
                            <div class="flex justify-end border-t border-slate-100 dark:border-slate-800 pt-4">
                                <button type="submit" class="{{ $btnPrimary }}">حفظ التغييرات</button>
                            </div>
                        </form>
                    </div>
                </section>
            </main>

            {{-- ================= الشريط الجانبي ================= --}}
            <aside class="space-y-5 lg:col-span-4">
                @include('client.partials.notifications', ['notifications' => $notifications])

                <div id="id-upload" class="{{ $card }} p-5">
                    @if ($verified === 1)
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">الهوية موثقة</h3>
                        <p
                            class="mt-2 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3 text-xs font-medium leading-relaxed text-emerald-700 dark:text-emerald-400">
                            تم التحقق من حسابك، والحجز المباشر يعمل بكامل خصائصه.</p>
                    @elseif ($verified === 0 || $verified === 2)
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">
                            {{ $verified === 2 ? 'تم رفض المستند' : 'توثيق الهوية / الإقامة' }}</h3>
                        <p
                            class="mt-2 text-xs leading-relaxed {{ $verified === 2 ? 'rounded-xl bg-rose-50 dark:bg-rose-500/10 p-3 font-medium text-rose-700 dark:text-rose-300' : 'text-slate-500 dark:text-slate-400' }}">
                            {{ $verified === 2 ? 'تم رفض الصورة لعدم وضوح البيانات، يرجى رفع صورة أوضح.' : 'ارفع صورة هويتك الوطنية أو الإقامة لتأكيد حسابك.' }}
                        </p>

                        <form action="{{ route('client.profile.id') }}" method="POST" enctype="multipart/form-data"
                            class="mt-4">
                            @csrf
                            <label class="block cursor-pointer">
                                <span class="{{ $btnPrimary }} w-full"
                                    :class="idUploaded && 'pointer-events-none opacity-70'"
                                    x-text="idUploaded ? 'جاري رفع المستند...' : '{{ $verified === 2 ? 'إعادة رفع الهوية' : 'رفع صورة الهوية' }}'"></span>
                                <input type="file" name="id_image" accept="image/*" class="hidden"
                                    @change="idUploaded = true; $el.form.submit()">
                            </label>
                        </form>
                    @else
                        <h3 class="text-sm font-black text-slate-900 dark:text-white">قيد المراجعة</h3>
                        <p
                            class="mt-2 rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3 text-xs font-medium leading-relaxed text-amber-700 dark:text-amber-400">
                            استلمنا هويتك وهي الآن قيد التدقيق.</p>

                        <div x-data="{ showIdModal: false }" class="mt-3">
                            <button type="button" @click="showIdModal = true"
                                class="group relative block w-full overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                <img src="{{ asset($user->id_image) }}" alt="معاينة" loading="lazy"
                                    class="h-24 w-full object-cover blur-[4px] transition group-hover:scale-105">
                                <span
                                    class="absolute inset-0 flex items-center justify-center bg-slate-950/30 text-[11px] font-bold text-white">معاينة
                                    المستند</span>
                            </button>

                            <template x-teleport="body">
                                <div x-show="showIdModal" x-cloak x-transition.opacity
                                    @keydown.escape.window="showIdModal = false"
                                    class="fixed inset-0 z-[2000] flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-sm"
                                    @click.self="showIdModal = false">
                                    <div
                                        class="w-full max-w-xl rounded-2xl bg-white dark:bg-slate-900 p-5 shadow-2xl">
                                        <div class="mb-3 flex items-center justify-between">
                                            <h3 class="text-sm font-black text-slate-800 dark:text-white">صورة
                                                الهوية / الإقامة</h3>
                                            <button type="button" @click="showIdModal = false"
                                                class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 hover:bg-slate-200"
                                                aria-label="إغلاق">✕</button>
                                        </div>
                                        <img src="{{ asset($user->id_image) }}" alt="صورة الهوية"
                                            class="max-h-[70vh] w-full rounded-xl bg-slate-950 object-contain">
                                    </div>
                                </div>
                            </template>
                        </div>
                    @endif

                    <div class="mt-5 space-y-2 border-t border-slate-100 dark:border-slate-800 pt-4">
                        <button type="button" @click="showPayments = true" class="{{ $btnGhost }} w-full">سجل
                            المدفوعات</button>
                        <button type="button"
                            onclick="document.getElementById('user-logout-form').submit();"
                            class="w-full rounded-xl px-4 py-2.5 text-sm font-bold text-slate-500 transition hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600">تسجيل
                            الخروج</button>
                        <form id="user-logout-form" action="{{ route('client.logout') }}" method="POST"
                            class="hidden">@csrf</form>
                    </div>
                </div>
            </aside>
        </div>

        {{-- ================= مودال المدفوعات ================= --}}
        <div x-show="showPayments" x-cloak x-transition.opacity @keydown.escape.window="showPayments = false"
            @click.self="showPayments = false"
            class="fixed inset-0 z-[2000] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm">
            <div class="flex max-h-[85vh] w-full max-w-2xl flex-col rounded-2xl bg-white dark:bg-slate-900 shadow-2xl"
                dir="rtl">
                <div
                    class="flex shrink-0 items-center justify-between border-b border-slate-100 dark:border-slate-800 p-5">
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">المدفوعات وسجل العمليات</h3>
                    <button type="button" @click="showPayments = false"
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 hover:bg-slate-200"
                        aria-label="إغلاق">✕</button>
                </div>

                <div class="space-y-4 overflow-y-auto p-5">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 p-3.5 text-center">
                            <p class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400">إجمالي المدفوع</p>
                            <p class="mt-1 text-lg font-black text-emerald-800 dark:text-emerald-300">
                                {{ number_format($totalPaid, 2) }} <span class="text-[10px]">ر.س</span></p>
                        </div>
                        <div class="rounded-xl bg-amber-50 dark:bg-amber-500/10 p-3.5 text-center">
                            <p class="text-[11px] font-bold text-amber-700 dark:text-amber-400">مدفوعات إضافية</p>
                            <p class="mt-1 text-lg font-black text-amber-800 dark:text-amber-300">
                                {{ number_format($extraPaidTotal, 2) }} <span class="text-[10px]">ر.س</span></p>
                        </div>
                        <div class="rounded-xl bg-slate-50 dark:bg-slate-800 p-3.5 text-center">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400">طلبات معلّقة</p>
                            <p class="mt-1 text-lg font-black text-slate-800 dark:text-slate-100">
                                {{ isset($pendingCharges) ? $pendingCharges->count() : 0 }}</p>
                        </div>
                    </div>

                    @forelse ($paymentsHistory as $payment)
                        @php $refunded = $payment['status'] === 'refunded'; @endphp
                        <div
                            class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 dark:border-slate-800 p-4">
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2 text-xs font-black text-slate-900 dark:text-white">
                                    {{ $payment['label'] }}
                                    <span class="font-mono text-[10px] font-bold text-slate-400">#BK-{{ $payment['booking_id'] }}</span>
                                    <span
                                        class="rounded-md px-1.5 py-0.5 text-[9px] font-bold {{ $refunded ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300' : 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' }}">{{ $refunded ? 'تم الاسترداد' : 'مدفوع' }}</span>
                                    @if ($payment['type'] === 'extra')
                                        <span
                                            class="rounded-md bg-amber-50 dark:bg-amber-500/10 px-1.5 py-0.5 text-[9px] font-bold text-amber-700 dark:text-amber-400">إضافي</span>
                                    @endif
                                </p>
                                @if (!empty($payment['description']))
                                    <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $payment['description'] }}</p>
                                @endif
                                <p class="mt-1 text-[10px] text-slate-400" dir="ltr" style="text-align:right">
                                    {{ $payment['date'] }}@if (!empty($payment['method']))
                                        • {{ $payment['method'] }}
                                    @endif
                                </p>
                            </div>
                            <p
                                class="shrink-0 text-base font-black {{ $refunded ? 'text-indigo-600 line-through' : 'text-slate-900 dark:text-white' }}">
                                {{ number_format($payment['amount'], 2) }} <span
                                    class="text-[10px] font-bold text-slate-400">ر.س</span></p>
                        </div>
                    @empty
                        <p
                            class="rounded-xl border-2 border-dashed border-slate-200 dark:border-slate-800 py-8 text-center text-xs font-bold text-slate-500">
                            لا توجد مدفوعات مسجلة حتى الآن</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- ================= مودال المرافق (مكوّن مستقل) ================= --}}
        <div x-data="companionModal('{{ route('client.companions.store') }}')" @open-companion.window="open($event.detail)"
            x-show="isOpen" x-cloak x-transition.opacity @keydown.escape.window="isOpen = false"
            @click.self="isOpen = false"
            class="fixed inset-0 z-[2000] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 p-6 shadow-2xl"
                dir="rtl">
                <div class="mb-5 flex items-center justify-between">
                    <h2 class="text-base font-black text-slate-900 dark:text-white"
                        x-text="isEdit ? 'تعديل بيانات المرافق' : 'إضافة مرافق جديد'"></h2>
                    <button type="button" @click="isOpen = false"
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 hover:bg-slate-200"
                        aria-label="إغلاق">✕</button>
                </div>

                <form :action="isEdit ? '/client/companions/update/' + form.id : storeUrl" method="POST"
                    enctype="multipart/form-data" class="space-y-4" @submit="if (!canSubmit) $event.preventDefault()">
                    @csrf
                    <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">الاسم الكامل
                            <span class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="form.name" required
                            placeholder="مثل: أحمد محمد علي" class="{{ $input }}">
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">رقم الهوية /
                                الإقامة <span class="text-rose-500">*</span></label>
                            <input type="text" name="national_id" x-model="form.national_id" required
                                placeholder="10 أرقام" maxlength="10" minlength="10" pattern="[0-9]{10}"
                                inputmode="numeric" class="{{ $input }} font-mono">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">صلة القرابة
                                <span class="text-rose-500">*</span></label>
                            <select name="relationship" x-model="form.relationship" required
                                class="{{ $input }}">
                                <option value="" disabled>اختر الصلة</option>
                                @foreach (['أب' => 'أب', 'أم' => 'أم', 'زوج/زوجة' => 'زوج / زوجة', 'ابن/ابنة' => 'ابن / ابنة', 'أخ/أخت' => 'أخ / أخت', 'مرافق' => 'مرافق آخر'] as $v => $l)
                                    <option value="{{ $v }}">{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">الجنس <span
                                    class="text-rose-500">*</span></label>
                            <select name="gender" x-model="form.gender" required class="{{ $input }}">
                                <option value="male">ذكر</option>
                                <option value="female">أنثى</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">تاريخ
                                الميلاد</label>
                            <input type="date" name="birth_date" x-model="form.birth_date"
                                class="{{ $input }}">
                        </div>
                    </div>

                    {{-- المستند --}}
                    <div class="rounded-xl border p-4 transition"
                        :class="scanError ? 'border-rose-300 bg-rose-50/50 dark:bg-rose-500/5' :
                            (docRequired && !fileChosen ? 'border-amber-300 bg-amber-50/50 dark:bg-amber-500/5' :
                                'border-slate-200 dark:border-slate-700')">
                        <p class="mb-2 text-xs font-bold text-slate-800 dark:text-slate-100">
                            صورة الهوية / الإقامة للتوثيق <span class="text-rose-500" x-show="docRequired">*
                                إجباري</span>
                        </p>

                        <p x-show="isEdit && form.verified && !fileChosen"
                            class="mb-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 p-2 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">
                            هذا المرافق موثق ولديه مستند مرفوع. ارفع صورة جديدة فقط إذا أردت تحديثه.</p>

                        <div class="flex items-center gap-3">
                            <label class="flex-1 cursor-pointer">
                                <span
                                    class="flex items-center justify-center rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-600 px-3 py-2.5 text-xs font-bold text-slate-600 dark:text-slate-300 transition hover:border-sky-500 hover:text-sky-600"
                                    x-text="fileChosen ? 'تغيير الصورة' : 'اختر صورة الهوية'"></span>
                                <input type="file" name="id_document" accept="image/*" class="hidden"
                                    :required="docRequired" @change="scan($event)">
                            </label>
                            <template x-if="preview">
                                <img :src="preview" alt=""
                                    class="h-10 w-10 shrink-0 rounded-lg border border-slate-200 object-cover">
                            </template>
                        </div>

                        <p x-show="isScanning" class="mt-2.5 flex items-center gap-2 text-[11px] font-bold text-sky-600">
                            <svg class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.37 0 0 5.37 0 12h4z"></path>
                            </svg>
                            جاري قراءة المستند ومطابقة البيانات...
                        </p>
                        <p x-show="scanSuccess" class="mt-2 text-[11px] font-bold text-emerald-600">تم التحقق وتطابقت
                            البيانات.</p>
                        <p x-show="scanWarning" x-text="scanWarning"
                            class="mt-2 rounded-lg bg-amber-50 p-2 text-[11px] font-bold text-amber-700"></p>
                        <p x-show="scanError" x-text="scanError"
                            class="mt-2 rounded-lg bg-rose-50 p-2 text-[11px] font-bold text-rose-600"></p>
                        <p x-show="docRequired && !fileChosen" class="mt-2 text-[10px] font-bold text-rose-600">لا يمكن
                            الحفظ بدون رفع صورة الهوية.</p>
                    </div>

                    <div class="flex gap-3 pt-1">
                        <button type="submit" :disabled="!canSubmit" class="{{ $btnPrimary }} flex-1"
                            x-text="isScanning ? 'جاري فحص المستند...' : (isEdit ? 'حفظ التعديلات' : 'حفظ المرافق')"></button>
                        <button type="button" @click="isOpen = false" class="{{ $btnGhost }}">إلغاء</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- ================= مودال التقييم ================= --}}
        <div x-show="openRating" x-cloak x-transition.opacity @keydown.escape.window="openRating = false"
            @click.self="openRating = false"
            class="fixed inset-0 z-[2000] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            x-data="{
                ratings: { {{ collect($ratingItems)->keys()->map(fn($k) => "$k: 0")->implode(', ') }} },
                hover: { key: null, val: 0 },
                lit(key, i) { return (this.hover.key === key ? this.hover.val : this.ratings[key]) >= i; }
            }">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 p-6 shadow-2xl"
                dir="rtl">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-black text-slate-900 dark:text-white">تقييم تجربة الرحلة</h2>
                        <p class="mt-1 text-xs font-semibold text-sky-600" x-text="selectedTrip.route"></p>
                    </div>
                    <button type="button" @click="openRating = false"
                        class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 hover:bg-slate-200"
                        aria-label="إغلاق">✕</button>
                </div>

                <form action="{{ route('client.ratings') }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="hidden" name="booking_id" :value="selectedTrip.id">

                    <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        @foreach ($ratingItems as $key => $label)
                            <div
                                class="flex items-center justify-between rounded-xl bg-slate-50 dark:bg-slate-800 p-3 {{ $loop->last && $loop->count % 2 ? 'md:col-span-2' : '' }}">
                                <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $label }}</span>
                                <div class="flex gap-0.5" dir="ltr" @mouseleave="hover = {key: null, val: 0}">
                                    <template x-for="i in 5" :key="i">
                                        <button type="button" @mouseenter="hover = {key: '{{ $key }}', val: i}"
                                            @click="ratings.{{ $key }} = i"
                                            :class="lit('{{ $key }}', i) ? 'text-amber-400' :
                                                'text-slate-300 dark:text-slate-600'"
                                            class="text-xl transition hover:scale-110 focus:outline-none">★</button>
                                    </template>
                                </div>
                                <input type="hidden" name="{{ $key }}_rating" :value="ratings.{{ $key }}">
                            </div>
                        @endforeach
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-slate-600 dark:text-slate-300">ملاحظات إضافية
                            (اختياري)</label>
                        <textarea rows="3" name="comment" placeholder="اكتب ملاحظاتك لمساعدتنا على التحسين..."
                            class="{{ $input }} resize-none"></textarea>
                    </div>

                    <button type="submit" class="{{ $btnPrimary }} w-full !bg-slate-900 hover:!bg-sky-600">إرسال
                        التقييم</button>
                </form>
            </div>
        </div>

        @include('client.partials.modification-modal')
    </div>

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <script>
        // مكوّن مودال المرافق + فحص الهوية (OCR) — يُحمَّل Tesseract عند أول رفع صورة فقط لتسريع الصفحة
        function companionModal(storeUrl) {
            const blank = { id: null, name: '', national_id: '', relationship: '', gender: 'male', birth_date: '', verified: false };
            const norm = s => s.replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');
            let tesseractPromise = null;

            function loadTesseract() {
                if (window.Tesseract) return Promise.resolve();
                tesseractPromise ??= new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
                    s.onload = resolve;
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
                return tesseractPromise;
            }

            return {
                storeUrl,
                isOpen: false,
                isEdit: false,
                form: { ...blank },
                preview: null,
                isScanning: false,
                scanSuccess: false,
                scanError: '',
                scanWarning: '',
                fileChosen: false,

                get docRequired() { return !(this.isEdit && this.form.verified); },
                get canSubmit() {
                    if (this.isScanning) return false;
                    if (this.fileChosen) return !this.scanError;
                    return !this.docRequired;
                },

                open(companion) {
                    this.isEdit = !!companion;
                    this.form = companion ? { ...blank, ...companion } : { ...blank };
                    this.resetScan();
                    this.isOpen = true;
                },

                resetScan() {
                    this.preview = null;
                    this.isScanning = false;
                    this.scanSuccess = false;
                    this.scanError = '';
                    this.scanWarning = '';
                    this.fileChosen = false;
                },

                async scan(event) {
                    const file = event.target.files[0];
                    if (!file) return this.resetScan();

                    this.resetScan();
                    this.fileChosen = true;
                    this.isScanning = true;

                    const reader = new FileReader();
                    reader.onload = e => (this.preview = e.target.result);
                    reader.readAsDataURL(file);

                    try {
                        // تصغير الصورة وتحسين التباين
                        const img = await new Promise((res, rej) => {
                            const i = new Image();
                            i.onload = () => res(i);
                            i.onerror = rej;
                            i.src = URL.createObjectURL(file);
                        });
                        const max = 1200;
                        const ratio = Math.min(1, max / Math.max(img.width, img.height));
                        const canvas = document.createElement('canvas');
                        canvas.width = Math.round(img.width * ratio);
                        canvas.height = Math.round(img.height * ratio);
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                        URL.revokeObjectURL(img.src);

                        const data = ctx.getImageData(0, 0, canvas.width, canvas.height);
                        const d = data.data;
                        for (let i = 0; i < d.length; i += 4) {
                            let avg = (d[i] + d[i + 1] + d[i + 2]) / 3;
                            avg = avg > 120 ? 255 : (avg < 80 ? 0 : avg);
                            d[i] = d[i + 1] = d[i + 2] = avg;
                        }
                        ctx.putImageData(data, 0, 0);

                        try { await loadTesseract(); } catch (_) {}
                        if (!window.Tesseract) {
                            this.scanWarning = 'تعذر تشغيل الفحص التلقائي. يمكنك المتابعة وسيتم تدقيق المستند من الإدارة.';
                            return;
                        }

                        const result = await Tesseract.recognize(canvas, 'ara+eng');
                        const text = (result.data.text || '')
                            .replace(/[٠-٩]/g, c => '٠١٢٣٤٥٦٧٨٩'.indexOf(c))
                            .replace(/[۰-۹]/g, c => '۰۱۲۳۴۵۶۷۸۹'.indexOf(c));

                        // رقم الهوية
                        let foundID = '';
                        for (const line of text.split('\n')) {
                            const s = line.replace(/[OoQ]/g, '0').replace(/[Il|!\/]/g, '1')
                                .replace(/[Zz]/g, '2').replace(/[Ss]/g, '5').replace(/B/g, '8');
                            const m = s.match(/\b[12]\d{9}\b/) || s.replace(/\D/g, '').match(/[12]\d{9}/);
                            if (m) { foundID = m[0]; break; }
                        }

                        // تاريخ الميلاد (أقدم تاريخ ميلادي)
                        const dates = [];
                        for (const m of text.matchAll(/(\d{1,4})[\/\-\.\\\|](\d{1,2})[\/\-\.\\\|](\d{1,4})/g)) {
                            const [p1, p2, p3] = [+m[1], +m[2], +m[3]];
                            let y, mo = p2, dd;
                            if (p1 >= 1930 && p1 <= 2050) { y = p1; dd = p3; }
                            else if (p3 >= 1930 && p3 <= 2050) { y = p3; dd = p1; }
                            if (y && mo >= 1 && mo <= 12 && dd >= 1 && dd <= 31) dates.push({ y, mo, dd });
                        }
                        dates.sort((a, b) => (a.y * 10000 + a.mo * 100 + a.dd) - (b.y * 10000 + b.mo * 100 + b.dd));
                        const dob = dates[0]
                            ? `${dates[0].y}-${String(dates[0].mo).padStart(2, '0')}-${String(dates[0].dd).padStart(2, '0')}`
                            : '';

                        // المطابقة والتعبئة
                        if (foundID) {
                            if (this.form.national_id && this.form.national_id !== foundID) {
                                this.scanError = `رقم الهوية في المستند (${foundID}) لا يطابق الرقم المدخل (${this.form.national_id})`;
                            } else if (!this.form.national_id) this.form.national_id = foundID;
                        }
                        if (!this.scanError && dob) {
                            if (this.form.birth_date && this.form.birth_date !== dob) {
                                this.scanError = `تاريخ الميلاد في المستند (${dob}) لا يطابق التاريخ المدخل (${this.form.birth_date})`;
                            } else if (!this.form.birth_date) this.form.birth_date = dob;
                        }
                        if (!this.scanError && this.form.name) {
                            const first = norm(this.form.name.trim().split(' ')[0]);
                            if (first.length > 2 && !norm(text).includes(first)) {
                                this.scanError = `الاسم المدخل (${this.form.name.trim().split(' ')[0]}) غير موجود في المستند المرفق.`;
                            }
                        }

                        if (!this.scanError) {
                            if (!foundID && !dob) {
                                this.scanWarning = 'تعذر قراءة بيانات المستند تلقائياً. يمكنك المتابعة وسيتم تدقيقه من الإدارة، أو ارفع صورة أوضح.';
                            } else this.scanSuccess = true;
                        }
                    } catch (err) {
                        console.error('OCR Error:', err);
                        this.scanError = 'حدث خطأ أثناء قراءة المستند، يرجى اختيار صورة واضحة.';
                    } finally {
                        this.isScanning = false;
                    }
                }
            };
        }
    </script>
@endsection