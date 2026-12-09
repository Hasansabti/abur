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
        $hijri = function ($date) {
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
                    'EEEE، d MMMM، y',
                );
                return $f->format(\Carbon\Carbon::parse($date)->setTimezone('Asia/Riyadh'));
            } catch (\Throwable $e) {
                return '';
            }
        };

        // تاريخ هجري رقمي (dd/MM/yyyy) أو اسم اليوم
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

        // ملاحظات سند القبض النقدي (عدّلها حسب سياسة وكالتك)
        $cashReceiptNotes = [
            'هذا السند إثبات لاستلام المبلغ المذكور نقداً فقط.',
            'يُرجى الاحتفاظ بالسند وإبرازه عند الطلب.',
            'المبالغ المستلمة غير قابلة للاسترداد إلا حسب شروط الحجز المتفق عليها.',
        ];

        // true = سعر الغرفة لكل شخص | false = سعر الغرفة لكل غرفة (راجع منطق الحساب في الكونترولر)
        $roomPricePerPerson = true;

        // المرافقون: مفتاحهم user_id_national_id
        if (!isset($companionDocs)) {
            $companionDocs = \App\Models\Companion::whereIn(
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

    <div class="space-y-8" x-data="{
        filterStatus: 'all',
        showTrackingModal: false,
        showMessageModal: false,

        searchQuery: @js(request('search') ?? request('x_search', '')),

        init() {
            // قفل تمرير الصفحة الخلفية أثناء فتح أي نافذة
            this.$watch('showTrackingModal', v => lockBody(v ? 1 : -1));
            this.$watch('showMessageModal', v => lockBody(v ? 1 : -1));
        }
    }"
        @keydown.escape.window="showTrackingModal = false; showMessageModal = false">
        {{-- تنبيهات النجاح والخطأ --}}
        @if (session('success') || session('error'))
            <div id="statusModal"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4 transition-opacity duration-300"
                dir="rtl">
                <div
                    class="modal-pop bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 text-center border border-slate-100">
                    @if (session('success'))
                        <div
                            class="w-14 h-14 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center mx-auto mb-4 border border-emerald-200">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7">
                                </path>
                            </svg>
                        </div>
                        <h3 class="text-base font-black text-slate-800 mb-2">تمت العملية بنجاح</h3>
                        <p class="text-xs font-bold text-slate-600 mb-6 leading-relaxed">{{ session('success') }}</p>
                        <button onclick="closeStatusModal()"
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition duration-200 shadow-md shadow-emerald-600/20">
                            موافق
                        </button>
                    @endif

                    @if (session('error'))
                        <div
                            class="w-14 h-14 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-4 border border-rose-200">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </div>
                        <h3 class="text-base font-black text-slate-800 mb-2">تنبيه / خطأ</h3>
                        <p class="text-xs font-bold text-slate-600 mb-6 leading-relaxed">{{ session('error') }}</p>
                        <button onclick="closeStatusModal()"
                            class="w-full bg-rose-600 hover:bg-rose-700 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition duration-200 shadow-md shadow-rose-600/20">
                            إغلاق
                        </button>
                    @endif
                </div>
            </div>

            <script>
                function closeStatusModal() {
                    const modal = document.getElementById('statusModal');
                    if (modal) {
                        modal.classList.add('opacity-0');
                        setTimeout(() => modal.remove(), 250);
                    }
                }
            </script>
        @endif

        {{-- رأس الصفحة والإحصائيات --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 text-right" dir="rtl">
            <div>
                <h1 class="text-3xl font-black text-gray-800 tracking-tighter">إدارة الحجوزات</h1>
                <p class="text-gray-500 font-medium">متابعة طلبات المسافرين وحالة الدفع والفواتير.</p>
            </div>

            <div class="flex gap-3 flex-wrap">
                <button type="button" @click="showTrackingModal = true"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-2xl text-sm font-black transition active:scale-95">
                    🚌 إرسال رابط الحافلة
                </button>
                <button type="button" @click="showMessageModal = true"
                    class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-2xl text-sm font-black transition active:scale-95">
                    ✉️ إرسال رسالة للعملاء
                </button>
                <div class="bg-green-50 px-4 py-2 rounded-2xl border border-green-100 flex items-center gap-2">
                    <span class="text-green-600 font-black text-sm">{{ $confirmedCount ?? 0 }} مؤكد</span>
                </div>
                <div class="bg-amber-50 px-4 py-2 rounded-2xl border border-amber-100 flex items-center gap-2">
                    <span class="text-amber-600 font-black text-sm">{{ $pendingCount ?? 0 }} معلق</span>
                </div>
                @if ($totalUnverified > 0)
                    <div class="bg-rose-50 px-4 py-2 rounded-2xl border border-rose-200 flex items-center gap-2">
                        <span class="text-rose-600 font-black text-sm">{{ $totalUnverified }} مرافق غير موثق</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- بانر المرافقين غير الموثقين --}}
        {{-- @if ($totalUnverified > 0)
            <div class="bg-rose-50 border-2 border-rose-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-right"
                dir="rtl">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">⚠️</span>
                    <div>
                        <h4 class="text-sm font-black text-rose-900">
                            يوجد {{ $totalUnverified }}
                            {{ $totalUnverified === 1 ? 'مرافق غير موثق' : 'مرافقين غير موثقين' }}
                            في {{ $bookingsWithUnverified }}
                            {{ $bookingsWithUnverified === 1 ? 'حجز' : 'حجوزات' }}
                        </h4>
                        <p class="text-xs font-bold text-rose-700/80 mt-0.5">
                            لم يرفع أصحاب هذه الحجوزات صورة الهوية لمرافقيهم بعد.
                        </p>
                    </div>
                </div>
                <button type="button" @click="filterStatus = 'unverified'"
                    class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black transition-all active:scale-95 shrink-0">
                    عرض الحجوزات المتأثرة
                </button>
            </div>
        @endif --}}

        {{-- صندوق البحث والفلترة السريعة --}}
        <form method="GET" action="{{ url()->current() }}" id="mainFilterForm" x-ref="mainFilterForm"
            class="bg-white p-4 rounded-[2rem] shadow-sm border border-gray-100 flex flex-wrap gap-4 items-center text-right"
            dir="rtl">

            <div class="flex-1 min-w-[240px] relative">
                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400">🔍</span>
                <input type="text" id="mainSearchInput" name="search" x-model="searchQuery"
                    @keydown.enter.prevent="$refs.mainFilterForm.submit()"
                    placeholder="ابحث برقم الحجز، اسم العميل أو رقم الهاتف..."
                    class="w-full bg-gray-50 border-none rounded-xl pr-10 pl-16 py-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition-all">

                <button type="submit"
                    class="absolute left-2 top-1/2 -translate-y-1/2 bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-xs font-bold transition">
                    بحث
                </button>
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
                    class="w-full bg-gray-50 text-right font-bold text-gray-700 rounded-xl px-4 py-3 text-sm flex justify-between items-center hover:bg-gray-100 transition-all focus:ring-2 focus:ring-blue-500 outline-none">
                    <span x-text="selectedTitle"></span>
                    <span class="text-gray-400 mr-2 transition-transform duration-200"
                        :class="open ? 'rotate-180' : ''">🔽</span>
                </button>

                <div x-show="open" x-transition style="display: none;"
                    class="absolute right-0 z-50 mt-2 w-full bg-white border border-gray-100 rounded-2xl shadow-xl flex flex-col max-h-64 outline-none overflow-hidden">

                    <div class="sticky top-0 bg-white p-2 border-b border-gray-50 z-10">
                        <div class="relative">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400">🔍</span>
                            <input type="text" x-model="searchTrip" placeholder="ابحث عن رحلة..." @click.stop
                                @keydown.enter.prevent
                                class="w-full bg-gray-50 border-none rounded-xl pr-8 pl-3 py-2 text-xs focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>
                    </div>

                    <div class="p-2 overflow-y-auto space-y-1 flex-1 custom-scrollbar">
                        <template x-for="trip in regularTrips" :key="trip.id">
                            <button type="button"
                                @click="selectedId = trip.id; open = false; $nextTick(() => $refs.mainFilterForm.submit())"
                                class="w-full text-right px-3 py-2 text-sm rounded-xl text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors flex items-center justify-between"
                                :class="selectedId === trip.id ? 'bg-blue-50 text-blue-600 font-bold' : ''">
                                <span x-text="trip.title"></span>
                                <span x-show="selectedId === trip.id" class="text-blue-500 text-xs">✓</span>
                            </button>
                        </template>

                        <div x-show="scheduledTrips.length" class="pt-2 mt-2 border-t border-gray-100">
                            <p class="px-3 py-1 text-[10px] font-black text-indigo-500">🔁 الرحلات المجدولة</p>
                        </div>
                        <template x-for="trip in scheduledTrips" :key="trip.id">
                            <button type="button"
                                @click="selectedId = trip.id; open = false; $nextTick(() => $refs.mainFilterForm.submit())"
                                class="w-full text-right px-3 py-2 text-sm rounded-xl text-gray-700 hover:bg-indigo-50 hover:text-indigo-600 transition-colors flex items-center justify-between"
                                :class="selectedId === trip.id ? 'bg-indigo-50 text-indigo-600 font-bold' : ''">
                                <span x-text="trip.title"></span>
                                <span x-show="selectedId === trip.id" class="text-indigo-500 text-xs">✓</span>
                            </button>
                        </template>
                        <div x-show="filteredTrips.length === 0" class="text-center text-xs text-gray-400 py-3">
                            لا توجد رحلات مطابقة للبحث
                        </div>
                    </div>
                </div>
            </div>

            {{-- فلتر الحالة --}}
            <div class="flex bg-gray-50 p-1 rounded-xl flex-wrap">
                <button type="button" @click="filterStatus = 'all'"
                    :class="filterStatus === 'all' ? 'bg-white shadow-sm text-blue-600' : 'text-gray-400'"
                    class="px-4 py-2 rounded-lg text-xs font-black transition-all">الكل</button>

                <button type="button" @click="filterStatus = 'confirmed'"
                    :class="filterStatus === 'confirmed' ? 'bg-white shadow-sm text-green-600' : 'text-gray-400'"
                    class="px-4 py-2 rounded-lg text-xs font-black transition-all">المؤكدة</button>

                <button type="button" @click="filterStatus = 'pending'"
                    :class="filterStatus === 'pending' ? 'bg-white shadow-sm text-amber-600' : 'text-gray-400'"
                    class="px-4 py-2 rounded-lg text-xs font-black transition-all">بانتظار الدفع</button>

                <button type="button" @click="filterStatus = 'cancelled'"
                    :class="filterStatus === 'cancelled' ? 'bg-white shadow-sm text-red-600' : 'text-gray-400'"
                    class="px-4 py-2 rounded-lg text-xs font-black transition-all">الملغية</button>

                <button type="button" @click="filterStatus = 'requestC'"
                    :class="filterStatus === 'requestC' ? 'bg-red-600 text-white shadow-sm' : 'text-red-500 font-black'"
                    class="px-4 py-2 rounded-lg text-xs font-black transition-all">⚠️ طلبات الإلغاء</button>

                <button type="button" @click="filterStatus = 'unverified'"
                    :class="filterStatus === 'unverified' ? 'bg-white shadow-sm text-rose-600' : 'text-gray-400'"
                    class="px-4 py-2 rounded-lg text-xs font-black transition-all flex items-center gap-1.5">
                    فيها غير موثقين
                    @if ($bookingsWithUnverified > 0)
                        <span
                            class="min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] flex items-center justify-center">{{ $bookingsWithUnverified }}</span>
                    @endif
                </button>
            </div>
        </form>

        {{-- ===================== نافذة إرسال رابط الحافلة (تُنقل إلى body لتغطي الصفحة كاملة) ===================== --}}
        <template x-teleport="body">
            <div x-show="showTrackingModal" x-transition.opacity.duration.200ms style="display: none;"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain"
                dir="rtl" @click.self="showTrackingModal = false">
                <form method="POST" action="{{ route('agency.trips.send_tracking') }}"
                    onsubmit="return confirm('سيتم إرسال الرابط لكل عملاء الرحلة المؤكدين. متأكد؟');"
                    class="modal-pop bg-white w-full max-w-md rounded-[2rem] p-6 shadow-2xl text-right space-y-4 max-h-[90vh] overflow-y-auto">
                    @csrf
                    <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                        <h3 class="font-black text-gray-800">🚌 إرسال رابط موقع الحافلة</h3>
                        <button type="button" @click="showTrackingModal = false"
                            class="text-gray-400 hover:text-gray-600 font-bold text-xl">✕</button>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">الرحلة</label>
                        <select name="trip_id" required
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                            <option value="">اختر الرحلة...</option>
                            @foreach ($trips as $t)
                                <option value="{{ $t->id }}" @selected((string) request('trip_id') === (string) $t->id)>{{ $tripLabel($t) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">رابط موقع الحافلة</label>
                        <input type="url" name="tracking_url" required dir="ltr" placeholder="https://..."
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">رسالة إضافية (اختياري)</label>
                        <textarea name="message" rows="3" maxlength="500"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none"
                            placeholder="مثال: الحافلة انطلقت، تقدر تتابعها من هنا."></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="showTrackingModal = false"
                            class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl">إلغاء</button>
                        <button type="submit"
                            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl">إرسال
                            للعملاء</button>
                    </div>
                </form>
            </div>
        </template>

        {{-- ===================== نافذة إرسال رسالة (إيميل) لمسافرين محددين أو كل مسافري رحلة ===================== --}}
        <template x-teleport="body">
            <div x-show="showMessageModal" x-transition.opacity.duration.200ms style="display: none;"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain"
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
                    class="modal-pop bg-white w-full max-w-lg rounded-[2rem] p-6 shadow-2xl text-right space-y-4 max-h-[90vh] overflow-y-auto">
                    @csrf

                    <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                        <h3 class="font-black text-gray-800">✉️ إرسال رسالة للمسافرين</h3>
                        <button type="button" @click="showMessageModal = false"
                            class="text-gray-400 hover:text-gray-600 font-bold text-xl">✕</button>
                    </div>

                    {{-- الرحلة --}}
                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">الرحلة</label>
                        <select name="trip_id" required x-model="tripId"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="">اختر الرحلة...</option>
                            @foreach ($trips as $t)
                                <option value="{{ $t->id }}">{{ $tripLabel($t) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- نطاق الإرسال --}}
                    <div class="flex gap-2 bg-gray-50 p-1 rounded-xl">
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="mode" value="all" x-model="mode" class="hidden peer">
                            <div
                                class="text-center py-2 rounded-lg text-xs font-black text-gray-400 peer-checked:bg-white peer-checked:text-indigo-600 peer-checked:shadow-sm transition-all">
                                كل مسافري الرحلة
                            </div>
                        </label>
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="mode" value="selected" x-model="mode" class="hidden peer">
                            <div
                                class="text-center py-2 rounded-lg text-xs font-black text-gray-400 peer-checked:bg-white peer-checked:text-indigo-600 peer-checked:shadow-sm transition-all">
                                مسافرون محددون
                            </div>
                        </label>
                    </div>

                    {{-- قائمة المسافرين --}}
                    <div x-show="tripId" style="display:none">
                        <p x-show="loading" class="text-xs font-bold text-gray-400 text-center py-3">جاري تحميل
                            المسافرين...</p>

                        <div x-show="!loading && passengers.length === 0"
                            class="text-xs font-bold text-gray-400 text-center py-3">
                            لا يوجد مسافرون مؤكدون في هذه الرحلة.
                        </div>

                        <div x-show="!loading && passengers.length > 0 && mode === 'selected'" style="display:none"
                            class="border border-gray-100 rounded-xl overflow-hidden">
                            <div class="p-2 bg-gray-50 flex items-center gap-2 border-b border-gray-100">
                                <input type="text" x-model="search" placeholder="ابحث بالاسم أو رقم المقعد..."
                                    @keydown.enter.prevent
                                    class="flex-1 bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-xs outline-none focus:ring-2 focus:ring-indigo-500">
                                <button type="button" @click="toggleAll()"
                                    class="px-3 py-1.5 bg-indigo-50 text-indigo-700 rounded-lg text-[11px] font-black whitespace-nowrap"
                                    x-text="allSelected ? 'إلغاء تحديد الكل' : 'تحديد الكل'"></button>
                            </div>

                            <div class="max-h-56 overflow-y-auto divide-y divide-gray-50">
                                <template x-for="p in filtered" :key="p.seat_id">
                                    <label class="flex items-center gap-3 px-3 py-2 text-xs"
                                        :class="p.has_email ? 'cursor-pointer hover:bg-gray-50' : 'opacity-50'">
                                        <input type="checkbox" :value="p.seat_id" x-model="selected"
                                            :disabled="!p.has_email"
                                            class="w-4 h-4 rounded text-indigo-600 border-gray-300">
                                        <span class="font-bold text-gray-800 flex-1" x-text="p.name"></span>
                                        <span class="text-[10px] text-gray-400" x-show="p.owner && p.owner !== p.name"
                                            x-text="'(حجز: ' + p.owner + ')'"></span>
                                        <span class="text-[10px] text-gray-400 font-bold"
                                            x-text="'مقعد ' + p.seat"></span>
                                        <span x-show="!p.has_email"
                                            class="text-[10px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-md font-bold">بدون
                                            إيميل</span>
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

                        <p x-show="!loading && passengers.length > 0" class="text-[11px] font-black text-indigo-600 mt-2">
                            سيتم الإرسال إلى: <span x-text="targetCount"></span> مسافر
                            <span class="text-gray-400 font-bold">(من أصل <span x-text="passengers.length"></span>)</span>
                        </p>
                    </div>

                    {{-- نص الرسالة --}}
                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">عنوان الإيميل</label>
                        <input type="text" name="subject" required maxlength="150"
                            placeholder="مثال: تنبيه مهم بخصوص رحلتكم"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">نص الرسالة</label>
                        <textarea name="message" rows="5" required maxlength="2000"
                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none"
                            placeholder="اكتب الرسالة التي تريد إرسالها..."></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="showMessageModal = false"
                            class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl">إلغاء</button>
                        <button type="submit" :disabled="!tripId || targetCount === 0"
                            class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black rounded-xl disabled:opacity-40 disabled:cursor-not-allowed">
                            إرسال الرسالة
                        </button>
                    </div>
                </form>
            </div>
        </template>

        {{-- الجدول الرئيسي --}}
        <div class="bg-white rounded-[2.5rem] shadow-sm border border-gray-100 overflow-x-auto text-right" dir="rtl">
            <table class="w-full border-collapse min-w-[1150px]">
                <thead>
                    <tr
                        class="bg-gray-50/50 border-b border-gray-100 text-[10px] font-black text-gray-400 uppercase tracking-widest">
                        <th class="p-4">رقم الحجز / العميل</th>
                        <th class="p-4">الرحلة</th>
                        <th class="p-4">طلب التعديل</th>
                        <th class="p-4">المقاعد</th>
                        <th class="p-4">نوع الغرفة</th>
                        <th class="p-4">المبلغ</th>
                        <th class="p-4 text-center">الحالة</th>
                        <th class="p-4 text-center">الدفع</th>
                        <th class="p-4 text-center">التحكم</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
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
                            $dnPrice = !empty($indiv['dinner']['active'])
                                ? (float) ($indiv['dinner']['price'] ?? 0)
                                : 0;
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
                                        in_array($cleanRoom($rawRoom), [
                                            'single',
                                            'double',
                                            'triple',
                                            'quad',
                                            'additional',
                                        ])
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
                                    $groupedSeats[$lastMainIndex]['additional'][] = [
                                        'seat' => $seat,
                                        'index' => $index,
                                    ];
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
                                    'amount' => $totalWithVat - $extraPaidTotal + $reducedTotal, // ← تغيّر
                                ];
                            } elseif ((float) ($booking->cash_paid ?? 0) + $refundsTotal > 0) {
                                // ← تغيّر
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
                            $paymentRows = array_map(
                                fn($r) => $r + ['is_cash' => $r['method'] === 'نقد'],
                                $paymentRows,
                            );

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
                            $crNo = trim(
                                (string) ($agencyObj->commercial_id ?? ($agencyObj->commercial_register ?? '')),
                            );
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
                        @endphp

                        {{--
                            إدارة النوافذ لكل صف:
                              modal   = النافذة الظاهرة الآن (edit | invoice | cash | action | null)
                              mounted = النوافذ التي تم رسمها (تُرسم عند أول فتح فقط، وتُزال بعد انتهاء حركة الإغلاق)
                              go(name) تفتح، close() تغلق، والنوافذ نفسها تُنقل إلى body عبر x-teleport
                        --}}
                        <tr class="transition-colors {{ $booking->status === 'requestC' ? 'bg-red-50/70 hover:bg-red-100/70 border-r-4 border-r-red-500' : 'hover:bg-gray-50/30' }}"
                            x-show="visible" @keydown.escape.window="modal && close()" x-data="{
                                modal: null,
                                mounted: { edit: false, invoice: false, cash: false, action: false, refund: false, ticket: false, sale: false },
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
                                        this.mounted = { edit: false, invoice: false, cash: false, action: false, refund: false, ticket: false, sale: false };
                                        this.cashRc = null;
                                        if (reload) location.reload();
                                    }, 300);
                                },
                                _t: null,
                                cashRc: null,
                                showUnverified: false,
                                showActions: false,
                                menuTop: 0,
                                menuLeft: 0,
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

                            {{-- رقم الحجز والعميل + المرافقون غير الموثقين --}}
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="w-10 h-10 {{ $booking->status === 'requestC' ? 'bg-red-200 text-red-700' : 'bg-blue-50 text-blue-600' }} rounded-xl flex items-center justify-center font-bold text-xs">
                                        #</div>
                                    <div>
                                        <p class="font-black text-gray-800 text-sm">BK-{{ $booking->id }}</p>
                                        <p class="text-[10px] text-gray-400 font-bold uppercase">
                                            {{ $booking->customer_name }}</p>
                                    </div>
                                </div>

                                {{-- شارة تنبيه بارزة إذا كان هناك طلب إلغاء --}}
                                @if ($booking->status === 'requestC')
                                    <div class="mt-2">
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[10px] font-black bg-red-600 text-white shadow-sm animate-pulse">
                                            ⚠️ مطلوب إلغاء هذا الحجز
                                        </span>
                                    </div>
                                @endif

                                @if (count($unverified) > 0)
                                    <div class="mt-3 max-w-[220px]">
                                        <button type="button" @click="showUnverified = !showUnverified"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[10px] font-black transition">
                                            ⚠️ {{ count($unverified) }}
                                            {{ count($unverified) === 1 ? 'مرافق غير موثق' : 'مرافقين غير موثقين' }}
                                            <span class="transition-transform"
                                                :class="showUnverified ? 'rotate-180' : ''">▾</span>
                                        </button>
                                        <ul x-show="showUnverified" x-transition style="display: none;"
                                            class="mt-2 space-y-1">
                                            @foreach ($unverified as $u)
                                                <li
                                                    class="flex items-center justify-between gap-2 bg-rose-50/60 border border-rose-100 rounded-lg px-2.5 py-1.5">
                                                    <span
                                                        class="text-[11px] font-bold text-rose-900 truncate">{{ $u['name'] }}</span>
                                                    <span class="text-[10px] font-mono text-rose-600"
                                                        dir="ltr">{{ $u['national_id'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif
                            </td>

                            {{-- الرحلة --}}
                            <td class="p-4">
                                @if ($trip?->recurrence_parent_id)
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 mb-1 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px] font-black">🔁
                                        رحلة مجدولة</span>
                                    <p class="text-xs font-bold text-gray-700">
                                        {{ $trip->recurrenceParent?->title ?? $trip->title }}</p>
                                    <p class="text-[10px] font-black text-indigo-600">
                                        {{ \Carbon\Carbon::parse($trip->departure_at)->locale('ar')->translatedFormat('l d/m/Y — h:i A') }}
                                    </p>
                                @else
                                    <p class="text-xs font-bold text-gray-700">{{ $trip->title ?? 'رحلة غير محددة' }}</p>
                                @endif
                                <p class="text-[10px] text-gray-400 italic">
                                    بتاريخ: {{ $booking->created_at?->format('Y-m-d') ?? 'غير متوفر' }}
                                </p>
                            </td>

                            {{-- طلب التعديل --}}
                            <td class="p-4 space-y-2">
                                @php $openMod = $booking->modificationRequests->first(fn ($m) => isset($modLabels[$m->status])); @endphp

                                @if ($openMod)
                                    <a href="{{ route('agency.modifications.index') }}"
                                        class="block bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-2xl p-3 transition">
                                        <p class="text-[11px] font-black text-sky-900">🔔 طلب تعديل من المسافر</p>
                                        <p class="text-[10px] font-bold text-sky-700 mt-0.5">
                                            {{ $modLabels[$openMod->status] }}</p>
                                        @if ($openMod->traveler_note)
                                            <p class="text-[11px] font-bold text-slate-700 mt-1 leading-relaxed">
                                                {{ \Illuminate\Support\Str::limit($openMod->traveler_note, 80) }}</p>
                                        @endif
                                        <span class="text-[10px] font-black text-sky-600 mt-1 inline-block">فتح الطلب
                                            ←</span>
                                    </a>
                                @endif

                                @if (!empty($booking->edit_notes))
                                    {{-- بلوك edit_notes القديم كما هو بدون تغيير --}}
                                @elseif (!$openMod)
                                    <span
                                        class="inline-flex items-center gap-1 text-xs font-bold text-slate-400 bg-slate-50 px-3 py-1.5 rounded-xl border border-slate-100">
                                        لا يوجد طلب
                                    </span>
                                @endif
                            </td>

                            {{-- المقاعد --}}
                            <td class="p-4">
                                @if ($totalSeatsCount > 0)
                                    <div class="flex gap-1 flex-wrap max-w-[140px] items-center" x-data="{ openSeats: false }">
                                        @foreach (array_slice($allSeatNumbers, 0, 3) as $sNum)
                                            <span
                                                class="px-2 py-0.5 bg-blue-600 text-white rounded text-[10px] font-black shadow-sm">{{ $sNum }}</span>
                                        @endforeach

                                        @if ($totalSeatsCount > 3)
                                            <button type="button" @click="openSeats = !openSeats"
                                                class="px-2 py-0.5 bg-blue-100 text-blue-700 hover:bg-blue-200 rounded text-[10px] font-black transition">
                                                <span x-show="!openSeats">+{{ $totalSeatsCount - 3 }} المزيد</span>
                                                <span x-show="openSeats" style="display:none">إخفاء</span>
                                            </button>
                                            <div x-show="openSeats" x-transition style="display:none"
                                                class="w-full flex flex-wrap gap-1 mt-1">
                                                @foreach (array_slice($allSeatNumbers, 3) as $sNum)
                                                    <span
                                                        class="px-2 py-0.5 bg-blue-600 text-white rounded text-[10px] font-black">{{ $sNum }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-xs text-red-400 font-normal italic">ملغي</span>
                                @endif
                            </td>

                            {{-- نوع الغرفة --}}
                            <td class="p-4">
                                <div class="flex flex-col gap-1 max-w-[140px]" x-data="{ openRooms: false }">
                                    @if ($totalRoomsCount > 0)
                                        @foreach (array_slice($allRoomsList, 0, 2) as $r)
                                            <span
                                                class="px-2 py-0.5 border rounded-md text-[11px] font-black shadow-sm text-center {{ $r['type'] === 'additional' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200/80' }}">
                                                {{ $r['label'] }}
                                            </span>
                                        @endforeach

                                        @if ($totalRoomsCount > 2)
                                            <button type="button" @click="openRooms = !openRooms"
                                                class="w-full px-2 py-0.5 bg-gray-100 hover:bg-gray-200 border border-gray-200 text-gray-700 rounded text-[10px] font-black transition">
                                                <span x-show="!openRooms">+{{ $totalRoomsCount - 2 }} باقي الغرف</span>
                                                <span x-show="openRooms" style="display:none">إخفاء</span>
                                            </button>
                                            <div x-show="openRooms" x-transition style="display:none"
                                                class="flex flex-col gap-1">
                                                @foreach (array_slice($allRoomsList, 2) as $r)
                                                    <span
                                                        class="px-2 py-0.5 border rounded-md text-[10px] font-black text-center {{ $r['type'] === 'additional' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-blue-50 text-blue-700 border-blue-200/80' }}">{{ $r['label'] }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        @php $fallbackType = strtolower(trim($booking->room_type ?? '')); @endphp
                                        <span
                                            class="px-2 py-0.5 bg-gray-100 text-gray-500 rounded-md text-[11px] font-black text-center">
                                            {{ $roomNamesAr[$fallbackType] ?? ($booking->room_type ?: 'غير محدد') }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- المبلغ --}}
                            <td class="p-4">
                                <p class="font-black text-gray-800 text-sm">
                                    {{ number_format($totalWithVat, 2) }}
                                    <small class="text-[10px] text-gray-400">ر.س</small>
                                </p>
                                <div class="mt-1.5 space-y-0.5 text-[10px] font-bold leading-relaxed">
                                    <p class="text-emerald-600">مدفوع: {{ number_format($paidAmount, 2) }}</p>
                                    @if (!$closed)
                                        @if ($remainingAmount > 0.009)
                                            <p class="text-rose-600">متبقي: {{ number_format($remainingAmount, 2) }}</p>
                                        @else
                                            <p class="text-emerald-600">✓ مسدد بالكامل</p>
                                        @endif
                                    @endif
                                    @if ($vatAmount > 0)
                                        <p class="text-gray-400">شامل ضريبة {{ number_format($vatAmount, 2) }}</p>
                                    @endif
                                    @if ($extraPaidTotal > 0)
                                        <p class="text-amber-700">منها دفعات إضافية:
                                            {{ number_format($extraPaidTotal, 2) }}</p>
                                    @endif

                                    {{-- ✅ جديد: المبلغ المسترد للعميل --}}
                                    @if ($refundsTotal > 0)
                                        <p class="text-rose-600">↩️ مسترد: {{ number_format($refundsTotal, 2) }}</p>
                                    @endif
                                </div>
                            </td>

                            {{-- حالة الطلب --}}
                            <td class="p-4 text-center">
                                @if (in_array($booking->status, ['confirmed', 'approved']))
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-100 text-green-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> تم التأكيد</span>
                                @elseif($booking->status == 'cancelled')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-100 text-red-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-red-500 rounded-full"></span> حجز ملغي</span>
                                @elseif($booking->status == 'completed' || $tripPast)
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> تمت الرحلة</span>
                                @elseif($booking->status == 'requestC')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-600 text-white rounded-lg text-[10px] font-black shadow-sm ring-2 ring-red-300 animate-pulse">
                                        <span class="w-1.5 h-1.5 bg-white rounded-full"></span> ⚠️ طلب إلغاء
                                    </span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-100 text-amber-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span> قيد
                                        المراجعة</span>
                                @endif
                            </td>

                            {{-- حالة الدفع --}}
                            <td class="p-4 text-center">
                                @if ($booking->payment_status === 'paid')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-green-100 text-green-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> تم الدفع</span>
                                @elseif($booking->payment_status === 'paidof')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-100 text-amber-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-amber-500 rounded-full"></span> دفع وكالة</span>
                                @elseif($booking->payment_status === 'failed')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-100 text-red-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-red-500 rounded-full"></span> فشلت</span>
                                @elseif($booking->payment_status === 'partial')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-orange-100 text-orange-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-orange-500 rounded-full"></span> دفع جزئي</span>
                                @elseif($booking->payment_status === 'unpaid')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-100 text-gray-600 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-gray-400 rounded-full"></span> غير مدفوع</span>
                                @elseif($booking->payment_status === 'refunded')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> تم الرد</span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-100 text-amber-700 rounded-lg text-[10px] font-black"><span
                                            class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                                        مراجعة</span>
                                @endif
                            </td>

                            {{-- أزرار التحكم + النوافذ --}}
                            <td class="p-4 text-center">
                                <div class="flex justify-center items-center gap-2">
                                    <button type="button" @click="go('edit')" title="تعديل الحجز"
                                        class="p-2 text-blue-600 bg-blue-50 hover:bg-blue-600 hover:text-white rounded-xl transition shadow-sm">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15H9v-2.8l8.6-8.6z" />
                                        </svg>
                                    </button>

                                    <button type="button" @click="go('invoice')" title="فاتورة / سند قبض / طباعة"
                                        class="p-2 bg-white border border-gray-200 text-gray-500 hover:text-gray-800 hover:bg-gray-50 rounded-xl transition">🖨️</button>

                                    <form action="{{ route('agency.bookings.cancel', $booking->id) }}" method="POST"
                                        class="inline-block"
                                        onsubmit="return confirm('هل أنت متأكد من إلغاء هذا الحجز؟');">
                                        @csrf
                                        <button type="submit" title="إلغاء الحجز"
                                            class="p-2 text-red-600 bg-red-50 hover:bg-red-600 hover:text-white rounded-xl transition shadow-sm">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </form>

                                    <button type="button"
                                        @click="const r = $el.getBoundingClientRect(); menuTop = r.bottom + 4; menuLeft = Math.max(8, r.left); showActions = !showActions"
                                        class="px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-[10px] font-black whitespace-nowrap">المزيد
                                        ▾</button>

                                    <div x-show="showActions" x-transition @click.outside="showActions=false"
                                        @scroll.window="showActions=false"
                                        :style="'top:' + menuTop + 'px;left:' + menuLeft + 'px'" style="display:none"
                                        class="fixed z-[60] w-52 bg-white border border-gray-100 rounded-xl shadow-xl text-right text-xs font-bold overflow-hidden divide-y divide-gray-50">

                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="openAction('sms')">💬 إرسال SMS</button>
                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="openAction('whatsapp')">🟢 مشاركة واتساب</button>
                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="openAction('link')">🔗 رابط الزبون</button>
                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="openAction('credit')">💰 إضافة رصيد</button>
                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="openAction('points')">⭐ صرف نقاط</button>
                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="showActions = false; go('ticket')">🎫 طباعة التذكرة</button>
                                        <button type="button" class="block w-full px-3 py-2.5 hover:bg-slate-50"
                                            @click="showActions = false; go('sale')">🧾 طباعة فاتورة مبيعات</button>

                                        {{-- ✅ جديد: استرجاع مبلغ للعميل --}}
                                        @if (!$closed)
                                            <button type="button"
                                                class="block w-full px-3 py-2.5 hover:bg-rose-50 text-rose-700"
                                                @click="openRefund()">↩️ استرجاع مبلغ للعميل</button>
                                        @endif
                                    </div>
                                </div>

                                {{-- ===================== نافذة الإجراءات (فاتورة / SMS / واتساب / رابط / رصيد / نقاط) ===================== --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'action'" x-transition.opacity.duration.200ms
                                        style="display:none"
                                        class="fixed inset-0 z-[100] bg-slate-900/50 backdrop-blur-sm flex items-center justify-center p-4 overscroll-contain"
                                        dir="rtl" @click.self="close()">
                                        <template x-if="mounted.action">
                                            <div class="modal-pop bg-white rounded-2xl p-5 w-full max-w-md text-right space-y-3 shadow-2xl"
                                                @click.stop>
                                                <h4 class="font-black text-sm"
                                                    x-text="{
                                                        invoice: 'إصدار الفاتورة',
                                                        sms: 'إرسال SMS',
                                                        whatsapp: 'مشاركة واتساب',
                                                        link: 'رابط الزبون',
                                                        credit: 'إضافة رصيد للوكالة',
                                                        points: 'صرف نقاط'
                                                    }[actionModal]">
                                                </h4>
                                                <p class="text-xs text-slate-500">{{ $booking->customer_name }} —
                                                    {{ $booking->customer_phone }}</p>
                                                <p class="text-xs text-rose-600" x-text="actionMsg"></p>
                                                <template x-if="actionModal==='sms'">
                                                    <textarea x-model="smsBody" class="w-full border rounded-xl p-2 text-xs" rows="3" placeholder="نص الرسالة"></textarea>
                                                </template>
                                                <template x-if="actionModal==='whatsapp'">
                                                    <textarea x-model="waBody" class="w-full border rounded-xl p-2 text-xs" rows="3"
                                                        placeholder="تفاصيل الحجز + رابط الزبون"></textarea>
                                                </template>
                                                <template x-if="actionModal==='credit'">
                                                    <input type="number" min="0.01" step="0.01"
                                                        x-model.number="creditAmount"
                                                        class="w-full border rounded-xl p-2 text-xs" placeholder="المبلغ">
                                                </template>
                                                <template x-if="actionModal==='points'">
                                                    <input type="number" min="1" x-model.number="pointsAmount"
                                                        class="w-full border rounded-xl p-2 text-xs"
                                                        placeholder="عدد النقاط">
                                                </template>
                                                <p x-show="customerLink"
                                                    class="text-[10px] break-all bg-slate-50 p-2 rounded"
                                                    x-text="customerLink"></p>
                                                <div class="flex gap-2">
                                                    <button type="button" :disabled="actionBusy"
                                                        class="flex-1 py-2 bg-indigo-600 text-white rounded-xl text-xs font-black disabled:opacity-50"
                                                        @click="runBookingAction($data, {{ $booking->id }}, @js($booking->customer_phone), @js($booking->customer_name))">تنفيذ</button>
                                                    <button type="button"
                                                        class="px-4 py-2 bg-slate-100 rounded-xl text-xs font-black"
                                                        @click="close()">إغلاق</button>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- ===================== نافذة الفاتورة ===================== --}}
                                <template x-teleport="body">
                                    <div x-show="modal === 'invoice'" x-transition.opacity.duration.200ms
                                        style="display:none" @click.self="close()"
                                        class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm overflow-y-auto overscroll-contain p-4 text-right"
                                        dir="rtl">
                                        <template x-if="mounted.invoice">
                                            <div class="modal-pop max-w-4xl mx-auto" @click.self="close()">
                                                <div class="flex justify-between items-center mb-3 gap-3">
                                                    <h3 class="text-white font-black text-sm">فاتورة رقم
                                                        R{{ $booking->id }}</h3>
                                                    <div class="flex gap-2">
                                                        <button type="button"
                                                            onclick="printReceipt('receipt-{{ $booking->id }}')"
                                                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl shadow-md">
                                                            🖨️ طباعة
                                                        </button>
                                                        <button type="button" @click="close()"
                                                            class="px-4 py-2 bg-white/90 hover:bg-white text-gray-700 text-xs font-black rounded-xl">
                                                            إغلاق ✕
                                                        </button>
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

                                                    <div class="rc-title">الفاتورة</div>

                                                    <table class="rc-meta">
                                                        <tr>
                                                            <td style="text-align:right">
                                                                رقم الفاتورة <b>R{{ $booking->id }}</b>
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
                                                            <td>{{ $trip->to_city ?? ($trip->destination ?? '-') }}
                                                            </td>
                                                            <td>{{ $trip->hotel_name ?? ($trip->hotel ?? '-') }}</td>
                                                            <td>{{ $mealText }}</td>
                                                            <td>{{ $trip->airline ?? ($trip->airline_name ?? '-') }}
                                                            </td>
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
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>المبلغ شامل الضريبة</th>
                                                            @if ($refundsTotal > 0)
                                                        <tr>
                                                            <td colspan="5" class="rc-empty"></td>
                                                            <th>إجمالي المسترد للعميل</th>
                                                            <td>{{ number_format($refundsTotal, 2) }} ريال</td>
                                                        </tr>
                    @endif
                    <td><b>{{ number_format($totalWithVat, 2) }} ريال</b></td>
                    </tr>
            </table>

            {{-- الأرصدة --}}
            <table>
                <tr>
                    <th colspan="7" style="background:#777;color:#fff">
                        الأرصدة</th>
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
                                <br><span class="rc-small">{{ $hijri($pr['date']) }}</span>
                            @endif
                        </td>
                        <td>{{ $pr['notes'] }}</td>
                        <td>{{ $pr['method'] }}</td>
                        <td>{{ number_format($pr['amount'], 2) }} ريال</td>
                        <td class="no-print">
                            @if ($pr['is_cash'])
                                <button type="button" @click="cashRc = {{ $k }}; go('cash')"
                                    class="px-2 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-black rounded-lg">🖨️
                                    سند قبض</button>
                            @elseif (!empty($pr['refund_id']))
                                <a href="{{ route('agency.bookings.refunds.print', [$pr['refund_id'], 'voucher']) }}"
                                    target="_blank"
                                    class="inline-block px-2 py-1 bg-rose-600 text-white text-[10px] font-black rounded-lg">🧾
                                    سند صرف</a>
                                @if (($pr['refund_type'] ?? '') === 'price_reduction')
                                    <a href="{{ route('agency.bookings.refunds.print', [$pr['refund_id'], 'credit_note']) }}"
                                        target="_blank"
                                        class="inline-block mt-1 px-2 py-1 bg-slate-700 text-white text-[10px] font-black rounded-lg">📄
                                        إشعار دائن</a>
                                @endif
                            @else
                                <span class="rc-small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="rc-small">لا توجد دفعات
                            مسجلة بعد.
                        </td>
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
                    <td><b>{{ number_format($remainingAmount, 2) }} ريال</b>
                    </td>
                    <td class="rc-empty no-print"></td>
                </tr>
            </table>

            <div class="rc-notes">
                <div class="rc-notes-title">ملاحظات هامة :</div>
                <ul>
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

    {{-- ===================== سند القبض النقدي (بنفس شكل الفاتورة) ===================== --}}
    @foreach ($paymentRows as $k => $pr)
        @if ($pr['is_cash'])
            @php
                $prDate = $pr['date'] ? \Carbon\Carbon::parse($pr['date']) : null;
            @endphp
            <template x-teleport="body">
                <div x-show="modal === 'cash' && cashRc === {{ $k }}" x-transition.opacity.duration.200ms
                    style="display:none" @click.self="close()"
                    class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm overflow-y-auto overscroll-contain p-4 text-right"
                    dir="rtl">
                    <template x-if="mounted.cash && cashRc === {{ $k }}">
                        <div class="modal-pop max-w-4xl mx-auto" @click.self="close()">
                            <div class="flex justify-between items-center mb-3 gap-3">
                                <h3 class="text-white font-black text-sm">سند قبض رقم
                                    {{ $pr['id'] }}</h3>
                                <div class="flex gap-2">
                                    <button type="button"
                                        onclick="printReceipt('cash-receipt-{{ $booking->id }}-{{ $k }}')"
                                        class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl shadow-md">
                                        🖨️ طباعة
                                    </button>
                                    <button type="button" @click="go('invoice')"
                                        class="px-4 py-2 bg-white/90 hover:bg-white text-gray-700 text-xs font-black rounded-xl">
                                        ← الفاتورة
                                    </button>
                                    <button type="button" @click="close()"
                                        class="px-4 py-2 bg-white/90 hover:bg-white text-gray-700 text-xs font-black rounded-xl">
                                        إغلاق ✕
                                    </button>
                                </div>
                            </div>

                            <div class="rc" id="cash-receipt-{{ $booking->id }}-{{ $k }}">
                                {{-- رأس السند --}}
                                <table class="rc-head">
                                    <tr>
                                        <td class="rc-head-contact">
                                            @if (!empty($agencyObj?->phone))
                                                <div>أرقام التواصل: <span dir="ltr">{{ $agencyObj->phone }}</span>
                                                </div>
                                            @endif
                                            @if (!empty($agencyObj?->email))
                                                <div dir="ltr">{{ $agencyObj->email }}
                                                </div>
                                            @endif
                                            @if (!empty($agencyObj?->address))
                                                <div>{{ $agencyObj->address }}</div>
                                            @endif
                                        </td>
                                        <td class="rc-head-agency">
                                            @if ($agencyLogo)
                                                <img src="{{ $agencyLogo }}" alt="" class="rc-logo">
                                            @endif
                                            <div class="rc-agency-name">
                                                {{ $agName }}
                                            </div>
                                            @if ($licenseNo)
                                                <div class="rc-small">رقم الترخيص: {{ $licenseNo }}</div>
                                            @endif
                                            @if ($crNo)
                                                <div class="rc-small">السجل التجاري: {{ $crNo }}</div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>

                                <div class="rc-title">سند قبض</div>

                                <table class="rc-meta">
                                    <tr>
                                        <td style="text-align:right">
                                            رقم السند <b>{{ $pr['id'] }}</b>
                                        </td>
                                        <td style="text-align:center">أنشئ بواسطة
                                            {{ $pr['by'] ?: 'المدير' }}</td>
                                        <td style="text-align:left">
                                            تاريخ الإنشاء
                                            <b>{{ $prDate?->format('d/m/Y') }}</b>
                                            @if ($prDate && $hijri($prDate))
                                                <br>{{ $hijri($prDate) }}
                                            @endif
                                        </td>
                                    </tr>
                                </table>

                                {{-- بيانات العميل والحجز --}}
                                <table>
                                    <tr>
                                        <th style="width:16%">استلمنا من السيد/السيدة</th>
                                        <td colspan="3">{{ $booking->customer_name }}
                                        </td>
                                        <th style="width:12%">الهاتف</th>
                                        <td colspan="2" dir="ltr">
                                            {{ $booking->customer_phone ?: '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th colspan="2">رقم الحجز</th>
                                        <th>الفاتورة</th>
                                        <th colspan="2">عن الرحلة</th>
                                        <th>تاريخ السفر</th>
                                        <th>تاريخ الرجوع</th>
                                    </tr>
                                    <tr>
                                        <td colspan="2">BK-{{ $booking->id }}</td>
                                        <td>R{{ $booking->id }}</td>
                                        <td colspan="2">{{ $trip->title ?? '-' }}</td>
                                        <td>{{ $dep?->format('Y-m-d') ?? '-' }}</td>
                                        <td>{{ $ret?->format('Y-m-d') ?? '-' }}</td>
                                    </tr>
                                </table>

                                {{-- تفاصيل الدفعة --}}
                                <table>
                                    <tr>
                                        <th colspan="7" style="background:#777;color:#fff">
                                            تفاصيل المبلغ المستلم</th>
                                    </tr>
                                    <tr>
                                        <th colspan="2">طريقة الدفع</th>
                                        <th colspan="3">البيان / الملاحظات</th>
                                        <th colspan="2">المبلغ المستلم</th>
                                    </tr>
                                    <tr>
                                        <td colspan="2">نقداً</td>
                                        <td colspan="3">
                                            {{ $pr['notes'] ?: 'دفعة نقدية عن الحجز BK-' . $booking->id }}
                                        </td>
                                        <td colspan="2" class="rc-amount">
                                            {{ number_format($pr['amount'], 2) }} ريال</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="rc-empty"></td>
                                        <th>إجمالي الحجز (شامل الضريبة)</th>
                                        <td colspan="2">
                                            {{ number_format($totalWithVat, 2) }}
                                            ريال</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="rc-empty"></td>
                                        <th>إجمالي المدفوع حتى الآن</th>
                                        <td colspan="2">
                                            {{ number_format($paidAmount, 2) }}
                                            ريال</td>
                                    </tr>
                                    <tr>
                                        <td colspan="4" class="rc-empty"></td>
                                        <th>المتبقي</th>
                                        <td colspan="2">
                                            <b>{{ number_format($remainingAmount, 2) }}
                                                ريال</b>
                                        </td>
                                    </tr>
                                </table>

                                {{-- التوقيعات --}}
                                <table class="rc-sign">
                                    <tr>
                                        <td style="text-align:right">
                                            المستلم: {{ $pr['by'] ?: 'المدير' }}
                                            <div class="rc-sign-line">التوقيع</div>
                                        </td>
                                        <td style="text-align:left">
                                            العميل: {{ $booking->customer_name }}
                                            <div class="rc-sign-line">التوقيع</div>
                                        </td>
                                    </tr>
                                </table>

                                <div class="rc-notes">
                                    <div class="rc-notes-title">ملاحظات :</div>
                                    <ul>
                                        @foreach ($cashReceiptNotes as $note)
                                            <li>{{ $note }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        @endif
    @endforeach
    @if (!$closed)
        @php
            $refundableNow = max(0, $paidAmount - $extraPaidTotal);
            $maxReduction = min($refundableNow, max(0, $totalWithVat - $extraPaidTotal));
            $maxOverpaid = max(0, $paidAmount - $totalWithVat);
        @endphp
        <template x-teleport="body">
            <div x-show="modal === 'refund'" x-transition.opacity.duration.200ms style="display:none"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain"
                dir="rtl" @click.self="close()">
                <template x-if="mounted.refund">
                    <div
                        class="modal-pop bg-white w-full max-w-lg rounded-[2rem] p-6 shadow-2xl text-right space-y-4 max-h-[90vh] overflow-y-auto">
                        <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                            <h3 class="font-black text-gray-800">↩️ استرجاع مبلغ — BK-{{ $booking->id }}</h3>
                            <button type="button" @click="close()"
                                class="text-gray-400 hover:text-gray-600 font-bold text-xl">✕</button>
                        </div>

                        {{-- بعد النجاح --}}
                        <template x-if="refund.done">
                            <div class="space-y-3 text-center">
                                <div class="text-4xl">✅</div>
                                <p class="text-sm font-black text-emerald-700" x-text="refund.done.message"></p>
                                <p class="text-xs font-bold text-gray-500">رقم السند: <span
                                        x-text="refund.done.refund_no"></span></p>
                                <div class="flex gap-2 justify-center flex-wrap">
                                    <a :href="refund.done.voucher_url" target="_blank"
                                        class="px-4 py-2 bg-rose-600 text-white text-xs font-black rounded-xl">🧾 سند
                                        الصرف</a>
                                    <a x-show="refund.done.credit_note_url" :href="refund.done.credit_note_url"
                                        target="_blank"
                                        class="px-4 py-2 bg-slate-700 text-white text-xs font-black rounded-xl">📄 الإشعار
                                        الدائن (فاتورة المرتجع)</a>
                                </div>
                                <button type="button" @click="close()"
                                    class="px-4 py-2 bg-gray-100 text-xs font-black rounded-xl">إغلاق وتحديث
                                    الصفحة</button>
                            </div>
                        </template>

                        <template x-if="!refund.done">
                            <div class="space-y-3">
                                <div class="grid grid-cols-3 gap-2 text-center text-[11px] font-black">
                                    <div class="bg-gray-50 rounded-xl p-2">
                                        الإجمالي<br>{{ number_format($totalWithVat, 2) }}</div>
                                    <div class="bg-emerald-50 text-emerald-700 rounded-xl p-2">
                                        المدفوع<br>{{ number_format($paidAmount, 2) }}</div>
                                    <div class="bg-rose-50 text-rose-700 rounded-xl p-2">
                                        المتبقي<br>{{ number_format($remainingAmount, 2) }}</div>
                                </div>

                                <div class="flex gap-2 bg-gray-50 p-1 rounded-xl">
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" value="price_reduction" x-model="refund.type"
                                            class="hidden peer">
                                        <div
                                            class="text-center py-2 rounded-lg text-[11px] font-black text-gray-400 peer-checked:bg-white peer-checked:text-rose-600 peer-checked:shadow-sm">
                                            تخفيض سعر الحجز<br><span class="font-bold">حتى
                                                {{ number_format($maxReduction, 2) }}</span></div>
                                    </label>
                                    <label class="flex-1 cursor-pointer">
                                        <input type="radio" value="overpayment" x-model="refund.type"
                                            class="hidden peer">
                                        <div
                                            class="text-center py-2 rounded-lg text-[11px] font-black text-gray-400 peer-checked:bg-white peer-checked:text-rose-600 peer-checked:shadow-sm">
                                            رد مبلغ زائد<br><span class="font-bold">حتى
                                                {{ number_format($maxOverpaid, 2) }}</span></div>
                                    </label>
                                </div>
                                <p class="text-[10px] font-bold text-gray-400" x-show="refund.type === 'price_reduction'">
                                    يُخصم المبلغ من سعر الحجز ومن المدفوع، ويصدر سند صرف + إشعار دائن.</p>
                                <p class="text-[10px] font-bold text-gray-400" x-show="refund.type === 'overpayment'">لا
                                    يتغير سعر الحجز؛ يُنقص المدفوع فقط ويصدر سند صرف.</p>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-black text-gray-500 mb-1">المبلغ (ر.س)</label>
                                        <input type="number" step="0.01" min="0.01" x-model="refund.amount"
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none focus:ring-2 focus:ring-rose-400">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-black text-gray-500 mb-1">طريقة الصرف</label>
                                        <select x-model="refund.method"
                                            class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                                            <option value="cash">نقداً</option>
                                            <option value="bank_transfer">تحويل بنكي</option>
                                            <option value="card">بطاقة (رد على البطاقة)</option>
                                            <option value="pos">نقاط بيع</option>
                                        </select>
                                    </div>
                                </div>

                                <div x-show="refund.method !== 'cash'">
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">رقم المرجع <span
                                            x-show="refund.method === 'bank_transfer'"
                                            class="text-rose-500">*</span></label>
                                    <input type="text" dir="ltr" x-model="refund.reference"
                                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                                    <label class="block text-[11px] font-black text-gray-500 mt-2 mb-1">صورة إيصال التحويل
                                        (اختياري)</label>
                                    <input type="file" accept="image/*" x-ref="refundReceipt" class="text-xs">
                                </div>

                                <div>
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">المسافر المعني
                                        (اختياري)</label>
                                    <select x-model="refund.seat"
                                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                                        <option value="">كل الحجز</option>
                                        @foreach ($booking->bookingSeats as $bs)
                                            <option value="{{ $bs->id }}">{{ $bs->passenger_name }} — مقعد
                                                {{ $seatLabel($bs) }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">سبب الاسترجاع <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" maxlength="255" x-model="refund.reason"
                                        placeholder="مثال: تعويض عن تأخير / خطأ في التسعير"
                                        class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                                    <textarea rows="2" maxlength="1000" x-model="refund.notes" placeholder="ملاحظات إضافية (اختياري)"
                                        class="w-full mt-2 bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none"></textarea>
                                </div>

                                <p class="text-xs font-bold text-rose-600" x-text="refund.msg"></p>

                                <div class="flex justify-end gap-3 pt-2">
                                    <button type="button" @click="close()"
                                        class="px-5 py-2.5 bg-gray-100 text-gray-700 text-xs font-bold rounded-xl">إلغاء</button>
                                    <button type="button" :disabled="refund.busy || !refund.amount || !refund.reason"
                                        @click="submitRefund($data, '{{ route('agency.bookings.refunds.store', $booking) }}', $refs.refundReceipt)"
                                        class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl disabled:opacity-40">
                                        تأكيد الاسترجاع
                                    </button>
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
                ? 'من ' . $fromCity . ' الى ' . $toCity . ($roundTrip ? ' الى ' . $fromCity : '')
                : $trip->title ?? '-';
        $arriveAt = $dep?->copy()->subMinutes(30); // الحضور قبل الإقلاع بـ 30 دقيقة
        // ركاب فعليون فقط (بدون المقاعد الإضافية)
        $mainSeats = $booking->bookingSeats->filter(
            fn($s) => !$s->is_extra && empty($s->parent_seat_id) && $cleanRoom($s->room_type) !== 'additional',
        );

        $passengers = $mainSeats->pluck('passenger_name')->filter()->unique()->implode('، ');

        $ownerNid = trim((string) ($booking->customer_national_id ?: $mainSeats->first()->passenger_national_id ?? ''));
        $ownerNid =
            $ownerNid === '' || $ownerNid === '0000000000' || str_starts_with($ownerNid, '99000000') ? '-' : $ownerNid;

        $tkMen = $mainSeats->filter($isMale)->count();
        $tkWomen = $mainSeats->filter($isFemale)->count();

        // مبلغ النقل = المقاعد الإضافية فقط، والباقي سكن
        $transportAmt = 0;
        foreach ($seatsData as $i => $sd) {
            if (($sd['room_type'] ?? '') === 'additional') {
                $transportAmt += ($seatLines[$i]['base'] ?? 0) + ($seatLines[$i]['room'] ?? 0);
            }
        }
        $housingAmt = max(0, $totalWithVat - $transportAmt);

        $qrText = 'BK-' . $booking->id . '|' . $agName . '|' . number_format($totalWithVat, 2);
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
        <div x-show="modal === 'ticket'" x-transition.opacity.duration.200ms style="display:none" @click.self="close()"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm overflow-y-auto overscroll-contain p-4 text-right"
            dir="rtl">
            <template x-if="mounted.ticket">
                <div class="modal-pop max-w-sm mx-auto" @click.self="close()">
                    <div class="flex justify-between items-center mb-3 gap-3">
                        <h3 class="text-white font-black text-sm">تذكرة رقم {{ $booking->id }}</h3>
                        <div class="flex gap-2">
                            <button type="button" onclick="printReceipt('ticket-{{ $booking->id }}')"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl">🖨️
                                طباعة</button>
                            <button type="button" @click="close()"
                                class="px-4 py-2 bg-white/90 hover:bg-white text-gray-700 text-xs font-black rounded-xl">إغلاق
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
                                <td>{{ $ret ? $hijriFmt($ret, 'EEEE') . ' | ' . $toAr($hijriFmt($ret)) : '' }}</td>
                            </tr>
                            <tr>
                                <th>جهة السفر</th>
                                <td>{{ $routeText }}</td>
                            </tr>
                            <tr>
                                <th>وقت الحضور</th>
                                <td>{{ $arriveAt ? $toAr($arriveAt->format('g:i')) : '-' }}</td>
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
                                <td colspan="2">{{ $toAr($booking->bookingSeats->count()) }}</td>
                            </tr>
                        </table>

                        <table>
                            <tr>
                                <th>مبلغ النقل</th>
                                <td>{{ $transportAmt > 0 ? $toAr(number_format($transportAmt, 0, '.', '')) : '' }}</td>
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
                            <div class="rc-qr" style="text-align:center">{!! $qrSvg !!}</div>
                        @endif
                    </div>
                </div>
            </template>
        </div>
    </template>

    {{-- ============ فاتورة مبيعات ============ --}}
    <template x-teleport="body">
        <div x-show="modal === 'sale'" x-transition.opacity.duration.200ms style="display:none" @click.self="close()"
            class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm overflow-y-auto overscroll-contain p-4 text-right"
            dir="rtl">
            <template x-if="mounted.sale">
                <div class="modal-pop max-w-3xl mx-auto" @click.self="close()">
                    <div class="flex justify-between items-center mb-3 gap-3">
                        <h3 class="text-white font-black text-sm">فاتورة مبيعات No. {{ $booking->id }}</h3>
                        <div class="flex gap-2">
                            <button type="button" onclick="printReceipt('sale-{{ $booking->id }}')"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl">🖨️
                                طباعة</button>
                            <button type="button" @click="close()"
                                class="px-4 py-2 bg-white/90 hover:bg-white text-gray-700 text-xs font-black rounded-xl">إغلاق
                                ✕</button>
                        </div>
                    </div>

                    <div class="rc rc-sale" id="sale-{{ $booking->id }}">
                        <div class="sl-head">
                            <div class="rc-agency-name" style="font-size:20px">{{ $agName }}</div>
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
                                    <td style="width:50%"><b>اسم العميل :</b> {{ $booking->customer_name }}</td>
                                    <td style="width:50%"><b>التاريخ :</b> {{ $issue?->format('d/m/Y') }} م</td>
                                </tr>
                                <tr>
                                    <td><b>الموافق :</b> {{ $hijriFmt($issue) }} هـ</td>
                                    <td><b>No. :</b> <span style="color:#c00;font-weight:800">{{ $booking->id }}</span>
                                    </td>
                                </tr>
                            </table>

                            <table class="sl-fields">
                                <tr>
                                    <td><b>رقم الهاتف :</b> {{ $booking->customer_phone ?: '-' }}</td>
                                    <td><b>رقم الهوية :</b> {{ $ownerNid }}</td>
                                </tr>
                                <tr>
                                    <td><b>البرنامج :</b> {{ $routeText }}</td>
                                    <td><b>المدة :</b> {{ $tripDays ? $tripDays . ' أيام' : '' }}</td>
                                </tr>
                                <tr>
                                    <td><b>تاريخ السفر :</b> {{ $dep ? $hijriFmt($dep) : '-' }}</td>
                                    <td><b>السكن :</b> {{ $mealText === 'بدون' ? 'سكن' : 'شامل' }}</td>
                                </tr>
                                <tr>
                                    <td><b>تاريخ العودة :</b> {{ $ret ? $hijriFmt($ret) : '' }}</td>
                                    <td><b>وقت السفر :</b> {{ $arriveAt ? $arriveAt->format('g:i') : '-' }}</td>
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
                                        <div><b>اجمالي المبلغ :</b> {{ number_format($totalWithVat, 0) }} ريال</div>
                                        <div><b>المدفوع :</b> {{ number_format($paidAmount, 0) }} ريال</div>
                                        <div><b>المتبقي :</b> {{ number_format($remainingAmount, 0) }} ريال</div>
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
        <div x-show="modal === 'edit'" x-transition.opacity.duration.200ms style="display:none" @click.self="close()"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm p-4 overscroll-contain"
            dir="rtl">
            <template x-if="mounted.edit">
                <div class="modal-pop bg-white w-full max-w-2xl rounded-[2rem] p-6 shadow-2xl border border-gray-50 text-right overflow-y-auto max-h-[90vh] custom-scrollbar"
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

                    <div class="flex justify-between items-center border-b border-gray-100 pb-4 mb-4">
                        <h3 class="font-black text-gray-800 text-lg">تعديل الحجز
                            #BK-{{ $booking->id }}</h3>
                        <button type="button" @click="close()"
                            class="text-gray-400 hover:text-gray-600 font-bold text-xl">✕</button>
                    </div>

                    {{-- سجل التعديلات (يُجلب عند فتح النافذة فقط) --}}
                    <div class="mb-4" x-data="{ logs: [], loaded: false }" x-init="fetch('{{ route('agency.bookings.changes', $booking) }}')
                        .then(r => r.json())
                        .then(d => {
                            logs = d.data || d;
                            loaded = true;
                        })
                        .catch(() => loaded = true);">
                        <h4 class="text-xs font-black mb-2">سجل التعديلات</h4>
                        <div class="max-h-40 overflow-y-auto text-[11px] border rounded-xl">
                            <template x-for="log in logs" :key="log.id">
                                <div class="p-2 border-b">
                                    <span class="font-black" x-text="log.performed_by"></span>
                                    — <span x-text="log.action"></span>
                                    <span class="text-slate-400" x-text="log.created_at"></span>
                                </div>
                            </template>
                            <p x-show="loaded && !logs.length" class="p-2 text-slate-400">لا
                                توجد
                                تعديلات بعد</p>
                        </div>
                    </div>

                    {{-- السعر الإجمالي (شامل المدفوعات الإضافية) --}}
                    <div class="mb-4 bg-blue-600 text-white p-4 rounded-2xl shadow-md shadow-blue-100">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-black">💰 السعر الإجمالي:</span>
                            <span class="text-xl font-black"><span x-text="liveTotalAmount.toFixed(2)"></span> ر.س</span>
                        </div>
                        <div x-show="Math.abs(liveGross - savedGross) > 0.004" style="display: none;"
                            class="mt-2 text-[11px] font-bold text-blue-100">
                            المبلغ المحفوظ سابقاً: <span x-text="savedGross.toFixed(2)"></span>
                            ر.س
                        </div>
                        @if ($extraPaidTotal > 0)
                            <div
                                class="mt-2 pt-2 border-t border-white/20 text-[11px] font-bold text-blue-100 space-y-0.5">
                                <div>قيمة الحجز: <span x-text="liveGross.toFixed(2)"></span>
                                    ر.س</div>
                                <div>+ مدفوعات إضافية مسددة:
                                    {{ number_format($extraPaidTotal, 2) }} ر.س</div>
                            </div>
                        @endif
                        <div x-show="(parseFloat(cash_paid) || 0) > 0 || (parseFloat(platform_commission) || 0) > 0 || extraPaid > 0"
                            style="display: none;"
                            class="mt-3 pt-3 border-t border-white/20 grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] font-bold text-blue-100">
                            <div>مدفوع نقداً: <span x-text="(parseFloat(cash_paid) || 0).toFixed(2)"></span>
                            </div>
                            <div>عمولة المنصة: <span x-text="(parseFloat(platform_commission) || 0).toFixed(2)"></span>
                            </div>
                            <div>الصافي: <span x-text="liveNet.toFixed(2)"></span></div>
                            <div class="text-white">الصافي مع الإضافي: <span x-text="liveNetWithExtra.toFixed(2)"></span>
                            </div>
                        </div>
                    </div>

                    {{-- تحذير المرافقين غير الموثقين --}}
                    @if (count($unverified) > 0)
                        <div class="mb-4 bg-rose-50 border-2 border-rose-200 rounded-2xl p-4">
                            <h4 class="text-xs font-black text-rose-900 flex items-center gap-1.5 mb-2">
                                ⚠️ مرافقون غير موثقين في هذا الحجز
                                ({{ count($unverified) }})
                            </h4>
                            <ul class="space-y-1.5">
                                @foreach ($unverified as $u)
                                    <li
                                        class="flex items-center justify-between gap-2 bg-white border border-rose-100 rounded-xl px-3 py-2">
                                        <span class="text-xs font-bold text-rose-900">{{ $u['name'] }}</span>
                                        <span class="text-[11px] font-mono text-rose-600"
                                            dir="ltr">{{ $u['national_id'] }}</span>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="text-[10px] font-bold text-rose-700/80 mt-2">
                                لم يرفع العميل صورة الهوية لهؤلاء المرافقين بعد.
                            </p>
                        </div>
                    @endif

                    {{-- إيصال الدفع --}}
                    <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100 space-y-3 mb-4">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-black text-gray-700">🧾 طريقة
                                وإيصال
                                الدفع</label>
                            @php $pm = strtolower((string) $booking->payment_method); @endphp
                            @if ($pm !== '')
                                @if (in_array($pm, ['mada', 'مدى']))
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">💳
                                        مدى</span>
                                @elseif(in_array($pm, ['balance', 'wallet', 'رصيد', 'المحفظة']))
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">👛
                                        رصيد</span>
                                @elseif($pm === 'moyasar')
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">🌐
                                        دفع إلكتروني (ميسر)</span>
                                @else
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold bg-gray-100 text-gray-700 border border-gray-200">💰
                                        {{ $payLabel($booking->payment_method) }}</span>
                                @endif
                            @endif
                        </div>

                        @if ($booking->bank_receipt)
                            <div class="relative overflow-hidden rounded-xl border border-gray-200 bg-white p-2">
                                <a href="{{ asset($booking->bank_receipt) }}" target="_blank">
                                    <img src="{{ asset($booking->bank_receipt) }}" alt="إيصال الدفع"
                                        class="w-full max-h-56 object-contain rounded-lg">
                                </a>
                            </div>
                        @else
                            <div
                                class="bg-amber-50/60 p-3 rounded-xl border border-amber-200/60 text-center text-xs font-bold text-amber-700">
                                ⚠️ لا توجد صورة إيصال مرفقة لهذا الحجز. (قد يكون الدفع
                                إلكترونياً)
                            </div>
                        @endif
                    </div>

                    @include('agency.bookings._client_requests', [
                        'booking' => $booking,
                    ])

                    <form method="POST" action="{{ route('agency.bookings', $booking->id) }}"
                        class="space-y-6 text-right">
                        @csrf
                        @method('PUT')

                        {{-- بيانات العميل --}}
                        <div class="bg-blue-50/40 p-4 rounded-2xl border border-blue-100/50">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">اسم
                                        العميل الرئيسي</label>
                                    <input type="text" name="customer_name" value="{{ $booking->customer_name }}"
                                        required
                                        class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">رقم
                                        الهاتف</label>
                                    <input type="text" name="customer_phone" value="{{ $booking->customer_phone }}"
                                        dir="ltr"
                                        class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none text-right">
                                </div>
                            </div>
                        </div>

                        {{-- تفاصيل المسافرين --}}
                        @if ($booking->bookingSeats->count() > 0)
                            <div class="space-y-6 border-t border-gray-100 pt-4" dir="rtl">
                                <h4 class="text-sm font-black text-gray-800">🛏️ تفاصيل
                                    المسافرين
                                    والمقاعد الإضافية</h4>

                                <div class="space-y-5">
                                    @foreach ($groupedSeats as $group)
                                        @php $allSeatsInGroup = array_merge([$group['main']], $group['additional']); @endphp

                                        <div
                                            class="p-3 bg-white border-2 border-gray-100 rounded-[2.5rem] shadow-sm space-y-3 relative overflow-hidden">
                                            <div
                                                class="absolute right-0 top-0 bottom-0 w-2 bg-gradient-to-b from-blue-500 to-indigo-600 opacity-70">
                                            </div>

                                            @foreach ($allSeatsInGroup as $seatItem)
                                                @php
                                                    $seat = $seatItem['seat'];
                                                    $index = $seatItem['index'];
                                                    $isMainInGroup = $loop->first;
                                                    $seatNum = str_replace(', ', ', #', (string) $seatLabel($seat));
                                                    $isUnv =
                                                        isset($unverifiedByBooking[$booking->id]) &&
                                                        collect($unverified)->contains(
                                                            'national_id',
                                                            trim((string) $seat->passenger_national_id),
                                                        );
                                                @endphp

                                                <div class="p-5 rounded-[2rem] border transition-all duration-300 shadow-inner space-y-4 mr-3 ml-1"
                                                    :class="seats[{{ $index }}]
                                                        .room_type === 'additional' ?
                                                        'bg-amber-50/40 border-amber-300' :
                                                        'bg-gray-50/80 border-gray-200'">

                                                    <div class="flex justify-between items-center border-b pb-3"
                                                        :class="seats[{{ $index }}]
                                                            .room_type === 'additional' ?
                                                            'border-amber-200/60' :
                                                            'border-gray-200/60'">
                                                        <div>
                                                            <span
                                                                class="text-xs font-black text-gray-800 flex items-center gap-2 flex-wrap">
                                                                @if (!$isMainInGroup)
                                                                    <span class="text-amber-500 text-lg">↳</span>
                                                                @endif
                                                                {{ $seat->passenger_name }}
                                                                @if ($isUnv)
                                                                    <span
                                                                        class="text-[10px] bg-rose-100 text-rose-700 px-2 py-0.5 rounded-md font-bold">غير
                                                                        موثق ⚠️</span>
                                                                @endif
                                                                <span
                                                                    x-show="seats[{{ $index }}].room_type === 'additional'"
                                                                    class="text-[10px] bg-amber-100 text-amber-700 px-2 py-0.5 rounded-md font-bold">(مقعد
                                                                    إضافي مرتبط)</span>
                                                            </span>
                                                            <span
                                                                class="text-[10px] text-gray-400 font-bold mt-1 block">المقعد
                                                                #{{ $seatNum }}</span>
                                                        </div>
                                                    </div>

                                                    <input type="hidden" name="seats[{{ $seat->id }}][seat_id]"
                                                        value="{{ $seat->id }}">

                                                    {{-- الغرفة --}}
                                                    <div class="space-y-3">
                                                        <label class="block text-xs font-black text-gray-700">🏢
                                                            نوع الغرفة وتفاصيل
                                                            الإقامة</label>

                                                        <div class="flex items-center justify-between p-3 rounded-xl border transition-all duration-200"
                                                            :class="seats[{{ $index }}]
                                                                .is_shared ?
                                                                'bg-purple-50 border-purple-300' :
                                                                'bg-gray-50 border-gray-200'">
                                                            <div class="flex items-center gap-2">
                                                                <span class="text-base">🤝</span>
                                                                <div>
                                                                    <span class="text-xs font-black block"
                                                                        :class="seats[
                                                                                {{ $index }}
                                                                            ]
                                                                            .is_shared ?
                                                                            'text-purple-900' :
                                                                            'text-gray-700'">غرفة
                                                                        مشتركة</span>
                                                                    <span
                                                                        class="text-[10px] font-bold text-gray-400">مشاركة
                                                                        الغرفة مع مسافرين
                                                                        آخرين بنفس
                                                                        الرحلة</span>
                                                                </div>
                                                            </div>
                                                            <label
                                                                class="relative inline-flex items-center cursor-pointer">
                                                                <input type="checkbox"
                                                                    name="seats[{{ $seat->id }}][is_room_shared]"
                                                                    value="1"
                                                                    x-model="seats[{{ $index }}].is_shared"
                                                                    class="sr-only peer">
                                                                <div
                                                                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-purple-600">
                                                                </div>
                                                            </label>
                                                        </div>

                                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                            @foreach ($roomOptions as $roomKey => $roomDetails)
                                                                @php
                                                                    $cleanKey = strtolower(trim($roomKey));
                                                                    if ($cleanKey === 'shared') {
                                                                        continue;
                                                                    }
                                                                    $roomPrice = $roomDetails['price'] ?? 0;
                                                                @endphp
                                                                <label class="relative block cursor-pointer select-none">
                                                                    <input type="radio"
                                                                        name="seats[{{ $seat->id }}][room_type]"
                                                                        value="{{ $cleanKey }}"
                                                                        x-model="seats[{{ $index }}].room_type"
                                                                        @change="updateRoomPackageMeals({{ $index }})"
                                                                        class="peer hidden">
                                                                    <div
                                                                        class="p-3 text-xs font-bold text-center rounded-xl bg-gray-50 border border-gray-200 text-gray-600 transition-all hover:bg-gray-100 peer-checked:bg-blue-50 peer-checked:border-blue-500 peer-checked:text-blue-700">
                                                                        {{ $roomIcons[$cleanKey] ?? '🏨' }}
                                                                        {{ $roomNamesAr[$cleanKey] ?? $roomKey }}
                                                                        <span
                                                                            class="block text-[10px] text-blue-600 mt-1">({{ number_format($roomPrice, 2) }}
                                                                            ر.س)</span>
                                                                    </div>
                                                                </label>
                                                            @endforeach

                                                            <label class="relative block cursor-pointer select-none">
                                                                <input type="radio"
                                                                    name="seats[{{ $seat->id }}][room_type]"
                                                                    value="additional"
                                                                    x-model="seats[{{ $index }}].room_type"
                                                                    @change="seats[{{ $index }}].is_shared = false; updateRoomPackageMeals({{ $index }})"
                                                                    class="peer hidden">
                                                                <div
                                                                    class="p-3 text-xs font-bold text-center rounded-xl bg-gray-50 border border-gray-200 text-gray-600 transition-all hover:bg-gray-100 peer-checked:bg-amber-50 peer-checked:border-amber-500 peer-checked:text-amber-700">
                                                                    🪑 مقعد إضافي
                                                                    <span
                                                                        class="block text-[10px] text-amber-600 mt-1">(للمساحة
                                                                        فقط)</span>
                                                                </div>
                                                            </label>
                                                        </div>
                                                    </div>

                                                    {{-- الوجبات --}}
                                                    <div x-show="seats[{{ $index }}].room_type !== 'additional'"
                                                        x-transition
                                                        class="bg-gray-50 p-4 rounded-2xl border border-gray-100 space-y-4">
                                                        <div
                                                            class="flex items-center justify-between border-b border-gray-200 pb-2">
                                                            <label class="block text-xs font-black text-gray-700">🍽️
                                                                خيارات الوجبات</label>
                                                        </div>

                                                        <div class="space-y-3">
                                                            <label class="block text-[11px] font-bold text-gray-500">باقات
                                                                الوجبات العامة للمقعد
                                                                (اختياري)
                                                            </label>
                                                            <div
                                                                class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 items-stretch">
                                                                <label class="relative flex cursor-pointer select-none">
                                                                    <input type="radio"
                                                                        name="seats[{{ $seat->id }}][meal_package]"
                                                                        value=""
                                                                        x-model="seats[{{ $index }}].meal_pkg"
                                                                        class="peer hidden">
                                                                    <div
                                                                        class="w-full min-h-[64px] p-2 flex flex-col justify-center items-center text-center rounded-xl border bg-white border-gray-200 text-gray-500 peer-checked:bg-gray-200 peer-checked:border-gray-400 peer-checked:text-gray-800 transition shadow-sm">
                                                                        <span class="text-xs font-bold">🚫
                                                                            بدون باقة</span>
                                                                    </div>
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
                                                                            class="w-full min-h-[64px] p-2 flex flex-col justify-center items-center text-center rounded-xl border border-amber-300 bg-amber-50/70 text-amber-950 hover:bg-amber-100 peer-checked:bg-gradient-to-r peer-checked:from-amber-500 peer-checked:to-orange-500 peer-checked:border-orange-600 peer-checked:text-white peer-checked:shadow-sm transition-all duration-150">
                                                                            <span
                                                                                class="text-xs font-bold leading-tight block">{{ $packageLabels[$mKey] ?? $mKey }}</span>
                                                                            <span
                                                                                class="text-[11px] mt-1 font-black peer-checked:text-amber-100 text-orange-600 block">{{ number_format($mPrice, 2) }}
                                                                                ر.س</span>
                                                                        </div>
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                        </div>

                                                        <div class="space-y-2 mt-4 pt-3 border-t border-gray-200"
                                                            x-show="!seats[{{ $index }}].meal_pkg">
                                                            <label class="block text-[11px] font-bold text-gray-500">أو
                                                                إضافة وجبات فردية (إذا لم
                                                                تختر
                                                                باقة):</label>
                                                            <div class="flex flex-wrap gap-4">
                                                                @foreach ([['bf', 'breakfast', '🥐 فطور', $bfPrice], ['ln', 'lunch', '🍲 غداء', $lnPrice], ['dn', 'dinner', '🍖 عشاء', $dnPrice]] as [$field, $mealKey, $mealLabel, $mealPrice])
                                                                    <label
                                                                        class="flex items-center gap-2 cursor-pointer select-none group"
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
                                                                            class="w-4 h-4 rounded text-green-600 focus:ring-green-500 border-gray-300">
                                                                        <span class="text-xs font-bold text-gray-700">
                                                                            {{ $mealLabel }}
                                                                            <span
                                                                                x-show="isMealIncludedInPackage({{ $index }}, '{{ $mealKey }}')"
                                                                                class="text-[9px] text-green-600">(مشمول)</span>
                                                                            <span
                                                                                x-show="!isMealIncludedInPackage({{ $index }}, '{{ $mealKey }}')"
                                                                                class="text-gray-400">({{ number_format($mealPrice, 2) }})</span>
                                                                        </span>
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {{-- الخدمات الإضافية --}}
                                                    <div x-show="seats[{{ $index }}].services && seats[{{ $index }}].services.length > 0 && seats[{{ $index }}].room_type !== 'additional'"
                                                        x-transition
                                                        class="bg-purple-50/60 p-4 rounded-2xl border border-purple-100/80 space-y-3 mt-3">
                                                        <label class="block text-xs font-black text-purple-800">✨
                                                            خدمات إضافية للمسافر</label>
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                            <template
                                                                x-for="(service, sIdx) in seats[{{ $index }}].services"
                                                                :key="sIdx">
                                                                <label
                                                                    class="relative flex items-center justify-between p-2.5 cursor-pointer select-none group bg-white border rounded-xl transition-all"
                                                                    :class="service.selected ?
                                                                        'border-purple-500 ring-1 ring-purple-200' :
                                                                        'border-gray-200 hover:border-purple-300'">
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
                                                                        :value="service.selected ?
                                                                            '1' :
                                                                            '0'">

                                                                    <div class="flex items-center gap-2">
                                                                        <input type="checkbox"
                                                                            x-model="service.selected"
                                                                            class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500 border-gray-300">
                                                                        <span class="text-[11px] font-bold text-gray-700"
                                                                            x-text="service.name"></span>
                                                                    </div>
                                                                    <span
                                                                        class="text-[11px] font-black text-purple-600 bg-purple-50 px-2 py-0.5 rounded-md"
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
                            </div>
                        @endif

                        {{-- حالة الحجز والدفع --}}
                        <div class="bg-gray-50 p-4 rounded-2xl border border-gray-200 space-y-4">
                            <div>
                                <label class="block text-[11px] font-black text-gray-500 mb-1">تحديث
                                    حالة الحجز</label>
                                <select name="status"
                                    class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none appearance-none cursor-pointer">
                                    <option value="pending" @selected($booking->status == 'pending')>⏳
                                        معلق
                                        (قيد الانتظار)</option>
                                    <option value="confirmed" @selected(in_array($booking->status, ['confirmed', 'approved']))>✅
                                        مؤكد (موافق عليه)</option>
                                    <option value="completed" @selected($booking->status == 'completed')>🏁
                                        مكتمل (تمت الرحلة)</option>
                                    <option value="cancelled" @selected($booking->status == 'cancelled')>❌
                                        ملغي</option>
                                    <option value="requestC" @selected($booking->status == 'requestC')>⚠️
                                        طلب إلغاء</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">تحديث
                                        حالة الدفع</label>
                                    <select name="payment_status"
                                        class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-blue-500 outline-none appearance-none cursor-pointer">
                                        <option value="pending" @selected($booking->payment_status == 'pending')>⏳
                                            لم يتم الدفع</option>
                                        <option value="unpaid" @selected($booking->payment_status == 'unpaid')>⭕
                                            غير مدفوع</option>
                                        <option value="partial" @selected($booking->payment_status == 'partial')>
                                            🟠
                                            دفع جزئي</option>
                                        <option value="paid" @selected($booking->payment_status == 'paid')>💵
                                            مدفوع (من العميل)</option>
                                        <option value="paidof" @selected($booking->payment_status == 'paidof')>
                                            🏛️
                                            مدفوع (من وكالة)</option>
                                        <option value="failed" @selected($booking->payment_status == 'failed')>🚫
                                            فشل الدفع</option>
                                        <option value="refunded" @selected($booking->payment_status == 'refunded')>
                                            ↩️
                                            تم الاسترجاع</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-black text-gray-500 mb-1">المبلغ
                                        الإجمالي المحفوظ (للمرجعية)</label>
                                    <input type="text" value="{{ number_format($savedGross, 2) }} ر.س" disabled
                                        class="w-full bg-gray-100 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold text-gray-500 outline-none cursor-not-allowed">
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                            <button type="button" @click="close()"
                                class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold rounded-xl transition">إلغاء</button>
                            <button type="submit"
                                class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl transition shadow-md shadow-blue-600/30">حفظ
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
@empty
    <tr>
        <td colspan="9" class="p-8 text-center text-sm font-bold text-gray-400">
            لا توجد حجوزات متاحة حالياً.
        </td>
    </tr>
    @endforelse
    </tbody>
    </table>
    </div>

    </div>

    {{-- حركة فتح النوافذ --}}
    <style>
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
                el.outerHTML +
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
