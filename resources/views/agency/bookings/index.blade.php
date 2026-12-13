@extends('layouts.agency')

@section('content')
    @php
        /*
        |--------------------------------------------------------------------------
        | تجهيز البيانات المشتركة (مرة واحدة لكل الصفحة)
        |--------------------------------------------------------------------------
        */
        $bookingsList = method_exists($bookings, 'getCollection') ? $bookings->getCollection() : collect($bookings);

        $roomNamesAr = [
            'single' => 'فردية',
            'double' => 'ثنائية',
            'triple' => 'ثلاثية',
            'quad' => 'رباعية',
            'shared' => 'غرفة مشتركة',
            'additional' => 'مقعد إضافي',
        ];
        $roomIcons = ['single' => '👤', 'double' => '👥', 'triple' => '👨‍👩‍👦', 'quad' => '👨‍👩‍👧‍👦'];
        $tripLabel = function ($t) {
            $time = $t->departure_at ? ' ' . \Carbon\Carbon::parse($t->departure_at)->format('H:i') : '';
            $name = $t->recurrence_parent_id
                ? '🔁 ' . $t->schedule_name . $time
                : $t->title .
                    ($t->departure_at ? ' — ' . \Carbon\Carbon::parse($t->departure_at)->format('Y-m-d H:i') : '');
            return $name . ' (#' . $t->id . ')';
        };

        // مساعدات صغيرة
        $decode = fn($v) => is_string($v) ? json_decode($v, true) ?? [] : $v ?? [];
        $cleanRoom = function ($v) {
            $v = strtolower(trim((string) $v));
            return str_contains($v, '_') ? explode('_', $v)[0] : $v;
        };
        $seatLabel = function ($seat) use ($decode) {
            $n = $seat->seat_number;
            if (is_string($n) && str_starts_with($n, '[')) {
                $n = $decode($n);
            }
            return is_array($n) ? implode(', ', $n) : $n;
        };

        // التاريخ الهجري (يتطلب إضافة intl في PHP، وإذا غير متوفرة يُترك فارغاً)
        $hijriFmt = function ($date, $pattern = 'dd/MM/yyyy') {
            try {
                if (!$date || !class_exists(\IntlDateFormatter::class)) {
                    return '';
                }
                $f = new \IntlDateFormatter(
                    'ar-SA-u-ca-islamic-umalqura-nu-latn',
                    \IntlDateFormatter::NONE,
                    \IntlDateFormatter::NONE,
                    'Asia/Riyadh',
                    null,
                    $pattern,
                );
                return $f->format(\Carbon\Carbon::parse($date)->setTimezone('Asia/Riyadh'));
            } catch (\Throwable $e) {
                return '';
            }
        };
        $hijri = fn($date) => $hijriFmt($date, 'EEEE، d MMMM، y');

        // أرقام هندية للتذكرة
        $toAr = fn($s) => strtr((string) $s, [
            '0' => '٠',
            '1' => '١',
            '2' => '٢',
            '3' => '٣',
            '4' => '٤',
            '5' => '٥',
            '6' => '٦',
            '7' => '٧',
            '8' => '٨',
            '9' => '٩',
        ]);

        $saleTerms = [
            'في حالة إلغاء الحجز يتم خصم قيمة المقعد.',
            'في حالة حجز النقل فقط يتم تحديد موعد العودة في حال التسجيل.',
            'الوكالة غير مسؤولة عن فقدان الشنط عند الذهاب والعودة.',
            'يلتزم العميل بتوجيهات الوكالة في حال تغيير مواعيد الرحلة أو أي تغيير أثناء يجري برنامج الرحلة بما يتناسب مع الطرفين.',
            'لا يشترط تحديد المقعد في الذهاب والعودة ويتم تحديدها من قبل الوكالة بما يتناسب مع مصلحة الجميع.',
        ];

        // اسم طريقة الدفع بالعربي
        $payLabel = fn($m) => match (strtolower((string) $m)) {
            'mada', 'مدى' => 'مدى',
            'balance', 'wallet', 'رصيد', 'المحفظة' => 'رصيد',
            'moyasar', 'card', 'بطاقة' => 'بطاقة',
            'cash', 'نقد', 'نقدي' => 'نقد',
            'bank', 'bank_transfer', 'transfer', 'تحويل' => 'تحويل بنكي',
            'pos' => 'نقاط بيع',
            'split' => 'دفع متعدد',
            '' => '-',
            default => (string) $m,
        };
        $modLabels = [
            'pending_quote' => 'بانتظار تسعيرك',
            'quoted' => 'بانتظار موافقة المسافر',
            'awaiting_payment' => 'بانتظار دفع المسافر',
            'payment_review' => 'إيصال بانتظار مراجعتك',
        ];

        // ملاحظات الفاتورة (عدّلها حسب سياسة وكالتك)
        $receiptNotes = [
            'أي قرارات أو أنظمة جديدة في بلد الوجهة مسؤولية المسافر.',
            'الحجز غير قابل للإلغاء أو الاسترداد.',
            'الحجز قابل للتعديل حسب شروط الفنادق والطيران.',
            'تأخير أو إلغاء أو تعديل بعض الرحلات الجوية مسؤولية الطيران وليس مسؤولية الوكالة.',
            'السعر لا يشمل الفيزا وضرائب المطار.',
            'رحلاتنا لا تشمل التوصيل إلى المطار.',
            'عند الظروف الطارئة والخارجة عن الإرادة من الممكن تغيير البرنامج.',
            'الجدول قابل للتغيير في بعض الفقرات حسب الظروف.',
            'الاستقبال والتوديع في مطار الوجهة فقط.',
            'في حالة الإصابة بفيروس كورونا أو أي مرض آخر لا سمح الله فإن الوكالة غير مسؤولة عن تكاليف الحجر أو العلاج أو الحجز أو تذاكر العودة.',
            'حجزك غرفة ثنائية لا يعني سرير كبير مزدوج (على حسب المتوفر).',
            'مجرد استلامكم الفاتورة وعدم اعتراضكم على الشروط هذا يعني موافقتكم على جميع الشروط والأحكام.',
        ];

        // true = سعر الغرفة لكل شخص | false = سعر الغرفة لكل غرفة (راجع منطق الحساب في الكونترولر)
        $roomPricePerPerson = true;

        if (!isset($companionDocs)) {
            $companionDocs = \App\Models\Client\Companion::whereIn(
                'user_id',
                $bookingsList->pluck('user_id')->filter()->unique(),
            )
                ->whereIn(
                    'national_id',
                    $bookingsList
                        ->flatMap(fn($b) => $b->bookingSeats->pluck('passenger_national_id'))
                        ->filter()
                        ->unique(),
                )
                ->get()
                ->keyBy(fn($c) => $c->user_id . '_' . $c->national_id);
        }

        // المرافقون غير الموثقين لكل حجز
        $unverifiedByBooking = [];
        foreach ($bookingsList as $b) {
            $found = [];
            foreach ($b->bookingSeats as $s) {
                $nid = trim((string) $s->passenger_national_id);
                if (
                    $nid === '' ||
                    $nid === '0000000000' ||
                    str_starts_with($nid, '99000000') ||
                    $cleanRoom($s->room_type) === 'additional' ||
                    !empty($s->parent_seat_id)
                ) {
                    continue;
                }
                $comp = $companionDocs->get($b->user_id . '_' . $nid);
                if ($comp && empty($comp->id_document_path) && empty($comp->id_image)) {
                    $found[$nid] = ['name' => $s->passenger_name, 'national_id' => $nid];
                }
            }
            if ($found) {
                $unverifiedByBooking[$b->id] = array_values($found);
            }
        }
        $totalUnverified = collect($unverifiedByBooking)->flatten(1)->unique('national_id')->count();
        $bookingsWithUnverified = count($unverifiedByBooking);
    @endphp

    <div class="space-y-5" dir="rtl" x-data="{
        filterStatus: 'all',
        showTrackingModal: false,
        showMessageModal: false,
        showAll: false,
        searchQuery: @js(request('search') ?? request('x_search', '')),

        init() {
            // تذكّر خيار إظهار التفاصيل
            try { this.showAll = localStorage.getItem('agBookingsShowAll') === '1'; } catch (e) {}
            this.$watch('showAll', v => { try { localStorage.setItem('agBookingsShowAll', v ? '1' : '0'); } catch (e) {} });

            // قفل تمرير الصفحة الخلفية أثناء فتح أي نافذة
            this.$watch('showTrackingModal', v => lockBody(v ? 1 : -1));
            this.$watch('showMessageModal', v => lockBody(v ? 1 : -1));
        }
    }"
        @keydown.escape.window="showTrackingModal = false; showMessageModal = false">
        {{-- تنبيهات النجاح والخطأ --}}
        @if (session('success') || session('error'))
            <div id="statusModal" class="ab-overlay" style="transition: opacity .25s" dir="rtl">
                <div class="modal-pop ab-modal w-full max-w-sm text-center">
                    @if (session('success'))
                        <div class="ab-status-ico ab-ok">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 mb-1">تمت العملية بنجاح</h3>
                        <p class="text-sm text-slate-600 mb-5 leading-relaxed">{{ session('success') }}</p>
                        <button onclick="closeStatusModal()" class="ab-btn ab-btn-primary w-full">موافق</button>
                    @endif

                    @if (session('error'))
                        <div class="ab-status-ico ab-bad">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </div>
                        <h3 class="text-base font-bold text-slate-900 mb-1">تنبيه</h3>
                        <p class="text-sm text-slate-600 mb-5 leading-relaxed">{{ session('error') }}</p>
                        <button onclick="closeStatusModal()" class="ab-btn ab-btn-danger w-full">إغلاق</button>
                    @endif
                </div>
            </div>

            <script>
                function closeStatusModal() {
                    const modal = document.getElementById('statusModal');
                    if (modal) {
                        modal.style.opacity = '0';
                        setTimeout(() => modal.remove(), 250);
                    }
                }
            </script>
        @endif

        {{-- رأس الصفحة --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">إدارة الحجوزات</h1>
                <p class="mt-1 text-sm text-slate-500">متابعة طلبات المسافرين وحالة الدفع والفواتير.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="ab-stat"><i class="ab-dot bg-emerald-500"></i>{{ $confirmedCount ?? 0 }} مؤكد</span>
                <span class="ab-stat"><i class="ab-dot bg-amber-500"></i>{{ $pendingCount ?? 0 }} معلق</span>
                @if ($totalUnverified > 0)
                    <span class="ab-stat"><i class="ab-dot bg-rose-500"></i>{{ $totalUnverified }} مرافق غير موثق</span>
                @endif
                <span class="hidden lg:block w-px h-6 bg-slate-200 mx-1"></span>
                <button type="button" @click="showTrackingModal = true" class="ab-btn">إرسال رابط الحافلة</button>
                <button type="button" @click="showMessageModal = true" class="ab-btn">إرسال رسالة للعملاء</button>
            </div>
        </div>

        {{-- البحث والفلاتر --}}
        <form method="GET" action="{{ url()->current() }}" id="mainFilterForm" x-ref="mainFilterForm"
            class="ab-card p-3 space-y-3">

            <div class="flex flex-wrap gap-3">
                <div class="flex-1 min-w-[240px] relative">
                    <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" id="mainSearchInput" name="search" x-model="searchQuery"
                        @keydown.enter.prevent="$refs.mainFilterForm.submit()"
                        placeholder="ابحث برقم الحجز، اسم العميل أو رقم الهاتف..." class="ab-input"
                        style="padding-right:2.25rem;padding-left:4.5rem">
                    <button type="submit" class="ab-btn ab-btn-primary absolute left-1.5 top-1/2 -translate-y-1/2"
                        style="padding:.3rem .75rem">بحث</button>
                </div>

                {{-- قائمة الرحلات --}}
                <div class="min-w-[240px] relative" x-data="{
                    open: false,
                    searchTrip: '',
                    selectedId: @js((string) request('trip_id', '')),
                    trips: @js(
    collect([['id' => '', 'title' => 'كل الرحلات', 'scheduled' => false]])
        ->concat(
            $trips->map(
                fn($t) => [
                    'id' => (string) $t->id,
                    'title' => $tripLabel($t),
                    'scheduled' => (bool) $t->recurrence_parent_id,
                ],
            ),
        )
        ->values(),
),
                    get regularTrips() { return this.filteredTrips.filter(t => !t.scheduled); },
                    get scheduledTrips() { return this.filteredTrips.filter(t => t.scheduled); },
                    get selectedTitle() {
                        return (this.trips.find(t => t.id === this.selectedId) || this.trips[0]).title;
                    },
                    get filteredTrips() {
                        const q = this.searchTrip.toLowerCase();
                        return q === '' ? this.trips : this.trips.filter(t => (t.title || '').toLowerCase().includes(q));
                    }
                }" @click.away="open = false">

                    <input type="hidden" name="trip_id" x-ref="hiddenInput" :value="selectedId">

                    <button type="button" @click="open = !open"
                        class="ab-input flex items-center justify-between text-right">
                        <span x-text="selectedTitle" class="truncate"></span>
                        <svg class="w-4 h-4 text-slate-400 shrink-0 mr-2 transition-transform"
                            :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" x-transition style="display: none;"
                        class="absolute right-0 z-50 mt-2 w-full bg-white border border-slate-200 rounded-xl shadow-xl flex flex-col max-h-64 overflow-hidden">
                        <div class="p-2 border-b border-slate-100">
                            <input type="text" x-model="searchTrip" placeholder="ابحث عن رحلة..." @click.stop
                                @keydown.enter.prevent class="ab-input">
                        </div>

                        <div class="p-1.5 overflow-y-auto space-y-0.5 flex-1">
                            <template x-for="trip in regularTrips" :key="trip.id">
                                <button type="button"
                                    @click="selectedId = trip.id; open = false; $nextTick(() => $refs.mainFilterForm.submit())"
                                    class="ab-menu-item rounded-lg flex items-center justify-between"
                                    :class="selectedId === trip.id ? 'is-active' : ''">
                                    <span x-text="trip.title"></span>
                                    <span x-show="selectedId === trip.id" class="text-xs">✓</span>
                                </button>
                            </template>

                            <div x-show="scheduledTrips.length" class="pt-2 mt-2 border-t border-slate-100">
                                <p class="px-3 py-1 text-[11px] font-semibold text-slate-400">الرحلات المجدولة</p>
                            </div>
                            <template x-for="trip in scheduledTrips" :key="trip.id">
                                <button type="button"
                                    @click="selectedId = trip.id; open = false; $nextTick(() => $refs.mainFilterForm.submit())"
                                    class="ab-menu-item rounded-lg flex items-center justify-between"
                                    :class="selectedId === trip.id ? 'is-active' : ''">
                                    <span x-text="trip.title"></span>
                                    <span x-show="selectedId === trip.id" class="text-xs">✓</span>
                                </button>
                            </template>
                            <div x-show="filteredTrips.length === 0" class="text-center text-xs text-slate-400 py-3">
                                لا توجد رحلات مطابقة للبحث
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3">
                {{-- فلتر الحالة --}}
                <div class="ab-tabs">
                    <button type="button" @click="filterStatus = 'all'"
                        :class="filterStatus === 'all' ? 'is-active' : ''" class="ab-tab">الكل</button>
                    <button type="button" @click="filterStatus = 'confirmed'"
                        :class="filterStatus === 'confirmed' ? 'is-active' : ''" class="ab-tab">المؤكدة</button>
                    <button type="button" @click="filterStatus = 'pending'"
                        :class="filterStatus === 'pending' ? 'is-active' : ''" class="ab-tab">بانتظار الدفع</button>
                    <button type="button" @click="filterStatus = 'cancelled'"
                        :class="filterStatus === 'cancelled' ? 'is-active' : ''" class="ab-tab">الملغية</button>
                    <button type="button" @click="filterStatus = 'requestC'"
                        :class="filterStatus === 'requestC' ? 'is-active' : ''" class="ab-tab ab-tab-danger">طلبات
                        الإلغاء</button>
                    <button type="button" @click="filterStatus = 'unverified'"
                        :class="filterStatus === 'unverified' ? 'is-active' : ''"
                        class="ab-tab flex items-center gap-1.5">
                        فيها غير موثقين
                        @if ($bookingsWithUnverified > 0)
                            <span class="ab-count">{{ $bookingsWithUnverified }}</span>
                        @endif
                    </button>
                </div>

                {{-- إظهار / إخفاء التفاصيل لكل الحجوزات --}}
                <label class="flex items-center gap-2 cursor-pointer select-none text-xs font-semibold text-slate-600">
                    <span>إظهار تفاصيل كل الحجوزات</span>
                    <input type="checkbox" x-model="showAll" class="sr-only peer">
                    <span class="ab-switch"></span>
                </label>
            </div>
        </form>

        {{-- ===================== نافذة إرسال رابط الحافلة ===================== --}}
        <template x-teleport="body">
            <div x-show="showTrackingModal" x-transition.opacity.duration.200ms style="display: none;" class="ab-overlay"
                dir="rtl" @click.self="showTrackingModal = false">
                <form method="POST" action="{{ route('agency.trips.send_tracking') }}"
                    onsubmit="return confirm('سيتم إرسال الرابط لكل عملاء الرحلة المؤكدين. متأكد؟');"
                    class="modal-pop ab-modal w-full max-w-md text-right space-y-4">
                    @csrf
                    <div class="ab-modal-head">
                        <h3>إرسال رابط موقع الحافلة</h3>
                        <button type="button" @click="showTrackingModal = false" class="ab-x">✕</button>
                    </div>

                    <div>
                        <label class="ab-label">الرحلة</label>
                        <select name="trip_id" required class="ab-input">
                            <option value="">اختر الرحلة...</option>
                            @foreach ($trips as $t)
                                <option value="{{ $t->id }}" @selected((string) request('trip_id') === (string) $t->id)>{{ $tripLabel($t) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="ab-label">رابط موقع الحافلة</label>
                        <input type="url" name="tracking_url" required dir="ltr" placeholder="https://..."
                            class="ab-input">
                    </div>

                    <div>
                        <label class="ab-label">رسالة إضافية (اختياري)</label>
                        <textarea name="message" rows="3" maxlength="500" class="ab-input"
                            placeholder="مثال: الحافلة انطلقت، تقدر تتابعها من هنا."></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="showTrackingModal = false" class="ab-btn">إلغاء</button>
                        <button type="submit" class="ab-btn ab-btn-primary">إرسال للعملاء</button>
                    </div>
                </form>
            </div>
        </template>

        {{-- ===================== نافذة إرسال رسالة (إيميل) لمسافرين محددين أو كل مسافري رحلة ===================== --}}
        <template x-teleport="body">
            <div x-show="showMessageModal" x-transition.opacity.duration.200ms style="display: none;" class="ab-overlay"
                dir="rtl" @click.self="showMessageModal = false">
                <form method="POST" action="{{ route('agency.trips.send_message') }}" x-data="{
                    tripId: @js((string) request('trip_id', '')),
                    mode: 'all',
                    loading: false,
                    passengers: [],
                    selected: [],
                    search: '',
                    async load() {
                        this.passengers = [];
                        this.selected = [];
                        if (!this.tripId) return;
                        this.loading = true;
                        try {
                            const url = @js(route('agency.trips.passengers', ['trip' => '__ID__'])).replace('__ID__', this.tripId);
                            const r = await fetch(url, { headers: { 'Accept': 'application/json' } });
                            const d = await r.json();
                            this.passengers = d.data || [];
                        } catch (e) { this.passengers = []; }
                        this.loading = false;
                    },
                    get filtered() {
                        const q = this.search.toLowerCase();
                        return this.passengers.filter(p => !q || (p.name || '').toLowerCase().includes(q) || String(p.seat).includes(q));
                    },
                    get withEmail() { return this.passengers.filter(p => p.has_email); },
                    get allSelected() { return this.withEmail.length > 0 && this.selected.length === this.withEmail.length; },
                    toggleAll() {
                        this.selected = this.allSelected ? [] : this.withEmail.map(p => p.seat_id);
                    },
                    get targetCount() {
                        return this.mode === 'all' ? this.withEmail.length : this.selected.length;
                    }
                }"
                    x-init="$watch('showMessageModal', v => { if (v && tripId) load(); });
                    $watch('tripId', () => { if (showMessageModal) load(); });"
                    onsubmit="return confirm('سيتم إرسال الرسالة بالإيميل للمسافرين المحددين. متأكد؟');"
                    class="modal-pop ab-modal w-full max-w-lg text-right space-y-4">
                    @csrf

                    <div class="ab-modal-head">
                        <h3>إرسال رسالة للمسافرين</h3>
                        <button type="button" @click="showMessageModal = false" class="ab-x">✕</button>
                    </div>

                    <div>
                        <label class="ab-label">الرحلة</label>
                        <select name="trip_id" required x-model="tripId" class="ab-input">
                            <option value="">اختر الرحلة...</option>
                            @foreach ($trips as $t)
                                <option value="{{ $t->id }}">{{ $tripLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- نطاق الإرسال --}}
                    <div class="ab-tabs w-full">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="mode" value="all" x-model="mode" class="hidden peer">
                            <div
                                class="ab-tab text-center peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm">
                                كل مسافري الرحلة</div>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="mode" value="selected" x-model="mode" class="hidden peer">
                            <div
                                class="ab-tab text-center peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm">
                                مسافرون محددون</div>
                        </label>
                    </div>

                    {{-- قائمة المسافرين --}}
                    <div x-show="tripId" style="display:none">
                        <p x-show="loading" class="text-xs text-slate-400 text-center py-3">جاري تحميل المسافرين...</p>

                        <div x-show="!loading && passengers.length === 0" class="text-xs text-slate-400 text-center py-3">
                            لا يوجد مسافرون مؤكدون في هذه الرحلة.
                        </div>

                        <div x-show="!loading && passengers.length > 0 && mode === 'selected'" style="display:none"
                            class="border border-slate-200 rounded-xl overflow-hidden">
                            <div class="p-2 bg-slate-50 flex items-center gap-2 border-b border-slate-200">
                                <input type="text" x-model="search" placeholder="ابحث بالاسم أو رقم المقعد..."
                                    @keydown.enter.prevent class="ab-input flex-1">
                                <button type="button" @click="toggleAll()" class="ab-btn"
                                    x-text="allSelected ? 'إلغاء تحديد الكل' : 'تحديد الكل'"></button>
                            </div>

                            <div class="max-h-56 overflow-y-auto divide-y divide-slate-100">
                                <template x-for="p in filtered" :key="p.seat_id">
                                    <label class="flex items-center gap-3 px-3 py-2 text-xs"
                                        :class="p.has_email ? 'cursor-pointer hover:bg-slate-50' : 'opacity-50'">
                                        <input type="checkbox" :value="p.seat_id" x-model="selected"
                                            :disabled="!p.has_email"
                                            class="w-4 h-4 rounded text-blue-600 border-slate-300">
                                        <span class="font-semibold text-slate-800 flex-1" x-text="p.name"></span>
                                        <span class="text-[11px] text-slate-400" x-show="p.owner && p.owner !== p.name"
                                            x-text="'(حجز: ' + p.owner + ')'"></span>
                                        <span class="text-[11px] text-slate-400" x-text="'مقعد ' + p.seat"></span>
                                        <span x-show="!p.has_email" class="ab-badge ab-bad">بدون إيميل</span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        {{-- المحددون يُرسلون كحقول مخفية --}}
                        <template x-if="mode === 'selected'">
                            <div>
                                <template x-for="id in selected" :key="id">
                                    <input type="hidden" name="seat_ids[]" :value="id">
                                </template>
                            </div>
                        </template>

                        <p x-show="!loading && passengers.length > 0" class="text-xs font-semibold text-blue-700 mt-2">
                            سيتم الإرسال إلى: <span x-text="targetCount"></span> مسافر
                            <span class="text-slate-400 font-medium">(من أصل <span
                                    x-text="passengers.length"></span>)</span>
                        </p>
                    </div>

                    <div>
                        <label class="ab-label">عنوان الإيميل</label>
                        <input type="text" name="subject" required maxlength="150"
                            placeholder="مثال: تنبيه مهم بخصوص رحلتكم أو رابط قروب واتساب" class="ab-input">
                    </div>

                    <div>
                        <label class="ab-label">نص الرسالة</label>
                        <textarea name="message" rows="5" required maxlength="2000" class="ab-input"
                            placeholder="اكتب الرسالة التي تريد إرسالها..."></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="showMessageModal = false" class="ab-btn">إلغاء</button>
                        <button type="submit" :disabled="!tripId || targetCount === 0"
                            class="ab-btn ab-btn-primary">إرسال الرسالة</button>
                    </div>
                </form>
            </div>
        </template>

        {{-- ===================== الجدول الرئيسي ===================== --}}
        <div class="ab-card overflow-x-auto">
            <table class="w-full border-collapse min-w-[860px] text-right">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                        <th class="p-3 pr-4">الحجز / العميل</th>
                        <th class="p-3">الرحلة</th>
                        <th class="p-3">المبلغ</th>
                        <th class="p-3">الحالة</th>
                        <th class="p-3 pl-4 text-center">التحكم</th>
                    </tr>
                </thead>

                @forelse($bookings as $booking)
                    @php
                        /*
                        |------------------------------------------------------------------
                        | بيانات الصف
                        |------------------------------------------------------------------
                        */
                        $trip = $booking->trip;
                        $tripPast = $trip?->departure_at && \Carbon\Carbon::parse($trip->departure_at)->isPast();

                        $filterKey = in_array($booking->status, ['confirmed', 'approved'])
                            ? 'confirmed'
                            : ($booking->status === 'requestC'
                                ? 'requestC'
                                : $booking->status);

                        $unverified = $unverifiedByBooking[$booking->id] ?? [];

                        // المقاعد
                        $allSeatNumbers = $booking->bookingSeats
                            ->map(fn($s) => $seatLabel($s))
                            ->filter()
                            ->values()
                            ->all();
                        $totalSeatsCount = count($allSeatNumbers);

                        // الغرف
                        $allRoomsList = [];
                        foreach ($booking->bookingSeats as $i => $seat) {
                            $type = $cleanRoom($seat->room_type);
                            if ($type === '' && !empty($booking->room_type)) {
                                $parts = explode(',', str_replace(['/', '-'], ',', $booking->room_type));
                                $type = strtolower(trim($parts[$i] ?? ($parts[0] ?? '')));
                            }
                            $allRoomsList[] = [
                                'type' => $type,
                                'label' => $roomNamesAr[$type] ?? ($type ?: 'بدون غرفة'),
                            ];
                        }
                        $totalRoomsCount = count($allRoomsList);

                        // خيارات الرحلة
                        $rawRoomOptions = $decode($trip?->room_options);
                        $roomOptions = array_filter(
                            $rawRoomOptions,
                            fn($d) => is_array($d) && (float) ($d['price'] ?? 0) > 0,
                        );
                        $mealOptions = $decode($trip?->meal_options);
                        $mealPackages = $mealOptions['packages'] ?? [];
                        $indiv = $mealOptions['individual'] ?? [];
                        $bfPrice = !empty($indiv['breakfast']['active'])
                            ? (float) ($indiv['breakfast']['price'] ?? 0)
                            : 0;
                        $lnPrice = !empty($indiv['lunch']['active']) ? (float) ($indiv['lunch']['price'] ?? 0) : 0;
                        $dnPrice = !empty($indiv['dinner']['active']) ? (float) ($indiv['dinner']['price'] ?? 0) : 0;
                        $ip = ['bf' => $bfPrice, 'ln' => $lnPrice, 'dn' => $dnPrice];

                        $tripExtraServices = $decode($trip?->extra_services);

                        // بيانات المقاعد للنافذة (Alpine)
                        $seatsData = $booking->bookingSeats
                            ->map(function ($seat) use ($tripExtraServices, $decode, $cleanRoom) {
                                $roomOpts = $decode($seat->room_options);
                                $mealOpts = $decode($seat->meal_options);
                                $savedServices = $decode($seat->extra_services);

                                $pkgName =
                                    $roomOpts['package_name'] ??
                                    ($roomOpts['package']['name'] ?? ($roomOpts['package'] ?? ''));
                                $mealPkgName = $mealOpts['package_key'] ?? ($mealOpts['package_name'] ?? '');

                                $rawRoom = strtolower(trim($seat->room_type ?? ''));
                                $isShared =
                                    !empty($roomOpts['is_shared']) ||
                                    !empty($roomOpts['is_room_shared']) ||
                                    str_contains($rawRoom, 'shared') ||
                                    str_contains($rawRoom, 'مشتركة');

                                $matchedRoomKey = 'double';
                                if (str_contains($rawRoom, 'single') || str_contains($rawRoom, 'فردية')) {
                                    $matchedRoomKey = 'single';
                                } elseif (str_contains($rawRoom, 'double') || str_contains($rawRoom, 'ثنائية')) {
                                    $matchedRoomKey = 'double';
                                } elseif (str_contains($rawRoom, 'triple') || str_contains($rawRoom, 'ثلاثية')) {
                                    $matchedRoomKey = 'triple';
                                } elseif (str_contains($rawRoom, 'quad') || str_contains($rawRoom, 'رباعية')) {
                                    $matchedRoomKey = 'quad';
                                } elseif (str_contains($rawRoom, 'additional') || str_contains($rawRoom, 'إضافي')) {
                                    $matchedRoomKey = 'additional';
                                } elseif (
                                    in_array($cleanRoom($rawRoom), ['single', 'double', 'triple', 'quad', 'additional'])
                                ) {
                                    $matchedRoomKey = $cleanRoom($rawRoom);
                                }

                                $available = !empty($tripExtraServices) ? $tripExtraServices : $savedServices;
                                $services = [];
                                foreach ($available as $srv) {
                                    $name = trim($srv['name'] ?? '');
                                    $selected = collect($savedServices)->contains(
                                        fn($saved) => isset($saved['name']) && trim($saved['name']) === $name,
                                    );
                                    $services[] = [
                                        'name' => $name,
                                        'selected' => $selected,
                                        'price' => (float) ($srv['price'] ?? 0),
                                    ];
                                }

                                return [
                                    'id' => $seat->id,
                                    'room_type' => $matchedRoomKey,
                                    'room_package' => trim($pkgName),
                                    'is_shared' => (bool) $isShared,
                                    'meal_pkg' => trim($mealPkgName),
                                    'bf' => (bool) $seat->with_breakfast,
                                    'ln' => (bool) $seat->with_lunch,
                                    'dn' => (bool) $seat->with_dinner,
                                    'services' => $services,
                                ];
                            })
                            ->values()
                            ->toArray();

                        // أسعار الغرف وباقاتها
                        $rp = [];
                        $rpd = [];
                        foreach ($roomOptions as $roomKey => $roomDetails) {
                            $rk = strtolower(trim($roomKey));
                            $rp[$rk] = (float) ($roomDetails['price'] ?? 0);
                            $rpd[$rk] = collect($roomDetails['packages'] ?? [])
                                ->map(
                                    fn($p) => [
                                        'name' => trim($p['name'] ?? ''),
                                        'price' => (float) ($p['price'] ?? 0),
                                        'meals' => [
                                            'breakfast' => (bool) ($p['meals']['breakfast'] ?? false),
                                            'lunch' => (bool) ($p['meals']['lunch'] ?? false),
                                            'dinner' => (bool) ($p['meals']['dinner'] ?? false),
                                        ],
                                    ],
                                )
                                ->values()
                                ->all();
                        }

                        // أسعار باقات الوجبات
                        $mp = ['' => 0];
                        if (is_array($mealPackages)) {
                            foreach ($mealPackages as $key => $val) {
                                if (is_array($val)) {
                                    $mp[trim($val['name'] ?? $key)] = (float) ($val['price'] ?? 0);
                                } else {
                                    $mp[trim($key)] = (float) $val;
                                }
                            }
                        }
                        foreach ($booking->bookingSeats as $s) {
                            $mOpts = $decode($s->meal_options);
                            $mName = trim($mOpts['package_key'] ?? ($mOpts['package_name'] ?? ''));
                            if ($mName !== '' && !isset($mp[$mName])) {
                                $mp[$mName] = (float) ($mOpts['package_price'] ?? ($mOpts['price'] ?? 0));
                            }
                        }

                        $packageLabels = [
                            'bf' => '🥐 باقة الفطور',
                            'ln' => '🍲 باقة الغداء',
                            'dn' => '🍖 باقة العشاء',
                            'bf_dn' => '🥐🍖 فطور وعشاء',
                            'bf_ln' => '🥐🍲 فطور وغداء',
                            'ln_dn' => '🍲🍖 غداء وعشاء',
                            'full' => '✨ وجبات كاملة',
                            'all' => '✨ وجبات كاملة',
                            'bf_ln_dn' => '✨ وجبات كاملة',
                        ];
                        $uiMealPackages = array_filter($mp, fn($k) => $k !== '', ARRAY_FILTER_USE_KEY);

                        // تجميع المقاعد الإضافية تحت صاحبها
                        $groupedSeats = [];
                        $lastMainIndex = null;
                        foreach ($booking->bookingSeats as $index => $seat) {
                            $isAdditional = in_array($cleanRoom($seat->room_type), [
                                'additional',
                                'مقعد إضافي',
                                'إضافي',
                            ]);
                            if (!$isAdditional || $lastMainIndex === null) {
                                $groupedSeats[$index] = [
                                    'main' => ['seat' => $seat, 'index' => $index],
                                    'additional' => [],
                                ];
                                $lastMainIndex = $index;
                            } else {
                                $groupedSeats[$lastMainIndex]['additional'][] = ['seat' => $seat, 'index' => $index];
                            }
                        }

                        /*
                        |------------------------------------------------------------------
                        | حساب السعر لكل مقعد (نفس منطق الحساب الحي في النافذة)
                        | - المقعد الإضافي والغرفة المشتركة: يدفع سعر المقعد المنفرد
                        | - الغرف العادية: (عدد الغرف المطلوبة × سعر الغرفة) موزعة على ركابها
                        | - باقة الغرفة + الوجبات + الخدمات الإضافية المختارة
                        |------------------------------------------------------------------
                        */
                        $capacities = ['single' => 1, 'double' => 2, 'triple' => 3, 'quad' => 4];
                        $standalone = (float) ($trip->price ?? 0);
                        $indivMap = [
                            'bf' => ['breakfast', $bfPrice, 'فطور'],
                            'ln' => ['lunch', $lnPrice, 'غداء'],
                            'dn' => ['dinner', $dnPrice, 'عشاء'],
                        ];
                        $seatLines = [];
                        $roomGroups = [];

                        foreach ($seatsData as $i => $sd) {
                            $rType = $sd['room_type'];
                            $solo = $rType === 'additional' || $sd['is_shared'];
                            $line = ['base' => 0.0, 'room' => 0.0, 'extras' => []];

                            if ($solo) {
                                $line['base'] += $standalone;
                            } elseif (isset($capacities[$rType])) {
                                $roomGroups[$rType][] = $i;
                            }

                            if ($rType !== 'additional') {
                                $pkg =
                                    $sd['room_package'] !== ''
                                        ? collect($rpd[$rType] ?? [])->firstWhere('name', $sd['room_package'])
                                        : null;
                                if ($pkg) {
                                    $line['base'] += (float) $pkg['price'];
                                }
                                $pkgMeals = $pkg['meals'] ?? [];

                                if ($sd['meal_pkg'] !== '' && isset($mp[$sd['meal_pkg']])) {
                                    $line['base'] += (float) $mp[$sd['meal_pkg']];
                                } else {
                                    foreach ($indivMap as $k => [$mk, $mPrice, $mLbl]) {
                                        if ($sd[$k] && empty($pkgMeals[$mk])) {
                                            $line['base'] += $mPrice;
                                        }
                                    }
                                }

                                foreach ($sd['services'] as $srv) {
                                    if (!empty($srv['selected'])) {
                                        $line['base'] += (float) $srv['price'];
                                        $line['extras'][] =
                                            'مع ' .
                                            $srv['name'] .
                                            ' (' .
                                            number_format((float) $srv['price'], 2) .
                                            ' ريال)';
                                    }
                                }
                            }
                            $seatLines[$i] = $line;
                        }

                        foreach ($roomGroups as $type => $idxs) {
                            $units = $roomPricePerPerson ? count($idxs) : ceil(count($idxs) / $capacities[$type]);
                            $roomTotal = $units * ($rp[$type] ?? 0);
                            foreach ($idxs as $i) {
                                $seatLines[$i]['room'] = $roomTotal / count($idxs);
                            }
                        }

                        // المبلغ المحفوظ في الحجز هو المرجع؛ الحساب يُستخدم فقط لتوزيعه على المقاعد
                        $commission = (float) ($booking->platform_commission ?? 0);
                        $agencyAmt = (float) ($booking->agency_amount ?? 0);
                        $totalAmt = (float) ($booking->total_amount ?? 0);

                        // agency_amount مخزّن بعد خصم العمولة، فنرجّعها للحصول على سعر العميل الأصلي
                        // وإلا نعتمد total_amount (حجوزات الوكالة)، وآخر خيار net + عمولة + مدفوع
                        $savedGross =
                            $agencyAmt > 0
                                ? $agencyAmt + $commission
                                : ($totalAmt > 0
                                    ? $totalAmt
                                    : (float) ($booking->net_amount ?? 0) +
                                        $commission +
                                        (float) ($booking->cash_paid ?? 0));
                        $computedGross = collect($seatLines)->sum(fn($l) => $l['base'] + $l['room']);
                        $grossTotal = $savedGross > 0 ? $savedGross : $computedGross;
                        if ($savedGross > 0 && abs($savedGross - $computedGross) > 0.005 && count($seatLines) > 0) {
                            $cnt = count($seatLines);
                            foreach ($seatLines as $i => $l) {
                                $share = $computedGross > 0 ? ($l['base'] + $l['room']) / $computedGross : 1 / $cnt;
                                $seatLines[$i]['base'] = 0.0;
                                $seatLines[$i]['room'] = $savedGross * $share;
                            }
                        }

                        // الأرصدة (المدفوعات)
                        $vatAmount = (float) ($booking->vat_amount ?? 0);

                        // المدفوعات الإضافية المسددة (فواتير ميسر الإضافية)
                        $paidExtras = ($booking->extraCharges ?? collect())->where('status', 'paid');
                        $extraPaidTotal = (float) $paidExtras->sum('amount');

                        $totalWithVat = $grossTotal + $extraPaidTotal + $vatAmount;

                        $refunds = $booking->refunds->where('status', 'completed');
                        $refundsTotal = (float) $refunds->sum('amount');
                        $reducedTotal = (float) $refunds->where('type', 'price_reduction')->sum('amount');

                        $paymentRows = [];
                        $payments = method_exists($booking, 'payments') ? $booking->payments : collect();
                        if ($payments->count() > 0) {
                            foreach ($payments as $p) {
                                $paymentRows[] = [
                                    'id' => $p->id,
                                    'by' => $p->created_by_name ?? 'المدير',
                                    'date' => $p->created_at,
                                    'notes' => $p->notes ?? '',
                                    'method' => $payLabel($p->method ?? ($p->payment_method ?? '')),
                                    'ref' => $p->reference ?? ($p->transaction_id ?? null),
                                    'amount' => (float) $p->amount,
                                ];
                            }
                        } elseif (in_array($booking->payment_status, ['paid', 'paidof'])) {
                            $paymentRows[] = [
                                'id' => $booking->id,
                                'by' => 'المدير',
                                'date' => $booking->updated_at ?? $booking->created_at,
                                'notes' => $booking->payment_status === 'paidof' ? 'دفع وكالة' : '',
                                'method' => $payLabel($booking->payment_method),
                                'amount' => $totalWithVat - $extraPaidTotal + $reducedTotal,
                            ];
                        } elseif ((float) ($booking->cash_paid ?? 0) + $refundsTotal > 0) {
                            $paymentRows[] = [
                                'id' => $booking->id,
                                'by' => 'المدير',
                                'date' => $booking->updated_at ?? $booking->created_at,
                                'notes' => '',
                                'method' => 'نقد',
                                'amount' => (float) $booking->cash_paid + $refundsTotal,
                            ];
                        }
                        foreach ($paidExtras as $ex) {
                            $isCash = ($ex->paid_method ?? '') === 'cash';
                            $paymentRows[] = [
                                'id' => 'E' . $ex->id,
                                'by' => $isCash ? 'استلام نقدي' : 'دفع إلكتروني',
                                'date' => $ex->paid_at ?? $ex->updated_at,
                                'notes' => 'دفعة إضافية: ' . $ex->description,
                                'ref' => $ex->transaction_id ?? null,
                                'method' => $isCash ? 'نقد' : 'بطاقة',
                                'amount' => (float) $ex->amount,
                            ];
                        }

                        // الكاش الحر (غير المرتبط بفاتورة إضافية؛ المرتبطة محسوبة أعلاه)
                        foreach ($booking->cashReceipts->whereNull('extra_charge_id') as $cr) {
                            $paymentRows[] = [
                                'id' => $cr->receipt_no,
                                'by' => $cr->received_by,
                                'date' => $cr->received_at,
                                'notes' => $cr->note ?? '',
                                'method' => 'نقد',
                                'amount' => (float) $cr->amount,
                            ];
                        }

                        foreach ($refunds as $rf) {
                            $paymentRows[] = [
                                'id' => $rf->refund_no,
                                'by' => $rf->created_by_name,
                                'date' => $rf->created_at,
                                'notes' => '↩️ مرتجع: ' . $rf->reason,
                                'method' => $payLabel($rf->method),
                                'amount' => -(float) $rf->amount,
                                'is_cash' => false,
                                'refund_id' => $rf->id,
                                'refund_type' => $rf->type,
                            ];
                        }

                        // تمييز الدفعات النقدية (لها سند قبض بنفس شكل الفاتورة)
                        $paymentRows = array_map(fn($r) => $r + ['is_cash' => $r['method'] === 'نقد'], $paymentRows);

                        $paidAmount = collect($paymentRows)->sum('amount');
                        $remainingAmount = max(0, $totalWithVat - $paidAmount);
                        $closed = $booking->status === 'cancelled' || $booking->payment_status === 'refunded';

                        // بيانات الرحلة لسند القبض (عدّل أسماء الأعمدة حسب جدول الرحلات عندك)
                        $dep = $trip?->departure_at ? \Carbon\Carbon::parse($trip->departure_at) : null;
                        $retRaw = $trip->return_at ?? ($trip->return_date ?? null);
                        $ret = $retRaw ? \Carbon\Carbon::parse($retRaw) : null;
                        $timeOf = fn($d) => $d && $d->format('H:i') !== '00:00' ? $d->format('H:i') : '-';
                        $tripDays = $trip->duration_days ?? null;
                        $tripNights = $trip->duration_nights ?? ($tripDays ? max(0, $tripDays - 1) : null);

                        $mealFlags = ['bf' => false, 'ln' => false, 'dn' => false];
                        foreach ($seatsData as $sd) {
                            foreach (['bf', 'ln', 'dn'] as $k) {
                                if ($sd[$k]) {
                                    $mealFlags[$k] = true;
                                }
                            }
                            $pk = strtolower($sd['meal_pkg']);
                            if (in_array($pk, ['full', 'all'])) {
                                $mealFlags = ['bf' => true, 'ln' => true, 'dn' => true];
                            } else {
                                foreach (explode('_', $pk) as $part) {
                                    if (isset($mealFlags[$part])) {
                                        $mealFlags[$part] = true;
                                    }
                                }
                            }
                        }
                        $mealNames = ['bf' => 'فطور', 'ln' => 'غداء', 'dn' => 'عشاء'];
                        $mealsOn = array_keys(array_filter($mealFlags));
                        $mealText =
                            count($mealsOn) === 3
                                ? 'شامل'
                                : (count($mealsOn)
                                    ? implode('، ', array_map(fn($k) => $mealNames[$k], $mealsOn))
                                    : 'بدون');

                        $isMale = fn($s) => in_array(
                            strtolower((string) ($s->passenger_gender ?? ($s->gender ?? ''))),
                            ['male', 'm', 'ذكر'],
                        );
                        $isFemale = fn($s) => in_array(
                            strtolower((string) ($s->passenger_gender ?? ($s->gender ?? ''))),
                            ['female', 'f', 'أنثى', 'انثى'],
                        );
                        $menCount = $booking->bookingSeats->filter($isMale)->count();
                        $womenCount = $booking->bookingSeats->filter($isFemale)->count();
                        $mainPassengers = collect($seatsData)->where('room_type', '!=', 'additional')->count();
                        $hasSharedSeat = collect($seatsData)->contains('is_shared', true);

                        $agencyObj = $booking->agency ?? $trip?->agency;
                        $licenseNo = trim((string) ($agencyObj->license_number ?? ''));
                        $crNo = trim((string) ($agencyObj->commercial_id ?? ($agencyObj->commercial_register ?? '')));
                        $agName = $agencyObj->name ?? ($trip->agency_name ?? 'وكالة السفر');
                        $agencyLogo = null;
                        if (!empty($agencyObj?->iconA)) {
                            $agencyLogo = str_starts_with($agencyObj->iconA, 'http')
                                ? $agencyObj->iconA
                                : asset(
                                    str_starts_with($agencyObj->iconA, 'storage/')
                                        ? $agencyObj->iconA
                                        : 'storage/' . $agencyObj->iconA,
                                );
                        }

                        // ---- شارات الحالة (ألوان موحّدة: ok / warn / bad / mute) ----
                        if (in_array($booking->status, ['confirmed', 'approved'])) {
                            $stBadge = ['تم التأكيد', 'ok'];
                        } elseif ($booking->status == 'cancelled') {
                            $stBadge = ['حجز ملغي', 'bad'];
                        } elseif ($booking->status == 'completed' || $tripPast) {
                            $stBadge = ['تمت الرحلة', 'ok'];
                        } elseif ($booking->status == 'requestC') {
                            $stBadge = ['طلب إلغاء', 'bad'];
                        } else {
                            $stBadge = ['قيد المراجعة', 'warn'];
                        }
                        $payBadge = match ($booking->payment_status) {
                            'paid' => ['تم الدفع', 'ok'],
                            'paidof' => ['دفع وكالة', 'warn'],
                            'failed' => ['فشل الدفع', 'bad'],
                            'partial' => ['دفع جزئي', 'warn'],
                            'unpaid' => ['غير مدفوع', 'mute'],
                            'refunded' => ['تم الرد', 'mute'],
                            default => ['مراجعة الدفع', 'warn'],
                        };

                        // ---- مستلم الإيميل: صاحب الحجز (مقعد رئيسي واحد حتى لا تتكرر الرسالة) ----
                        $emailSeat =
                            $booking->bookingSeats->first(
                                fn($s) => empty($s->parent_seat_id) && $cleanRoom($s->room_type) !== 'additional',
                            ) ?? $booking->bookingSeats->first();
                        $emailSeatId = $emailSeat?->id;

                        $openMod = $booking->modificationRequests->first(fn($m) => isset($modLabels[$m->status]));
                    @endphp

                    {{--
                        كل حجز = tbody مستقل فيه صفّان: الصف الرئيسي (مختصر) + صف التفاصيل (يُفتح بزر السهم أو من مفتاح "إظهار تفاصيل كل الحجوزات").
                        modal   = النافذة الظاهرة الآن (edit | invoice | cash | action | email | refund | ticket | sale | null)
                        mounted = النوافذ التي تم رسمها (تُرسم عند أول فتح فقط)
                    --}}
                    <tbody class="border-b border-slate-100 last:border-b-0" x-show="visible"
                        @keydown.escape.window="modal && close()" x-data="{
                            open: false,
                            modal: null,
                            mounted: { edit: false, invoice: false, cash: false, action: false, email: false, refund: false, ticket: false, sale: false },
                            blank() { return { edit: false, invoice: false, cash: false, action: false, email: false, refund: false, ticket: false, sale: false }; },
                            refund: { type: 'price_reduction', amount: '', method: 'cash', reference: '', reason: '', notes: '', seat: '', key: '', busy: false, msg: '', done: null },
                            openRefund() {
                                this.refund = { type: 'price_reduction', amount: '', method: 'cash', reference: '', reason: '', notes: '', seat: '', key: (crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random()), busy: false, msg: '', done: null };
                                this.showActions = false;
                                this.go('refund');
                            },
                            close() {
                                const reload = !!(this.refund && this.refund.done);
                                this.modal = null;
                                clearTimeout(this._t);
                                this._t = setTimeout(() => {
                                    this.mounted = this.blank();
                                    this.cashRc = null;
                                    if (reload) location.reload();
                                }, 300);
                            },
                            _t: null,
                            cashRc: null,
                            showActions: false,
                            menuTop: 0,
                            menuLeft: 0,
                            menuBottom: null,
                            menuMax: 400,
                            actionModal: null,
                            actionBusy: false,
                            smsBody: '',
                            waBody: '',
                            creditAmount: 0,
                            pointsAmount: 0,
                            customerLink: '',
                            actionMsg: '',
                            status: @js($booking->status),
                            filterKey: @js($filterKey),
                            hasUnverified: @js(count($unverified) > 0),
                            haystack: @js(strtolower($booking->id . ' ' . ($booking->customer_name ?? '') . ' ' . ($booking->customer_phone ?? ''))),
                            get visible() {
                                if (this.status === 'locked') return false;
                                const statusOk = filterStatus === 'all' ||
                                    (filterStatus === 'unverified' ? this.hasUnverified : filterStatus === this.filterKey);
                                const q = (searchQuery || '').toLowerCase();
                                return statusOk && (!q || this.haystack.includes(q));
                            },
                            init() {
                                this.$watch('modal', (v, o) => {
                                    if (v && !o) lockBody(1);
                                    else if (!v && o) lockBody(-1);
                                });
                            },
                            go(name) {
                                clearTimeout(this._t);
                                this.mounted[name] = true;
                                this.$nextTick(() => { this.modal = name; });
                            },
                            openAction(type) {
                                this.actionModal = type;
                                this.actionMsg = '';
                                this.customerLink = '';
                                this.showActions = false;
                                this.go('action');
                            }
                        }">

                        {{-- ================= الصف الرئيسي (مختصر) ================= --}}
                        <tr
                            class="transition-colors {{ $booking->status === 'requestC' ? 'bg-rose-50/50' : 'hover:bg-slate-50/60' }}">

                            {{-- الحجز / العميل --}}
                            <td class="p-3 pr-4 align-top">
                                <div class="flex items-start gap-3">
                                    <button type="button" @click="open = !open"
                                        class="ab-btn ab-icon-btn mt-0.5 shrink-0"
                                        :title="(open || showAll) ? 'إخفاء التفاصيل' : 'عرض التفاصيل'">
                                        <svg class="w-4 h-4 transition-transform"
                                            :class="(open || showAll) ? 'rotate-180' : ''" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-slate-900">BK-{{ $booking->id }}</p>
                                        <p class="text-xs text-slate-600 truncate max-w-[180px]">
                                            {{ $booking->customer_name }}</p>
                                        @if ($booking->customer_phone)
                                            <p class="text-[11px] text-slate-400" dir="ltr"
                                                style="text-align:right">{{ $booking->customer_phone }}</p>
                                        @endif
                                        @if (count($unverified) > 0)
                                            <button type="button" @click="open = true" class="ab-badge ab-bad mt-1.5">
                                                {{ count($unverified) }}
                                                {{ count($unverified) === 1 ? 'مرافق غير موثق' : 'مرافقين غير موثقين' }}
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- الرحلة --}}
                            <td class="p-3 align-top">
                                @if ($trip?->recurrence_parent_id)
                                    <p class="text-sm font-semibold text-slate-800">
                                        {{ $trip->recurrenceParent?->title ?? $trip->title }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        {{ \Carbon\Carbon::parse($trip->departure_at)->locale('ar')->translatedFormat('l d/m/Y — h:i A') }}
                                    </p>
                                    <span class="ab-badge ab-mute mt-1.5">رحلة مجدولة</span>
                                @else
                                    <p class="text-sm font-semibold text-slate-800">{{ $trip->title ?? 'رحلة غير محددة' }}
                                    </p>
                                    @if ($dep)
                                        <p class="text-xs text-slate-500 mt-0.5">{{ $dep->format('Y-m-d') }}</p>
                                    @endif
                                @endif
                            </td>

                            {{-- المبلغ --}}
                            <td class="p-3 align-top">
                                <p class="text-sm font-bold text-slate-900">{{ number_format($totalWithVat, 2) }} <span
                                        class="text-[11px] font-medium text-slate-400">ر.س</span></p>
                                @if (!$closed)
                                    @if ($remainingAmount > 0.009)
                                        <p class="text-xs font-semibold mt-0.5" style="color:var(--ab-bad)">متبقي
                                            {{ number_format($remainingAmount, 2) }}</p>
                                    @else
                                        <p class="text-xs font-semibold mt-0.5" style="color:var(--ab-ok)">مسدد بالكامل
                                        </p>
                                    @endif
                                @endif
                            </td>

                            {{-- الحالة + الدفع --}}
                            <td class="p-3 align-top">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span
                                        class="ab-badge ab-{{ $stBadge[1] }} {{ $booking->status === 'requestC' ? 'animate-pulse' : '' }}"><i
                                            class="ab-dot"></i>{{ $stBadge[0] }}</span>
                                    <span class="ab-badge ab-{{ $payBadge[1] }}"><i
                                            class="ab-dot"></i>{{ $payBadge[0] }}</span>
                                </div>
                            </td>

                            {{-- التحكم --}}
                            <td class="p-3 pl-4 align-top">
                                <div class="flex justify-center items-center gap-1.5">
                                    <button type="button" @click="go('edit')" title="تعديل الحجز"
                                        class="ab-btn ab-btn-primary ab-icon-btn">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15H9v-2.8l8.6-8.6z" />
                                        </svg>
                                    </button>

                                    <button type="button" @click="go('invoice')" title="فاتورة / سند قبض / طباعة"
                                        class="ab-btn ab-icon-btn">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                                        </svg>
                                    </button>

                                    <button type="button"
    @click="
        const r = $el.getBoundingClientRect();
        const vh = window.innerHeight;
        const below = vh - r.bottom - 12;
        const above = r.top - 12;
        const up = below < 340 && above > below;
        menuMax = Math.max(160, up ? above : below);
        menuTop = up ? null : r.bottom + 4;
        menuBottom = up ? vh - r.top + 4 : null;
        menuLeft = Math.min(Math.max(8, r.left), window.innerWidth - 224);
        showActions = !showActions
    "
    class="ab-btn" title="المزيد">
    المزيد
    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
    </svg>
</button>

                                    {{-- قائمة المزيد --}}
                                    <div x-show="showActions" x-transition @click.outside="showActions=false"
    @scroll.window.capture="if (showActions && !$event.target.closest?.('.ab-menu')) showActions = false"
    @resize.window="showActions = false"
    :style="(menuTop !== null ? 'top:' + menuTop + 'px;' : 'bottom:' + menuBottom + 'px;') + 'left:' + menuLeft + 'px;max-height:' + menuMax + 'px'"
    style="display:none"
    class="ab-menu fixed z-[60] w-52 text-right overflow-y-auto">

                                        <p class="ab-menu-title">تواصل مع العميل</p>
                                        <button type="button" class="ab-menu-item" @click="openAction('sms')">إرسال
                                            SMS</button>
                                        <button type="button" class="ab-menu-item"
                                            @click="openAction('whatsapp')">مشاركة واتساب</button>
                                        @if ($emailSeatId && $trip)
                                            <button type="button" class="ab-menu-item"
                                                @click="showActions = false; go('email')">إرسال إيميل</button>
                                        @endif
                                        <button type="button" class="ab-menu-item" @click="openAction('link')">رابط
                                            الزبون</button>

                                        <p class="ab-menu-title">المالية</p>
                                        <button type="button" class="ab-menu-item" @click="openAction('credit')">إضافة
                                            رصيد</button>
                                        <button type="button" class="ab-menu-item" @click="openAction('points')">صرف
                                            نقاط</button>
                                        @if (!$closed)
                                            <button type="button" class="ab-menu-item" @click="openRefund()">استرجاع
                                                مبلغ للعميل</button>
                                        @endif

                                        <p class="ab-menu-title">المستندات</p>
                                        <button type="button" class="ab-menu-item"
                                            @click="showActions = false; go('ticket')">طباعة التذكرة</button>
                                        <button type="button" class="ab-menu-item"
                                            @click="showActions = false; go('sale')">طباعة فاتورة مبيعات</button>

                                        <div class="h-px bg-slate-100 my-1"></div>
                                        <form action="{{ route('agency.bookings.cancel', $booking->id) }}" method="POST"
                                            onsubmit="return confirm('هل أنت متأكد من إلغاء هذا الحجز؟');">
                                            @csrf
                                            <button type="submit" class="ab-menu-item ab-menu-danger">إلغاء
                                                الحجز</button>
                                        </form>
                                    </div>
                                </div>

                                {{-- ===================== نافذة الإجراءات (SMS / واتساب / رابط / رصيد / نقاط) ===================== --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'action'" x-transition.opacity.duration.200ms
                                        style="display:none" class="ab-overlay" dir="rtl" @click.self="close()">
                                        <template x-if="mounted.action">
                                            <div class="modal-pop ab-modal w-full max-w-md text-right space-y-3"
                                                @click.stop>
                                                <div class="ab-modal-head">
                                                    <h3
                                                        x-text="{
                                                        sms: 'إرسال SMS',
                                                        whatsapp: 'مشاركة واتساب',
                                                        link: 'رابط الزبون',
                                                        credit: 'إضافة رصيد للوكالة',
                                                        points: 'صرف نقاط'
                                                    }[actionModal]">
                                                    </h3>
                                                    <button type="button" @click="close()" class="ab-x">✕</button>
                                                </div>
                                                <p class="text-xs text-slate-500">{{ $booking->customer_name }} —
                                                    {{ $booking->customer_phone }}</p>
                                                <p class="text-xs font-semibold" style="color:var(--ab-bad)"
                                                    x-text="actionMsg"></p>
                                                <template x-if="actionModal==='sms'">
                                                    <textarea x-model="smsBody" class="ab-input" rows="3" placeholder="نص الرسالة"></textarea>
                                                </template>
                                                <template x-if="actionModal==='whatsapp'">
                                                    <textarea x-model="waBody" class="ab-input" rows="3" placeholder="تفاصيل الحجز + رابط الزبون"></textarea>
                                                </template>
                                                <template x-if="actionModal==='credit'">
                                                    <input type="number" min="0.01" step="0.01"
                                                        x-model.number="creditAmount" class="ab-input"
                                                        placeholder="المبلغ">
                                                </template>
                                                <template x-if="actionModal==='points'">
                                                    <input type="number" min="1" x-model.number="pointsAmount"
                                                        class="ab-input" placeholder="عدد النقاط">
                                                </template>
                                                <p x-show="customerLink"
                                                    class="text-[11px] break-all bg-slate-50 border border-slate-200 p-2 rounded-lg"
                                                    x-text="customerLink"></p>
                                                <div class="flex gap-2 pt-1">
                                                    <button type="button" :disabled="actionBusy"
                                                        class="ab-btn ab-btn-primary flex-1"
                                                        @click="runBookingAction($data, {{ $booking->id }}, @js($booking->customer_phone), @js($booking->customer_name))">تنفيذ</button>
                                                    <button type="button" class="ab-btn" @click="close()">إغلاق</button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- ===================== نافذة إرسال إيميل لهذا الحجز ===================== --}}
                                @if ($emailSeatId && $trip)
                                    <template x-teleport="body">
                                        <div x-show="modal === 'email'" x-transition.opacity.duration.200ms
                                            style="display:none" class="ab-overlay" dir="rtl"
                                            @click.self="close()">
                                            <template x-if="mounted.email">
                                                <form method="POST" action="{{ route('agency.trips.send_message') }}"
                                                    x-data="{ subject: '', message: '' }"
                                                    onsubmit="return confirm('سيتم إرسال الرسالة بالإيميل لصاحب الحجز BK-{{ $booking->id }}. متأكد؟');"
                                                    class="modal-pop ab-modal w-full max-w-md text-right space-y-4"
                                                    @click.stop>
                                                    @csrf
                                                    <input type="hidden" name="trip_id" value="{{ $trip->id }}">
                                                    <input type="hidden" name="mode" value="selected">
                                                    <input type="hidden" name="seat_ids[]" value="{{ $emailSeatId }}">

                                                    <div class="ab-modal-head">
                                                        <h3>إرسال إيميل — BK-{{ $booking->id }}</h3>
                                                        <button type="button" @click="close()" class="ab-x">✕</button>
                                                    </div>

                                                    <div
                                                        class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs">
                                                        <p class="text-slate-400 mb-0.5">المستلم</p>
                                                        <p class="font-semibold text-slate-800">
                                                            {{ $booking->customer_name }}</p>
                                                        <p class="text-slate-500 mt-0.5">{{ $trip->title }}</p>
                                                    </div>

                                                    <div>
                                                        <label class="ab-label">عنوان الإيميل</label>
                                                        <input type="text" name="subject" x-model="subject" required
                                                            maxlength="150" placeholder="مثال: تنبيه مهم بخصوص حجزكم"
                                                            class="ab-input">
                                                    </div>

                                                    <div>
                                                        <label class="ab-label">نص الرسالة</label>
                                                        <textarea name="message" x-model="message" rows="5" required maxlength="2000" class="ab-input"
                                                            placeholder="اكتب الرسالة التي تريد إرسالها..."></textarea>
                                                    </div>

                                                    <div class="flex justify-end gap-2 pt-1">
                                                        <button type="button" @click="close()"
                                                            class="ab-btn">إلغاء</button>
                                                        <button type="submit"
                                                            :disabled="!subject.trim() || !message.trim()"
                                                            class="ab-btn ab-btn-primary">إرسال الإيميل</button>
                                                    </div>
                                                </form>
                                            </template>
                                        </div>
                                    </template>
                                @endif

                                {{-- ===================== نافذة الفاتورة ===================== --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'invoice'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay top text-right"
                                        dir="rtl">
                                        <template x-if="mounted.invoice">
                                            <div class="modal-pop max-w-4xl w-full mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-bold text-sm">فاتورة رقم
                                                        R{{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('receipt-{{ $booking->id }}')"
                                                            class="ab-btn ab-btn-primary">طباعة</button>
                                                        <button type="button" @click="close()" class="ab-btn">إغلاق
                                                            ✕</button>
                                                    </div>
                                                </div>

                                                <div class="rc" id="receipt-{{ $booking->id }}">
                                                    {{-- رأس السند --}}
                                                    <table class="rc-head">
                                                        <tr>
                                                            <td class="rc-head-contact">
                                                                @if (!empty($agencyObj?->phone))
                                                                    <div>أرقام التواصل: <span
                                                                            dir="ltr">{{ $agencyObj->phone }}</span>
                                                                    </div>
                                                                @endif
                                                                @if (!empty($agencyObj?->email))
                                                                    <div dir="ltr">{{ $agencyObj->email }}</div>
                                                                @endif
                                                                @if (!empty($agencyObj?->address))
                                                                    <div>{{ $agencyObj->address }}</div>
                                                                @endif
                                                            </td>
                                                            <td class="rc-head-agency">
                                                                @if ($agencyLogo)
                                                                    <img src="{{ $agencyLogo }}" alt=""
                                                                        class="rc-logo">
                                                                @endif
                                                                <div class="rc-agency-name">{{ $agName }}</div>
                                                                @if ($licenseNo)
                                                                    <div class="rc-small">رقم الترخيص: {{ $licenseNo }}
                                                                    </div>
                                                                @endif
                                                                @if ($crNo)
                                                                    <div class="rc-small">السجل التجاري:
                                                                        {{ $crNo }}</div>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    <div class="rc-title">فاتورة</div>

                                                    <table class="rc-meta">
                                                        <tr>
                                                            <td style="text-align:right">رقم فاتورة
                                                                <b>R{{ $booking->id }}</b>
                                                            </td>
                                                            <td style="text-align:center">أنشئ بواسطة المدير</td>
                                                            <td style="text-align:left">
                                                                تاريخ الإنشاء
                                                                <b>{{ $booking->created_at?->format('d/m/Y') }}</b>
                                                                @if ($hijri($booking->created_at))
                                                                    <br>{{ $hijri($booking->created_at) }}
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    {{-- بيانات العميل والرحلة --}}
                                                    <table>
                                                        <tr>
                                                            <th style="width:14%">السيد/السيدة</th>
                                                            <td colspan="3">{{ $booking->customer_name }}</td>
                                                            <th style="width:12%">الهاتف</th>
                                                            <td colspan="2" dir="ltr">
                                                                {{ $booking->customer_phone ?: '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="2">وذلك عن الرحلة</th>
                                                            <th>المدينة</th>
                                                            <th>الفندق</th>
                                                            <th>الوجبات</th>
                                                            <th>شركة الطيران</th>
                                                            <th>الترانزيت</th>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2">{{ $trip->title ?? '-' }}</td>
                                                            <td>{{ $trip->to_city ?? ($trip->destination ?? '-') }}</td>
                                                            <td>{{ $trip->hotel_name ?? ($trip->hotel ?? '-') }}</td>
                                                            <td>{{ $mealText }}</td>
                                                            <td>{{ $trip->airline ?? ($trip->airline_name ?? '-') }}</td>
                                                            <td>{{ $trip->transit ?? '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th colspan="2">تاريخ السفر</th>
                                                            <th>وقت السفر</th>
                                                            <th>تاريخ الرجوع</th>
                                                            <th>وقت الرجوع</th>
                                                            <th>عدد الأيام</th>
                                                            <th>الليالي</th>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2">{{ $dep?->format('Y-m-d') ?? '-' }}</td>
                                                            <td>{{ $timeOf($dep) }}</td>
                                                            <td>{{ $ret?->format('Y-m-d') ?? '-' }}</td>
                                                            <td>{{ $timeOf($ret) }}</td>
                                                            <td>{{ $tripDays ?? '-' }}</td>
                                                            <td>{{ $tripNights ?? '-' }}</td>
                                                        </tr>
                                                        @if (!empty($trip->description))
                                                            <tr>
                                                                <td colspan="7">
                                                                    {{ \Illuminate\Support\Str::limit(strip_tags($trip->description), 220) }}
                                                                </td>
                                                            </tr>
                                                        @endif
                                                        <tr>
                                                            <th colspan="2">عدد المسافرين</th>
                                                            <th>عدد الرجال</th>
                                                            <th>عدد النساء</th>
                                                            <th>عدد المقاعد</th>
                                                            <th>عدد الأسرة</th>
                                                            <th>نوع الغرف</th>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="2">{{ $mainPassengers }}</td>
                                                            <td>{{ $menCount ?: '-' }}</td>
                                                            <td>{{ $womenCount ?: '-' }}</td>
                                                            <td>{{ $booking->bookingSeats->count() }}</td>
                                                            <td>{{ $mainPassengers }}</td>
                                                            <td>{{ $hasSharedSeat ? 'مشتركة' : 'خاصة' }}</td>
                                                        </tr>
                                                    </table>

                                                    {{-- المسافرون والأسعار --}}
                                                    <table>
                                                        <tr>
                                                            <th style="width:5%">#</th>
                                                            <th style="width:22%">الاسم</th>
                                                            <th style="width:16%">الهوية / Passport</th>
                                                            <th style="width:12%">الميلاد</th>
                                                            <th style="width:7%">العمر</th>
                                                            <th>طلبات أخرى</th>
                                                            <th style="width:14%">السعر</th>
                                                        </tr>
                                                        @foreach ($booking->bookingSeats as $i => $seat)
                                                            @php
                                                                $line = $seatLines[$i] ?? [
                                                                    'base' => 0,
                                                                    'room' => 0,
                                                                    'extras' => [],
                                                                ];
                                                                $nid = trim(
                                                                    (string) ($seat->passenger_passport ??
                                                                        $seat->passenger_national_id),
                                                                );
                                                                $nid =
                                                                    $nid === '' ||
                                                                    $nid === '0000000000' ||
                                                                    str_starts_with($nid, '99000000')
                                                                        ? '-'
                                                                        : $nid;
                                                                $birthRaw =
                                                                    $seat->passenger_birthdate ??
                                                                    ($seat->passenger_birth_date ??
                                                                        ($seat->date_of_birth ?? null));
                                                                $birth = $birthRaw
                                                                    ? \Carbon\Carbon::parse($birthRaw)
                                                                    : null;
                                                                $extrasTxt = $line['extras'];
                                                                if (
                                                                    ($seatsData[$i]['room_type'] ?? '') ===
                                                                    'additional'
                                                                ) {
                                                                    array_unshift($extrasTxt, 'مقعد إضافي');
                                                                } elseif (!empty($seatsData[$i]['is_shared'])) {
                                                                    array_unshift($extrasTxt, 'غرفة مشتركة');
                                                                }
                                                            @endphp
                                                            <tr>
                                                                <td>{{ $loop->iteration }}</td>
                                                                <td>{{ $seat->passenger_name }}</td>
                                                                <td dir="ltr">{{ $nid }}</td>
                                                                <td>{{ $birth?->format('Y-m-d') ?? '' }}</td>
                                                                <td>{{ $birth?->age ?? '' }}</td>
                                                                <td>{{ implode(' ، ', $extrasTxt) }}</td>
                                                                <td>{{ number_format($line['base'] + $line['room'], 2) }}
                                                                    ريال</td>
                                                            </tr>
                                                        @endforeach
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>المبلغ بدون ضريبة</th>
                                                            <td>{{ number_format($grossTotal, 2) }} ريال</td>
                                                        </tr>
                                                        @if ($extraPaidTotal > 0)
                                                            <tr>
                                                                <td colspan="5" class="rc-empty"></td>
                                                                <th>مدفوعات إضافية</th>
                                                                <td>{{ number_format($extraPaidTotal, 2) }} ريال</td>
                                                            </tr>
                                                        @endif
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>VAT (Z0)</th>
                                                            <td>{{ number_format($vatAmount, 2) }} ريال</td>
                                                        </tr>
                                                        @if ($refundsTotal > 0)
                                                            <tr>
                                                                <td colspan="5" class="rc-empty"></td>
                                                                <th>إجمالي المسترد للعميل</th>
                                                                <td>{{ number_format($refundsTotal, 2) }} ريال</td>
                                                            </tr>
                                                        @endif
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>المبلغ شامل الضريبة</th>
                                                            <td><b>{{ number_format($totalWithVat, 2) }} ريال</b></td>
                                                        </tr>
                                                    </table>

                                                    {{-- الأرصدة --}}
                                                    <table>
                                                        <tr>
                                                            <th colspan="7" style="background:#777;color:#fff">الأرصدة
                                                            </th>
                                                        </tr>
                                                        <tr>
                                                            <th style="width:8%">ID</th>
                                                            <th style="width:13%">أنشئ بواسطة</th>
                                                            <th style="width:16%">تاريخ الإنشاء</th>
                                                            <th>الملاحظات</th>
                                                            <th style="width:12%">طريقة الدفع</th>
                                                            <th style="width:14%">المبلغ</th>
                                                            <th style="width:11%" class="no-print">سند القبض</th>
                                                        </tr>
                                                        @forelse ($paymentRows as $k => $pr)
                                                            <tr>
                                                                <td>{{ $pr['id'] }}</td>
                                                                <td>{{ $pr['by'] }}</td>
                                                                <td>
                                                                    {{ $pr['date'] ? \Carbon\Carbon::parse($pr['date'])->format('Y-m-d') : '' }}
                                                                    @if ($pr['date'] && $hijri($pr['date']))
                                                                        <br><span
                                                                            class="rc-small">{{ $hijri($pr['date']) }}</span>
                                                                    @endif
                                                                </td>
                                                                <td>{{ $pr['notes'] }}</td>
                                                                <td>{{ $pr['method'] }}</td>
                                                                <td>{{ number_format($pr['amount'], 2) }} ريال</td>
                                                                <td class="no-print">
                                                                    @if ($pr['amount'] > 0 && empty($pr['refund_id']))
                                                                        <button type="button"
                                                                            @click="cashRc = {{ $k }}; go('cash')"
                                                                            class="ab-btn ab-btn-primary"
                                                                            style="padding:.25rem .5rem;font-size:.65rem">سند
                                                                            قبض</button>
                                                                    @elseif (!empty($pr['refund_id']))
                                                                        <a href="{{ route('agency.bookings.refunds.print', [$pr['refund_id'], 'voucher']) }}"
                                                                            target="_blank" class="ab-btn ab-btn-danger"
                                                                            style="padding:.25rem .5rem;font-size:.65rem">سند
                                                                            صرف</a>
                                                                        @if (($pr['refund_type'] ?? '') === 'price_reduction')
                                                                            <a href="{{ route('agency.bookings.refunds.print', [$pr['refund_id'], 'credit_note']) }}"
                                                                                target="_blank" class="ab-btn mt-1"
                                                                                style="padding:.25rem .5rem;font-size:.65rem">إشعار
                                                                                دائن</a>
                                                                        @endif
                                                                    @else
                                                                        <span class="rc-small">-</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="7" class="rc-small">لا توجد دفعات مسجلة
                                                                    بعد.</td>
                                                            </tr>
                                                        @endforelse
                                                        <tr>
                                                            <td colspan="4" class="rc-empty"></td>
                                                            <th>المبلغ المدفوع</th>
                                                            <td>{{ number_format($paidAmount, 2) }} ريال</td>
                                                            <td class="rc-empty no-print"></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="4" class="rc-empty"></td>
                                                            <th>المبلغ شامل الضريبة</th>
                                                            <td>{{ number_format($totalWithVat, 2) }} ريال</td>
                                                            <td class="rc-empty no-print"></td>
                                                        </tr>
                                                        <tr>
                                                            <td colspan="4" class="rc-empty"></td>
                                                            <th>المتبقي</th>
                                                            <td><b>{{ number_format($remainingAmount, 2) }} ريال</b></td>
                                                            <td class="rc-empty no-print"></td>
                                                        </tr>
                                                    </table>

                                                    <div class="rc-notes" x-data="{ editing: false }">
    <div class="rc-notes-title" style="display:flex;align-items:center;justify-content:space-between;gap:8px">
        <span>ملاحظات هامة :</span>
        <span class="no-print" style="display:inline-flex;gap:6px">
            <button type="button" x-show="editing" style="display:none"
                @click="$refs.notesList.insertAdjacentHTML('beforeend', '<li>بند جديد</li>')"
                class="ab-btn" style="padding:.2rem .5rem;font-size:.65rem">+ بند</button>
            <button type="button"
                @click="editing = !editing; if (editing) $nextTick(() => $refs.notesList.focus())"
                class="ab-btn" :class="editing ? 'ab-btn-primary' : ''"
                style="padding:.2rem .5rem;font-size:.65rem"
                x-text="editing ? 'تم' : 'تعديل الملاحظات'"></button>
        </span>
    </div>
    <ul x-ref="notesList" :contenteditable="editing ? 'true' : 'false'"
        :class="editing ? 'rc-notes-edit' : ''">
        @foreach ($receiptNotes as $note)
            <li>{{ $note }}</li>
        @endforeach
    </ul>
</div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                {{-- =================== نهاية نافذة الفاتورة =================== --}}

                                {{-- ===================== سند القبض ===================== --}}
                                @foreach ($paymentRows as $k => $pr)
                                    @if ($pr['amount'] > 0 && empty($pr['refund_id']))
                                        @php
                                            $prDate = $pr['date'] ? \Carbon\Carbon::parse($pr['date'])->setTimezone('Asia/Riyadh') : null;
                                            $year = $prDate?->format('Y') ?? now()->format('Y');
                                            $rcNo = is_numeric($pr['id']) ? sprintf('RCPT-%s-%07d', $year, $pr['id']) : $pr['id'];

                                            // المبلغ كتابةً (يتطلب إضافة intl)
                                            $amountWords = '';
                                            if (class_exists(\NumberFormatter::class)) {
                                                $spell = new \NumberFormatter('ar', \NumberFormatter::SPELLOUT);
                                                [$riyals, $halalas] = array_map('intval', explode('.', number_format($pr['amount'], 2, '.', '')));
                                                $amountWords = $spell->format($riyals) . ' ريال'
                                                    . ($halalas ? ' و' . $spell->format($halalas) . ' هللة' : '')
                                                    . ' فقط لا غير';
                                            }

                                            // رمز التحقق: رابط موقّع إن وُجد المسار receipts.verify، وإلا بيانات السند كنص
                                            $canVerify = \Illuminate\Support\Facades\Route::has('receipts.verify');
                                            $rcQrText = $canVerify
                                                ? \Illuminate\Support\Facades\URL::signedRoute('receipts.verify', ['booking' => $booking->id, 'no' => $rcNo])
                                                : $rcNo . '|BK-' . $booking->id . '|' . number_format($pr['amount'], 2) . ' SAR';
                                            $rcQr = '';
                                            if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
                                                try {
                                                    $rcQr = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                                        ->encoding('UTF-8')->size(100)->margin(0)->generate($rcQrText);
                                                } catch (\Throwable $e) {
                                                    $rcQr = '';
                                                }
                                            }

                                            // شعار المنصة (ضع الملف في public/images/abur-logo.png)
                                            $aburLogo = file_exists(public_path('images/abur-logo.png')) ? asset('images/abur-logo.png') : null;

                                            $rcRows = [
                                                ['👤', 'استلمنا من', $booking->customer_name, ''],
                                                ['💰', 'المبلغ وقدره', number_format($pr['amount'], 2) . ' ريال', 'rv-amount'],
                                                ['📄', 'المبلغ كتابةً', $amountWords ?: '-', ''],
                                                ['🤝', 'وذلك مقابل', ($pr['notes'] ?: 'دفعة حجز ' . ($trip->title ?? 'رحلة سياحية')) . ' (BK-' . $booking->id . ')', ''],
                                                ['💵', 'طريقة الاستلام', $pr['method'] === 'نقد' ? 'نقداً' : $pr['method'], ''],
                                                ['💳', 'رقم العملية', ($pr['ref'] ?? null) ?: '-', ''],
                                            ];
                                        @endphp
                                        <template x-teleport="body">
                                            <div x-show="modal === 'cash' && cashRc === {{ $k }}" x-transition.opacity.duration.200ms
                                                style="display:none" @click.self="close()" class="ab-overlay top text-right" dir="rtl">
                                                <template x-if="mounted.cash && cashRc === {{ $k }}">
                                                    <div class="modal-pop max-w-3xl w-full mx-auto" @click.self="close()">
                                                        <div class="flex justify-between items-center mb-3 gap-3">
                                                            <h3 class="text-white font-bold text-sm">سند قبض رقم {{ $rcNo }}</h3>
                                                            <div class="flex gap-2">
                                                                <button type="button" onclick="printReceipt('cash-receipt-{{ $booking->id }}-{{ $k }}')"
                                                                    class="ab-btn ab-btn-primary">طباعة</button>
                                                                <button type="button" @click="go('invoice')" class="ab-btn">← الفاتورة</button>
                                                                <button type="button" @click="close()" class="ab-btn">إغلاق ✕</button>
                                                            </div>
                                                        </div>

                                                        <div class="rc rc-v" id="cash-receipt-{{ $booking->id }}-{{ $k }}">
                                                            <div class="rv-wave rv-wave-top"></div>

                                                            <div class="rv-head">
                                                                <div class="rv-agency">
                                                                    @if ($agencyLogo)
                                                                        <img src="{{ $agencyLogo }}" alt="">
                                                                    @endif
                                                                    <div>
                                                                        <div class="rv-agency-name">{{ $agName }}</div>
                                                                        <div>للسياحة والسفر</div>
                                                                        @if ($crNo)
                                                                            <div class="rv-muted">سجل تجاري رقم: {{ $crNo }}</div>
                                                                        @endif
                                                                        @if ($licenseNo)
                                                                            <div class="rv-muted">رقم الترخيص: {{ $licenseNo }}</div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                                <div class="rv-brand">
                                                                    @if ($aburLogo)
                                                                        <img src="{{ $aburLogo }}" alt="عبور">
                                                                    @else
                                                                        <div class="rv-brand-name">عبور</div>
                                                                    @endif
                                                                    <div><b>منصة عبور التقنية</b></div>
                                                                    <div class="rv-muted">لإدارة الحجوزات والنقل</div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-title-wrap">
                                                                <div class="rv-title">
                                                                    <b>سند قبض</b>
                                                                    <span>Payment Receipt</span>
                                                                </div>
                                                            </div>

                                                            <div class="rv-meta">
                                                                <div>
                                                                    <div>رقم السند</div>
                                                                    <div class="rv-pill" dir="ltr">{{ $rcNo }}</div>
                                                                </div>
                                                                <div>
                                                                    <div>تاريخ ووقت الإصدار</div>
                                                                    <div class="rv-pill" dir="ltr">{{ $prDate?->format('d-m-Y  h:i A') ?? '-' }}</div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-box">
                                                                @foreach ($rcRows as [$icon, $label, $value, $cls])
                                                                    <div class="rv-row">
                                                                        <div class="rv-label"><span>{{ $icon }}</span> {{ $label }}</div>
                                                                        <div class="rv-value {{ $cls }}">{{ $value }}</div>
                                                                    </div>
                                                                @endforeach
                                                                <div class="rv-row">
                                                                    <div class="rv-label"><span>✅</span> حالة السداد</div>
                                                                    <div class="rv-value"><span class="rv-status">تم الاستلام بنجاح</span></div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-bottom">
                                                                <div class="rv-thanks">
                                                                    <b>شكرًا لاختياركم منصة عبور</b>
                                                                    <div>مع تمنياتنا لكم برحلة آمنة وممتعة</div>
                                                                </div>
                                                                <div class="rv-stamp-wrap">
                                                                    <div class="rv-stamp">
                                                                        <b>عبور</b>
                                                                        <span>منصة عبور التقنية</span>
                                                                        <small>★ معتمد إلكترونيًا ★</small>
                                                                    </div>
                                                                </div>
                                                                <div class="rv-qr">
                                                                    {!! $rcQr !!}
                                                                    <div>{{ $canVerify ? 'للتحقق من صحة السند' : 'بيانات السند' }}</div>
                                                                </div>
                                                            </div>

                                                            <div class="rv-foot">
                                                                <span>🛡️ تم إصدار هذا السند إلكترونيًا عبر منصة عبور</span>
                                                                <span dir="ltr">🌐 www.abur.sa</span>
                                                            </div>
                                                            <div class="rv-wave rv-wave-bottom"></div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    @endif
                                @endforeach

                                {{-- ===================== نافذة استرجاع مبلغ ===================== --}}
                                @if (!$closed)
                                    @php
                                        $refundableNow = max(0, $paidAmount - $extraPaidTotal);
                                        $maxReduction = min($refundableNow, max(0, $totalWithVat - $extraPaidTotal));
                                        $maxOverpaid = max(0, $paidAmount - $totalWithVat);
                                    @endphp
                                    <template x-teleport="body">
                                        <div x-show="modal === 'refund'" x-transition.opacity.duration.200ms
                                            style="display:none" class="ab-overlay" dir="rtl"
                                            @click.self="close()">
                                            <template x-if="mounted.refund">
                                                <div
                                                    class="modal-pop ab-modal w-full max-w-lg text-right space-y-4 max-h-[90vh] overflow-y-auto">
                                                    <div class="ab-modal-head">
                                                        <h3>استرجاع مبلغ — BK-{{ $booking->id }}</h3>
                                                        <button type="button" @click="close()" class="ab-x">✕</button>
                                                    </div>

                                                    {{-- بعد النجاح --}}
                                                    <template x-if="refund.done">
                                                        <div class="space-y-3 text-center">
                                                            <div class="ab-status-ico ab-ok">
                                                                <svg class="w-6 h-6" fill="none" stroke="currentColor"
                                                                    viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                                        stroke-width="2.5" d="M5 13l4 4L19 7" />
                                                                </svg>
                                                            </div>
                                                            <p class="text-sm font-bold text-slate-800"
                                                                x-text="refund.done.message"></p>
                                                            <p class="text-xs text-slate-500">رقم السند: <span
                                                                    x-text="refund.done.refund_no"></span></p>
                                                            <div class="flex gap-2 justify-center flex-wrap">
                                                                <a :href="refund.done.voucher_url" target="_blank"
                                                                    class="ab-btn ab-btn-danger">سند الصرف</a>
                                                                <a x-show="refund.done.credit_note_url"
                                                                    :href="refund.done.credit_note_url" target="_blank"
                                                                    class="ab-btn">الإشعار الدائن (فاتورة المرتجع)</a>
                                                            </div>
                                                            <button type="button" @click="close()" class="ab-btn">إغلاق
                                                                وتحديث الصفحة</button>
                                                        </div>
                                                    </template>

                                                    <template x-if="!refund.done">
                                                        <div class="space-y-3">
                                                            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                                                                <div class="ab-sum">
                                                                    الإجمالي<b>{{ number_format($totalWithVat, 2) }}</b>
                                                                </div>
                                                                <div class="ab-sum">
                                                                    المدفوع<b>{{ number_format($paidAmount, 2) }}</b>
                                                                </div>
                                                                <div class="ab-sum">
                                                                    المتبقي<b>{{ number_format($remainingAmount, 2) }}</b>
                                                                </div>
                                                            </div>

                                                            <div class="ab-tabs w-full">
                                                                <label class="flex-1 cursor-pointer">
                                                                    <input type="radio" value="price_reduction"
                                                                        x-model="refund.type" class="hidden peer">
                                                                    <div
                                                                        class="ab-tab text-center peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm">
                                                                        تخفيض سعر الحجز<br><span
                                                                            class="font-medium text-[11px] text-slate-400">حتى
                                                                            {{ number_format($maxReduction, 2) }}</span>
                                                                    </div>
                                                                </label>
                                                                <label class="flex-1 cursor-pointer">
                                                                    <input type="radio" value="overpayment"
                                                                        x-model="refund.type" class="hidden peer">
                                                                    <div
                                                                        class="ab-tab text-center peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm">
                                                                        رد مبلغ زائد<br><span
                                                                            class="font-medium text-[11px] text-slate-400">حتى
                                                                            {{ number_format($maxOverpaid, 2) }}</span>
                                                                    </div>
                                                                </label>
                                                            </div>
                                                            <p class="text-[11px] text-slate-500"
                                                                x-show="refund.type === 'price_reduction'">يُخصم المبلغ من
                                                                سعر الحجز ومن المدفوع، ويصدر سند صرف + إشعار دائن.</p>
                                                            <p class="text-[11px] text-slate-500"
                                                                x-show="refund.type === 'overpayment'">لا يتغير سعر الحجز؛
                                                                يُنقص المدفوع فقط ويصدر سند صرف.</p>

                                                            <div class="grid grid-cols-2 gap-3">
                                                                <div>
                                                                    <label class="ab-label">المبلغ (ر.س)</label>
                                                                    <input type="number" step="0.01" min="0.01"
                                                                        x-model="refund.amount" class="ab-input">
                                                                </div>
                                                                <div>
                                                                    <label class="ab-label">طريقة الصرف</label>
                                                                    <select x-model="refund.method" class="ab-input">
                                                                        <option value="cash">نقداً</option>
                                                                        <option value="bank_transfer">تحويل بنكي</option>
                                                                        <option value="card">بطاقة (رد على البطاقة)
                                                                        </option>
                                                                        <option value="pos">نقاط بيع</option>
                                                                    </select>
                                                                </div>
                                                            </div>

                                                            <div x-show="refund.method !== 'cash'" class="space-y-2">
                                                                <div>
                                                                    <label class="ab-label">رقم المرجع <span
                                                                            x-show="refund.method === 'bank_transfer'"
                                                                            style="color:var(--ab-bad)">*</span></label>
                                                                    <input type="text" dir="ltr"
                                                                        x-model="refund.reference" class="ab-input">
                                                                </div>
                                                                <div>
                                                                    <label class="ab-label">صورة إيصال التحويل
                                                                        (اختياري)</label>
                                                                    <input type="file" accept="image/*"
                                                                        x-ref="refundReceipt" class="text-xs">
                                                                </div>
                                                            </div>

                                                            <div>
                                                                <label class="ab-label">المسافر المعني (اختياري)</label>
                                                                <select x-model="refund.seat" class="ab-input">
                                                                    <option value="">كل الحجز</option>
                                                                    @foreach ($booking->bookingSeats as $bs)
                                                                        <option value="{{ $bs->id }}">
                                                                            {{ $bs->passenger_name }} — مقعد
                                                                            {{ $seatLabel($bs) }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>

                                                            <div>
                                                                <label class="ab-label">سبب الاسترجاع <span
                                                                        style="color:var(--ab-bad)">*</span></label>
                                                                <input type="text" maxlength="255"
                                                                    x-model="refund.reason"
                                                                    placeholder="مثال: تعويض عن تأخير / خطأ في التسعير"
                                                                    class="ab-input">
                                                                <textarea rows="2" maxlength="1000" x-model="refund.notes" placeholder="ملاحظات إضافية (اختياري)"
                                                                    class="ab-input mt-2"></textarea>
                                                            </div>

                                                            <p class="text-xs font-semibold" style="color:var(--ab-bad)"
                                                                x-text="refund.msg"></p>

                                                            <div class="flex justify-end gap-2 pt-1">
                                                                <button type="button" @click="close()"
                                                                    class="ab-btn">إلغاء</button>
                                                                <button type="button"
                                                                    :disabled="refund.busy || !refund.amount || !refund.reason"
                                                                    @click="submitRefund($data, '{{ route('agency.bookings.refunds.store', $booking) }}', $refs.refundReceipt)"
                                                                    class="ab-btn ab-btn-danger">تأكيد الاسترجاع</button>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </template>
                                @endif

                                @php
                                    $issue = $booking->created_at;
                                    $fromCity = trim((string) ($trip->from_city ?? ''));
                                    $toCity = trim((string) ($trip->to_city ?? ''));
                                    $roundTrip = true; // false = ذهاب فقط
                                    $routeText =
                                        $fromCity && $toCity
                                            ? 'من ' .
                                                implode(
                                                    ' الى ',
                                                    array_filter([$fromCity, $toCity, $roundTrip ? $fromCity : null]),
                                                )
                                            : $trip->title ?? '-';
                                    $arriveAt = $dep?->copy()->subMinutes(30); // الحضور قبل الإقلاع بـ 30 دقيقة
                                    // ركاب فعليون فقط (بدون المقاعد الإضافية)
                                    $mainSeats = $booking->bookingSeats->filter(
                                        fn($s) => !$s->is_extra &&
                                            empty($s->parent_seat_id) &&
                                            $cleanRoom($s->room_type) !== 'additional',
                                    );

                                    $passengers = $mainSeats
                                        ->pluck('passenger_name')
                                        ->filter()
                                        ->unique()
                                        ->implode('، ');

                                    $ownerNid = trim(
                                        (string) ($booking->customer_national_id ?:
                                        $mainSeats->first()->passenger_national_id ?? ''),
                                    );
                                    $ownerNid =
                                        $ownerNid === '' ||
                                        $ownerNid === '0000000000' ||
                                        str_starts_with($ownerNid, '99000000')
                                            ? '-'
                                            : $ownerNid;

                                    $tkMen = $mainSeats->filter($isMale)->count();
                                    $tkWomen = $mainSeats->filter($isFemale)->count();

                                    // مبلغ النقل = المقاعد الإضافية فقط، والباقي سكن
                                    $transportAmt = 0;
                                    foreach ($seatsData as $i => $sd) {
                                        if (($sd['room_type'] ?? '') === 'additional') {
                                            $transportAmt +=
                                                ($seatLines[$i]['base'] ?? 0) + ($seatLines[$i]['room'] ?? 0);
                                        }
                                    }
                                    $housingAmt = max(0, $totalWithVat - $transportAmt);

                                    $qrText =
                                        'BK-' . $booking->id . '|' . $agName . '|' . number_format($totalWithVat, 2);
                                    $qrSvg = '';
                                    if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)) {
                                        try {
                                            $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
                                                ->encoding('UTF-8')
                                                ->errorCorrection('M')
                                                ->size(100)
                                                ->margin(0)
                                                ->generate($qrText);
                                        } catch (\Throwable $e) {
                                            $qrSvg = ''; // لا نكسر صفحة الحجوزات بسبب الـ QR
                                        }
                                    }
                                @endphp

                                {{-- ============ التذكرة الطويلة ============ --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'ticket'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay top text-right"
                                        dir="rtl">
                                        <template x-if="mounted.ticket">
                                            <div class="modal-pop max-w-sm w-full mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-bold text-sm">تذكرة رقم
                                                        {{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('ticket-{{ $booking->id }}')"
                                                            class="ab-btn ab-btn-primary">طباعة</button>
                                                        <button type="button" @click="close()" class="ab-btn">إغلاق
                                                            ✕</button>
                                                    </div>
                                                </div>

                                                <div class="rc rc-ticket" id="ticket-{{ $booking->id }}">
                                                    <div class="tk-head">
                                                        <div class="rc-agency-name">{{ $agName }}</div>
                                                        <div>فئة الترخيص: تنظيم الرحلات</div>
                                                        @if ($licenseNo)
                                                            <div>رقم الترخيص: {{ $toAr($licenseNo) }}</div>
                                                        @endif
                                                        @if ($crNo)
                                                            <div>رقم السجل التجاري: {{ $toAr($crNo) }}</div>
                                                        @endif
                                                        <div>
                                                            {{ $agencyObj->address ?? '' }}
                                                            @if (!empty($agencyObj?->phone))
                                                                - جوال {{ $toAr($agencyObj->phone) }}
                                                            @endif
                                                        </div>
                                                        <div class="tk-no">تذكرة رقم {{ $booking->id }}</div>
                                                    </div>

                                                    <table>
                                                        <tr>
                                                            <th>تاريخ الاصدار</th>
                                                            <td>{{ $toAr($hijriFmt($issue)) }} هـ</td>
                                                        </tr>
                                                        <tr>
                                                            <th>الموافق</th>
                                                            <td>{{ $toAr($issue?->format('Y/m/d')) }} م</td>
                                                        </tr>
                                                        <tr>
                                                            <th>اسم الراكب</th>
                                                            <td>{{ $passengers ?: $booking->customer_name }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>صاحب التذكرة</th>
                                                            <td>{{ $booking->customer_name }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>تاريخ السفر</th>
                                                            <td>{{ $dep ? $hijriFmt($dep, 'EEEE') : '' }} &nbsp;|&nbsp;
                                                                {{ $dep ? $toAr($hijriFmt($dep)) : '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>تاريخ العودة</th>
                                                            <td>{{ $ret ? $hijriFmt($ret, 'EEEE') . ' | ' . $toAr($hijriFmt($ret)) : '' }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>جهة السفر</th>
                                                            <td>{{ $routeText }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>وقت الحضور</th>
                                                            <td>{{ $arriveAt ? $toAr($arriveAt->format('g:i')) : '-' }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>وقت المغادرة</th>
                                                            <td>{{ $dep ? $toAr($dep->format('g:i')) : '-' }}</td>
                                                        </tr>
                                                    </table>

                                                    <table>
                                                        <tr>
                                                            <th>نوع الخدمة</th>
                                                            <th>رجال</th>
                                                            <th>نساء</th>
                                                        </tr>
                                                        <tr>
                                                            <td>{{ $mealText === 'بدون' ? 'سكن' : 'شامل' }}</td>
                                                            <td>{{ $toAr($tkMen) }}</td>
                                                            <td>{{ $toAr($tkWomen) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>عدد المقاعد</th>
                                                            <td colspan="2">
                                                                {{ $toAr($booking->bookingSeats->count()) }}</td>
                                                        </tr>
                                                    </table>

                                                    <table>
                                                        <tr>
                                                            <th>مبلغ النقل</th>
                                                            <td>{{ $transportAmt > 0 ? $toAr(number_format($transportAmt, 0, '.', '')) : '' }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <th>مبلغ السكن</th>
                                                            <td>{{ $toAr(number_format($housingAmt, 0, '.', '')) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>الاجمالي</th>
                                                            <td>{{ $toAr(number_format($totalWithVat, 0, '.', '')) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>المدفوع</th>
                                                            <td>{{ $toAr(number_format($paidAmount, 0, '.', '')) }}</td>
                                                        </tr>
                                                        <tr>
                                                            <th>المتبقي</th>
                                                            <td>{{ $remainingAmount > 0.009 ? $toAr(number_format($remainingAmount, 0, '.', '')) : '' }}
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    <table>
                                                        <tr>
                                                            <th>ملاحظة</th>
                                                        </tr>
                                                        <tr>
                                                            <td style="height:46px">الحضور قبل الوقت بـ ٣٠ دقيقة</td>
                                                        </tr>
                                                    </table>

                                                    @if ($qrSvg)
                                                        <div class="rc-qr" style="text-align:center">
                                                            {!! $qrSvg !!}</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- ============ فاتورة مبيعات ============ --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'sale'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay top text-right"
                                        dir="rtl">
                                        <template x-if="mounted.sale">
                                            <div class="modal-pop max-w-3xl w-full mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-bold text-sm">فاتورة مبيعات No.
                                                        {{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('sale-{{ $booking->id }}')"
                                                            class="ab-btn ab-btn-primary">طباعة</button>
                                                        <button type="button" @click="close()" class="ab-btn">إغلاق
                                                            ✕</button>
                                                    </div>
                                                </div>

                                                <div class="rc rc-sale" id="sale-{{ $booking->id }}">
                                                    <div class="sl-head">
                                                        <div class="rc-agency-name" style="font-size:20px">
                                                            {{ $agName }}</div>
                                                        <div>لتنظيم الرحلات</div>
                                                        <div>فئة الرخص: تنظيم الرحلات</div>
                                                        <div>ترخيص رقم: {{ $licenseNo }} @if ($crNo)
                                                                - س.ت {{ $crNo }}
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="sl-box">
                                                        <div class="sl-title">فاتورة مبيعات</div>

                                                        <table class="sl-top">
                                                            <tr>
                                                                <td style="width:50%"><b>اسم العميل :</b>
                                                                    {{ $booking->customer_name }}</td>
                                                                <td style="width:50%"><b>التاريخ :</b>
                                                                    {{ $issue?->format('d/m/Y') }} م</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>الموافق :</b> {{ $hijriFmt($issue) }} هـ</td>
                                                                <td><b>No. :</b> <span
                                                                        style="color:#c00;font-weight:800">{{ $booking->id }}</span>
                                                                </td>
                                                            </tr>
                                                        </table>

                                                        <table class="sl-fields">
                                                            <tr>
                                                                <td><b>رقم الهاتف :</b>
                                                                    {{ $booking->customer_phone ?: '-' }}</td>
                                                                <td><b>رقم الهوية :</b> {{ $ownerNid }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>البرنامج :</b> {{ $routeText }}</td>
                                                                <td><b>المدة :</b>
                                                                    {{ $tripDays ? $tripDays . ' أيام' : '' }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>تاريخ السفر :</b>
                                                                    {{ $dep ? $hijriFmt($dep) : '-' }}</td>
                                                                <td><b>السكن :</b>
                                                                    {{ $mealText === 'بدون' ? 'سكن' : 'شامل' }}</td>
                                                            </tr>
                                                            <tr>
                                                                <td><b>تاريخ العودة :</b>
                                                                    {{ $ret ? $hijriFmt($ret) : '' }}</td>
                                                                <td><b>وقت السفر :</b>
                                                                    {{ $arriveAt ? $arriveAt->format('g:i') : '-' }}</td>
                                                            </tr>
                                                        </table>

                                                        <hr class="sl-hr">

                                                        <table class="sl-pay">
                                                            <tr>
                                                                <td style="width:35%">
                                                                    @if ($qrSvg)
                                                                        <div class="rc-qr">{!! $qrSvg !!}</div>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <div><b>اجمالي المبلغ :</b>
                                                                        {{ number_format($totalWithVat, 0) }} ريال</div>
                                                                    <div><b>المدفوع :</b>
                                                                        {{ number_format($paidAmount, 0) }} ريال</div>
                                                                    <div><b>المتبقي :</b>
                                                                        {{ number_format($remainingAmount, 0) }} ريال
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </table>

                                                        <div class="sl-terms">
                                                            <div class="sl-terms-title">شروط واحكام</div>
                                                            <ul>
                                                                @foreach ($saleTerms as $t)
                                                                    <li>{{ $t }}</li>
                                                                @endforeach
                                                            </ul>
                                                        </div>

                                                        <table class="sl-sign">
                                                            <tr>
                                                                <td>توقيع العميل<div class="rc-sign-line"></div>
                                                                </td>
                                                                <td>ختم الوكالة</td>
                                                            </tr>
                                                        </table>

                                                        <div class="sl-foot">
                                                            {{ $agencyObj->address ?? '' }}
                                                            @if (!empty($agencyObj?->phone))
                                                                - جوال {{ $agencyObj->phone }}
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- ===================== نافذة التعديل (تُرسم عند أول فتح فقط) ===================== --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'edit'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()" class="ab-overlay" dir="rtl">
                                        <template x-if="mounted.edit">
                                            <div class="modal-pop ab-modal w-full max-w-2xl text-right overflow-y-auto max-h-[90vh]"
                                                x-data="{
                                                    cash_paid: {{ (float) ($booking->cash_paid ?? 0) }},
                                                    platform_commission: {{ (float) ($booking->platform_commission ?? 0) }},
                                                    standalonePrice: {{ (float) ($trip->price ?? 0) }},
                                                    savedGross: {{ round($savedGross, 2) }},
                                                    extraPaid: {{ round($extraPaidTotal, 2) }},
                                                    baseCalc: 0,
                                                    seats: @js($seatsData),
                                                    roomPrices: @js($rp),
                                                    roomPackagesData: @js($rpd),
                                                    mealPrices: @js($mp),
                                                    indivPrices: @js($ip),
                                                    roomPerPerson: @js($roomPricePerPerson),

                                                    init() {
                                                        (this.seats || []).forEach((_, i) => this.updateRoomPackageMeals(i));
                                                        this.baseCalc = this.rawCalc;
                                                    },
                                                    getSelectedPackage(roomType, packageName) {
                                                        if (!roomType || !packageName) return null;
                                                        const list = this.roomPackagesData[roomType.toString().trim().toLowerCase()];
                                                        if (!list) return null;
                                                        return list.find(p => p.name.toString().trim() === packageName.toString().trim()) || null;
                                                    },
                                                    updateRoomPackageMeals(index) {
                                                        const s = this.seats[index];
                                                        if (!s) return;

                                                        if (s.room_type === 'additional') {
                                                            s.meal_pkg = '';
                                                            s.room_package = '';
                                                            s.bf = s.ln = s.dn = false;
                                                            s._auto = { bf: false, ln: false, dn: false };
                                                            (s.services || []).forEach(srv => srv.selected = false);
                                                            return;
                                                        }

                                                        s._auto = s._auto || { bf: false, ln: false, dn: false };
                                                        const map = { bf: 'breakfast', ln: 'lunch', dn: 'dinner' };

                                                        Object.keys(map).forEach(k => {
                                                            if (s._auto[k]) {
                                                                s[k] = false;
                                                                s._auto[k] = false;
                                                            }
                                                        });

                                                        const pkg = this.getSelectedPackage(s.room_type, s.room_package);
                                                        if (pkg && pkg.meals) {
                                                            Object.keys(map).forEach(k => {
                                                                if (pkg.meals[map[k]]) {
                                                                    s[k] = true;
                                                                    s._auto[k] = true;
                                                                }
                                                            });
                                                        }
                                                    },
                                                    isMealIncludedInPackage(index, mealType) {
                                                        const s = this.seats[index];
                                                        if (!s) return false;
                                                        const pkg = this.getSelectedPackage(s.room_type, s.room_package);
                                                        return !!(pkg && pkg.meals && pkg.meals[mealType]);
                                                    },
                                                    get rawCalc() {
                                                        if (!this.seats || this.seats.length === 0) {
                                                            return 0;
                                                        }

                                                        let total = 0;
                                                        const roomCounts = {};
                                                        const capacities = { single: 1, double: 2, triple: 3, quad: 4 };

                                                        this.seats.forEach(s => {
                                                            const rType = (s.room_type || '').toString().toLowerCase().trim();
                                                            const solo = rType === 'additional' || !!s.is_shared;

                                                            if (solo) {
                                                                total += parseFloat(this.standalonePrice) || 0;
                                                            } else if (capacities[rType]) {
                                                                roomCounts[rType] = (roomCounts[rType] || 0) + 1;
                                                            }

                                                            if (rType === 'additional') return;

                                                            const pkg = this.getSelectedPackage(s.room_type, s.room_package);
                                                            if (pkg) total += parseFloat(pkg.price) || 0;

                                                            if (s.meal_pkg && Object.prototype.hasOwnProperty.call(this.mealPrices, s.meal_pkg)) {
                                                                total += parseFloat(this.mealPrices[s.meal_pkg]) || 0;
                                                            } else {
                                                                if (s.bf && !(pkg && pkg.meals && pkg.meals.breakfast)) total += parseFloat(this.indivPrices.bf) || 0;
                                                                if (s.ln && !(pkg && pkg.meals && pkg.meals.lunch)) total += parseFloat(this.indivPrices.ln) || 0;
                                                                if (s.dn && !(pkg && pkg.meals && pkg.meals.dinner)) total += parseFloat(this.indivPrices.dn) || 0;
                                                            }

                                                            (s.services || []).forEach(srv => {
                                                                if (srv.selected) total += parseFloat(srv.price) || 0;
                                                            });
                                                        });

                                                        for (const type in roomCounts) {
                                                            const units = this.roomPerPerson ?
                                                                roomCounts[type] :
                                                                Math.ceil(roomCounts[type] / (capacities[type] || 1));
                                                            total += units * (parseFloat(this.roomPrices[type]) || 0);
                                                        }

                                                        return total;
                                                    },
                                                    get liveGross() {
                                                        const saved = parseFloat(this.savedGross) || 0;
                                                        if (saved <= 0) return Math.max(0, this.rawCalc);
                                                        return Math.max(0, Math.round((saved + this.rawCalc - this.baseCalc) * 100) / 100);
                                                    },
                                                    get liveTotalAmount() {
                                                        return Math.round((this.liveGross + (parseFloat(this.extraPaid) || 0)) * 100) / 100;
                                                    },
                                                    get liveNet() {
                                                        const cash = parseFloat(this.cash_paid) || 0;
                                                        const commission = parseFloat(this.platform_commission) || 0;
                                                        return Math.max(0, this.liveGross - cash - commission);
                                                    },
                                                    get liveNetWithExtra() {
                                                        return Math.round((this.liveNet + (parseFloat(this.extraPaid) || 0)) * 100) / 100;
                                                    }
                                                }">

                                                <div class="ab-modal-head mb-4">
                                                    <h3>تعديل الحجز #BK-{{ $booking->id }}</h3>
                                                    <button type="button" @click="close()" class="ab-x">✕</button>
                                                </div>

                                                {{-- سجل التعديلات (يُجلب عند فتح النافذة فقط) --}}
                                                <div class="mb-4" x-data="{ logs: [], loaded: false }" x-init="fetch('{{ route('agency.bookings.changes', $booking) }}')
                                                    .then(r => r.json())
                                                    .then(d => {
                                                        logs = d.data || d;
                                                        loaded = true;
                                                    })
                                                    .catch(() => loaded = true);">
                                                    <h4 class="text-xs font-bold text-slate-700 mb-2">سجل التعديلات</h4>
                                                    <div
                                                        class="max-h-36 overflow-y-auto text-[11px] border border-slate-200 rounded-xl">
                                                        <template x-for="log in logs" :key="log.id">
                                                            <div class="p-2 border-b border-slate-100">
                                                                <span class="font-semibold"
                                                                    x-text="log.performed_by"></span>
                                                                — <span x-text="log.action"></span>
                                                                <span class="text-slate-400"
                                                                    x-text="log.created_at"></span>
                                                            </div>
                                                        </template>
                                                        <p x-show="loaded && !logs.length" class="p-2 text-slate-400">لا
                                                            توجد تعديلات بعد</p>
                                                    </div>
                                                </div>

                                                {{-- السعر الإجمالي (شامل المدفوعات الإضافية) --}}
                                                <div class="mb-4 rounded-xl p-4 text-white"
                                                    style="background:var(--ab-ink)">
                                                    <div class="flex justify-between items-center">
                                                        <span class="text-xs font-semibold opacity-80">السعر
                                                            الإجمالي</span>
                                                        <span class="text-xl font-bold"><span
                                                                x-text="liveTotalAmount.toFixed(2)"></span> ر.س</span>
                                                    </div>
                                                    <div x-show="Math.abs(liveGross - savedGross) > 0.004"
                                                        style="display: none;" class="mt-2 text-[11px] opacity-70">
                                                        المبلغ المحفوظ سابقاً: <span x-text="savedGross.toFixed(2)"></span>
                                                        ر.س
                                                    </div>
                                                    @if ($extraPaidTotal > 0)
                                                        <div
                                                            class="mt-2 pt-2 border-t border-white/15 text-[11px] opacity-80 space-y-0.5">
                                                            <div>قيمة الحجز: <span x-text="liveGross.toFixed(2)"></span>
                                                                ر.س</div>
                                                            <div>+ مدفوعات إضافية مسددة:
                                                                {{ number_format($extraPaidTotal, 2) }} ر.س</div>
                                                        </div>
                                                    @endif
                                                    <div x-show="(parseFloat(cash_paid) || 0) > 0 || (parseFloat(platform_commission) || 0) > 0 || extraPaid > 0"
                                                        style="display: none;"
                                                        class="mt-3 pt-3 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] opacity-80">
                                                        <div>مدفوع نقداً: <span
                                                                x-text="(parseFloat(cash_paid) || 0).toFixed(2)"></span>
                                                        </div>
                                                        <div>عمولة المنصة: <span
                                                                x-text="(parseFloat(platform_commission) || 0).toFixed(2)"></span>
                                                        </div>
                                                        <div>الصافي: <span x-text="liveNet.toFixed(2)"></span></div>
                                                        <div>الصافي مع الإضافي: <span
                                                                x-text="liveNetWithExtra.toFixed(2)"></span></div>
                                                    </div>
                                                </div>

                                                {{-- تحذير المرافقين غير الموثقين --}}
                                                @if (count($unverified) > 0)
                                                    <div class="mb-4 rounded-xl p-3 border"
                                                        style="background:var(--ab-badbg);border-color:#fecdd3">
                                                        <h4 class="text-xs font-bold mb-2" style="color:var(--ab-bad)">
                                                            مرافقون غير موثقين في هذا الحجز ({{ count($unverified) }})
                                                        </h4>
                                                        <ul class="space-y-1.5">
                                                            @foreach ($unverified as $u)
                                                                <li
                                                                    class="flex items-center justify-between gap-2 bg-white border border-rose-100 rounded-lg px-3 py-2">
                                                                    <span
                                                                        class="text-xs font-semibold text-slate-800">{{ $u['name'] }}</span>
                                                                    <span class="text-[11px] font-mono text-slate-500"
                                                                        dir="ltr">{{ $u['national_id'] }}</span>
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                        <p class="text-[11px] text-slate-500 mt-2">لم يرفع العميل صورة
                                                            الهوية لهؤلاء المرافقين بعد.</p>
                                                    </div>
                                                @endif

                                                {{-- إيصال الدفع --}}
                                                <div
                                                    class="bg-slate-50 p-3 rounded-xl border border-slate-200 space-y-3 mb-4">
                                                    <div class="flex items-center justify-between">
                                                        <label class="text-xs font-bold text-slate-700">طريقة وإيصال
                                                            الدفع</label>
                                                        @if (strtolower((string) $booking->payment_method) !== '')
                                                            <span
                                                                class="ab-badge ab-mute">{{ $payLabel($booking->payment_method) }}</span>
                                                        @endif
                                                    </div>

                                                    @if ($booking->bank_receipt)
                                                        <div
                                                            class="overflow-hidden rounded-xl border border-slate-200 bg-white p-2">
                                                            <a href="{{ asset($booking->bank_receipt) }}"
                                                                target="_blank">
                                                                <img src="{{ asset($booking->bank_receipt) }}"
                                                                    alt="إيصال الدفع"
                                                                    class="w-full max-h-56 object-contain rounded-lg">
                                                            </a>
                                                        </div>
                                                    @else
                                                        <div
                                                            class="p-3 rounded-xl text-center text-xs text-slate-500 bg-white border border-dashed border-slate-300">
                                                            لا توجد صورة إيصال مرفقة لهذا الحجز (قد يكون الدفع إلكترونياً).
                                                        </div>
                                                    @endif
                                                </div>

                                                @include('agency.bookings._client_requests', [
                                                    'booking' => $booking,
                                                ])

                                                <form method="POST"
                                                    action="{{ route('agency.bookings', $booking->id) }}"
                                                    class="space-y-5 text-right mt-4">
                                                    @csrf
                                                    @method('PUT')

                                                    {{-- بيانات العميل --}}
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        <div>
                                                            <label class="ab-label">اسم العميل الرئيسي</label>
                                                            <input type="text" name="customer_name"
                                                                value="{{ $booking->customer_name }}" required
                                                                class="ab-input">
                                                        </div>
                                                        <div>
                                                            <label class="ab-label">رقم الهاتف</label>
                                                            <input type="text" name="customer_phone"
                                                                value="{{ $booking->customer_phone }}" dir="ltr"
                                                                class="ab-input text-right">
                                                        </div>
                                                    </div>

                                                    {{-- تفاصيل المسافرين --}}
                                                    @if ($booking->bookingSeats->count() > 0)
                                                        <div class="space-y-4 border-t border-slate-100 pt-4">
                                                            <h4 class="text-sm font-bold text-slate-800">المسافرون والمقاعد
                                                                الإضافية</h4>

                                                            @foreach ($groupedSeats as $group)
                                                                @php $allSeatsInGroup = array_merge([$group['main']], $group['additional']); @endphp

                                                                <div class="space-y-3">
                                                                    @foreach ($allSeatsInGroup as $seatItem)
                                                                        @php
                                                                            $seat = $seatItem['seat'];
                                                                            $index = $seatItem['index'];
                                                                            $isMainInGroup = $loop->first;
                                                                            $seatNum = str_replace(
                                                                                ', ',
                                                                                ', #',
                                                                                (string) $seatLabel($seat),
                                                                            );
                                                                            $isUnv =
                                                                                isset(
                                                                                    $unverifiedByBooking[$booking->id],
                                                                                ) &&
                                                                                collect($unverified)->contains(
                                                                                    'national_id',
                                                                                    trim(
                                                                                        (string) $seat->passenger_national_id,
                                                                                    ),
                                                                                );
                                                                        @endphp

                                                                        <div class="p-4 rounded-xl border space-y-4 {{ $isMainInGroup ? '' : 'mr-5' }}"
                                                                            :class="seats[{{ $index }}]
                                                                                .room_type === 'additional' ?
                                                                                'bg-amber-50/50 border-amber-200' :
                                                                                'bg-slate-50 border-slate-200'">

                                                                            <div class="flex justify-between items-center">
                                                                                <div>
                                                                                    <span
                                                                                        class="text-sm font-bold text-slate-800 flex items-center gap-2 flex-wrap">
                                                                                        {{ $seat->passenger_name }}
                                                                                        @if ($isUnv)
                                                                                            <span
                                                                                                class="ab-badge ab-bad">غير
                                                                                                موثق</span>
                                                                                        @endif
                                                                                        <span
                                                                                            x-show="seats[{{ $index }}].room_type === 'additional'"
                                                                                            class="ab-badge ab-warn">مقعد
                                                                                            إضافي مرتبط</span>
                                                                                    </span>
                                                                                    <span
                                                                                        class="text-[11px] text-slate-400 mt-0.5 block">المقعد
                                                                                        #{{ $seatNum }}</span>
                                                                                </div>
                                                                            </div>

                                                                            <input type="hidden"
                                                                                name="seats[{{ $seat->id }}][seat_id]"
                                                                                value="{{ $seat->id }}">

                                                                            {{-- الغرفة --}}
                                                                            <div class="space-y-3">
                                                                                <label
                                                                                    class="block text-xs font-bold text-slate-700">نوع
                                                                                    الغرفة</label>

                                                                                <div class="flex items-center justify-between p-3 rounded-xl border bg-white"
                                                                                    :class="seats[{{ $index }}]
                                                                                        .is_shared ? 'border-blue-400' :
                                                                                        'border-slate-200'">
                                                                                    <div>
                                                                                        <span
                                                                                            class="text-xs font-bold text-slate-800 block">غرفة
                                                                                            مشتركة</span>
                                                                                        <span
                                                                                            class="text-[11px] text-slate-400">مشاركة
                                                                                            الغرفة مع مسافرين آخرين بنفس
                                                                                            الرحلة</span>
                                                                                    </div>
                                                                                    <label class="cursor-pointer">
                                                                                        <input type="checkbox"
                                                                                            name="seats[{{ $seat->id }}][is_room_shared]"
                                                                                            value="1"
                                                                                            x-model="seats[{{ $index }}].is_shared"
                                                                                            class="sr-only peer">
                                                                                        <span class="ab-switch"></span>
                                                                                    </label>
                                                                                </div>

                                                                                <div
                                                                                    class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                                                    @foreach ($roomOptions as $roomKey => $roomDetails)
                                                                                        @php
                                                                                            $cleanKey = strtolower(
                                                                                                trim($roomKey),
                                                                                            );
                                                                                            if (
                                                                                                $cleanKey === 'shared'
                                                                                            ) {
                                                                                                continue;
                                                                                            }
                                                                                            $roomPrice =
                                                                                                $roomDetails['price'] ??
                                                                                                0;
                                                                                        @endphp
                                                                                        <label
                                                                                            class="relative block cursor-pointer select-none">
                                                                                            <input type="radio"
                                                                                                name="seats[{{ $seat->id }}][room_type]"
                                                                                                value="{{ $cleanKey }}"
                                                                                                x-model="seats[{{ $index }}].room_type"
                                                                                                @change="updateRoomPackageMeals({{ $index }})"
                                                                                                class="peer hidden">
                                                                                            <div
                                                                                                class="ab-opt peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700">
                                                                                                {{ $roomIcons[$cleanKey] ?? '' }}
                                                                                                {{ $roomNamesAr[$cleanKey] ?? $roomKey }}
                                                                                                <span
                                                                                                    class="block text-[11px] font-medium mt-1 opacity-70">{{ number_format($roomPrice, 2) }}
                                                                                                    ر.س</span>
                                                                                            </div>
                                                                                        </label>
                                                                                    @endforeach

                                                                                    <label
                                                                                        class="relative block cursor-pointer select-none">
                                                                                        <input type="radio"
                                                                                            name="seats[{{ $seat->id }}][room_type]"
                                                                                            value="additional"
                                                                                            x-model="seats[{{ $index }}].room_type"
                                                                                            @change="seats[{{ $index }}].is_shared = false; updateRoomPackageMeals({{ $index }})"
                                                                                            class="peer hidden">
                                                                                        <div
                                                                                            class="ab-opt peer-checked:border-amber-500 peer-checked:bg-amber-50 peer-checked:text-amber-700">
                                                                                            مقعد إضافي
                                                                                            <span
                                                                                                class="block text-[11px] font-medium mt-1 opacity-70">للمساحة
                                                                                                فقط</span>
                                                                                        </div>
                                                                                    </label>
                                                                                </div>
                                                                            </div>

                                                                            {{-- الوجبات --}}
                                                                            <div x-show="seats[{{ $index }}].room_type !== 'additional'"
                                                                                x-transition
                                                                                class="bg-white p-3 rounded-xl border border-slate-200 space-y-3">
                                                                                <label
                                                                                    class="block text-xs font-bold text-slate-700">خيارات
                                                                                    الوجبات</label>

                                                                                <div class="space-y-2">
                                                                                    <label
                                                                                        class="block text-[11px] text-slate-500">باقات
                                                                                        الوجبات للمقعد (اختياري)</label>
                                                                                    <div
                                                                                        class="grid grid-cols-2 sm:grid-cols-3 gap-2 items-stretch">
                                                                                        <label
                                                                                            class="relative flex cursor-pointer select-none">
                                                                                            <input type="radio"
                                                                                                name="seats[{{ $seat->id }}][meal_package]"
                                                                                                value=""
                                                                                                x-model="seats[{{ $index }}].meal_pkg"
                                                                                                class="peer hidden">
                                                                                            <div
                                                                                                class="ab-opt w-full flex items-center justify-center peer-checked:border-slate-500 peer-checked:bg-slate-100 peer-checked:text-slate-800">
                                                                                                بدون باقة</div>
                                                                                        </label>

                                                                                        @foreach ($uiMealPackages as $mName => $mPrice)
                                                                                            @php $mKey = trim($mName); @endphp
                                                                                            <label
                                                                                                class="relative flex cursor-pointer select-none">
                                                                                                <input type="radio"
                                                                                                    name="seats[{{ $seat->id }}][meal_package]"
                                                                                                    value="{{ $mKey }}"
                                                                                                    x-model="seats[{{ $index }}].meal_pkg"
                                                                                                    class="peer hidden">
                                                                                                <div
                                                                                                    class="ab-opt w-full peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700">
                                                                                                    {{ $packageLabels[$mKey] ?? $mKey }}
                                                                                                    <span
                                                                                                        class="block text-[11px] font-medium mt-1 opacity-70">{{ number_format($mPrice, 2) }}
                                                                                                        ر.س</span>
                                                                                                </div>
                                                                                            </label>
                                                                                        @endforeach
                                                                                    </div>
                                                                                </div>

                                                                                <div class="space-y-2 pt-3 border-t border-slate-100"
                                                                                    x-show="!seats[{{ $index }}].meal_pkg">
                                                                                    <label
                                                                                        class="block text-[11px] text-slate-500">أو
                                                                                        وجبات فردية (إذا لم تختر
                                                                                        باقة):</label>
                                                                                    <div class="flex flex-wrap gap-4">
                                                                                        @foreach ([['bf', 'breakfast', '🥐 فطور', $bfPrice], ['ln', 'lunch', '🍲 غداء', $lnPrice], ['dn', 'dinner', '🍖 عشاء', $dnPrice]] as [$field, $mealKey, $mealLabel, $mealPrice])
                                                                                            <label
                                                                                                class="flex items-center gap-2 cursor-pointer select-none"
                                                                                                :class="{
                                                                                                    'opacity-50 pointer-events-none': isMealIncludedInPackage(
                                                                                                        {{ $index }},
                                                                                                        '{{ $mealKey }}'
                                                                                                    )
                                                                                                }">
                                                                                                <input type="checkbox"
                                                                                                    name="seats[{{ $seat->id }}][{{ $field }}]"
                                                                                                    value="1"
                                                                                                    x-model="seats[{{ $index }}].{{ $field }}"
                                                                                                    class="w-4 h-4 rounded text-blue-600 border-slate-300">
                                                                                                <span
                                                                                                    class="text-xs font-semibold text-slate-700">
                                                                                                    {{ $mealLabel }}
                                                                                                    <span
                                                                                                        x-show="isMealIncludedInPackage({{ $index }}, '{{ $mealKey }}')"
                                                                                                        class="text-[10px]"
                                                                                                        style="color:var(--ab-ok)">(مشمول)</span>
                                                                                                    <span
                                                                                                        x-show="!isMealIncludedInPackage({{ $index }}, '{{ $mealKey }}')"
                                                                                                        class="text-slate-400">({{ number_format($mealPrice, 2) }})</span>
                                                                                                </span>
                                                                                            </label>
                                                                                        @endforeach
                                                                                    </div>
                                                                                </div>
                                                                            </div>

                                                                            {{-- الخدمات الإضافية --}}
                                                                            <div x-show="seats[{{ $index }}].services && seats[{{ $index }}].services.length > 0 && seats[{{ $index }}].room_type !== 'additional'"
                                                                                x-transition
                                                                                class="bg-white p-3 rounded-xl border border-slate-200 space-y-2">
                                                                                <label
                                                                                    class="block text-xs font-bold text-slate-700">خدمات
                                                                                    إضافية للمسافر</label>
                                                                                <div
                                                                                    class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                                                    <template
                                                                                        x-for="(service, sIdx) in seats[{{ $index }}].services"
                                                                                        :key="sIdx">
                                                                                        <label
                                                                                            class="flex items-center justify-between p-2.5 cursor-pointer select-none border rounded-xl transition"
                                                                                            :class="service.selected ?
                                                                                                'border-blue-600 bg-blue-50' :
                                                                                                'border-slate-200 hover:border-slate-300'">
                                                                                            <input type="hidden"
                                                                                                :name="'seats[{{ $seat->id }}][extra_services][' +
                                                                                                sIdx + '][name]'"
                                                                                                :value="service.name">
                                                                                            <input type="hidden"
                                                                                                :name="'seats[{{ $seat->id }}][extra_services][' +
                                                                                                sIdx + '][price]'"
                                                                                                :value="service.price">
                                                                                            <input type="hidden"
                                                                                                :name="'seats[{{ $seat->id }}][extra_services][' +
                                                                                                sIdx + '][selected]'"
                                                                                                :value="service.selected ? '1' :
                                                                                                    '0'">

                                                                                            <div
                                                                                                class="flex items-center gap-2">
                                                                                                <input type="checkbox"
                                                                                                    x-model="service.selected"
                                                                                                    class="w-4 h-4 rounded text-blue-600 border-slate-300">
                                                                                                <span
                                                                                                    class="text-xs font-semibold text-slate-700"
                                                                                                    x-text="service.name"></span>
                                                                                            </div>
                                                                                            <span
                                                                                                class="text-[11px] font-bold text-slate-500"
                                                                                                x-text="parseFloat(service.price).toFixed(2) + ' ر.س'"></span>
                                                                                        </label>
                                                                                    </template>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    {{-- حالة الحجز والدفع --}}
                                                    <div
                                                        class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-4">
                                                        <div>
                                                            <label class="ab-label">تحديث حالة الحجز</label>
                                                            <select name="status" class="ab-input">
                                                                <option value="pending" @selected($booking->status == 'pending')>معلق
                                                                    (قيد الانتظار)</option>
                                                                <option value="confirmed" @selected(in_array($booking->status, ['confirmed', 'approved']))>
                                                                    مؤكد (موافق عليه)</option>
                                                                <option value="completed" @selected($booking->status == 'completed')>
                                                                    مكتمل (تمت الرحلة)</option>
                                                                <option value="cancelled" @selected($booking->status == 'cancelled')>
                                                                    ملغي</option>
                                                                <option value="requestC" @selected($booking->status == 'requestC')>طلب
                                                                    إلغاء</option>
                                                            </select>
                                                        </div>

                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                                            <div>
                                                                <label class="ab-label">تحديث حالة الدفع</label>
                                                                <select name="payment_status" class="ab-input">
                                                                    <option value="pending" @selected($booking->payment_status == 'pending')>
                                                                        لم يتم الدفع</option>
                                                                    <option value="unpaid" @selected($booking->payment_status == 'unpaid')>
                                                                        غير مدفوع</option>
                                                                    <option value="partial" @selected($booking->payment_status == 'partial')>
                                                                        دفع جزئي</option>
                                                                    <option value="paid" @selected($booking->payment_status == 'paid')>
                                                                        مدفوع (من العميل)</option>
                                                                    <option value="paidof" @selected($booking->payment_status == 'paidof')>
                                                                        مدفوع (من وكالة)</option>
                                                                    <option value="failed" @selected($booking->payment_status == 'failed')>
                                                                        فشل الدفع</option>
                                                                    <option value="refunded"
                                                                        @selected($booking->payment_status == 'refunded')>تم الاسترجاع</option>
                                                                </select>
                                                            </div>
                                                            <div>
                                                                <label class="ab-label">المبلغ الإجمالي المحفوظ
                                                                    (للمرجعية)</label>
                                                                <input type="text"
                                                                    value="{{ number_format($savedGross, 2) }} ر.س"
                                                                    disabled class="ab-input"
                                                                    style="background:#f1f5f9;color:#94a3b8;cursor:not-allowed">
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="flex justify-end gap-2 pt-4 border-t border-slate-100">
                                                        <button type="button" @click="close()"
                                                            class="ab-btn">إلغاء</button>
                                                        <button type="submit" class="ab-btn ab-btn-primary">حفظ
                                                            التحديثات</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                {{-- =================== نهاية نافذة التعديل =================== --}}
                            </td>
                        </tr>

                        {{-- ================= صف التفاصيل (مخفي افتراضياً) ================= --}}
                        <tr x-show="open || showAll" x-transition style="display:none"
                            class="{{ $booking->status === 'requestC' ? 'bg-rose-50/30' : 'bg-slate-50/70' }}">
                            <td colspan="5" class="px-4 pb-4 pt-1">
                                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">

                                    {{-- المقاعد والغرف --}}
                                    <div class="ab-block">
                                        <p class="ab-block-title">المقاعد والغرف</p>
                                        @if ($totalSeatsCount > 0)
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($allSeatNumbers as $sNum)
                                                    <span class="ab-chip">{{ $sNum }}</span>
                                                @endforeach
                                            </div>
                                            <div class="flex flex-wrap gap-1.5 mt-2">
                                                @foreach ($allRoomsList as $r)
                                                    <span
                                                        class="ab-badge {{ $r['type'] === 'additional' ? 'ab-warn' : 'ab-mute' }}">{{ $r['label'] }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            @php $fallbackType = strtolower(trim($booking->room_type ?? '')); @endphp
                                            <p class="text-xs text-slate-400">لا توجد مقاعد (ملغي) —
                                                {{ $roomNamesAr[$fallbackType] ?? ($booking->room_type ?: 'غرفة غير محددة') }}
                                            </p>
                                        @endif
                                    </div>

                                    {{-- تفاصيل المبلغ --}}
                                    <div class="ab-block">
                                        <p class="ab-block-title">تفاصيل المبلغ</p>
                                        <dl class="space-y-1 text-xs">
                                            <div class="flex justify-between">
                                                <dt class="text-slate-500">الإجمالي</dt>
                                                <dd class="font-semibold">{{ number_format($totalWithVat, 2) }}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-slate-500">المدفوع</dt>
                                                <dd class="font-semibold" style="color:var(--ab-ok)">
                                                    {{ number_format($paidAmount, 2) }}</dd>
                                            </div>
                                            @if (!$closed && $remainingAmount > 0.009)
                                                <div class="flex justify-between">
                                                    <dt class="text-slate-500">المتبقي</dt>
                                                    <dd class="font-semibold" style="color:var(--ab-bad)">
                                                        {{ number_format($remainingAmount, 2) }}</dd>
                                                </div>
                                            @endif
                                            @if ($vatAmount > 0)
                                                <div class="flex justify-between">
                                                    <dt class="text-slate-500">الضريبة</dt>
                                                    <dd>{{ number_format($vatAmount, 2) }}</dd>
                                                </div>
                                            @endif
                                            @if ($extraPaidTotal > 0)
                                                <div class="flex justify-between">
                                                    <dt class="text-slate-500">دفعات إضافية</dt>
                                                    <dd>{{ number_format($extraPaidTotal, 2) }}</dd>
                                                </div>
                                            @endif
                                            @if ($refundsTotal > 0)
                                                <div class="flex justify-between">
                                                    <dt class="text-slate-500">مسترد للعميل</dt>
                                                    <dd class="font-semibold" style="color:var(--ab-bad)">
                                                        {{ number_format($refundsTotal, 2) }}</dd>
                                                </div>
                                            @endif
                                        </dl>
                                    </div>

                                    {{-- طلب التعديل --}}
                                    <div class="ab-block">
                                        <p class="ab-block-title">طلب التعديل</p>
                                        @if ($openMod)
                                            <a href="{{ route('agency.modifications.index') }}"
                                                class="block hover:opacity-80 transition">
                                                <p class="text-xs font-bold text-slate-800">طلب تعديل من المسافر</p>
                                                <p class="text-[11px] font-semibold mt-0.5"
                                                    style="color:var(--ab-brand)">{{ $modLabels[$openMod->status] }}</p>
                                                @if ($openMod->traveler_note)
                                                    <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                                        {{ \Illuminate\Support\Str::limit($openMod->traveler_note, 80) }}
                                                    </p>
                                                @endif
                                                <span class="text-[11px] font-semibold mt-1 inline-block"
                                                    style="color:var(--ab-brand)">فتح الطلب ←</span>
                                            </a>
                                        @else
                                            <p class="text-xs text-slate-400">لا يوجد طلب</p>
                                        @endif
                                    </div>

                                    {{-- التوثيق والتواريخ --}}
                                    <div class="ab-block">
                                        <p class="ab-block-title">المرافقون والتواريخ</p>
                                        @if (count($unverified) > 0)
                                            <ul class="space-y-1 mb-2">
                                                @foreach ($unverified as $u)
                                                    <li class="flex items-center justify-between gap-2 text-xs">
                                                        <span
                                                            class="font-semibold text-slate-800 truncate">{{ $u['name'] }}</span>
                                                        <span class="font-mono text-[11px]" style="color:var(--ab-bad)"
                                                            dir="ltr">{{ $u['national_id'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <p class="text-[11px] mb-2" style="color:var(--ab-bad)">لم يرفعوا صورة
                                                الهوية بعد.</p>
                                        @else
                                            <p class="text-xs text-slate-400 mb-2">كل المرافقين موثقون</p>
                                        @endif
                                        <p class="text-[11px] text-slate-500">تاريخ الحجز:
                                            {{ $booking->created_at?->format('Y-m-d') ?? 'غير متوفر' }}</p>
                                        @if ($dep)
                                            <p class="text-[11px] text-slate-500">موعد الرحلة:
                                                {{ $dep->format('Y-m-d H:i') }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="5" class="p-10 text-center text-sm text-slate-400">لا توجد حجوزات متاحة
                                حالياً.</td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>
    </div>

    {{-- ===================== نظام التصميم الموحّد للصفحة ===================== --}}
    <style>
        :root {
            --ab-ink: #0f172a;
            --ab-mute: #64748b;
            --ab-line: #e2e8f0;
            --ab-soft: #f8fafc;
            --ab-brand: #2563eb;
            --ab-brand-d: #1d4ed8;
            --ab-ok: #047857;
            --ab-okbg: #ecfdf5;
            --ab-warn: #b45309;
            --ab-warnbg: #fffbeb;
            --ab-bad: #be123c;
            --ab-badbg: #fff1f2;
        }

        @keyframes modalPop {
            from {
                opacity: 0;
                transform: translateY(14px) scale(.97);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-pop {
            animation: modalPop .22s ease-out both;
        }

        @media (prefers-reduced-motion: reduce) {
            .modal-pop {
                animation: none;
            }
        }

        /* بطاقات وحقول */
        .ab-card {
            background: #fff;
            border: 1px solid var(--ab-line);
            border-radius: 1rem;
        }

        .ab-input {
            width: 100%;
            background: #fff;
            border: 1px solid var(--ab-line);
            border-radius: .75rem;
            padding: .55rem .75rem;
            font-size: .8rem;
            font-weight: 500;
            color: var(--ab-ink);
            outline: none;
            transition: border-color .15s, box-shadow .15s;
        }

        .ab-input:focus {
            border-color: var(--ab-brand);
            box-shadow: 0 0 0 3px rgb(37 99 235 / .15);
        }

        textarea.ab-input {
            resize: vertical;
        }

        .ab-label {
            display: block;
            font-size: .7rem;
            font-weight: 600;
            color: var(--ab-mute);
            margin-bottom: .3rem;
        }

        /* الأزرار: ثلاثة أنماط فقط */
        .ab-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            padding: .5rem .9rem;
            border-radius: .75rem;
            font-size: .75rem;
            font-weight: 600;
            border: 1px solid var(--ab-line);
            background: #fff;
            color: #334155;
            cursor: pointer;
            white-space: nowrap;
            transition: background .15s, border-color .15s;
        }

        .ab-btn:hover {
            background: var(--ab-soft);
            border-color: #cbd5e1;
        }

        .ab-btn:focus-visible {
            outline: 2px solid var(--ab-brand);
            outline-offset: 2px;
        }

        .ab-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .ab-btn-primary {
            background: var(--ab-brand);
            border-color: var(--ab-brand);
            color: #fff;
        }

        .ab-btn-primary:hover {
            background: var(--ab-brand-d);
            border-color: var(--ab-brand-d);
        }

        .ab-btn-danger {
            background: var(--ab-bad);
            border-color: var(--ab-bad);
            color: #fff;
        }

        .ab-btn-danger:hover {
            background: #9f1239;
            border-color: #9f1239;
        }

        .ab-icon-btn {
            width: 2.1rem;
            height: 2.1rem;
            padding: 0;
        }

        /* الشارات: ok / warn / bad / mute */
        .ab-badge {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            padding: .2rem .55rem;
            border-radius: .5rem;
            font-size: .7rem;
            font-weight: 600;
            white-space: nowrap;
            border: 0;
        }

        .ab-ok {
            background: var(--ab-okbg);
            color: var(--ab-ok);
        }

        .ab-warn {
            background: var(--ab-warnbg);
            color: var(--ab-warn);
        }

        .ab-bad {
            background: var(--ab-badbg);
            color: var(--ab-bad);
        }

        .ab-mute {
            background: #f1f5f9;
            color: #475569;
        }

        .ab-dot {
            display: inline-block;
            width: .4rem;
            height: .4rem;
            border-radius: 9999px;
        }

        .ab-badge .ab-dot {
            background: currentColor;
        }

        button.ab-badge {
            cursor: pointer;
        }

        .ab-stat {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .35rem .7rem;
            background: #fff;
            border: 1px solid var(--ab-line);
            border-radius: .75rem;
            font-size: .75rem;
            font-weight: 600;
            color: #334155;
        }

        .ab-chip {
            display: inline-block;
            min-width: 1.6rem;
            text-align: center;
            padding: .15rem .45rem;
            border-radius: .4rem;
            background: #fff;
            border: 1px solid var(--ab-line);
            font-size: .7rem;
            font-weight: 600;
            color: #334155;
        }

        .ab-count {
            min-width: 1.1rem;
            height: 1.1rem;
            padding: 0 .25rem;
            border-radius: 9999px;
            background: var(--ab-bad);
            color: #fff;
            font-size: .65rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* التبويبات */
        .ab-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 2px;
            background: #f1f5f9;
            padding: 3px;
            border-radius: .75rem;
        }

        .ab-tab {
            padding: .4rem .8rem;
            border-radius: .55rem;
            font-size: .75rem;
            font-weight: 600;
            color: var(--ab-mute);
            cursor: pointer;
            transition: background .15s, color .15s;
        }

        .ab-tab:hover {
            color: var(--ab-ink);
        }

        .ab-tab.is-active {
            background: #fff;
            color: var(--ab-ink);
            box-shadow: 0 1px 2px rgb(15 23 42 / .1);
        }

        .ab-tab-danger {
            color: var(--ab-bad);
        }

        .ab-tab-danger.is-active {
            background: var(--ab-bad);
            color: #fff;
        }

        /* مفتاح التشغيل */
        .ab-switch {
            position: relative;
            display: inline-block;
            width: 2.4rem;
            height: 1.3rem;
            border-radius: 9999px;
            background: #cbd5e1;
            transition: background .15s;
            flex-shrink: 0;
        }

        .ab-switch::after {
            content: '';
            position: absolute;
            top: 2px;
            inset-inline-start: 2px;
            width: calc(1.3rem - 4px);
            height: calc(1.3rem - 4px);
            border-radius: 9999px;
            background: #fff;
            transition: transform .15s;
            box-shadow: 0 1px 2px rgb(0 0 0 / .2);
        }

        input:checked+.ab-switch {
            background: var(--ab-brand);
        }

        input:checked+.ab-switch::after {
            transform: translateX(-1.1rem);
        }

        input:focus-visible+.ab-switch {
            outline: 2px solid var(--ab-brand);
            outline-offset: 2px;
        }

        /* القائمة المنسدلة */
        .ab-menu {
            background: #fff;
            border: 1px solid var(--ab-line);
            border-radius: .75rem;
            padding: .25rem;
            box-shadow: 0 12px 32px -8px rgb(15 23 42 / .25);
        }

        .ab-menu-title {
            padding: .5rem .75rem .15rem;
            font-size: .65rem;
            font-weight: 600;
            color: #94a3b8;
        }

        .ab-menu-item {
            display: block;
            width: 100%;
            text-align: right;
            padding: .5rem .75rem;
            border-radius: .5rem;
            font-size: .75rem;
            font-weight: 600;
            color: #334155;
        }

        .ab-menu-item:hover {
            background: #f1f5f9;
        }

        .ab-menu-item.is-active {
            background: #eff6ff;
            color: var(--ab-brand);
        }

        .ab-menu-danger {
            color: var(--ab-bad);
        }

        .ab-menu-danger:hover {
            background: var(--ab-badbg);
        }

        /* النوافذ */
        .ab-overlay {
            position: fixed;
            inset: 0;
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
            background: rgb(15 23 42 / .5);
            backdrop-filter: blur(4px);
            overscroll-behavior: contain;
            overflow-y: auto;
        }

        .ab-overlay.top {
            align-items: flex-start;
        }

        .ab-modal {
            background: #fff;
            border-radius: 1.25rem;
            padding: 1.5rem;
            box-shadow: 0 24px 60px -12px rgb(15 23 42 / .4);
        }

        .ab-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: .75rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .ab-modal-head h3 {
            font-size: .95rem;
            font-weight: 700;
            color: var(--ab-ink);
        }

        .ab-x {
            color: #94a3b8;
            font-size: 1.1rem;
            font-weight: 700;
            line-height: 1;
            padding: .25rem .4rem;
            border-radius: .5rem;
        }

        .ab-x:hover {
            color: #475569;
            background: #f1f5f9;
        }

        .ab-status-ico {
            width: 3rem;
            height: 3rem;
            border-radius: 9999px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .ab-sum {
            background: var(--ab-soft);
            border: 1px solid var(--ab-line);
            border-radius: .75rem;
            padding: .5rem;
            color: var(--ab-mute);
            font-weight: 600;
        }

        .ab-sum b {
            display: block;
            color: var(--ab-ink);
            font-size: .85rem;
            margin-top: .15rem;
        }

        /* خيارات الاختيار (غرف / باقات) */
        .ab-opt {
            padding: .6rem .5rem;
            text-align: center;
            font-size: .75rem;
            font-weight: 600;
            color: #475569;
            background: #fff;
            border: 1px solid var(--ab-line);
            border-radius: .75rem;
            transition: background .15s, border-color .15s;
        }

        .ab-opt:hover {
            background: var(--ab-soft);
        }

        /* صف التفاصيل */
        .ab-block {
            background: #fff;
            border: 1px solid var(--ab-line);
            border-radius: .75rem;
            padding: .75rem;
        }

        .ab-block-title {
            font-size: .7rem;
            font-weight: 700;
            color: var(--ab-mute);
            margin-bottom: .5rem;
        }
    </style>

    {{-- تنسيقات الفاتورة وسند القبض (تُنسخ أيضاً لنافذة الطباعة) --}}
    <style id="receiptStyles">
        .rc {
            font-family: Tahoma, Arial, sans-serif;
            color: #111;
            direction: rtl;
            background: #fff;
            padding: 22px 26px;
            font-size: 12px;
            line-height: 1.5;
            border-radius: 6px;
        }

        .rc table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .rc th,
        .rc td {
            border: 1px solid #6b6b6b;
            padding: 5px 8px;
            text-align: center;
            font-size: 11px;
            vertical-align: middle;
        }

        .rc th {
            background: #9d9d9d;
            font-weight: 700;
        }

        .rc .rc-empty {
            border: 1px solid #6b6b6b;
            background: #fff;
        }

        .rc .rc-head,
        .rc .rc-head td,
        .rc .rc-meta,
        .rc .rc-meta td {
            border: none;
        }

        .rc .rc-head td {
            vertical-align: top;
            padding: 0;
        }

        .rc .rc-head-contact {
            text-align: left;
            font-size: 10px;
            width: 40%;
        }

        .rc .rc-head-agency {
            text-align: right;
        }

        .rc .rc-logo {
            max-height: 70px;
            max-width: 140px;
            margin-bottom: 4px;
        }

        .rc .rc-agency-name {
            font-size: 15px;
            font-weight: 800;
        }

        .rc .rc-small {
            font-size: 10px;
            color: #444;
        }

        .rc .rc-title {
            text-align: center;
            font-size: 24px;
            font-weight: 800;
            margin: 14px 0 10px;
        }

        .rc .rc-meta td {
            font-size: 11px;
            padding: 2px 0;
        }

        .rc .rc-amount {
            font-size: 15px;
            font-weight: 800;
        }

        .rc .rc-sign,
        .rc .rc-sign td {
            border: none;
        }

        .rc .rc-sign td {
            padding-top: 14px;
            font-size: 11px;
            font-weight: 700;
            width: 50%;
        }

        .rc .rc-sign-line {
            margin-top: 34px;
            border-top: 1px dashed #6b6b6b;
            width: 160px;
            padding-top: 3px;
            font-size: 10px;
            font-weight: 400;
            text-align: center;
            color: #444;
        }

        .rc .rc-sign td:last-child .rc-sign-line {
            margin-right: auto;
            margin-left: 0;
        }

        .rc .rc-notes {
            margin-top: 14px;
            font-size: 10.5px;
        }

        .rc .rc-notes-title {
            font-weight: 800;
            margin-bottom: 4px;
        }

        .rc .rc-notes ul {
            margin: 0;
            padding: 0 18px 0 0;
            list-style: disc;
        }

        .rc .rc-notes li {
            margin-bottom: 2px;
        }

        /* التذكرة الطويلة */
        .rc-ticket {
            max-width: 340px;
            margin: 0 auto;
        }

        .rc-ticket .tk-head {
            text-align: center;
            font-size: 11px;
            margin-bottom: 8px;
        }

        .rc-ticket .tk-no {
            font-weight: 800;
            font-size: 14px;
            margin-top: 6px;
            text-align: right;
        }

        .rc-ticket th {
            background: #fff;
            text-align: right;
            width: 38%;
        }

        .rc-ticket table {
            margin-bottom: 14px;
        }

        /* فاتورة مبيعات */
        .rc-sale .sl-head {
            text-align: center;
            margin-bottom: 14px;
        }

        .rc-sale .sl-box {
            border: 1px solid #111;
            padding: 16px 20px;
        }

        .rc-sale .sl-title {
            text-align: center;
            font-size: 15px;
            font-weight: 800;
            text-decoration: underline;
            margin-bottom: 10px;
        }

        .rc-sale table,
        .rc-sale td {
            border: none !important;
            text-align: right;
            font-size: 12px;
            padding: 6px 4px;
        }

        .rc-sale .sl-hr {
            border: 0;
            border-top: 1px solid #111;
            margin: 10px 0;
        }

        .rc-sale .sl-pay td {
            vertical-align: middle;
            line-height: 2;
        }

        .rc-sale .sl-terms {
            font-size: 11px;
            margin-top: 8px;
        }

        .rc-sale .sl-terms-title {
            font-weight: 800;
            text-decoration: underline;
        }

        .rc-sale .sl-terms ul {
            margin: 4px 0;
            padding: 0 16px 0 0;
            list-style: disc;
        }

        .rc-sale .sl-sign td {
            text-align: center;
            padding-top: 14px;
        }

        .rc-sale .sl-foot {
            border-top: 1px solid #111;
            margin-top: 16px;
            padding-top: 6px;
            text-align: center;
            font-weight: 700;
        }

        .rc .rc-qr svg {
            width: 100px;
            height: 100px;
        }
        .rc .rc-notes-edit {
    outline: 2px dashed #2563eb;
    outline-offset: 4px;
    border-radius: 4px;
    background: #f8fafc;
    min-height: 40px;
}

        /* سند القبض */
        .rc.rc-v {
            padding: 0;
            overflow: hidden;
            color: #0d2b5c;
            font-size: 13px;
            border-radius: 10px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .rc-v * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rc-v .rv-wave { height: 14px; background: linear-gradient(90deg, #3cc3d6 0%, #0b4f9c 45%, #0d2b5c 100%); }
        .rc-v .rv-wave-top { border-bottom-right-radius: 100% 100%; }
        .rc-v .rv-wave-bottom { border-top-left-radius: 100% 100%; }
        .rc-v .rv-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px 28px 6px; }
        .rc-v .rv-agency { display: flex; align-items: center; gap: 12px; }
        .rc-v .rv-agency img { max-width: 80px; max-height: 70px; }
        .rc-v .rv-agency-name { font-size: 18px; font-weight: 800; }
        .rc-v .rv-muted { font-size: 11px; color: #5b6b86; }
        .rc-v .rv-brand { text-align: center; border-right: 2px solid #9db0cf; padding-right: 24px; }
        .rc-v .rv-brand img { max-height: 55px; max-width: 150px; }
        .rc-v .rv-brand-name { font-size: 34px; font-weight: 900; line-height: 1.2; }
        .rc-v .rv-title-wrap { display: flex; align-items: center; gap: 0; padding: 4px 28px 14px; }
        .rc-v .rv-title-wrap::before,
        .rc-v .rv-title-wrap::after { content: ""; flex: 1; border-top: 2px solid #9db0cf; }
        .rc-v .rv-title { background: #0d3672; color: #fff; text-align: center; border-radius: 10px; padding: 8px 60px; }
        .rc-v .rv-title b { display: block; font-size: 28px; }
        .rc-v .rv-title span { font-size: 14px; }
        .rc-v .rv-meta { display: flex; margin: 0 24px 14px; border: 1px solid #cdd8ea; border-radius: 10px; background: #f4f7fd; text-align: center; font-weight: 700; }
        .rc-v .rv-meta > div { flex: 1; padding: 8px 16px; }
        .rc-v .rv-meta > div + div { border-right: 1px solid #9db0cf; }
        .rc-v .rv-pill { background: #e3eaf8; border-radius: 8px; padding: 4px; margin-top: 4px; font-size: 16px; font-weight: 800; white-space: pre-wrap; }
        .rc-v .rv-box { margin: 0 24px; border: 1px solid #cdd8ea; border-radius: 10px; overflow: hidden; }
        .rc-v .rv-row { display: flex; }
        .rc-v .rv-row + .rv-row { border-top: 1px solid #cdd8ea; }
        .rc-v .rv-label { width: 30%; background: #eef2fb; padding: 9px 14px; font-weight: 700; }
        .rc-v .rv-label span { display: inline-block; width: 24px; }
        .rc-v .rv-value { flex: 1; padding: 9px 14px; text-align: center; font-weight: 800; font-size: 15px; overflow-wrap: anywhere; }
        .rc-v .rv-amount { font-size: 21px; }
        .rc-v .rv-status { display: inline-block; background: #d9f2e1; color: #14663a; border-radius: 20px; padding: 2px 48px; }
        .rc-v .rv-bottom { display: flex; align-items: center; margin: 14px 24px; padding-top: 14px; border-top: 2px solid #9db0cf; text-align: center; }
        .rc-v .rv-bottom > div { flex: 1; }
        .rc-v .rv-thanks { font-size: 13px; }
        .rc-v .rv-thanks b { font-size: 16px; }
        .rc-v .rv-stamp-wrap { display: flex; justify-content: center; border-right: 1px solid #9db0cf; border-left: 1px solid #9db0cf; }
        .rc-v .rv-stamp { width: 135px; height: 135px; border: 4px double #1d5bb0; border-radius: 50%; color: #1d5bb0; display: flex; flex-direction: column; justify-content: center; align-items: center; }
        .rc-v .rv-stamp b { font-size: 24px; }
        .rc-v .rv-stamp span, .rc-v .rv-stamp small { font-size: 10px; font-weight: 700; }
        .rc-v .rv-qr svg { width: 100px; height: 100px; }
        .rc-v .rv-qr div { font-size: 11px; font-weight: 700; }
        .rc-v .rv-foot { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px; margin: 0 24px 12px; padding: 8px 14px; background: #eef2fb; border-radius: 8px; font-weight: 700; font-size: 12px; }
    </style>

    <script>
        // قفل تمرير الصفحة الخلفية أثناء فتح أي نافذة (عدّاد يدعم أكثر من نافذة)
        (function() {
            let locks = 0;
            window.lockBody = function(delta) {
                locks = Math.max(0, locks + delta);
                const v = locks > 0 ? 'hidden' : '';
                document.documentElement.style.overflow = v;
                document.body.style.overflow = v;
            };
        })();

        function printReceipt(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const clone = el.cloneNode(true);
    clone.querySelectorAll('[contenteditable]').forEach(n => n.removeAttribute('contenteditable'));
    clone.querySelectorAll('.rc-notes-edit').forEach(n => n.classList.remove('rc-notes-edit'));

    const css = document.getElementById('receiptStyles').textContent;
    const w = window.open('', '_blank', 'width=900,height=1100');
    if (!w) {
        alert('اسمح بالنوافذ المنبثقة لطباعة السند');
        return;
    }
    w.document.write(
        '<!DOCTYPE html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><title>طباعة</title><style>' +
        css +
        '@@page{size:A4;margin:10mm}body{margin:0}.rc{padding:0}.no-print{display:none!important}</style></head><body>' +
        clone.outerHTML +
        '</body></html>'
    );
    w.document.close();
    w.addEventListener('load', function() {
        w.focus();
        w.print();
    });
}

        // ctx = بيانات Alpine الخاصة بصف الحجز (تُمرَّر من الزر عبر $data لأن النافذة صارت داخل body)
        async function runBookingAction(ctx, bookingId, phone, name) {
            if (!ctx) return;
            ctx.actionBusy = true;
            ctx.actionMsg = '';
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const jsonHeaders = {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            };
            try {
                if (ctx.actionModal === 'invoice') {
                    const res = await fetch(`/agency/bookings/${bookingId}/invoice`, {
                        method: 'POST',
                        headers: jsonHeaders
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'تعذر إصدار الفاتورة');
                    window.open(data.print_url, '_blank');
                    ctx.close();
                } else if (ctx.actionModal === 'sms') {
                    const res = await fetch(`/agency/bookings/${bookingId}/sms`, {
                        method: 'POST',
                        headers: jsonHeaders,
                        body: JSON.stringify({
                            phone,
                            body: ctx.smsBody || `تأكيد الحجز #${bookingId} للعميل ${name}`,
                            template_key: 'custom'
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'فشل الإرسال');
                    ctx.actionMsg = 'تم قبول الرسالة من المزود';
                } else if (ctx.actionModal === 'whatsapp') {
                    const res = await fetch(`/agency/bookings/${bookingId}/whatsapp`, {
                        method: 'POST',
                        headers: jsonHeaders,
                        body: JSON.stringify({
                            phone,
                            mode: 'manual',
                            body: ctx.waBody || `تفاصيل حجزك رقم ${bookingId}`
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'فشل المشاركة');
                    if (data.wa_url) window.open(data.wa_url, '_blank');
                } else if (ctx.actionModal === 'link') {
                    const res = await fetch(`/agency/bookings/${bookingId}/customer-link`, {
                        method: 'POST',
                        headers: jsonHeaders
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'تعذر إنشاء الرابط');
                    ctx.customerLink = data.url;
                    try {
                        await navigator.clipboard.writeText(data.url);
                        ctx.actionMsg = 'تم نسخ الرابط';
                    } catch (_) {
                        ctx.actionMsg = 'انسخ الرابط يدوياً';
                    }
                } else if (ctx.actionModal === 'credit') {
                    const res = await fetch(`/agency/bookings/${bookingId}/credit`, {
                        method: 'POST',
                        headers: jsonHeaders,
                        body: JSON.stringify({
                            wallet_type: 'agency',
                            amount: ctx.creditAmount,
                            method: 'cash',
                            reason: 'إضافة رصيد من الحجز',
                            idempotency_key: 'CR-' + bookingId + '-' + Date.now()
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'تعذر إضافة الرصيد');
                    ctx.actionMsg = 'تمت إضافة الرصيد';
                } else if (ctx.actionModal === 'points') {
                    const res = await fetch(`/agency/bookings/${bookingId}/points`, {
                        method: 'POST',
                        headers: jsonHeaders,
                        body: JSON.stringify({
                            points: ctx.pointsAmount,
                            notes: 'صرف نقاط'
                        })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'تعذر صرف النقاط');
                    ctx.actionMsg = 'تم الصرف. الرصيد: ' + data.balance_after;
                }
            } catch (e) {
                ctx.actionMsg = e.message;
            } finally {
                ctx.actionBusy = false;
            }
        }

        async function submitRefund(ctx, url, fileInput) {
            if (!ctx || ctx.refund.busy) return;
            const r = ctx.refund;
            if (!confirm('تأكيد استرجاع ' + r.amount + ' ر.س للعميل؟ سيتم تعديل الحجز وإصدار المستندات.')) return;
            r.busy = true;
            r.msg = '';
            try {
                const fd = new FormData();
                fd.append('type', r.type);
                fd.append('amount', r.amount);
                fd.append('method', r.method);
                fd.append('reference', r.reference || '');
                fd.append('reason', r.reason);
                fd.append('notes', r.notes || '');
                if (r.seat) fd.append('booking_seat_id', r.seat);
                fd.append('idempotency_key', r.key);
                if (fileInput && fileInput.files && fileInput.files[0]) fd.append('receipt', fileInput.files[0]);

                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: fd
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    const firstErr = data.errors ? Object.values(data.errors)[0][0] : null;
                    throw new Error(firstErr || data.message || 'تعذر تنفيذ الاسترجاع');
                }
                r.done = data;
            } catch (e) {
                r.msg = e.message;
            } finally {
                r.busy = false;
            }
        }
    </script>
@endsection
