@extends('layouts.agency')

@section('content')
    {{-- ملاحظة: كل حالة الصفحة موجودة داخل مكوّن Alpine واحد (bookingManager) لتفادي مشاكل النطاقات المتداخلة --}}

    {{-- تسجيل احتياطي: يمنع خطأ Alpine عندما لا توجد رحلة محددة (يُستبدل بالمكوّن الحقيقي أدناه عند اختيار رحلة) --}}
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('bookingManager', () => ({}));
        });
    </script>

    <div x-data="bookingManager" x-cloak>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-4 md:p-8" dir="rtl">
            <div class="max-w-7xl mx-auto space-y-6">

                {{-- رأس الصفحة --}}
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
                    <div>
                        <h3 class="text-2xl font-black text-slate-800 flex items-center gap-2">
                            <span>🚍</span> إدارة وحجز رحلات المسافرين
                        </h3>
                        <p class="text-slate-400 text-xs font-bold mt-1">
                            لوحة مخصصة للوكالة لتتبع الرحلات، حجز المقاعد، تخصيص الغرف للركاب وإصدار التذاكر.
                        </p>
                    </div>
                    <a href="{{ route('agency.trips.create') }}"
                        class="px-5 py-3 bg-blue-600 text-white rounded-2xl font-bold text-sm shadow-md shadow-blue-200 hover:bg-blue-700 transition-all active:scale-95 flex items-center gap-2">
                        <span>➕</span> إضافة رحلة جديدة
                    </a>
                </div>

                <!-- مكتبة SweetAlert2 -->
                <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

                @if (session('success'))
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            Swal.fire({
                                icon: 'success',
                                title: 'تم بنجاح!',
                                text: @json(session('success')),
                                confirmButtonText: 'حسناً',
                                confirmButtonColor: '#28a745',
                                target: 'body'
                            });
                        });
                    </script>
                @endif

                @if (session('error'))
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'خطأ!',
                                text: @json(session('error')),
                                confirmButtonText: 'موافق',
                                confirmButtonColor: '#dc3545',
                                target: 'body'
                            });
                        });
                    </script>
                @endif

                @php
                    $isScheduledTab = ($tab ?? 'regular') === 'scheduled';
                    $bookingFilters = array_filter([
                        'search' => request('search'),
                        'selected_trip_id' => request('selected_trip_id'),
                    ]);
                @endphp

                {{-- تبويبات: الرحلات العادية / الرحلات المجدولة --}}
                <div class="flex items-center gap-2">
                    <a href="{{ route('agency.addbookings', array_merge($bookingFilters, ['tab' => 'regular'])) }}"
                        class="px-5 py-2.5 rounded-2xl text-xs font-black transition-all inline-flex items-center gap-2
                        {{ !$isScheduledTab ? 'bg-slate-900 text-white shadow-md' : 'bg-white text-slate-500 border border-slate-100 hover:bg-slate-100' }}">
                        🚍 الرحلات العادية
                        <span class="px-2 py-0.5 rounded-full text-[10px] {{ !$isScheduledTab ? 'bg-white/20' : 'bg-slate-100' }}">{{ $regularCount ?? 0 }}</span>
                    </a>
                    <a href="{{ route('agency.addbookings', array_merge($bookingFilters, ['tab' => 'scheduled'])) }}"
                        class="px-5 py-2.5 rounded-2xl text-xs font-black transition-all inline-flex items-center gap-2
                        {{ $isScheduledTab ? 'bg-slate-900 text-white shadow-md' : 'bg-white text-slate-500 border border-slate-100 hover:bg-slate-100' }}">
                        🗓️ الرحلات المجدولة
                        <span class="px-2 py-0.5 rounded-full text-[10px] {{ $isScheduledTab ? 'bg-white/20' : 'bg-slate-100' }}">{{ $scheduledCount ?? 0 }}</span>
                    </a>
                </div>

                {{-- شريط البحث والفلترة --}}
                <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm">
                    <form action="{{ route('agency.addbookings') }}" method="GET"
                        class="flex flex-col md:flex-row gap-3 items-end justify-between">
                        <input type="hidden" name="tab" value="{{ $tab ?? 'regular' }}">
                        @if (request('selected_trip_id'))
                            <input type="hidden" name="selected_trip_id" value="{{ request('selected_trip_id') }}">
                        @endif

                        <div class="w-full md:w-96">
                            <label for="trip_search" class="text-[11px] text-slate-500 font-bold mb-1 block">بحث عن رحلة
                                (بالاسم أو رقم التعريف)</label>
                            <div class="relative">
                                <input id="trip_search" type="text" name="search" value="{{ request('search') }}"
                                    placeholder="ابحث عن رحلة باسمها أو رقم التعريف (#)..."
                                    class="w-full pr-10 pl-4 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold text-slate-700 focus:outline-none focus:border-blue-500 transition-all">
                                <span class="absolute right-3.5 top-2.5 text-slate-400 text-sm">🔍</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 w-full md:w-auto">
                            <button type="submit"
                                class="px-5 py-2.5 bg-blue-600 text-white font-bold text-xs rounded-2xl hover:bg-blue-700 transition-all shadow-sm active:scale-95">
                                بحث
                            </button>
                            @if (request('search'))
                                <a href="{{ route('agency.addbookings', array_filter(['tab' => $tab ?? 'regular', 'selected_trip_id' => request('selected_trip_id')])) }}"
                                    class="px-4 py-2.5 bg-slate-100 text-slate-600 font-bold text-xs rounded-2xl hover:bg-slate-200 transition-all">
                                    إلغاء البحث ✖
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                {{-- عرض الرحلات --}}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @forelse($trips as $t)
                        @php
                            $percentage =
                                $t->total_seats > 0
                                    ? (($t->total_seats - $t->available_seats) / $t->total_seats) * 100
                                    : 0;
                            $bookedSeatsCount = $t->total_seats - $t->available_seats;
                        @endphp
                        <div
                            class="bg-white rounded-3xl border border-slate-100 shadow-sm hover:shadow-md transition-all p-6 flex flex-col justify-between space-y-5 relative overflow-hidden">

                            {{-- الشريط العلوي للبطاقة --}}
                            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-xs font-mono font-black text-slate-400 bg-slate-100 px-2.5 py-1 rounded-xl">#{{ $t->id }}</span>
                                    @if ($t->transport_type === 'flight')
                                        <span
                                            class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-50 border border-indigo-100 text-indigo-600 rounded-full text-[11px] font-black">
                                            ✈️ طيران
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-3 py-1 bg-amber-50 border border-amber-100 text-amber-600 rounded-full text-[11px] font-black">
                                            🚌 حافلة برية
                                        </span>
                                    @endif
                                </div>

                                {{-- شارة حالة الرحلة --}}
                                @if ($t->status === 'completed' || $t->status === 'تمت الرحلة')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-50 text-blue-600 border border-blue-100">●
                                        تمت الرحلة</span>
                                @elseif ($t->status === 'active')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">●
                                        في الطريق</span>
                                @elseif ($t->status === 'approved')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">●
                                        معتمدة</span>
                                @elseif($t->status === 'pending' || $t->status === 'published')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-50 text-amber-600 border border-amber-100">●
                                        قيد المراجعة</span>
                                @elseif($t->status === 'draft')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-slate-100 text-slate-600 border border-slate-200">●
                                        مسودة</span>
                                @elseif($t->status === 'cancellation_requested')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-orange-50 text-orange-600 border border-orange-100">●
                                        تم طلب إلغاء الرحلة</span>
                                @elseif($t->status === 'cancelled')
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-600 border border-rose-100">●
                                        ملغاة</span>
                                @else
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-600 border border-rose-100">●
                                        مرفوضة</span>
                                @endif
                            </div>

                            {{-- تفاصيل الرحلة المسار والاسم --}}
                            <div class="space-y-2">
                                <h4 class="text-base font-black text-slate-800 leading-snug">
                                    {{ !empty($t->is_scheduled) ? ($t->display_name ?: $t->title) : $t->title }}
                                </h4>
                                @if (!empty($t->is_scheduled))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-100 text-[10px] font-black">
                                        🔁 {{ $t->day_name }} {{ $t->date }}
                                    </span>
                                @endif
                                <div
                                    class="flex items-center justify-between bg-slate-50 p-3 rounded-2xl border border-slate-100 text-xs text-slate-600 font-bold">
                                    <div class="flex items-center gap-1">
                                        <span class="text-blue-500">📍</span>
                                        <span>{{ $t->from_city ?? 'الإنطلاق' }}</span>
                                    </div>
                                    <span class="text-slate-300">⬅️</span>
                                    <div class="flex items-center gap-1">
                                        <span class="text-emerald-500">🏁</span>
                                        <span>{{ $t->to_city ?? 'الوجهة' }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- تفاصيل الوقت والمدة --}}
                            <div
                                class="grid grid-cols-2 gap-2 text-xs font-bold text-slate-600 bg-slate-50/50 p-3 rounded-2xl">
                                <div>
                                    <span class="text-[10px] text-slate-400 block mb-0.5">تاريخ المغادرة</span>
                                    <span>📅 {{ $t->date }}</span>
                                    <span
                                        class="text-[10px] text-slate-400 block font-mono font-normal mt-0.5">{{ $t->departure_at }}</span>
                                </div>
                                <div class="border-r border-slate-200/60 pr-2">
                                    <span class="text-[10px] text-slate-400 block mb-0.5">المدة / السعر</span>
                                    <span>⏱️ {{ $t->days }} أيام</span>
                                    <span
                                        class="text-[11px] text-emerald-600 font-black block mt-0.5">{{ number_format($t->price, 2) }}
                                        ⃁</span>
                                </div>
                            </div>

                            {{-- نسبة المقاعد المباعة --}}
                            <div class="space-y-1.5">
                                <div class="flex justify-between items-center text-xs font-bold">
                                    <span class="text-slate-400">المقاعد المحجوزة:</span>
                                    <span class="text-slate-800 font-black font-mono">{{ $bookedSeatsCount }} /
                                        {{ $t->total_seats }}</span>
                                </div>
                                <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-blue-600 h-full rounded-full transition-all duration-300"
                                        style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>

                            {{-- زر الإجراء المخصص للوكالة --}}
                            <div class="pt-2">
                                @if ($t->transport_type == 'bus' || $t->transport_type == 'flight')
                                    <a href="{{ route('agency.addbookings', array_merge(request()->query(), ['tab' => $tab ?? 'regular', 'selected_trip_id' => $t->id])) }}"
                                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl font-black text-xs transition-all shadow-md shadow-blue-100 flex items-center justify-center gap-2 active:scale-95">
                                        <span>🎫</span> إدارة وحجز المسافرين
                                    </a>
                                @endif
                            </div>

                        </div>
                    @empty
                        <div
                            class="col-span-full bg-white rounded-3xl p-12 text-center text-slate-400 font-bold border border-slate-100">
                            <div class="text-4xl mb-3">📭</div>
                            <p class="text-sm">
                                {{ ($tab ?? 'regular') === 'scheduled' ? 'لا توجد رحلات مجدولة مطابقة للبحث حالياً.' : 'لا توجد أي رحلات مسجلة مطابقة للبحث حالياً.' }}
                            </p>
                        </div>
                    @endforelse
                </div>

                {{-- الترقيم (Pagination) --}}
                @if ($trips->hasPages())
                    <div
                        class="bg-white p-4 rounded-3xl border border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                        <div class="text-xs text-slate-500 font-bold">
                            عرض من {{ $trips->firstItem() ?? 0 }} إلى {{ $trips->lastItem() ?? 0 }} من إجمالي
                            {{ $trips->total() }} رحلة
                        </div>
                        <div>
                            {{ $trips->links() }}
                        </div>
                    </div>
                @endif

            </div>
        </main>


        @if (isset($trip) && ($trip->transport_type == 'bus' || $trip->transport_type == 'flight'))
            @php
                $isFlight = ($trip->transport_type ?? null) === 'flight';
                $bookedSeatsMap = array_flip($booked_seats ?? []);
                $seatCounter = 1;

                $totalSeats = isset($trip->total_seats) ? (int) $trip->total_seats : ($isFlight ? 60 : 49);

                // مخطط المقاعد
                if ($isFlight) {
                    $layout_config = [];
                    $seatsRemaining = $totalSeats;
                    while ($seatsRemaining > 0) {
                        if ($seatsRemaining >= 6) {
                            $layout_config[] = 'SSS.SSS';
                            $seatsRemaining -= 6;
                        } else {
                            $rowStr = '';
                            for ($c = 0; $c < $seatsRemaining; $c++) {
                                if ($c == 3) {
                                    $rowStr .= '.';
                                }
                                $rowStr .= 'S';
                            }
                            $layout_config[] = $rowStr;
                            $seatsRemaining = 0;
                        }
                    }
                } else {
                    $layout_config = [
                        '...SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SS...',
                        'SS...',
                        'SS...',
                        'SS.SS',
                        'SS.SS',
                        'SS.SS',
                        'SSSSS',
                    ];
                }

                $halfSeats =
                    isset($trip->split_boundary) && $trip->split_boundary > 0 ? (int) $trip->split_boundary : 28;
                $isAutoSplit = isset($trip->auto_split) && $trip->auto_split == 1;

                $busUrlImage = match ((int) $totalSeats) {
                    49 => asset('images/BD.jpeg'),
                    30 => asset('images/bus_30.jpeg'),
                    15 => asset('images/van_15.jpeg'),
                    7 => asset('images/suv_7.jpeg'),
                    4 => asset('images/sedan_4.jpeg'),
                    default => asset('images/BD.jpeg'),
                };

                $roomOptions = is_array($trip->room_options)
                    ? $trip->room_options
                    : (json_decode($trip->room_options, true) ?:
                    []);
                $mealOptions = is_array($trip->meal_options)
                    ? $trip->meal_options
                    : (json_decode($trip->meal_options, true) ?:
                    []);
                $extraServicesData = is_array($trip->extra_services)
                    ? $trip->extra_services
                    : (json_decode($trip->extra_services, true) ?:
                    []);
                $extraServicesData = array_values($extraServicesData);

                // أسعار الغرف: نفس مصدر الباك إند (room_options[type][price])
                $roomPricesJs = [];
                $roomPackagesJs = [];
                $roomTypesMeta = [
                    'single' => ['name' => 'غرفة مفردة', 'icon' => '🛌', 'label' => 'فردية'],
                    'double' => ['name' => 'غرفة ثنائية', 'icon' => '👥', 'label' => 'ثنائية'],
                    'triple' => ['name' => 'غرفة ثلاثية', 'icon' => '👑', 'label' => 'ثلاثية'],
                    'quad' => ['name' => 'غرفة رباعية', 'icon' => '🏰', 'label' => 'رباعية'],
                ];
                foreach ($roomTypesMeta as $rk => $rm) {
                    $roomPricesJs[$rk] = (float) ($roomOptions[$rk]['price'] ?? 0);
                    $pkg = $roomOptions[$rk]['packages'][0] ?? null;
                    if ($pkg) {
                        $roomPackagesJs[$rk] = [
                            'name' => $pkg['name'] ?? $rm['label'],
                            'price' => (float) ($pkg['price'] ?? ($pkg['package_price'] ?? 0)),
                            'meals' => [
                                'breakfast' => !empty($pkg['meals']['breakfast']),
                                'lunch' => !empty($pkg['meals']['lunch']),
                                'dinner' => !empty($pkg['meals']['dinner']),
                            ],
                        ];
                    }
                }

                // أسعار الوجبات (صفر إذا كانت الوجبة غير مفعلة، مثل الباك إند)
                $mealPricesJs = [];
                foreach (['breakfast', 'lunch', 'dinner'] as $mk) {
                    $mealPricesJs[$mk] = !empty($mealOptions['individual'][$mk]['active'])
                        ? (float) ($mealOptions['individual'][$mk]['price'] ?? 0)
                        : 0;
                }

                $mealsMeta = [
                    'breakfast' => ['icon' => '🍳', 'label' => 'وجبة إفطار'],
                    'lunch' => ['icon' => '🍗', 'label' => 'وجبة غداء'],
                    'dinner' => ['icon' => '🍔', 'label' => 'وجبة عشاء'],
                ];

                $hasVisibleRooms = collect($roomPricesJs)->contains(fn($p) => $p > 0);
            @endphp

            <script>
                document.addEventListener('alpine:init', () => {

                    Alpine.data('bookingManager', () => ({

                        // ===== حالة الواجهة =====
                        openBusModal: new URLSearchParams(window.location.search).has('selected_trip_id'),
                        activeSeatZone: 'any',
                        openPassengerModal: false,
                        activeModalSeat: null,
                        activeTab: 'info',
                        tabs: [{
                                id: 'info',
                                n: 1,
                                label: 'بيانات الراكب'
                            },
                            {
                                id: 'room',
                                n: 2,
                                label: 'السكن'
                            },
                            {
                                id: 'extras',
                                n: 3,
                                label: 'الإضافات'
                            }
                        ],
                        touchedSeats: {},
                        phoneTouched: false,
                        openBookedTicketModal: false,
                        activeBookedSeat: null,
                        openChangeSeatModal: false,
                        seatToMove: {
                            id: null,
                            currentNum: null
                        },
                        targetSeatNumber: '',
                        isSubmitting: false,
                        isBooking: false,

                        // ===== بيانات الرحلة =====
                        tripId: {{ (int) $trip->id }},
                        autoSplit: {{ $isAutoSplit ? 'true' : 'false' }},
                        halfSeats: {{ (int) $halfSeats }},
                        lookupUrl: @json(route('agency.passengers.lookup')),
                        companionStoreUrl: @json(route('agency.companions.store')),
                        discountUrl: @json(route('agency.discount.preview')),
                        extraServices: @json($extraServicesData),
                        allSeatsArray: Array.from({
                            length: {{ (int) ($trip->total_seats ?? 45) }}
                        }, (_, i) => i + 1),
                        bookedSeatsDetails: @json((object) ($booked_seats_details ?? [])),
                        allowsSharedRooms: @json((bool) $trip->allows_shared_rooms),
                        roomOptionsData: @json($roomOptions),
                        roomKeys: ['single', 'double', 'triple', 'quad'],
                        roomCapacities: {
                            single: 1,
                            double: 2,
                            triple: 3,
                            quad: 4
                        },
                        prices: {
                            seat: {{ (float) ($trip->price ?? 0) }},
                            rooms: @json($roomPricesJs),
                            meals: @json($mealPricesJs)
                        },
                        roomPackages: @json((object) $roomPackagesJs),
                        nationalityList: @json($nationalities ?? []),
                        extraBedPrice: Number({{ (float) ($extra_bed_price ?? 0) }}) || 0,
                        maxExtraBeds: Number({{ (int) ($max_extra_beds ?? 1) }}) || 1,

                        // ===== بيانات الحجز =====
                        customerPhone: '',
                        customerEmail: '',
                        payments: [{
                            method: 'cash',
                            amount: 0,
                            reference: ''
                        }],
                        selectedSeats: [],
                        passengerExtraSeats: {},
                        passengerData: {},
                        passengerServices: {},
                        passengerMeals: {},
                        passengerNames: {},
                        passengerIds: {},
                        passengerGenders: {},
                        passengerNationalities: {},
                        passengerIdentityVersions: {},
                        passengerIssuePlaces: {},
                        passengerExpiryDates: {},
                        passengerBirthDates: {},
                        passengerCompanionIds: {},
                        passengerBedTypes: {},
                        passengerExtraBeds: {},
                        seatRoomAssignments: {},
                        seatPackageSelection: {},
                        sharedRoomTypes: {},
                        roomQuantities: {
                            single: 0,
                            double: 0,
                            triple: 0,
                            quad: 0
                        },
                        customServices: [],
                        confirmPartial: false,

                        // ===== البحث عن عميل مسجل / التابعون =====
                        lookupLoading: false,
                        lookupMessage: '',
                        lookupOk: null,
                        _lookupTimer: null,
                        nationalityQuery: '',
                        companionList: [],
                        companionOpen: false,
                        ownerUserId: null,
                        ownerNationalId: null,
                        newCompanion: {
                            name: '',
                            national_id: '',
                            gender: 'male',
                            birth_date: '',
                            relationship: ''
                        },

                        // ===== الخصم =====
                        discountCode: '',
                        discountAmount: 0,
                        discountMessage: '',
                        discountApplying: false,
                        _discountTimer: null,

                        init() {
                            for (let seat in this.bookedSeatsDetails) {
                                if (['canceled', 'cancelled'].includes(this.bookedSeatsDetails[seat].status)) {
                                    delete this.bookedSeatsDetails[seat];
                                }
                            }
                            this.$watch('roomQuantities', () => this.reconcileRoomAssignments());

                            // إذا تغيّر المبلغ بعد تطبيق الخصم نعيد حسابه تلقائياً (الباك إند يحسبه على المجموع الفعلي)
                            this.$watch('grossTotal()', () => {
                                if (this.discountAmount > 0 && this.discountCode) {
                                    clearTimeout(this._discountTimer);
                                    this._discountTimer = setTimeout(() => this.applyDiscount(), 500);
                                }
                            });

                            window.addEventListener('pageshow', () => {
                                this.isBooking = false;
                            });
                        },

                        csrf() {
                            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                                '';
                        },

                        notify(msg) {
                            if (window.Swal) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'تنبيه',
                                    text: msg,
                                    confirmButtonText: 'حسناً',
                                    confirmButtonColor: '#4f46e5',
                                    target: 'body'
                                });
                            } else {
                                alert(msg);
                            }
                        },

                        // ================= أدوات الإدخال والتحقق =================
                        // يحوّل الأرقام العربية/الفارسية إلى لاتينية ويُبقي الأرقام فقط ويقصّ للطول المطلوب
                        normalizeDigits(v, max = 10) {
                            return String(v ?? '')
                                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                                .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                                .replace(/\D/g, '')
                                .slice(0, max);
                        },
                        fieldClass(bad, ok = false) {
                            if (bad) return 'border-rose-400 bg-rose-50/50 focus:ring-rose-100';
                            if (ok) return 'border-emerald-400 bg-emerald-50/30 focus:ring-emerald-100';
                            return 'border-slate-200 focus:border-indigo-500 focus:ring-indigo-100';
                        },
                        touch(seat) {
                            this.touchedSeats[seat] = true;
                        },
                        zoneOf(seat) {
                            return this.autoSplit ? (Number(seat) > this.halfSeats ? 'female' : 'male') : 'any';
                        },
                        isExtraSeat(seat) {
                            return this.seatRoomAssignments[seat] === 'additional';
                        },

                        // --- رقم الجوال: 10 أرقام بالضبط ---
                        onPhoneInput(e) {
                            const d = this.normalizeDigits(e.target.value, 10);
                            e.target.value = d;
                            this.customerPhone = d;
                        },
                        phoneError() {
                            const p = String(this.customerPhone || '');
                            if (!p) return 'رقم الجوال مطلوب';
                            if (!/^[0-9]{10}$/.test(p))
                                return 'رقم الجوال يجب أن يكون 10 أرقام بالضبط (المُدخل: ' + p.length + ')';
                            return '';
                        },

                        // --- بيانات الراكب ---
                        idError(seat) {
                            if (this.isExtraSeat(seat)) return '';
                            const id = String(this.passengerIds[seat] || '');
                            if (!id) return 'رقم الهوية مطلوب';
                            if (!/^[0-9]{10}$/.test(id))
                                return 'رقم الهوية يجب أن يكون 10 أرقام بالضبط (المُدخل: ' + id.length + ')';
                            const dup = this.selectedSeats.map(Number).some(s =>
                                s !== Number(seat) && !this.isExtraSeat(s) && String(this.passengerIds[s] ||
                                    '') === id);
                            if (dup) return 'رقم الهوية مكرر لراكب آخر في نفس الحجز';
                            return '';
                        },
                        nameError(seat) {
                            if (this.isExtraSeat(seat)) return '';
                            const n = String(this.passengerNames[seat] || '').trim();
                            if (!n) return 'اسم المسافر مطلوب';
                            if (n.length < 3) return 'الاسم قصير جداً';
                            return '';
                        },
                        housingError(seat) {
                            if (this.isExtraSeat(seat)) return '';
                            const v = this.seatRoomAssignments[seat];
                            if (v === 'shared') return this.sharedRoomTypes[seat] ? '' :
                                'اختر نوع الغرفة المشتركة';
                            if (!this.isPrivateRoomKey(v)) return 'حدد السكن: مشارك أو ضمن غرفة محجوزة';
                            return '';
                        },
                        firstSeatError(seat) {
                            const checks = [
                                ['info', this.idError(seat)],
                                ['info', this.nameError(seat)],
                                ['room', this.housingError(seat)]
                            ];
                            for (const [tab, msg] of checks) {
                                if (msg) return {
                                    tab,
                                    msg: 'المقعد ' + seat + ': ' + msg
                                };
                            }
                            return null;
                        },
                        isSeatComplete(seat) {
                            return !this.firstSeatError(seat);
                        },
                        tabDone(id) {
                            const s = this.activeModalSeat;
                            if (id === 'info') return !this.idError(s) && !this.nameError(s);
                            if (id === 'room') return !this.housingError(s);
                            return false;
                        },
                        tabBad(id) {
                            const s = this.activeModalSeat;
                            if (!this.touchedSeats[s]) return false;
                            if (id === 'info') return !!(this.idError(s) || this.nameError(s));
                            if (id === 'room') return !!this.housingError(s);
                            return false;
                        },

                        onIdInput(e) {
                            const s = this.activeModalSeat;
                            const d = this.normalizeDigits(e.target.value, 10);
                            e.target.value = d;
                            this.passengerIds[s] = d;
                            this.lookupMessage = '';
                            this.lookupOk = null;
                            if (d.length === 10) {
                                this.touch(s);
                                clearTimeout(this._lookupTimer);
                                this._lookupTimer = setTimeout(() => this.lookupCurrentPassenger(false), 250);
                            }
                        },

                        // ================= تنقل النافذة =================
                        goTab(id) {
                            this.activeTab = id;
                            this.$nextTick(() => {
                                if (this.$refs.modalBody) this.$refs.modalBody.scrollTop = 0;
                            });
                        },
                        focusFirstError() {
                            const s = this.activeModalSeat;
                            this.$nextTick(() => {
                                if (this.activeTab !== 'info') return;
                                if (this.idError(s)) this.$refs.idInput?.focus();
                                else if (this.nameError(s)) this.$refs.nameInput?.focus();
                            });
                        },
                        nextStep() {
                            const s = this.activeModalSeat;
                            if (!s) return;
                            this.touch(s);
                            if (this.activeTab === 'info') {
                                if (this.idError(s) || this.nameError(s)) {
                                    this.focusFirstError();
                                    return;
                                }
                                this.goTab('room');
                            } else if (this.activeTab === 'room') {
                                if (this.housingError(s)) return;
                                this.goTab('extras');
                            } else {
                                this.saveSeat(true);
                            }
                        },
                        prevStep() {
                            if (this.activeTab === 'extras') this.goTab('room');
                            else if (this.activeTab === 'room') this.goTab('info');
                        },
                        saveSeat(goNext = false) {
                            const s = this.activeModalSeat;
                            if (!s) return;
                            this.touch(s);
                            const err = this.firstSeatError(s);
                            if (err) {
                                this.goTab(err.tab);
                                this.focusFirstError();
                                return;
                            }
                            if (goNext) {
                                const nxt = this.nextIncompleteSeat();
                                if (nxt !== null) {
                                    this.switchSeat(nxt);
                                    return;
                                }
                            }
                            this.openPassengerModal = false;
                        },

                        // ================= الدفعات =================
                        addPayment() {
                            this.payments.push({
                                method: 'cash',
                                amount: 0,
                                reference: ''
                            });
                        },
                        removePayment(index) {
                            if (this.payments.length > 1) this.payments.splice(index, 1);
                        },
                        calculateTotalPaid() {
                            return this.payments.reduce((sum, p) => sum + (Number(p.amount) || 0), 0);
                        },

                        // ================= الأسعار =================
                        isPrivateRoomKey(v) {
                            return this.roomKeys.includes(v);
                        },
                        getRoomPrice(type) {
                            return parseFloat(this.prices.rooms?.[type]) || 0;
                        },
                        getSharedPrice(type) {
                            return this.getRoomPrice(type);
                        },
                        getMealPrice(seatId, mealType) {
                            return this.prices.meals[mealType] || 0;
                        },
                        getAvailableSharedRoomTypes() {
                            const names = {
                                single: 'مفردة',
                                double: 'ثنائية',
                                triple: 'ثلاثية',
                                quad: 'رباعية'
                            };
                            return Object.keys(names)
                                .map(k => ({
                                    id: k,
                                    name: names[k],
                                    price: this.getSharedPrice(k)
                                }))
                                .filter(t => t.price > 0);
                        },

                        // تكلفة الغرف المحجوزة: (عدد الغرف × سعر الغرفة) مرة واحدة لكل غرفة
                        roomsTotal() {
                            return this.roomKeys.reduce((s, k) =>
                                s + (parseInt(this.roomQuantities[k]) || 0) * this.getRoomPrice(k), 0);
                        },

                        // تكلفة المقاعد: المشاركة تدفع سعر الغرفة المشتركة، الإضافية سعر المقعد، وركاب الغرف الخاصة 0
                        // (سعر غرفتهم محسوب في roomsTotal) + الباقات/الوجبات/الخدمات لكل راكب
                        seatsTotal() {
                            let total = 0;
                            this.selectedSeats.forEach(seat => {
                                const a = this.seatRoomAssignments[seat];

                                if (a === 'additional') {
                                    total += this.prices.seat || 0;
                                    return;
                                }

                                if (a === 'shared') {
                                    const t = this.sharedRoomTypes[seat];
                                    total += t ? this.getSharedPrice(t) : 0;
                                }

                                if (this.isPrivateRoomKey(a) && this.seatPackageSelection[seat] ===
                                    'package' && this.roomPackages[a]) {
                                    total += this.roomPackages[a].price || 0;
                                } else if (this.passengerMeals[seat]) {
                                    ['breakfast', 'lunch', 'dinner'].forEach(m => {
                                        if (this.passengerMeals[seat][m]) total += this
                                            .getMealPrice(seat, m);
                                    });
                                }

                                if (this.passengerServices[seat]) {
                                    this.extraServices.forEach((srv, idx) => {
                                        if (this.passengerServices[seat][idx]) total +=
                                            parseFloat(srv.price) || 0;
                                    });
                                }
                            });
                            return total;
                        },
                        calculateBaseTotal() {
                            return this.roomsTotal() + this.seatsTotal();
                        },
                        validCustomServices() {
                            return this.customServices.filter(x => (x.name || '').trim() !== '');
                        },
                        customServicesTotal() {
                            return this.validCustomServices().reduce((s, x) =>
                                s + (Number(x.quantity) || 0) * (Number(x.unit_price) || 0), 0);
                        },
                        extraBedsTotal() {
                            return this.selectedSeats.reduce((s, seat) => {
                                if (!this.isPrivateRoomKey(this.seatRoomAssignments[seat])) return s;
                                const q = Math.min(Number(this.passengerExtraBeds[seat]) || 0, this
                                    .maxExtraBeds);
                                return s + q * this.extraBedPrice;
                            }, 0);
                        },
                        grossTotal() {
                            return Number(this.calculateBaseTotal()) + this.customServicesTotal() + this
                                .extraBedsTotal();
                        },
                        netTotal() {
                            return Math.max(0, this.grossTotal() - (Number(this.discountAmount) || 0));
                        },
                        calculateTotal() {
                            return this.netTotal();
                        },
                        paymentState() {
                            const due = this.netTotal();
                            const paid = Number(this.calculateTotalPaid()) || 0;
                            if (paid <= 0) return {
                                label: 'غير مدفوع',
                                remaining: due,
                                over: 0
                            };
                            if (paid + 0.009 < due) return {
                                label: 'مدفوع جزئياً',
                                remaining: due - paid,
                                over: 0
                            };
                            if (paid > due + 0.009) return {
                                label: 'مبلغ زائد يحتاج معالجة',
                                remaining: 0,
                                over: paid - due
                            };
                            return {
                                label: 'مدفوع بالكامل',
                                remaining: 0,
                                over: 0
                            };
                        },

                        // ================= الخصم =================
                        async applyDiscount() {
                            if (!this.discountCode.trim()) {
                                this.discountMessage = 'أدخل كود الخصم أولاً.';
                                return;
                            }
                            const gross = this.grossTotal();
                            if (gross <= 0) {
                                this.discountAmount = 0;
                                this.discountMessage = 'اختر المقاعد والغرف أولاً ثم طبّق الكود.';
                                return;
                            }
                            this.discountApplying = true;
                            this.discountMessage = '';
                            try {
                                const res = await fetch(this.discountUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': this.csrf()
                                    },
                                    body: JSON.stringify({
                                        code: this.discountCode,
                                        amount: gross,
                                        trip_id: this.tripId,
                                        customer_phone: this.customerPhone
                                    })
                                });
                                const data = await res.json();
                                if (!data.ok) {
                                    this.discountAmount = 0;
                                    this.discountMessage = data.message || 'تعذر تطبيق الكود';
                                } else {
                                    this.discountAmount = Number(data.amount) || 0;
                                    this.discountMessage = data.message;
                                }
                            } catch (e) {
                                this.discountAmount = 0;
                                this.discountMessage = 'تعذر الاتصال بالخادم';
                            } finally {
                                this.discountApplying = false;
                            }
                        },
                        clearDiscount() {
                            this.discountCode = '';
                            this.discountAmount = 0;
                            this.discountMessage = '';
                        },

                        // ================= الغرف والتسكين =================
                        hasInvalidAssignments() {
                            return this.selectedSeats.some(s => {
                                const v = this.seatRoomAssignments[s];
                                if (v === 'additional') return false;
                                if (v === 'shared') return !this.sharedRoomTypes[s];
                                return !this.isPrivateRoomKey(v);
                            });
                        },
                        resetMeals(seat) {
                            this.passengerMeals[seat] = {
                                breakfast: false,
                                lunch: false,
                                dinner: false
                            };
                        },
                        setAssignment(seat, value) {
                            const prev = this.seatRoomAssignments[seat];
                            this.seatRoomAssignments[seat] = value;
                            if (value !== 'shared') delete this.sharedRoomTypes[seat];
                            // تغيّر نوع السكن يلغي باقة الغرفة السابقة ووجباتها
                            if (prev !== value && this.seatPackageSelection[seat] === 'package') {
                                this.seatPackageSelection[seat] = 'custom';
                                this.resetMeals(seat);
                            }
                        },
                        startPrivateRoom() {
                            const cur = this.seatRoomAssignments[this.activeModalSeat];
                            if (cur === 'shared' || cur === 'blocked') this.setAssignment(this.activeModalSeat,
                                '');
                        },
                        togglePackage(seat) {
                            const a = this.seatRoomAssignments[seat];
                            const pkg = this.roomPackages[a];
                            if (!pkg) return;
                            if (this.seatPackageSelection[seat] === 'package') {
                                this.seatPackageSelection[seat] = 'custom';
                                this.resetMeals(seat);
                            } else {
                                this.seatPackageSelection[seat] = 'package';
                                this.passengerMeals[seat] = {
                                    ...pkg.meals
                                };
                            }
                        },
                        reconcileRoomAssignments() {
                            this.roomKeys.forEach(key => {
                                const cap = (this.roomCapacities[key] || 1) * (parseInt(this
                                    .roomQuantities[key]) || 0);
                                Object.keys(this.seatRoomAssignments)
                                    .filter(s => this.seatRoomAssignments[s] === key)
                                    .slice(cap)
                                    .forEach(s => this.setAssignment(s, this.allowsSharedRooms ?
                                        'shared' : ''));
                            });
                        },
                        getAssignedCount(roomKey) {
                            return this.selectedSeats.filter(s => this.seatRoomAssignments[s] === roomKey)
                                .length;
                        },
                        getRoomMaxCapacity(roomKey, roomCount) {
                            return (parseInt(roomCount) || 0) * (this.roomCapacities[roomKey] || 1);
                        },
                        isRoomFull(roomKey, roomCount, currentSeat) {
                            const max = this.getRoomMaxCapacity(roomKey, roomCount);
                            let assigned = this.getAssignedCount(roomKey);
                            if (this.seatRoomAssignments[currentSeat] === roomKey) assigned -= 1;
                            return assigned >= max;
                        },
                        getSelectedRoomsList() {
                            const meta = {
                                single: 'غرفة مفردة 🛌',
                                double: 'غرفة ثنائية 👥',
                                triple: 'غرفة ثلاثية 👑',
                                quad: 'غرفة رباعية 🏰'
                            };
                            return this.roomKeys
                                .filter(k => parseInt(this.roomQuantities[k]) > 0)
                                .map(k => ({
                                    key: k,
                                    name: meta[k],
                                    count: this.roomQuantities[k]
                                }));
                        },

                        // ================= التنقل بين الركاب داخل النافذة =================
                        // المقاعد الرئيسية فقط (بدون المقاعد الإضافية)
                        mainSeats() {
                            return this.selectedSeats.map(Number)
                                .filter(s => !this.isExtraSeat(s))
                                .sort((a, b) => a - b);
                        },
                        completedCount() {
                            return this.mainSeats().filter(s => this.isSeatComplete(s)).length;
                        },
                        switchSeat(seat, tab = null) {
                            const n = Number(seat);
                            if (this.activeModalSeat) this.touch(this.activeModalSeat);
                            this.activeModalSeat = n;
                            this.initModalSeat(n);
                            this.activeSeatZone = this.zoneOf(n);
                            if (this.activeSeatZone !== 'any') this.passengerGenders[n] = this.activeSeatZone;
                            this.lookupMessage = '';
                            this.lookupOk = null;
                            this.companionOpen = false;
                            this.nationalityQuery = '';
                            this.goTab(tab || 'info');
                            this.$nextTick(() => setTimeout(() => {
                                if (this.activeTab === 'info' && !this.passengerIds[n]) this.$refs
                                    .idInput?.focus();
                            }, 120));
                        },
                        nextIncompleteSeat() {
                            const list = this.mainSeats();
                            const cur = Number(this.activeModalSeat);
                            const after = list.filter(s => s > cur && !this.isSeatComplete(s));
                            const before = list.filter(s => s < cur && !this.isSeatComplete(s));
                            return after.length ? after[0] : (before.length ? before[0] : null);
                        },
                        prevSeatOf() {
                            const l = this.mainSeats();
                            const i = l.indexOf(Number(this.activeModalSeat));
                            return i > 0 ? l[i - 1] : null;
                        },
                        // نسخ سكن الراكب السابق للمقعد الحالي
                        copyHousingFromPrev() {
                            const from = this.prevSeatOf();
                            const s = Number(this.activeModalSeat);
                            if (from === null) return;
                            const a = this.seatRoomAssignments[from];
                            if (!a || a === 'additional') return;
                            if (this.isPrivateRoomKey(a) && this.isRoomFull(a, this.roomQuantities[a], s)) {
                                this.notify('الغرفة المختارة للراكب السابق مكتملة، اختر غرفة أخرى.');
                                return;
                            }
                            this.setAssignment(s, a);
                            if (a === 'shared') this.sharedRoomTypes[s] = this.sharedRoomTypes[from];
                            if (this.isPrivateRoomKey(a)) this.passengerBedTypes[s] = this.passengerBedTypes[
                                from] || '';
                        },

                        // ================= المقاعد =================
                        initModalSeat(seatId) {
                            if (!this.passengerMeals[seatId]) this.resetMeals(seatId);
                            if (typeof this.passengerNames[seatId] === 'undefined') this.passengerNames[
                                seatId] = '';
                            if (typeof this.passengerIds[seatId] === 'undefined') this.passengerIds[seatId] =
                                '';
                            if (!this.passengerGenders[seatId]) this.passengerGenders[seatId] = 'male';
                            if (typeof this.seatRoomAssignments[seatId] === 'undefined' || this
                                .seatRoomAssignments[seatId] === null) {
                                this.seatRoomAssignments[seatId] = this.allowsSharedRooms ? 'shared' : '';
                            }
                            if (!this.seatPackageSelection[seatId]) this.seatPackageSelection[seatId] =
                                'custom';
                            if (!this.passengerServices[seatId]) this.passengerServices[seatId] = {};
                            if (!this.passengerExtraSeats[seatId]) this.passengerExtraSeats[seatId] = [];
                            if (typeof this.passengerNationalities[seatId] === 'undefined') this
                                .passengerNationalities[seatId] = 'SA';
                            if (typeof this.passengerIdentityVersions[seatId] === 'undefined') this
                                .passengerIdentityVersions[seatId] = '';
                            if (typeof this.passengerIssuePlaces[seatId] === 'undefined') this
                                .passengerIssuePlaces[seatId] = '';
                            if (typeof this.passengerExpiryDates[seatId] === 'undefined') this
                                .passengerExpiryDates[seatId] = '';
                            if (typeof this.passengerBirthDates[seatId] === 'undefined') this
                                .passengerBirthDates[seatId] = '';
                            if (typeof this.passengerCompanionIds[seatId] === 'undefined') this
                                .passengerCompanionIds[seatId] = '';
                            if (typeof this.passengerBedTypes[seatId] === 'undefined') this.passengerBedTypes[
                                seatId] = '';
                            if (typeof this.passengerExtraBeds[seatId] === 'undefined') this.passengerExtraBeds[
                                seatId] = 0;
                        },

                        // حذف كل بيانات مقعد واحد (راكب + سكن + وجبات + خدمات ...)
                        clearSeatData(seat) {
                            [
                                this.passengerMeals, this.passengerServices, this.seatRoomAssignments,
                                this.seatPackageSelection, this.passengerNames, this.passengerIds,
                                this.passengerGenders, this.passengerNationalities, this
                                .passengerIdentityVersions,
                                this.passengerIssuePlaces, this.passengerExpiryDates, this.passengerBirthDates,
                                this.passengerCompanionIds, this.passengerBedTypes, this.passengerExtraBeds,
                                this.sharedRoomTypes, this.passengerData, this.passengerExtraSeats,
                                this.touchedSeats
                            ].forEach(map => {
                                delete map[seat];
                            });
                        },

                        // مسح بيانات الراكب فقط (مع إبقاء المقعد محدداً)
                        resetPassenger(seat) {
                            this.passengerNames[seat] = '';
                            this.passengerIds[seat] = '';
                            this.passengerGenders[seat] = this.activeSeatZone === 'female' ? 'female' : 'male';
                            this.passengerNationalities[seat] = 'SA';
                            this.passengerIdentityVersions[seat] = '';
                            this.passengerIssuePlaces[seat] = '';
                            this.passengerExpiryDates[seat] = '';
                            this.passengerBirthDates[seat] = '';
                            this.passengerCompanionIds[seat] = '';
                            delete this.touchedSeats[seat];
                            this.lookupMessage = '';
                            this.lookupOk = null;
                            this.companionOpen = false;
                            this.$nextTick(() => this.$refs.idInput?.focus());
                        },

                        // فتح نافذة بيانات الراكب لمقعد
                        openSeat(seatId, zone, tab = 'info') {
                            const n = Number(seatId);
                            if (!this.isSelected(n)) this.toggleSeat(n);
                            this.activeModalSeat = n;
                            this.initModalSeat(n);
                            this.activeSeatZone = zone || 'any';
                            if (zone === 'female' || zone === 'male') this.passengerGenders[n] = zone;
                            this.lookupMessage = '';
                            this.lookupOk = null;
                            this.companionOpen = false;
                            this.nationalityQuery = '';
                            this.activeTab = tab;
                            this.openPassengerModal = true;
                            this.$nextTick(() => setTimeout(() => {
                                if (this.activeTab === 'info' && !this.passengerIds[n]) this.$refs
                                    .idInput?.focus();
                            }, 120));
                        },

                        isSelected(seatId) {
                            return this.selectedSeats.some(id => Number(id) === Number(seatId));
                        },

                        toggleSeat(seatId) {
                            const seatNum = Number(seatId);

                            if (this.isSelected(seatNum)) {
                                // إلغاء المقعد مع مقاعده الإضافية
                                (this.passengerExtraSeats[seatNum] || []).forEach(extra => {
                                    const extraNum = Number(extra);
                                    this.selectedSeats = this.selectedSeats.filter(s => Number(s) !==
                                        extraNum);
                                    this.clearSeatData(extraNum);
                                });

                                this.selectedSeats = this.selectedSeats.filter(id => Number(id) !== seatNum);

                                // إن كان مقعداً إضافياً لراكب آخر نزيله من قائمة مقاعد أبيه
                                for (let parentSeat in this.passengerExtraSeats) {
                                    if (Array.isArray(this.passengerExtraSeats[parentSeat])) {
                                        this.passengerExtraSeats[parentSeat] = this.passengerExtraSeats[
                                                parentSeat]
                                            .map(Number)
                                            .filter(id => id !== seatNum);
                                    }
                                }

                                this.clearSeatData(seatNum);
                            } else {
                                this.selectedSeats.push(seatNum);
                                this.initModalSeat(seatNum);
                            }
                        },

                        cancelSeat(seat) {
                            const n = Number(seat);
                            if (!seat || !this.isSelected(n)) {
                                this.openPassengerModal = false;
                                return;
                            }
                            this.toggleSeat(n);
                            if (Number(this.activeModalSeat) === n) {
                                this.openPassengerModal = false;
                                this.activeModalSeat = null;
                            }
                        },

                        getAvailableExtraSeats() {
                            const activeId = Number(this.activeModalSeat);
                            const bookedSeatNumbers = Object.keys(this.bookedSeatsDetails || {}).map(Number);
                            const currentExtras = (this.passengerExtraSeats[activeId] || []).map(Number);

                            return this.allSeatsArray.filter(seat => {
                                const seatNum = Number(seat);
                                if (seatNum === activeId) return false;
                                if (bookedSeatNumbers.includes(seatNum)) return false;
                                if (currentExtras.includes(seatNum)) return true;
                                return !this.selectedSeats.some(s => Number(s) === seatNum);
                            });
                        },

                        toggleExtraSeat(seat) {
                            const seatNum = Number(seat);
                            const activeId = Number(this.activeModalSeat);

                            if (!this.passengerExtraSeats[activeId]) this.passengerExtraSeats[activeId] = [];
                            const currentExtras = this.passengerExtraSeats[activeId].map(Number);

                            if (currentExtras.includes(seatNum)) {
                                this.passengerExtraSeats[activeId] = currentExtras.filter(s => s !== seatNum);
                                this.selectedSeats = this.selectedSeats.filter(s => Number(s) !== seatNum);
                                this.clearSeatData(seatNum);
                            } else {
                                this.passengerExtraSeats[activeId] = [...currentExtras, seatNum];
                                if (!this.isSelected(seatNum)) {
                                    this.selectedSeats = [...this.selectedSeats.map(Number), seatNum];
                                }
                                this.seatRoomAssignments[seatNum] = 'additional';
                                this.seatPackageSelection[seatNum] = 'custom';
                                this.passengerData[seatNum] = {
                                    is_extra: true,
                                    parent_seat: activeId,
                                    meal_id: null,
                                    services: []
                                };
                            }
                        },

                        disableExtraSeatsFor(seat) {
                            (this.passengerExtraSeats[seat] || []).forEach(extra => {
                                const extraNum = Number(extra);
                                this.selectedSeats = this.selectedSeats.filter(s => Number(s) !==
                                    extraNum);
                                this.clearSeatData(extraNum);
                            });
                            this.passengerExtraSeats[seat] = [];
                        },

                        // ================= العميل المسجل / التابعون =================
                        setLookup(msg, ok) {
                            this.lookupMessage = msg;
                            this.lookupOk = ok;
                        },

                        filteredNationalities() {
                            const list = Array.isArray(this.nationalityList) ?
                                this.nationalityList :
                                Object.values(this.nationalityList || {});
                            const q = (this.nationalityQuery || '').toLowerCase();
                            const current = this.passengerNationalities[this.activeModalSeat];
                            return list.filter(n => n.code === current ||
                                !q || ((n.name_ar || '') + (n.name_en || '') + (n.code || '')).toLowerCase()
                                .includes(q));
                        },
                        isIdentityExpired(seat) {
                            const d = this.passengerExpiryDates[seat];
                            return d && new Date(d) < new Date(new Date().toDateString());
                        },

                        async lookupCurrentPassenger(manual = false) {
                            const seat = this.activeModalSeat;
                            if (!seat) return;

                            const id = this.normalizeDigits(this.passengerIds[seat] || '', 10);
                            if (id.length !== 10) {
                                if (manual) this.setLookup(
                                    'اكتب رقم الهوية كاملاً (10 أرقام) ثم اضغط «عميل مسجل».', false);
                                return;
                            }

                            // الاستعلام التلقائي لا يكتب فوق اسم أدخله المستخدم
                            if (!manual && (this.passengerNames[seat] || '').trim() !== '') return;

                            this.lookupLoading = true;
                            if (manual) this.setLookup('جاري البحث...', null);
                            try {
                                const res = await fetch(
                                    `${this.lookupUrl}?national_id=${encodeURIComponent(id)}`, {
                                        headers: {
                                            'Accept': 'application/json'
                                        }
                                    });
                                if (!res.ok) throw new Error('HTTP ' + res.status);
                                const data = await res.json();

                                this.companionList = data.companions || [];
                                this.ownerUserId = data.user?.id || data.companion?.user_id || null;
                                this.ownerNationalId = data.user?.national_id || null;

                                const src = data.user || data.companion;
                                if (!src) {
                                    // الاستعلام التلقائي صامت إذا لم يوجد عميل
                                    if (manual) this.setLookup(
                                        'لا يوجد عميل مسجل بهذه الهوية. أكمل البيانات يدوياً.', false);
                                    return;
                                }
                                if (this.applyPersonToSeat(seat, src, data.user?.id ? null : src.id)) {
                                    this.setLookup('تمت تعبئة البيانات من: ' + (src.name ||
                                        'العميل المسجل'), true);
                                }
                            } catch (e) {
                                if (manual) this.setLookup('تعذر الاتصال بالخادم للبحث عن العميل.', false);
                            } finally {
                                this.lookupLoading = false;
                            }
                        },

                        applyPersonToSeat(seat, person, companionId = null) {
                            const zone = this.activeSeatZone;
                            if (zone !== 'any' && person.gender && person.gender !== zone) {
                                this.setLookup('جنس هذا العميل لا يطابق قسم المقعد (' + (zone === 'female' ?
                                    'نساء' : 'رجال') + '). اختر مقعداً في القسم المناسب.', false);
                                return false;
                            }
                            this.passengerNames[seat] = person.name || this.passengerNames[seat];
                            this.passengerIds[seat] = this.normalizeDigits(person.national_id || this
                                .passengerIds[seat], 10);
                            this.passengerGenders[seat] = person.gender || this.passengerGenders[seat];
                            if (person.birth_date) this.passengerBirthDates[seat] = person.birth_date;
                            if (person.nationality_code) this.passengerNationalities[seat] = person
                                .nationality_code;
                            if (person.identity_version) this.passengerIdentityVersions[seat] = person
                                .identity_version;
                            if (person.identity_issue_place) this.passengerIssuePlaces[seat] = person
                                .identity_issue_place;
                            if (person.identity_expiry_date) this.passengerExpiryDates[seat] = person
                                .identity_expiry_date;
                            this.passengerCompanionIds[seat] = companionId || '';
                            return true;
                        },

                        companionAlreadyUsed(id, exceptSeat = null) {
                            return Object.entries(this.passengerCompanionIds).some(([s, v]) =>
                                String(v) === String(id) && String(v) !== '' && Number(s) !== Number(
                                    exceptSeat) && this.isSelected(s));
                        },

                        applyCompanion(c) {
                            if (this.companionAlreadyUsed(c.id, this.activeModalSeat)) {
                                this.notify('هذا التابع مضاف بالفعل إلى الحجز.');
                                return;
                            }
                            if (this.applyPersonToSeat(this.activeModalSeat, c, c.id)) {
                                this.setLookup('تمت تعبئة بيانات التابع: ' + c.name, true);
                                this.companionOpen = false;
                            }
                        },

                        async openCompanions() {
                            this.companionOpen = !this.companionOpen;
                            if (this.companionOpen && (!this.companionList.length || !this.ownerUserId)) {
                                await this.lookupCurrentPassenger(true);
                            }
                        },

                        async createCompanion() {
                            const cid = this.normalizeDigits(this.newCompanion.national_id, 10);
                            this.newCompanion.national_id = cid;
                            if (!this.newCompanion.name || !cid) {
                                this.notify('أدخل اسم التابع ورقم الهوية.');
                                return;
                            }
                            if (!/^[0-9]{10}$/.test(cid)) {
                                this.notify('رقم هوية التابع يجب أن يكون 10 أرقام بالضبط.');
                                return;
                            }
                            if (!this.ownerUserId) {
                                this.notify(
                                    'ابحث عن العميل المسجل أولاً: اكتب هويته في خانة الهوية ثم اضغط «عميل مسجل»، بعدها أنشئ التابع.'
                                );
                                return;
                            }
                            try {
                                const res = await fetch(this.companionStoreUrl, {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': this.csrf()
                                    },
                                    body: JSON.stringify({
                                        user_id: this.ownerUserId,
                                        national_id_owner: this.ownerNationalId,
                                        ...this.newCompanion
                                    })
                                });
                                const data = await res.json();
                                if (!res.ok) {
                                    this.notify(data.message || 'تعذر إنشاء التابع');
                                    return;
                                }
                                this.companionList.push(data.companion);
                                this.applyCompanion(data.companion);
                                this.newCompanion = {
                                    name: '',
                                    national_id: '',
                                    gender: 'male',
                                    birth_date: '',
                                    relationship: ''
                                };
                            } catch (e) {
                                this.notify('تعذر إنشاء التابع');
                            }
                        },

                        // ================= الخدمات المخصصة =================
                        addCustomService() {
                            this.customServices.push({
                                name: '',
                                description: '',
                                quantity: 1,
                                unit_price: 0
                            });
                        },
                        removeCustomService(i) {
                            this.customServices.splice(i, 1);
                        },

                        // ================= الملخصات =================
                        getServicesSummary() {
                            const summary = [];
                            this.selectedSeats.forEach(s => {
                                if (this.passengerServices[s]) {
                                    this.extraServices.forEach((srv, idx) => {
                                        if (this.passengerServices[s][idx]) summary.push(srv
                                            .name + ' (مـ' + s + ')');
                                    });
                                }
                            });
                            return summary.length ? summary.join(' - ') : 'لا يوجد خدمات إضافية';
                        },
                        getMealsSummary() {
                            const summary = [];
                            this.selectedSeats.forEach(s => {
                                const rType = this.seatRoomAssignments[s];
                                if (this.isPrivateRoomKey(rType) && this.seatPackageSelection[s] ===
                                    'package') {
                                    summary.push('باقة ' + (this.roomPackages[rType]?.name || rType) +
                                        ' (مـ' + s + ')');
                                } else if (this.passengerMeals[s]) {
                                    if (this.passengerMeals[s].breakfast) summary.push('فطور (مـ' + s +
                                        ')');
                                    if (this.passengerMeals[s].lunch) summary.push('غداء (مـ' + s +
                                        ')');
                                    if (this.passengerMeals[s].dinner) summary.push('عشاء (مـ' + s +
                                        ')');
                                }
                            });
                            return summary.length ? summary.join(' - ') : 'لا يوجد وجبات محددة';
                        },

                        // ================= تذاكر المقاعد المحجوزة =================
                        get activeSeat() {
                            return this.activeBookedSeat ? (this.bookedSeatsDetails[this
                                .activeBookedSeat] || null) : null;
                        },
                        isBlockedSeat(s) {
                            return !!s && (['blocked', 'closed'].includes(s.assignment) || String(s.name || '')
                                .includes('مغلق'));
                        },
                        seatRoomLabel(s) {
                            if (!s) return 'غير محدد';
                            const names = {
                                single: 'مفردة',
                                double: 'ثنائية',
                                triple: 'ثلاثية',
                                quad: 'رباعية'
                            };
                            const rt = String(s.room_type || '');
                            if (s.assignment === 'additional') return 'مقعد إضافي';
                            if (s.assignment === 'shared' || rt === 'shared' || rt.includes('مشترك') || rt
                                .includes('مشاركة')) {
                                return 'مشارك' + (s.shared_room_type ? ' (' + (names[s.shared_room_type] || s
                                    .shared_room_type) + ')' : '');
                            }
                            return names[rt] || rt || 'غير محدد';
                        },
                        seatStatusLabel(s) {
                            const map = {
                                confirmed: 'مؤكد',
                                pending: 'قيد الانتظار',
                                locked: 'مقفل',
                                completed: 'مكتمل'
                            };
                            return map[s?.status] || s?.status || 'مؤكد';
                        },
                        showTicket(seatNumber) {
                            this.activeBookedSeat = seatNumber;
                            this.openBookedTicketModal = true;
                        },

                        changeSeatNumber(seatKey = null) {
                            const rawSeat = seatKey || this.activeBookedSeat;
                            if (!rawSeat) return;

                            const cleanKey = String(rawSeat).replace(/"/g, '').trim();
                            const seatObj = this.bookedSeatsDetails[rawSeat] || this.bookedSeatsDetails[
                                cleanKey];

                            if (!seatObj) {
                                alert('عذراً، لم يتم العثور على بيانات هذا المقعد.');
                                return;
                            }

                            this.seatToMove = {
                                id: seatObj.id,
                                currentNum: cleanKey
                            };
                            this.targetSeatNumber = '';
                            this.openBookedTicketModal = false;
                            this.openChangeSeatModal = true;
                        },

                        async submitChangeSeat() {
                            if (!this.targetSeatNumber || this.isSubmitting) return;
                            this.isSubmitting = true;
                            try {
                                const response = await fetch('/agency/seats/change-number', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': this.csrf()
                                    },
                                    body: JSON.stringify({
                                        seat_id: this.seatToMove.id,
                                        new_seat_number: this.targetSeatNumber
                                    })
                                });
                                const data = await response.json();
                                if (data.success) {
                                    alert(data.message);
                                    window.location.reload();
                                } else {
                                    alert(data.message || 'حدث خطأ أثناء تغيير المقعد');
                                }
                            } catch (e) {
                                alert('حدث خطأ بالاتصال بالسيرفر');
                            } finally {
                                this.isSubmitting = false;
                            }
                        },

                        async deleteBookedSeat(seatId, seatNumber) {
                            if (!confirm(
                                    `هل أنت متأكد من حذف المقعد رقم (${seatNumber})؟ سيتم خصم قيمته من الحجز.`
                                )) return;
                            try {
                                const response = await fetch(`/agency/seats/${seatId}`, {
                                    method: 'DELETE',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': this.csrf()
                                    }
                                });
                                const data = await response.json();
                                if (data.success) {
                                    alert(data.message);
                                    window.location.reload();
                                } else {
                                    alert(data.message || 'فشل حذف المقعد');
                                }
                            } catch (e) {
                                alert('حدث خطأ أثناء تنفيذ الطلب');
                            }
                        },

                        async unlockSeat(bookingId, seatId = null) {
                            const targetId = bookingId || seatId;
                            if (!targetId) {
                                alert('تعذر العثور على رقم الحجز.');
                                return;
                            }
                            if (!confirm('هل أنت متأكد من إلغاء قفل هذا المقعد وإعادة إتاحته للجميع؟'))
                                return;
                            try {
                                const response = await fetch(
                                    `/agency/bookings/release-locked/${targetId}`, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': this.csrf(),
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json'
                                        },
                                        body: JSON.stringify({
                                            seat_id: seatId,
                                            trip_id: this.tripId
                                        })
                                    });
                                if (response.ok || response.redirected) {
                                    window.location.reload();
                                } else {
                                    alert('حدث خطأ أثناء فك قفل المقعد.');
                                }
                            } catch (error) {
                                alert('تعذر الاتصال بالسيرفر.');
                            }
                        },

                        // ================= إرسال الحجز =================
                        prepareAndSubmit(e) {
                            const fail = (msg, seat = null, tab = 'info') => {
                                e.preventDefault();
                                this.notify(msg);
                                if (seat !== null) {
                                    this.openSeat(seat, this.zoneOf(seat), tab);
                                    this.focusFirstError();
                                }
                                return false;
                            };

                            if (this.isBooking) {
                                e.preventDefault();
                                return false;
                            }
                            if (this.selectedSeats.length === 0) return fail('اختر مقعداً واحداً على الأقل.');

                            // رقم الجوال: 10 أرقام بالضبط
                            const phoneErr = this.phoneError();
                            if (phoneErr) {
                                this.phoneTouched = true;
                                this.$refs.phoneInput?.focus();
                                return fail(phoneErr);
                            }

                            const email = String(this.customerEmail || '').trim();
                            if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                                return fail('البريد الإلكتروني غير صالح.');
                            }
                            if (this.payments.some(p => (Number(p.amount) || 0) < 0)) {
                                return fail('مبلغ الدفعة لا يمكن أن يكون سالباً.');
                            }

                            const selectedSeatsNums = this.selectedSeats.map(Number).sort((a, b) => a - b);

                            // المقاعد الإضافية
                            const cleanExtraSeatsMap = {};
                            const allExtraSeats = [];
                            for (const mainSeat in this.passengerExtraSeats) {
                                const mainSeatNum = Number(mainSeat);
                                if (selectedSeatsNums.includes(mainSeatNum) && Array.isArray(this
                                        .passengerExtraSeats[mainSeat])) {
                                    const validExtras = this.passengerExtraSeats[mainSeat].map(Number)
                                        .filter(n => selectedSeatsNums.includes(n));
                                    if (validExtras.length > 0) {
                                        cleanExtraSeatsMap[mainSeatNum] = validExtras;
                                        allExtraSeats.push(...validExtras);
                                    }
                                }
                            }
                            const mainSeatsOnly = selectedSeatsNums.filter(s => !allExtraSeats.includes(s));

                            // التحقق من بيانات كل راكب (هوية 10 أرقام، اسم، سكن، عدم التكرار)
                            for (const s of mainSeatsOnly) {
                                const err = this.firstSeatError(s);
                                if (err) {
                                    this.touch(s);
                                    return fail(err.msg, s, err.tab);
                                }
                            }

                            // الخدمات المخصصة
                            for (const svc of this.customServices) {
                                const hasName = (svc.name || '').trim() !== '';
                                if (!hasName && (Number(svc.unit_price) || 0) > 0) return fail(
                                    'أدخل اسم الخدمة المخصصة التي لها سعر.');
                                if (hasName && ((Number(svc.quantity) || 0) <= 0 || (Number(svc.unit_price) ||
                                        0) < 0)) {
                                    return fail('الخدمة المخصصة «' + svc.name +
                                        '»: الكمية والسعر يجب أن يكونا موجبين.');
                                }
                            }

                            // كود خصم مكتوب ولم يُطبق
                            if (this.discountCode.trim() && this.discountAmount <= 0) {
                                if (!confirm('كود الخصم لم يُطبَّق. هل تريد المتابعة بدون خصم؟')) {
                                    e.preventDefault();
                                    return false;
                                }
                            }

                            const pick = (obj, seats = selectedSeatsNums) => {
                                const out = {};
                                seats.forEach(s => {
                                    if (typeof obj[s] !== 'undefined') out[s] = obj[s];
                                });
                                return out;
                            };

                            // أنواع الغرف المشتركة
                            const sharedOut = {};
                            selectedSeatsNums.forEach(s => {
                                if (this.seatRoomAssignments[s] === 'shared') sharedOut[s] = this
                                    .sharedRoomTypes[s];
                            });
                            this.$refs.inputSharedRoomTypes.value = JSON.stringify(sharedOut);

                            // بيانات الركاب (الفاصلة تُستبدل حتى لا تكسر التقسيم في الباك إند)
                            this.$refs.inputPassengerNames.value = mainSeatsOnly.map(s => String(this
                                .passengerNames[s]).trim().replace(/,/g, ' ')).join(',');
                            this.$refs.inputPassengerIds.value = mainSeatsOnly.map(s => this.passengerIds[s])
                                .join(',');
                            this.$refs.inputPassengerGenders.value = mainSeatsOnly.map(s => this
                                .passengerGenders[s] || 'male').join(',');

                            this.$refs.inputRoomQuantities.value = JSON.stringify(this.roomQuantities);
                            this.$refs.inputRoomAssignments.value = JSON.stringify(pick(this
                                .seatRoomAssignments));
                            this.$refs.inputPassengerMeals.value = JSON.stringify(pick(this.passengerMeals));
                            this.$refs.inputPackageSelections.value = JSON.stringify(pick(this
                                .seatPackageSelection));

                            // الخدمات: قائمة فهارس الخدمات المختارة لكل مقعد (صيغة يفهمها الباك إند بدقة)
                            const servicesOut = {};
                            mainSeatsOnly.forEach(s => {
                                const chosen = [];
                                this.extraServices.forEach((srv, idx) => {
                                    if (this.passengerServices[s] && this.passengerServices[s][
                                            idx
                                        ]) chosen.push(idx);
                                });
                                if (chosen.length) servicesOut[s] = chosen;
                            });
                            this.$refs.inputPassengerServices.value = JSON.stringify(servicesOut);

                            this.$refs.inputParentSeats.value = JSON.stringify(cleanExtraSeatsMap);
                            this.$refs.inputPayments.value = JSON.stringify(this.payments);

                            // ملفات الركاب والأسرّة (الأسرّة الإضافية تُرسل فقط لركاب الغرف الخاصة)
                            const profiles = {};
                            const beds = {};
                            const extraBeds = {};
                            for (const seat of mainSeatsOnly) {
                                const isPrivate = this.isPrivateRoomKey(this.seatRoomAssignments[seat]);
                                const qty = isPrivate ? Math.min(Number(this.passengerExtraBeds[seat]) || 0,
                                    this.maxExtraBeds) : 0;
                                profiles[seat] = {
                                    name: String(this.passengerNames[seat]).trim(),
                                    national_id: this.passengerIds[seat],
                                    gender: this.passengerGenders[seat] || 'male',
                                    nationality_code: this.passengerNationalities[seat] || null,
                                    identity_version: this.passengerIdentityVersions[seat] || null,
                                    identity_issue_place: this.passengerIssuePlaces[seat] || null,
                                    identity_expiry_date: this.passengerExpiryDates[seat] || null,
                                    date_of_birth: this.passengerBirthDates[seat] || null,
                                    companion_id: this.passengerCompanionIds[seat] || null,
                                    bed_type: isPrivate ? (this.passengerBedTypes[seat] || null) : null,
                                    extra_bed_quantity: qty,
                                };
                                beds[seat] = isPrivate ? (this.passengerBedTypes[seat] || '') : '';
                                extraBeds[seat] = qty;
                            }
                            this.$refs.inputPassengerProfiles.value = JSON.stringify(profiles);
                            this.$refs.inputBedTypes.value = JSON.stringify(beds);
                            this.$refs.inputExtraBeds.value = JSON.stringify(extraBeds);
                            this.$refs.inputCustomServices.value = JSON.stringify(this.validCustomServices());

                            // الكود يُرسل فقط إذا طُبّق فعلاً (لا نترك كوداً غير صالح يفشل الحجز)
                            this.$refs.inputDiscountCode.value = this.discountAmount > 0 ? (this.discountCode ||
                                '') : '';

                            const payState = this.paymentState();
                            if (payState.remaining > 0 && !this.confirmPartial) {
                                if (!confirm('يوجد مبلغ متبقٍ ' + payState.remaining.toLocaleString() +
                                        ' ر.س. هل تعتمد الحجز غير مكتمل الدفع؟')) {
                                    e.preventDefault();
                                    return false;
                                }
                                this.confirmPartial = true;
                            }
                            this.$refs.inputConfirmPartial.value = this.confirmPartial ? '1' : '0';

                            this.isBooking = true;
                            return true;
                        }
                    }));
                });
            </script>

            {{-- ================= 1. لوحة الحجز ================= --}}
            <div dir="rtl" class="relative z-[80]">
                <div x-show="openBusModal"
                    class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
                    x-cloak>

                    <div class="bg-white border border-slate-100 shadow-2xl rounded-[2.5rem] p-6 max-w-6xl w-full max-h-[92vh] flex flex-col relative text-right"
                        @click.stop>

                        {{-- رأس النافذة --}}
                        <div class="flex justify-between items-center border-b border-slate-100 pb-4 mb-4 flex-shrink-0">
                            <div>
                                <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">🎫 لوحة حجز وإصدار
                                    تذاكر الرحلة</h3>
                                @if ($errors->any())
                                    <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 text-right"
                                        role="alert">
                                        <ul class="list-disc list-inside">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if (session('error'))
                                    <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 text-right">
                                        {{ session('error') }}
                                    </div>
                                @endif
                                <p class="text-slate-400 text-[11px] font-bold mt-0.5"> الرحلة: <span
                                        class="text-blue-600 font-black">{{ $trip->title }}</span> | سعر المقعد الأساسي:
                                    <span class="text-emerald-600 font-black">{{ number_format($trip->price, 2) }} ⃁</span>
                                </p>
                            </div>
                            <button @click="openBusModal = false" type="button"
                                class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-100 font-bold transition-colors">✕</button>
                        </div>

                        {{-- الفورم (novalidate: التحقق يتم بالكامل عبر prepareAndSubmit برسائل عربية) --}}
                        <form action="{{ route('agency.trips.addstoreBooking') }}" method="POST"
                            enctype="multipart/form-data" novalidate @submit="prepareAndSubmit($event)"
                            class="flex-1 flex flex-col md:flex-row gap-6 overflow-hidden min-h-0">
                            @csrf
                            <input type="hidden" name="trip_id" value="{{ $trip->id }}">

                            <template x-for="seat in [...selectedSeats].sort((a,b)=>a-b)" :key="'s' + seat">
                                <input type="hidden" name="selected_seats[]" :value="seat">
                            </template>

                            <input type="hidden" x-ref="inputPassengerNames" name="passenger_names">
                            <input type="hidden" x-ref="inputPassengerIds" name="passenger_ids">
                            <input type="hidden" x-ref="inputPassengerGenders" name="passenger_genders">
                            <input type="hidden" x-ref="inputRoomQuantities" name="room_quantities">
                            <input type="hidden" x-ref="inputRoomAssignments" name="room_assignments">
                            <input type="hidden" x-ref="inputPassengerMeals" name="passenger_meals">
                            {{-- الاسم الصحيح الذي يقرأه الباك إند: seat_package_selection --}}
                            <input type="hidden" x-ref="inputPackageSelections" name="seat_package_selection">
                            <input type="hidden" x-ref="inputPassengerServices" name="passenger_services">
                            <input type="hidden" x-ref="inputParentSeats" name="parent_seats">
                            <input type="hidden" x-ref="inputPayments" name="payments_data">
                            <input type="hidden" x-ref="inputSharedRoomTypes" name="shared_room_types">
                            <input type="hidden" x-ref="inputPassengerProfiles" name="passenger_profiles">
                            <input type="hidden" x-ref="inputBedTypes" name="passenger_bed_types">
                            <input type="hidden" x-ref="inputExtraBeds" name="passenger_extra_beds">
                            <input type="hidden" x-ref="inputCustomServices" name="custom_services">
                            <input type="hidden" x-ref="inputDiscountCode" name="discount_code">
                            <input type="hidden" x-ref="inputConfirmPartial" name="confirm_partial_payment"
                                value="0">

                            {{-- الشق الأيمن --}}
                            <div class="flex-1 overflow-y-auto space-y-4 pr-1 pl-3" style="scrollbar-width: thin;">

                                {{-- بيانات العميل والدفع --}}
                                <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-100 space-y-3.5">
                                    <h4
                                        class="text-xs font-black text-slate-800 flex items-center gap-2 border-b border-slate-200/60 pb-2">
                                        👤 بيانات العميل وطريقة الدفع</h4>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <div class="flex items-center justify-between mb-1">
                                                <label for="customer_phone_input"
                                                    class="text-[11px] text-slate-500 font-bold block">رقم هاتف العميل
                                                    *</label>
                                                <span class="text-[10px] font-mono font-black"
                                                    :class="customerPhone.length === 10 ? 'text-emerald-600' : 'text-slate-400'"
                                                    x-text="customerPhone.length + ' / 10'"></span>
                                            </div>
                                            <input id="customer_phone_input" type="tel" name="customer_phone"
                                                x-ref="phoneInput" :value="customerPhone" @input="onPhoneInput($event)"
                                                @blur="phoneTouched = true" maxlength="10" inputmode="numeric"
                                                autocomplete="off" dir="ltr" placeholder="05xxxxxxxx"
                                                class="w-full bg-white border-2 rounded-xl px-3 py-2 text-xs font-mono font-bold outline-none transition focus:ring-4"
                                                :class="fieldClass(phoneTouched && !!phoneError(), customerPhone.length === 10)">
                                            <p x-show="phoneTouched && phoneError()" x-text="phoneError()"
                                                class="text-[10px] font-black text-rose-600 mt-1"></p>
                                        </div>
                                        <div>
                                            <label for="customer_email_input"
                                                class="text-[11px] text-slate-500 font-bold mb-1 block">البريد
                                                الإلكتروني للعميل (اختياري)</label>
                                            <input id="customer_email_input" type="email" name="customer_email"
                                                x-model="customerEmail" dir="ltr" placeholder="name@domain.com"
                                                class="w-full bg-white border-2 border-slate-200 focus:border-blue-500 rounded-xl px-3 py-2 text-xs font-medium outline-none">
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-200/60 space-y-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <span class="text-[11px] text-slate-500 font-bold block">💳 طرق الدفع (يمكنك
                                                الدفع بأكثر من طريقة) *</span>
                                            <button type="button" @click="addPayment()"
                                                class="text-[10px] font-black text-blue-600 bg-blue-50 hover:bg-blue-100 px-2 py-1.5 rounded-lg transition-colors flex items-center gap-1 active:scale-95">
                                                <span>➕</span> إضافة دفعة أخرى
                                            </button>
                                        </div>

                                        <div class="space-y-2 max-h-56 overflow-y-auto pr-1"
                                            style="scrollbar-width: thin;">
                                            <template x-for="(payment, index) in payments" :key="index">
                                                <div
                                                    class="grid grid-cols-2 lg:grid-cols-7 items-end gap-2 bg-white p-2.5 rounded-xl border border-blue-100 shadow-sm relative">

                                                    <div class="lg:col-span-2">
                                                        <label class="text-[10px] text-slate-500 font-bold mb-1 block"
                                                            x-text="'طريقة الدفع (دفعة ' + (index + 1) + ')'"></label>
                                                        <select x-model="payment.method"
                                                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-lg px-2 py-1.5 text-xs font-bold outline-none">
                                                            <option value="moyasar">إلكتروني (Moyasar)</option>
                                                            <option value="balance">محفظة الوكالة</option>
                                                            <option value="bank_transfer">تحويل بنكي</option>
                                                            <option value="cash">نقدي (كاش)</option>
                                                        </select>
                                                    </div>

                                                    <div class="lg:col-span-2">
                                                        <label
                                                            class="text-[10px] text-slate-500 font-bold mb-1 block">المبلغ
                                                            المدفوع (ر.س)</label>
                                                        <input type="number" step="0.01" min="0"
                                                            x-model.number="payment.amount"
                                                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-lg px-2 py-1.5 text-xs font-bold outline-none text-blue-900"
                                                            placeholder="0.00">
                                                    </div>

                                                    {{-- رقم المرجع: يظهر دائماً لكل طرق الدفع (كان يختفي عند اختيار نقدي) --}}
                                                    <div class="lg:col-span-2">
                                                        <label class="text-[10px] text-slate-500 font-bold mb-1 block">رقم
                                                            المرجع / الحوالة (اختياري)</label>
                                                        <input type="text" x-model="payment.reference"
                                                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-lg px-2 py-1.5 text-xs outline-none"
                                                            placeholder="رقم الحوالة / العملية / الإيصال">
                                                    </div>

                                                    <div class="flex items-end justify-end">
                                                        <button type="button" @click="removePayment(index)"
                                                            x-show="payments.length > 1"
                                                            class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg shrink-0 transition-colors text-xs font-bold"
                                                            title="حذف هذه الدفعة">✕</button>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- باقات السكن --}}
                                @if ($hasVisibleRooms)
                                    <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-100 space-y-4">
                                        <div>
                                            <h4 class="text-xs font-black text-slate-800 flex items-center gap-2">🏢 حجز
                                                وتخصيص باقات السكن المتاحة</h4>
                                            <p class="text-[10px] text-slate-400 font-bold mt-0.5">حدد عدد الغرف المطلوبة
                                                لتسكين أفراد عائلة العميل بالرحلة. تُحسب الغرفة مرة واحدة بغض النظر عن عدد
                                                من فيها.</p>
                                        </div>

                                        <div class="grid grid-cols-2 gap-3">
                                            @foreach ($roomTypesMeta as $rk => $rm)
                                                @php
                                                    $rPrice = $roomPricesJs[$rk];
                                                    $rCount = (int) ($roomOptions[$rk]['count'] ?? 0);
                                                @endphp
                                                @if ($rPrice > 0)
                                                    <div
                                                        class="bg-white p-3 rounded-xl border border-slate-100 shadow-sm flex flex-col justify-between">
                                                        <div class="flex flex-col mb-2">
                                                            <span
                                                                class="text-xs font-black text-slate-700">{{ $rm['name'] }}
                                                                {{ $rm['icon'] }}</span>
                                                            <span class="text-[11px] font-black text-emerald-600 mt-0.5"
                                                                x-text="getRoomPrice('{{ $rk }}').toLocaleString() + ' ⃁'"></span>
                                                            @if ($rCount > 0)
                                                                <span
                                                                    class="text-[9px] font-bold text-slate-400 mt-0.5">متبقي:
                                                                    {{ $rCount }}</span>
                                                            @endif
                                                        </div>
                                                        @if ($rCount > 0)
                                                            <label
                                                                class="text-[10px] text-slate-500 font-bold mb-1 block">عدد
                                                                الغرف المطلوبة</label>
                                                            <div
                                                                class="flex items-center bg-slate-50 border border-slate-200 rounded-lg p-1 focus-within:border-blue-500 transition-colors w-full">
                                                                <button type="button"
                                                                    @click="roomQuantities.{{ $rk }} = Math.max(0, (parseInt(roomQuantities.{{ $rk }}) || 0) - 1)"
                                                                    :disabled="roomQuantities.{{ $rk }} <= 0"
                                                                    class="w-7 h-7 flex items-center justify-center bg-white hover:bg-slate-200 text-slate-700 disabled:opacity-30 disabled:cursor-not-allowed rounded-md shadow-sm transition-all font-black text-sm shrink-0 active:scale-95">-</button>
                                                                <input type="number" min="0"
                                                                    max="{{ $rCount }}" title="عدد الغرف المطلوبة"
                                                                    x-model.number="roomQuantities.{{ $rk }}"
                                                                    @change="roomQuantities.{{ $rk }} = Math.min({{ $rCount }}, Math.max(0, parseInt(roomQuantities.{{ $rk }}) || 0))"
                                                                    class="w-full bg-transparent border-0 text-center font-mono font-bold text-xs outline-none focus:ring-0 p-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                                                <button type="button"
                                                                    @click="roomQuantities.{{ $rk }} = Math.min({{ $rCount }}, (parseInt(roomQuantities.{{ $rk }}) || 0) + 1)"
                                                                    :disabled="roomQuantities.{{ $rk }} >=
                                                                        {{ $rCount }}"
                                                                    class="w-7 h-7 flex items-center justify-center bg-white hover:bg-slate-200 text-slate-700 disabled:opacity-30 disabled:cursor-not-allowed rounded-md shadow-sm transition-all font-black text-sm shrink-0 active:scale-95">+</button>
                                                            </div>
                                                        @else
                                                            <div
                                                                class="w-full bg-red-50 text-red-600 font-black text-center rounded-xl py-1.5 text-[11px] border border-red-100/70 select-none">
                                                                غير متاح ❌</div>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- كشف التفاصيل المختارة --}}
                                <div x-show="selectedSeats.length > 0 || getSelectedRoomsList().length > 0" x-transition
                                    class="bg-amber-50/50 rounded-2xl p-4 border border-amber-200/70 space-y-2 text-xs">
                                    <h4
                                        class="font-black text-slate-800 flex items-center gap-1.5 border-b border-amber-200 pb-1.5">
                                        📋 كشف تفاصيل البيانات المختارة:</h4>
                                    <div x-show="selectedSeats.length > 0" class="space-y-1.5 text-slate-600">
                                        <div class="flex items-center justify-between gap-2">
                                            <span
                                                class="font-bold shrink-0">{{ $isFlight ? 'المقاعد المحددة بالطائرة:' : 'المقاعد المحددة بالباص:' }}</span>
                                            <span class="text-[10px] font-bold text-slate-400">اضغط رقم المقعد لتعديل
                                                بياناته</span>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="s in [...selectedSeats].sort((a,b)=>a-b)"
                                                :key="'chip-' + s">
                                                <span
                                                    class="inline-flex items-stretch rounded-lg border font-mono font-black overflow-hidden"
                                                    :class="isExtraSeat(s) ? 'bg-amber-100 border-amber-300 text-amber-800' :
                                                        (isSeatComplete(s) ?
                                                            'bg-emerald-50 border-emerald-300 text-emerald-700' :
                                                            'bg-rose-50 border-rose-300 text-rose-700')">
                                                    <button type="button"
                                                        @click="!isExtraSeat(s) && openSeat(s, zoneOf(s))"
                                                        :title="isExtraSeat(s) ? 'مقعد إضافي' : (isSeatComplete(s) ?
                                                            'بيانات مكتملة — اضغط للتعديل' :
                                                            'بيانات ناقصة — اضغط للإكمال')"
                                                        class="px-2 py-0.5 flex items-center gap-1">
                                                        <span x-text="s"></span>
                                                        <span class="text-[9px]"
                                                            x-text="isExtraSeat(s) ? '＋' : (isSeatComplete(s) ? '✓' : '!')"></span>
                                                    </button>
                                                    <button type="button" @click="cancelSeat(s)" title="إلغاء المقعد"
                                                        class="px-1.5 text-[10px] border-r border-current/20 hover:bg-rose-100 hover:text-rose-600 transition-colors">✕</button>
                                                </span>
                                            </template>
                                        </div>
                                    </div>
                                    <div x-show="selectedSeats.length > 0"
                                        class="pt-1.5 border-t border-dashed border-amber-200 flex justify-between items-center text-slate-500 text-[11px]">
                                        <span class="font-bold">✨ الخدمات الإضافية:</span>
                                        <span class="font-black text-indigo-700" x-text="getServicesSummary()"></span>
                                    </div>

                                    <div class="space-y-1">
                                        <template x-for="room in getSelectedRoomsList()" :key="'rs-' + room.key">
                                            <div class="flex justify-between items-center text-slate-600">
                                                <span x-text="room.name + ':'"></span>
                                                <span class="font-black text-slate-800"
                                                    x-text="room.count + ' غرف'"></span>
                                            </div>
                                        </template>
                                    </div>

                                    <div x-show="selectedSeats.length > 0"
                                        class="pt-1.5 border-t border-dashed border-amber-200 flex justify-between items-center text-slate-500 text-[11px]">
                                        <span class="font-bold">الوجبات والباقات المضافة للركاب:</span>
                                        <span class="font-black text-amber-800" x-text="getMealsSummary()"></span>
                                    </div>
                                </div>

                                {{-- خدمات مخصصة --}}
                                <div class="bg-white border border-slate-100 rounded-2xl p-3 space-y-3">
                                    <div class="flex justify-between items-center">
                                        <div>
                                            <span class="text-[11px] font-black block">🛠 خدمات مخصصة</span>
                                            <span class="text-[10px] text-slate-400 font-bold">أضف أي خدمة إضافية بسعر
                                                خاص (تُحسب: الكمية × سعر الوحدة)</span>
                                        </div>
                                        <button type="button" @click="addCustomService()"
                                            class="text-[10px] font-black text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1.5 rounded-lg transition-colors">+
                                            إضافة خدمة مخصصة</button>
                                    </div>

                                    <template x-if="customServices.length === 0">
                                        <p class="text-[10px] text-slate-400 font-bold text-center py-1">لا توجد خدمات
                                            مخصصة مضافة.</p>
                                    </template>

                                    <template x-for="(svc, i) in customServices" :key="i">
                                        <div
                                            class="grid grid-cols-2 md:grid-cols-12 gap-2 items-end bg-slate-50/70 p-2 rounded-xl border border-slate-100">
                                            <div class="md:col-span-3">
                                                <label class="text-[10px] text-slate-500 font-bold mb-1 block">اسم الخدمة
                                                    *</label>
                                                <input class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                    placeholder="مثال: نقل من المطار" x-model="svc.name">
                                            </div>
                                            <div class="md:col-span-3">
                                                <label
                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">الوصف</label>
                                                <input class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                    placeholder="وصف مختصر (اختياري)" x-model="svc.description">
                                            </div>
                                            <div class="md:col-span-2">
                                                <label
                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">الكمية</label>
                                                <input type="number" min="1"
                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                    x-model.number="svc.quantity">
                                            </div>
                                            <div class="md:col-span-2">
                                                <label class="text-[10px] text-slate-500 font-bold mb-1 block">سعر
                                                    الوحدة (ر.س)</label>
                                                <input type="number" min="0" step="0.01"
                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                    x-model.number="svc.unit_price">
                                            </div>
                                            <div class="md:col-span-1">
                                                <label
                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">الإجمالي</label>
                                                <div class="text-[11px] font-black font-mono text-emerald-700 py-1.5"
                                                    x-text="((Number(svc.quantity)||0) * (Number(svc.unit_price)||0)).toLocaleString()">
                                                </div>
                                            </div>
                                            <div class="md:col-span-1 flex justify-end">
                                                <button type="button"
                                                    class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg text-xs font-bold"
                                                    title="حذف الخدمة" @click="removeCustomService(i)">✕</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- كود الخصم --}}
                                <div class="bg-white border border-slate-100 rounded-2xl p-3 space-y-2">
                                    <label for="discount_code_input" class="text-[11px] font-black block">🏷 كود الخصم
                                        (اختياري)</label>
                                    <div class="flex gap-2">
                                        <input id="discount_code_input" x-model="discountCode"
                                            class="flex-1 text-xs border rounded-xl px-2 py-2"
                                            placeholder="اكتب الكود ثم اضغط تطبيق">
                                        <button type="button" @click="applyDiscount()" :disabled="discountApplying"
                                            class="px-3 py-2 bg-amber-500 text-white rounded-xl text-[10px] font-black disabled:opacity-50">تطبيق</button>
                                        <button type="button" @click="clearDiscount()"
                                            class="px-3 py-2 bg-slate-100 rounded-xl text-[10px] font-black">إزالة</button>
                                    </div>
                                    <p class="text-[10px] font-bold"
                                        :class="discountAmount > 0 ? 'text-emerald-600' : 'text-rose-600'"
                                        x-text="discountMessage"></p>
                                </div>

                                {{-- التكلفة الإجمالية --}}
                                <div class="bg-blue-900 text-white rounded-2xl p-4 space-y-3 shadow-lg shadow-blue-900/20">
                                    <div class="flex items-center justify-between">
                                        <div class="space-y-0.5">
                                            <span class="text-[10px] font-bold text-blue-200 block">ملخص مالي — صافي
                                                الفاتورة</span>
                                            <span class="text-xs font-bold text-white block">المقاعد المحجوزة: <span
                                                    x-text="selectedSeats.length"
                                                    class="font-mono text-amber-300 font-black"></span> تذاكر</span>
                                        </div>
                                        <div class="text-left">
                                            <span class="text-xl font-black text-amber-300 font-mono"
                                                x-text="(Number(calculateTotal()) || 0).toLocaleString()">0</span>
                                            <span class="text-[16px] font-black text-blue-100 mr-1">ر.س</span>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-blue-800/80 space-y-1 text-[11px]">
                                        <div class="flex justify-between text-blue-200"><span>تكلفة الغرف</span><span
                                                x-text="roomsTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-blue-200"><span>المقاعد والوجبات
                                                والخدمات</span><span x-text="seatsTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-blue-200" x-show="extraBedsTotal() > 0">
                                            <span>الأسرّة الإضافية</span><span
                                                x-text="extraBedsTotal().toLocaleString()"></span>
                                        </div>
                                        <div class="flex justify-between text-blue-200"
                                            x-show="customServicesTotal() > 0"><span>خدمات مخصصة</span><span
                                                x-text="customServicesTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between border-t border-blue-800/60 pt-1"><span>قبل
                                                الخصم</span><span x-text="grossTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between"><span>الخصومات</span><span
                                                x-text="(Number(discountAmount)||0).toLocaleString()"></span></div>
                                        <div class="flex justify-between"><span>الضرائب</span><span>0</span></div>
                                        <div class="flex justify-between font-black"><span>الصافي</span><span
                                                x-text="netTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-emerald-300"><span>المدفوع</span><span
                                                x-text="(calculateTotalPaid()||0).toLocaleString()"></span></div>
                                        <div class="flex justify-between font-black"
                                            :class="paymentState().remaining > 0 ? 'text-rose-300' : 'text-slate-300'">
                                            <span>المتبقي</span><span
                                                x-text="paymentState().remaining.toLocaleString()"></span>
                                        </div>
                                        <div class="flex justify-between" x-show="paymentState().over > 0"><span>مبلغ
                                                زائد</span><span x-text="paymentState().over.toLocaleString()"></span>
                                        </div>
                                        <div class="text-amber-200 font-black"
                                            x-text="'حالة الدفع: ' + paymentState().label"></div>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <button type="submit"
                                        :disabled="selectedSeats.length === 0 || hasInvalidAssignments() || isBooking"
                                        class="w-full py-3.5 bg-blue-600 text-white rounded-2xl font-black text-sm shadow-md shadow-blue-200 hover:bg-blue-700 transition-all active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                                        <span>✨</span>
                                        <span
                                            x-text="isBooking ? 'جاري الحفظ...' : 'اعتماد وتثبيت حجز التذاكر الآن'"></span>
                                    </button>
                                </div>
                                <p x-show="hasInvalidAssignments()"
                                    class="text-[11px] font-black text-rose-600 text-center mt-2">
                                    ⚠️ يوجد مقعد بدون سكن أو بدون نوع الغرفة المشتركة
                                </p>
                            </div>

                            {{-- الشق الأيسر: خريطة المقاعد --}}
                            <div class="w-full md:w-[420px] bg-slate-50 rounded-3xl p-4 border border-slate-100 flex flex-col items-center justify-between overflow-hidden"
                                dir="ltr">
                                <div class="w-full mb-3" dir="rtl">
                                    <div
                                        class="text-center text-[10px] font-bold p-2.5 bg-white rounded-xl border shadow-sm tracking-wide flex flex-wrap items-center justify-center gap-3">
                                        <span class="flex items-center gap-1.5"><span
                                                class="w-2.5 h-2.5 bg-amber-400 rounded-full"></span> مقعد محدد</span>
                                        <span class="flex items-center gap-1.5"><span
                                                class="w-2.5 h-2.5 bg-pink-200 rounded-full"></span> حجز نساء</span>
                                        <span class="flex items-center gap-1.5"><span
                                                class="w-2.5 h-2.5 bg-blue-200 rounded-full"></span> حجز رجال</span>
                                        <span class="flex items-center gap-1.5"><span
                                                class="w-2.5 h-2.5 bg-slate-700 rounded-full"></span> مقعد مغلق 🔒</span>
                                    </div>
                                </div>

                                <div class="w-full flex-1 overflow-y-auto pb-2" style="scrollbar-width: thin;">
                                    <div class="relative shadow-xl overflow-hidden rounded-[2rem] max-w-[310px] mx-auto scale-95 origin-top"
                                        style="@if ($isFlight) background: #f8fafc; border: 2px solid #e2e8f0; @else background-image: url('{{ $busUrlImage }}'); background-size: 100% 100%; background-position: top center; background-repeat: no-repeat; @endif">

                                        @if ($isFlight)
                                            <div
                                                class="w-full bg-slate-800 text-white text-center py-4 rounded-t-[2rem] font-black text-xs tracking-wider flex flex-col items-center justify-center gap-1">
                                                <span>✈️ مقدمة وعجلة الطائرة (COCKPIT)</span>
                                                <div class="w-12 h-1 bg-slate-600 rounded-full mt-1"></div>
                                            </div>
                                        @endif

                                        <div
                                            class="grid @if ($isFlight) grid-cols-7 px-4 pt-4 @else grid-cols-5 px-6 pr-[3.25rem] pt-[11rem] @endif gap-y-3.5 gap-x-1.5 relative z-10 pb-8 seat-grid">
                                            @foreach ($layout_config as $rowString)
                                                @foreach (str_split($rowString) as $cellType)
                                                    @if ($cellType == 'S' || $cellType == 'X')
                                                        @php
                                                            $i = $seatCounter++;
                                                            $isBooked =
                                                                $cellType == 'X' ? false : isset($bookedSeatsMap[$i]);
                                                            $seatDetail = $booked_seats_details[$i] ?? null;
                                                            $roomType = is_array($seatDetail)
                                                                ? $seatDetail['room_type'] ??
                                                                    ($seatDetail['assignment'] ?? null)
                                                                : $seatDetail->room_type ??
                                                                    ($seatDetail->assignment ?? null);
                                                            $rawGender = is_array($seatDetail)
                                                                ? $seatDetail['gender'] ?? null
                                                                : $seatDetail->gender ?? null;
                                                            $bookedGender = $rawGender
                                                                ? strtolower(trim($rawGender))
                                                                : null;
                                                            $isFemaleZone = $isAutoSplit && $i > $halfSeats;
                                                            $seatShape = $isFemaleZone ? 'female' : 'male';
                                                            $zone = $isAutoSplit
                                                                ? ($isFemaleZone
                                                                    ? 'female'
                                                                    : 'male')
                                                                : 'any';
                                                            $isBlocked = false;
                                                            if ($isBooked && $seatDetail) {
                                                                $name = is_array($seatDetail)
                                                                    ? $seatDetail['name'] ?? null
                                                                    : $seatDetail->name ?? null;
                                                                if (
                                                                    $roomType === 'blocked' ||
                                                                    $roomType === 'closed' ||
                                                                    (is_string($name) &&
                                                                        (str_contains($name, 'مغلق') ||
                                                                            str_contains($name, 'حظر') ||
                                                                            str_contains($name, 'إغلاق')))
                                                                ) {
                                                                    $isBlocked = true;
                                                                }
                                                            }
                                                            if ($isBlocked) {
                                                                $btnClass =
                                                                    'bg-slate-700 border-slate-800 text-slate-100 cursor-pointer hover:bg-slate-800 transition-all';
                                                                $iconClass = 'text-slate-400';
                                                            } elseif ($isBooked) {
                                                                if (
                                                                    $bookedGender === 'female' ||
                                                                    ($isFemaleZone && !$bookedGender)
                                                                ) {
                                                                    $btnClass =
                                                                        'bg-gradient-to-b from-pink-100 to-pink-200 border-pink-400 text-pink-800 cursor-pointer';
                                                                    $iconClass = 'text-pink-500';
                                                                    $seatShape = 'female';
                                                                } else {
                                                                    $btnClass =
                                                                        'bg-gradient-to-b from-blue-100 to-blue-200 border-blue-400 text-blue-800 cursor-pointer';
                                                                    $iconClass = 'text-blue-600';
                                                                }
                                                            } else {
                                                                $btnClass = $isFemaleZone
                                                                    ? 'bg-white border-pink-200 text-pink-700 hover:bg-pink-50'
                                                                    : 'bg-white border-blue-200 text-blue-700 hover:bg-blue-50';
                                                                $iconClass = $isFemaleZone
                                                                    ? 'text-pink-300'
                                                                    : 'text-blue-300';
                                                            }
                                                        @endphp

                                                        <button type="button"
                                                            class="relative w-full h-11 rounded-t-xl rounded-b-md transition-all flex flex-col items-center justify-center border shadow-sm"
                                                            @if ($isBooked) @click="showTicket({{ $i }})" :class="'{{ $btnClass }}'" @else @click="openSeat({{ $i }}, '{{ $zone }}')" :class="isSelected({{ $i }}) ? 'bg-gradient-to-b from-amber-400 to-amber-500 border-amber-600 text-amber-950 shadow-md scale-95' : '{{ $btnClass }}'" @endif>
                                                            <span
                                                                class="text-[10px] font-black z-10 mb-0.5">{{ $i }}</span>
                                                            <div class="flex flex-col items-center scale-75"
                                                                :class="isSelected({{ $i }}) ? 'text-amber-100' :
                                                                    '{{ $iconClass }}'">
                                                                @if ($isBlocked)
                                                                    <span class="text-xs">🔒</span>
                                                                @elseif ($seatShape === 'female')
                                                                    <div class="w-2.5 h-2.5 bg-current rounded-full"></div>
                                                                    <div
                                                                        class="w-3.5 h-2 bg-current rounded-t-full -mt-0.5">
                                                                    </div>
                                                                @else
                                                                    <div class="w-2 h-2 bg-current rounded-sm"></div>
                                                                    <div
                                                                        class="w-3.5 h-1.5 bg-current rounded-t-md -mt-0.5">
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </button>
                                                    @elseif ($cellType == '.')
                                                        <div class="w-full h-11 flex items-center justify-center">
                                                            <span
                                                                class="text-[9px] text-slate-300 font-bold tracking-widest rotate-90">•••</span>
                                                        </div>
                                                    @elseif ($cellType == '-')
                                                        <div class="w-full h-2 bg-zinc-300 rounded-full"></div>
                                                    @elseif ($cellType == 'D')
                                                        <div class="col-span-2"></div>
                                                    @endif
                                                @endforeach
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>

                {{-- ================= 2. نافذة بيانات المسافر (واسعة + قائمة ركاب جانبية) ================= --}}
                <div x-show="openPassengerModal" x-transition.opacity
                    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center sm:p-4 bg-slate-900/50 backdrop-blur-sm"
                    @click="openPassengerModal = false" @keydown.escape.window="openPassengerModal = false"
                    style="display: none;">

                    <div class="bg-white shadow-2xl rounded-t-[2rem] sm:rounded-[2rem] max-w-[960px] w-full h-[94vh] sm:h-[88vh] flex flex-col text-right text-slate-800 overflow-hidden"
                        @click.stop>

                        <template x-if="activeModalSeat">
                            <div class="flex flex-col flex-1 min-h-0">

                                {{-- الرأس --}}
                                <div
                                    class="bg-gradient-to-l from-indigo-600 to-blue-600 text-white px-5 py-3.5 flex items-center justify-between gap-3 shrink-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            class="w-12 h-12 rounded-2xl bg-white/20 flex flex-col items-center justify-center leading-none shrink-0">
                                            <span class="text-[9px] font-bold text-indigo-100">مقعد</span>
                                            <span class="text-lg font-black font-mono" x-text="activeModalSeat"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-black truncate"
                                                x-text="(passengerNames[activeModalSeat] || '').trim() || 'راكب جديد'">
                                            </h3>
                                            <p
                                                class="text-[10px] font-bold text-indigo-100 flex items-center gap-2 mt-0.5">
                                                <span x-show="activeSeatZone === 'female'">👩 قسم النساء</span>
                                                <span x-show="activeSeatZone === 'male'">👨 قسم الرجال</span>
                                                <span
                                                    x-text="isSeatComplete(activeModalSeat) ? '✓ البيانات مكتملة' : 'بيانات ناقصة'"></span>
                                            </p>
                                        </div>
                                    </div>

                                    {{-- التقدم --}}
                                    <div class="hidden sm:flex flex-col items-end gap-1 min-w-[140px]">
                                        <span class="text-[10px] font-black text-indigo-100"
                                            x-text="'اكتمل ' + completedCount() + ' من ' + mainSeats().length + ' ركاب'"></span>
                                        <div class="w-full h-1.5 bg-white/20 rounded-full overflow-hidden">
                                            <div class="h-full bg-emerald-300 rounded-full transition-all duration-300"
                                                :style="'width:' + (mainSeats().length ? (completedCount() / mainSeats()
                                                    .length * 100) : 0) + '%'">
                                            </div>
                                        </div>
                                    </div>

                                    <button type="button" @click="openPassengerModal = false" title="إغلاق (Esc)"
                                        class="w-8 h-8 flex items-center justify-center rounded-xl bg-white/15 hover:bg-white/25 transition-all text-xs font-bold shrink-0">✕</button>
                                </div>

                                <div class="flex flex-col md:flex-row flex-1 min-h-0">

                                    {{-- ===== قائمة الركاب الجانبية ===== --}}
                                    <aside
                                        class="shrink-0 bg-slate-50 border-b md:border-b-0 md:border-l border-slate-100 md:w-60 flex md:flex-col">
                                        <div class="hidden md:block px-3 pt-3 pb-1 text-[10px] font-black text-slate-400">
                                            ركاب هذا الحجز</div>
                                        <div class="flex md:flex-col gap-1.5 p-2 overflow-x-auto md:overflow-y-auto md:flex-1"
                                            style="scrollbar-width: thin;">
                                            <template x-for="s in mainSeats()" :key="'side-' + s">
                                                <button type="button" @click="switchSeat(s)"
                                                    class="shrink-0 md:w-full flex items-center gap-2 p-2 rounded-xl border-2 text-right transition-all"
                                                    :class="Number(activeModalSeat) === s ?
                                                        'bg-white border-indigo-500 shadow-sm' :
                                                        'bg-white/60 border-transparent hover:bg-white hover:border-slate-200'">
                                                    <span
                                                        class="w-8 h-8 rounded-lg flex items-center justify-center font-mono font-black text-xs shrink-0"
                                                        :class="isSeatComplete(s) ? 'bg-emerald-100 text-emerald-700' :
                                                            'bg-rose-100 text-rose-700'"
                                                        x-text="s"></span>
                                                    <span class="min-w-0 hidden md:block">
                                                        <span class="block text-[11px] font-black truncate"
                                                            x-text="(passengerNames[s] || '').trim() || 'بدون اسم'"></span>
                                                        <span class="block text-[9px] font-bold"
                                                            :class="isSeatComplete(s) ? 'text-emerald-600' : 'text-rose-500'"
                                                            x-text="isSeatComplete(s) ? '✓ مكتمل' : 'ناقص'
                                                                + ((passengerExtraSeats[s] || []).length ? ' · +' + passengerExtraSeats[s].length + ' إضافي' : '')"></span>
                                                    </span>
                                                    <span class="md:hidden text-[10px] font-black"
                                                        x-text="isSeatComplete(s) ? '✓' : '!'"></span>
                                                </button>
                                            </template>
                                        </div>
                                        <div class="hidden md:block p-2 border-t border-slate-100">
                                            <button type="button" @click="openPassengerModal = false"
                                                class="w-full py-2 text-[11px] font-black text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-xl transition-all">
                                                ＋ اختيار مقعد آخر من الخريطة
                                            </button>
                                        </div>
                                    </aside>

                                    {{-- ===== المحتوى الرئيسي ===== --}}
                                    <div class="flex-1 flex flex-col min-h-0 min-w-0">

                                        {{-- شريط الخطوات --}}
                                        <div
                                            class="grid grid-cols-3 gap-1.5 p-2 bg-white border-b border-slate-100 shrink-0">
                                            <template x-for="t in tabs" :key="t.id">
                                                <button type="button" @click="goTab(t.id)"
                                                    class="flex items-center justify-center gap-1.5 py-2 rounded-xl text-[11px] font-black transition-all border"
                                                    :class="activeTab === t.id ?
                                                        'bg-indigo-50 border-indigo-200 text-indigo-700 shadow-sm' :
                                                        'border-transparent text-slate-500 hover:bg-slate-50'">
                                                    <span
                                                        class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-black shrink-0"
                                                        :class="tabBad(t.id) ? 'bg-rose-500 text-white' : (tabDone(t.id) ?
                                                            'bg-emerald-500 text-white' :
                                                            (activeTab === t.id ? 'bg-indigo-600 text-white' :
                                                                'bg-slate-200 text-slate-600'))"
                                                        x-text="tabBad(t.id) ? '!' : (tabDone(t.id) ? '✓' : t.n)"></span>
                                                    <span x-text="t.label"></span>
                                                </button>
                                            </template>
                                        </div>

                                        {{-- الجسم --}}
                                        <div x-ref="modalBody" class="flex-1 overflow-y-auto p-5 min-h-0"
                                            style="scrollbar-width: thin;">

                                            {{-- ===== الخطوة 1: بيانات الراكب ===== --}}
                                            <div x-show="activeTab === 'info'"
                                                class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-4">

                                                {{-- رقم الهوية --}}
                                                <div>
                                                    <div class="flex items-center justify-between mb-1.5">
                                                        <label for="passenger_id_input"
                                                            class="text-[11px] font-black text-slate-600">رقم الهوية /
                                                            الإقامة <span class="text-rose-500">*</span></label>
                                                        <span class="text-[10px] font-mono font-black"
                                                            :class="(passengerIds[activeModalSeat] || '').length === 10 ?
                                                                'text-emerald-600' : 'text-slate-400'"
                                                            x-text="(passengerIds[activeModalSeat] || '').length + ' / 10'"></span>
                                                    </div>
                                                    <div class="relative">
                                                        <input id="passenger_id_input" x-ref="idInput" type="text"
                                                            inputmode="numeric" maxlength="10" autocomplete="off"
                                                            dir="ltr" placeholder="10 أرقام فقط"
                                                            :value="passengerIds[activeModalSeat]"
                                                            @input="onIdInput($event)" @blur="touch(activeModalSeat)"
                                                            @keydown.enter.prevent="$refs.nameInput?.focus()"
                                                            class="w-full bg-slate-50 border-2 rounded-xl px-3 py-3 text-base font-mono font-black tracking-[0.25em] text-center outline-none transition focus:bg-white focus:ring-4"
                                                            :class="fieldClass(touchedSeats[activeModalSeat] && !!idError(
                                                                activeModalSeat), !idError(activeModalSeat))">
                                                        <span x-show="lookupLoading"
                                                            class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400">⏳</span>
                                                    </div>
                                                    <p x-show="touchedSeats[activeModalSeat] && idError(activeModalSeat)"
                                                        x-text="idError(activeModalSeat)"
                                                        class="text-[10px] font-black text-rose-600 mt-1.5"></p>
                                                    <p x-show="!(touchedSeats[activeModalSeat] && idError(activeModalSeat)) && !lookupMessage"
                                                        class="text-[10px] font-bold text-slate-400 mt-1.5">عند اكتمال 10
                                                        أرقام يبحث النظام تلقائياً عن العميل المسجل.</p>
                                                    <p x-show="lookupMessage" x-text="lookupMessage"
                                                        class="text-[11px] font-black mt-1.5"
                                                        :class="lookupOk === true ? 'text-emerald-600' : (lookupOk === false ?
                                                            'text-rose-600' : 'text-slate-500')">
                                                    </p>

                                                    <div class="grid grid-cols-2 gap-2 mt-2.5">
                                                        <button type="button" @click="lookupCurrentPassenger(true)"
                                                            :disabled="lookupLoading"
                                                            class="py-2 text-[11px] font-black bg-slate-100 hover:bg-slate-200 rounded-xl transition-all disabled:opacity-50">
                                                            🔎 <span
                                                                x-text="lookupLoading ? 'جاري البحث...' : 'عميل مسجل'"></span>
                                                        </button>
                                                        <button type="button" @click="openCompanions()"
                                                            class="py-2 text-[11px] font-black bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl transition-all">👨‍👩‍👧
                                                            اختيار تابع</button>
                                                    </div>
                                                </div>

                                                {{-- الاسم + الجنس --}}
                                                <div>
                                                    <label for="passenger_name_input"
                                                        class="text-[11px] font-black text-slate-600 mb-1.5 block">الاسم
                                                        الكامل للمسافر <span class="text-rose-500">*</span></label>
                                                    <input id="passenger_name_input" x-ref="nameInput" type="text"
                                                        x-model="passengerNames[activeModalSeat]"
                                                        @blur="touch(activeModalSeat)" @keydown.enter.prevent="nextStep()"
                                                        placeholder="الاسم كما في الهوية"
                                                        class="w-full bg-slate-50 border-2 rounded-xl px-3 py-3 text-sm font-bold outline-none transition focus:bg-white focus:ring-4"
                                                        :class="fieldClass(touchedSeats[activeModalSeat] && !!nameError(
                                                            activeModalSeat), false)">
                                                    <p x-show="touchedSeats[activeModalSeat] && nameError(activeModalSeat)"
                                                        x-text="nameError(activeModalSeat)"
                                                        class="text-[10px] font-black text-rose-600 mt-1.5"></p>

                                                    <span
                                                        class="text-[11px] font-black text-slate-600 mt-3.5 mb-1.5 block">جنس
                                                        المسافر</span>
                                                    <div class="grid gap-2"
                                                        :class="activeSeatZone === 'any' ? 'grid-cols-2' : 'grid-cols-1'">
                                                        <button type="button"
                                                            x-show="activeSeatZone === 'any' || activeSeatZone === 'male'"
                                                            @click="passengerGenders[activeModalSeat] = 'male'"
                                                            class="py-2.5 rounded-xl border-2 transition-all text-xs font-black select-none focus:outline-none"
                                                            :class="passengerGenders[activeModalSeat] === 'male' ?
                                                                'bg-indigo-50 border-indigo-500 text-indigo-700' :
                                                                'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-600'">👨
                                                            ذكر</button>
                                                        <button type="button"
                                                            x-show="activeSeatZone === 'any' || activeSeatZone === 'female'"
                                                            @click="passengerGenders[activeModalSeat] = 'female'"
                                                            class="py-2.5 rounded-xl border-2 transition-all text-xs font-black select-none focus:outline-none"
                                                            :class="passengerGenders[activeModalSeat] === 'female' ?
                                                                'bg-rose-50 border-rose-500 text-rose-700' :
                                                                'bg-slate-50 border-slate-200 hover:bg-slate-100 text-slate-600'">👩
                                                            أنثى</button>
                                                    </div>
                                                </div>

                                                {{-- التابعون (عرض كامل) --}}
                                                <div x-show="companionOpen" x-transition
                                                    class="md:col-span-2 bg-indigo-50/70 border border-indigo-100 rounded-2xl p-3 space-y-2">
                                                    <p class="text-[10px] font-black text-indigo-800">التابعون المرتبطون
                                                        بالعميل (راكب مستقل، ليس مقعداً إضافياً)</p>
                                                    <template x-if="!companionList.length">
                                                        <p class="text-[10px] text-slate-500">لا يوجد تابعون. اكتب هوية
                                                            عميل مسجل أولاً.</p>
                                                    </template>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <template x-for="c in companionList" :key="c.id">
                                                            <button type="button" @click="applyCompanion(c)"
                                                                :disabled="companionAlreadyUsed(c.id, activeModalSeat)"
                                                                class="w-full text-right p-2 bg-white rounded-lg text-xs font-bold border disabled:opacity-40 disabled:cursor-not-allowed">
                                                                <span x-text="c.name"></span>
                                                                <span class="text-slate-400"
                                                                    x-text="' — ' + (c.relationship || '')"></span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                    <details class="border-t border-indigo-100 pt-2">
                                                        <summary
                                                            class="text-[10px] font-black cursor-pointer text-indigo-700">
                                                            + إنشاء تابع جديد</summary>
                                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2">
                                                            <div>
                                                                <label
                                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">اسم
                                                                    التابع *</label>
                                                                <input
                                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                                    placeholder="الاسم الكامل"
                                                                    x-model="newCompanion.name">
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">رقم
                                                                    هوية التابع *</label>
                                                                <input
                                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5 font-mono"
                                                                    dir="ltr" maxlength="10" inputmode="numeric"
                                                                    placeholder="10 أرقام"
                                                                    x-model="newCompanion.national_id"
                                                                    @input="newCompanion.national_id = normalizeDigits(newCompanion.national_id, 10)">
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">تاريخ
                                                                    ميلاد التابع</label>
                                                                <input type="date"
                                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                                    x-model="newCompanion.birth_date">
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">صلة
                                                                    القرابة بالعميل</label>
                                                                <input
                                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                                    placeholder="مثال: ابن، زوجة، أخ"
                                                                    x-model="newCompanion.relationship">
                                                            </div>
                                                            <div>
                                                                <label
                                                                    class="text-[10px] text-slate-500 font-bold mb-1 block">جنس
                                                                    التابع</label>
                                                                <select
                                                                    class="w-full text-[11px] border rounded-lg px-2 py-1.5"
                                                                    x-model="newCompanion.gender">
                                                                    <option value="male">ذكر</option>
                                                                    <option value="female">أنثى</option>
                                                                </select>
                                                            </div>
                                                            <div class="flex items-end">
                                                                <button type="button"
                                                                    class="w-full py-2 bg-indigo-600 text-white rounded-lg text-[11px] font-black"
                                                                    @click="createCompanion()">حفظ التابع وتعبئة
                                                                    المقعد</button>
                                                            </div>
                                                        </div>
                                                    </details>
                                                </div>

                                                {{-- الجنسية --}}
                                                <div>
                                                    <span
                                                        class="text-[11px] font-black text-slate-600 mb-1.5 block">الجنسية</span>
                                                    <div class="grid grid-cols-5 gap-2">
                                                        <div class="col-span-2">
                                                            <label
                                                                class="text-[10px] text-slate-400 font-bold mb-1 block">بحث
                                                                عن دولة</label>
                                                            <input type="text" x-model="nationalityQuery"
                                                                placeholder="🔍 اكتب اسم الدولة"
                                                                class="w-full text-xs bg-slate-50 border-2 border-slate-200 rounded-xl px-2.5 py-2 outline-none focus:border-indigo-500">
                                                        </div>
                                                        <div class="col-span-3">
                                                            <label
                                                                class="text-[10px] text-slate-400 font-bold mb-1 block">اختر
                                                                الجنسية</label>
                                                            <select x-model="passengerNationalities[activeModalSeat]"
                                                                class="w-full text-xs font-bold bg-slate-50 border-2 border-slate-200 rounded-xl px-2 py-2 outline-none focus:border-indigo-500">
                                                                <template x-for="n in filteredNationalities()"
                                                                    :key="n.code">
                                                                    <option :value="n.code"
                                                                        :selected="n.code === passengerNationalities[
                                                                            activeModalSeat]"
                                                                        x-text="n.name_ar"></option>
                                                                </template>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- مسح البيانات --}}
                                                <div class="flex items-end justify-start md:justify-end">
                                                    <button type="button" @click="resetPassenger(activeModalSeat)"
                                                        class="text-[11px] font-black text-rose-600 hover:text-rose-700">🧹
                                                        مسح بيانات الراكب</button>
                                                </div>

                                                {{-- بيانات الوثيقة (اختيارية) --}}
                                                <details
                                                    class="md:col-span-2 bg-slate-50 border border-slate-100 rounded-2xl">
                                                    <summary
                                                        class="px-4 py-3 text-[11px] font-black text-slate-600 cursor-pointer">
                                                        📄 بيانات الوثيقة وتاريخ الميلاد (اختياري)</summary>
                                                    <div class="px-4 pb-4 grid grid-cols-2 md:grid-cols-4 gap-3">
                                                        <div>
                                                            <label
                                                                class="text-[10px] text-slate-500 font-black block mb-1">رقم
                                                                نسخة الهوية</label>
                                                            <input type="text"
                                                                x-model="passengerIdentityVersions[activeModalSeat]"
                                                                class="w-full text-xs bg-white border rounded-xl px-2 py-2 font-mono"
                                                                placeholder="001">
                                                        </div>
                                                        <div>
                                                            <label
                                                                class="text-[10px] text-slate-500 font-black block mb-1">مصدر
                                                                إصدار الوثيقة</label>
                                                            <input type="text"
                                                                x-model="passengerIssuePlaces[activeModalSeat]"
                                                                placeholder="مثال: الرياض"
                                                                class="w-full text-xs bg-white border rounded-xl px-2 py-2">
                                                        </div>
                                                        <div>
                                                            <label
                                                                class="text-[10px] text-slate-500 font-black block mb-1">تاريخ
                                                                انتهاء الوثيقة</label>
                                                            <input type="date"
                                                                x-model="passengerExpiryDates[activeModalSeat]"
                                                                class="w-full text-xs bg-white border rounded-xl px-2 py-2">
                                                            <p x-show="isIdentityExpired(activeModalSeat)"
                                                                class="text-[10px] text-amber-600 font-black mt-1">
                                                                تنبيه: الوثيقة منتهية.</p>
                                                        </div>
                                                        <div>
                                                            <label
                                                                class="text-[10px] text-slate-500 font-black block mb-1">تاريخ
                                                                الميلاد</label>
                                                            <input type="date"
                                                                x-model="passengerBirthDates[activeModalSeat]"
                                                                :max="new Date().toISOString().slice(0, 10)"
                                                                class="w-full text-xs bg-white border rounded-xl px-2 py-2">
                                                        </div>
                                                    </div>
                                                </details>

                                                {{-- إغلاق المقعد للوكالة --}}
                                                <details
                                                    class="md:col-span-2 bg-slate-100 rounded-2xl border border-slate-200">
                                                    <summary
                                                        class="px-4 py-3 text-[11px] font-black text-slate-700 cursor-pointer">
                                                        🚫 إغلاق هذا المقعد للوكالة بدلاً من حجزه</summary>
                                                    <div class="px-4 pb-4 space-y-2">
                                                        <p class="text-[10px] text-slate-500 font-bold">تعطيل المقعد وحجبه
                                                            عن الحجوزات العامة.</p>
                                                        <form action="{{ route('agency.trips.addstoreBooking') }}"
                                                            method="POST" class="w-full">
                                                            @csrf
                                                            <input type="hidden" name="trip_id"
                                                                value="{{ $trip->id }}">
                                                            <input type="hidden" name="selected_seats[]"
                                                                :value="activeModalSeat">
                                                            <input type="hidden" name="customer_phone"
                                                                value="0500000000">
                                                            <input type="hidden" name="passenger_names"
                                                                value="مقعد مغلق للوكالة">
                                                            <input type="hidden" name="passenger_ids"
                                                                value="0000000000">
                                                            <input type="hidden" name="passenger_genders"
                                                                value="male">
                                                            <input type="hidden" name="room_type" value="">
                                                            <input type="hidden" name="is_locked" value="1">
                                                            <input type="hidden" name="room_assignments"
                                                                :value="JSON.stringify({
                                                                    [activeModalSeat]: null })">
                                                            <input type="hidden" name="seat_package_selection"
                                                                :value="JSON.stringify({
                                                                    [activeModalSeat]: 'custom' })">
                                                            <input type="hidden" name="payment_method" value="balance">
                                                            <input type="hidden" name="room_quantities"
                                                                value='{"single":0,"double":0,"triple":0,"quad":0}'>

                                                            <button type="submit"
                                                                class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-black text-xs rounded-xl transition-all shadow-sm flex items-center justify-center gap-1.5">
                                                                <span>🔒</span> تأكيد إغلاق المقعد
                                                            </button>
                                                        </form>
                                                    </div>
                                                </details>
                                            </div>

                                            {{-- ===== الخطوة 2: السكن ===== --}}
                                            <div x-show="activeTab === 'room'" class="space-y-4">

                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[11px] font-black text-slate-600 block">تصنيف المقعد
                                                        أو نوع الغرفة <span class="text-rose-500">*</span></span>
                                                    <button type="button" x-show="prevSeatOf() !== null"
                                                        @click="copyHousingFromPrev()"
                                                        class="px-2.5 py-1.5 text-[10px] font-black bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 rounded-lg transition-all active:scale-95">
                                                        📋 نفس سكن الراكب السابق
                                                    </button>
                                                </div>

                                                <div class="grid grid-cols-2 gap-2">
                                                    @if ($trip->allows_shared_rooms)
                                                        <button type="button"
                                                            @click="setAssignment(activeModalSeat, 'shared')"
                                                            class="p-3 border-2 rounded-2xl text-xs font-black transition-all flex flex-col items-center justify-center gap-1.5"
                                                            :class="seatRoomAssignments[activeModalSeat] === 'shared' ?
                                                                'border-indigo-600 bg-indigo-50 text-indigo-700' :
                                                                'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'">
                                                            <span class="text-xl">👥</span><span>غرفة مشتركة</span>
                                                        </button>
                                                    @endif

                                                    <button type="button" @click="startPrivateRoom()"
                                                        class="p-3 border-2 rounded-2xl text-xs font-black transition-all flex flex-col items-center justify-center gap-1.5 {{ $trip->allows_shared_rooms ? '' : 'col-span-2' }}"
                                                        :class="seatRoomAssignments[activeModalSeat] !== 'shared' ?
                                                            'border-emerald-600 bg-emerald-50 text-emerald-700' :
                                                            'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'">
                                                        <span class="text-xl">🏢</span><span>ضمن غرفة محجوزة</span>
                                                    </button>
                                                </div>
                                                <p x-show="touchedSeats[activeModalSeat] && housingError(activeModalSeat)"
                                                    x-text="housingError(activeModalSeat)"
                                                    class="text-[10px] font-black text-rose-600"></p>

                                                {{-- نوع الغرفة المشتركة --}}
                                                <div x-show="seatRoomAssignments[activeModalSeat] === 'shared'"
                                                    x-transition
                                                    class="p-3 bg-indigo-50/50 border border-indigo-100 rounded-2xl space-y-2">
                                                    <span class="text-[11px] text-slate-600 font-black block">
                                                        نوع الغرفة المشتركة <span class="text-rose-500">*</span></span>
                                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                        <template x-for="type in getAvailableSharedRoomTypes()"
                                                            :key="type.id">
                                                            <button type="button"
                                                                @click="sharedRoomTypes[activeModalSeat] = type.id"
                                                                :class="sharedRoomTypes[activeModalSeat] === type.id ?
                                                                    'bg-indigo-600 text-white border-indigo-600 shadow-sm' :
                                                                    'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                                                                class="py-2 border-2 rounded-xl text-xs font-black transition-all">
                                                                <span class="block" x-text="type.name"></span>
                                                                <span class="block text-[9px] font-mono opacity-80"
                                                                    x-text="type.price.toLocaleString() + ' ⃁'"></span>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>

                                                {{-- اختيار الغرفة المحجوزة --}}
                                                <div x-show="seatRoomAssignments[activeModalSeat] !== 'shared'"
                                                    x-transition
                                                    class="p-3 bg-emerald-50/60 rounded-2xl border border-emerald-200 space-y-2">
                                                    <span class="text-[11px] font-black text-emerald-800 block">اختر
                                                        الغرفة المحجوزة لهذا المسافر:</span>
                                                    <template x-if="getSelectedRoomsList().length === 0">
                                                        <div
                                                            class="text-[11px] font-bold text-rose-600 bg-white p-3 rounded-xl border border-rose-100 text-center space-y-2">
                                                            <p>⚠️ لم تحدد أي غرف في الفاتورة بعد.</p>
                                                            <button type="button" @click="openPassengerModal = false"
                                                                class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-lg text-[10px] font-black">إغلاق
                                                                النافذة وإضافة غرف</button>
                                                        </div>
                                                    </template>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <template x-for="room in getSelectedRoomsList()"
                                                            :key="room.key">
                                                            <label
                                                                @click.prevent="if (!isRoomFull(room.key, room.count, activeModalSeat)) setAssignment(activeModalSeat, room.key)"
                                                                class="flex items-center justify-between p-2.5 rounded-xl border-2 text-xs font-bold transition-all"
                                                                :class="{
                                                                    'opacity-50 cursor-not-allowed bg-slate-100 border-slate-200 text-slate-400': isRoomFull(
                                                                        room.key, room.count, activeModalSeat),
                                                                    'border-emerald-500 bg-emerald-100/40 text-emerald-900 cursor-pointer': seatRoomAssignments[
                                                                        activeModalSeat] === room.key,
                                                                    'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer': seatRoomAssignments[
                                                                            activeModalSeat] !== room.key && !
                                                                        isRoomFull(room
                                                                            .key, room.count, activeModalSeat)
                                                                }">
                                                                <div class="flex items-center gap-2">
                                                                    <input type="radio"
                                                                        :name="'room_select_' + activeModalSeat"
                                                                        :value="room.key"
                                                                        :checked="seatRoomAssignments[activeModalSeat] === room
                                                                            .key"
                                                                        :disabled="isRoomFull(room.key, room.count,
                                                                            activeModalSeat)"
                                                                        class="text-emerald-600 focus:ring-emerald-500 disabled:opacity-50 pointer-events-none">
                                                                    <span x-text="room.name"></span>
                                                                    <template
                                                                        x-if="isRoomFull(room.key, room.count, activeModalSeat)">
                                                                        <span
                                                                            class="text-[9px] bg-rose-100 text-rose-700 px-1.5 py-0.5 rounded font-black">مكتملة</span>
                                                                    </template>
                                                                </div>
                                                                <span
                                                                    class="text-[10px] font-black px-2 py-0.5 rounded-md transition-colors"
                                                                    :class="isRoomFull(room.key, room.count, activeModalSeat) ?
                                                                        'bg-rose-100 text-rose-700' :
                                                                        'bg-slate-100 text-slate-500'"
                                                                    x-text="'المسافرون: ' + getAssignedCount(room.key) + ' / ' + getRoomMaxCapacity(room.key, room.count)"></span>
                                                            </label>
                                                        </template>
                                                    </div>

                                                    {{-- نوع السرير والسرير الإضافي --}}
                                                    <div class="mt-2 p-3 bg-white rounded-xl border space-y-2"
                                                        x-show="isPrivateRoomKey(seatRoomAssignments[activeModalSeat])">
                                                        <span class="text-[11px] font-bold text-slate-600 block">نوع
                                                            السرير (مستقل عن سعة الغرفة)</span>
                                                        <div class="grid grid-cols-2 gap-2">
                                                            <button type="button"
                                                                @click="passengerBedTypes[activeModalSeat] = 'single'"
                                                                class="py-2 rounded-xl border text-xs font-black"
                                                                :class="passengerBedTypes[activeModalSeat] === 'single' ?
                                                                    'bg-indigo-600 text-white' : 'bg-white'">سرير
                                                                مفرد</button>
                                                            <button type="button"
                                                                @click="passengerBedTypes[activeModalSeat] = 'double'"
                                                                class="py-2 rounded-xl border text-xs font-black"
                                                                :class="passengerBedTypes[activeModalSeat] === 'double' ?
                                                                    'bg-indigo-600 text-white' : 'bg-white'">سرير
                                                                مزدوج</button>
                                                        </div>
                                                        <label class="text-[11px] font-bold text-slate-600 block">عدد
                                                            الأسرّة الإضافية (حتى
                                                            {{ (int) ($max_extra_beds ?? 1) }})</label>
                                                        <input type="number" min="0" :max="maxExtraBeds"
                                                            x-model.number="passengerExtraBeds[activeModalSeat]"
                                                            @change="passengerExtraBeds[activeModalSeat] = Math.min(maxExtraBeds, Math.max(0, parseInt(passengerExtraBeds[activeModalSeat]) || 0))"
                                                            class="w-full text-xs border rounded-xl px-2 py-2">
                                                        <p class="text-[10px] text-slate-500">سعر السرير الإضافي: <span
                                                                x-text="extraBedPrice"></span> ر.س</p>
                                                    </div>

                                                    {{-- باقة الغرفة --}}
                                                    <template
                                                        x-if="isPrivateRoomKey(seatRoomAssignments[activeModalSeat]) && roomPackages[seatRoomAssignments[activeModalSeat]]">
                                                        <div
                                                            class="mt-2 p-3 bg-amber-50 rounded-xl border border-amber-200/80 space-y-2">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <span
                                                                    class="text-xs font-black text-amber-900 flex items-center gap-1.5"><span>🎁</span>
                                                                    باقة وجبات الغرفة (<span
                                                                        x-text="roomPackages[seatRoomAssignments[activeModalSeat]].name"></span>)
                                                                    <span class="font-mono text-emerald-700"
                                                                        x-text="'+' + (roomPackages[seatRoomAssignments[activeModalSeat]].price || 0) + ' ⃁'"></span></span>
                                                                <button type="button"
                                                                    @click="togglePackage(activeModalSeat)"
                                                                    class="px-2.5 py-1 rounded-lg text-[10px] font-black transition-all shrink-0"
                                                                    :class="seatPackageSelection[
                                                                        activeModalSeat] === 'package' ?
                                                                        'bg-amber-600 text-white shadow-sm' :
                                                                        'bg-white text-amber-800 border border-amber-300'">
                                                                    <span
                                                                        x-text="seatPackageSelection[activeModalSeat] === 'package' ? '✓ مفعلة' : 'تفعيل الباقة'"></span>
                                                                </button>
                                                            </div>
                                                            <div class="flex flex-wrap gap-2 pt-1 text-[11px] font-bold">
                                                                @foreach ($mealsMeta as $mk => $mm)
                                                                    <span
                                                                        class="px-2.5 py-1 rounded-lg border text-[10px] flex items-center gap-1"
                                                                        :class="roomPackages[seatRoomAssignments[
                                                                                activeModalSeat]]
                                                                            ?.meals?.{{ $mk }} ?
                                                                            'bg-emerald-100 border-emerald-300 text-emerald-800' :
                                                                            'bg-slate-100 border-slate-200 text-slate-400 line-through'">{{ $mm['icon'] }}
                                                                        {{ str_replace('وجبة ', '', $mm['label']) }}
                                                                        <span
                                                                            x-text="roomPackages[seatRoomAssignments[activeModalSeat]]?.meals?.{{ $mk }} ? '✓ (مشمول)' : '✕ (غير مشمول)'"></span></span>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>

                                            {{-- ===== الخطوة 3: الإضافات ===== --}}
                                            <div x-show="activeTab === 'extras'"
                                                class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">

                                                {{-- وجبات الطعام --}}
                                                <div
                                                    class="bg-amber-50/40 rounded-2xl p-4 border border-amber-100 space-y-3">
                                                    <div class="flex items-center justify-between">
                                                        <div>
                                                            <h4
                                                                class="text-xs font-black text-amber-900 flex items-center gap-1.5">
                                                                🍽 وجبات الطعام</h4>
                                                            <p class="text-[10px] text-amber-600 font-bold mt-0.5">تُقفل
                                                                الخيارات عند تفعيل باقة الغرفة.</p>
                                                        </div>
                                                        <template
                                                            x-if="seatPackageSelection[activeModalSeat] === 'package'">
                                                            <span
                                                                class="px-2 py-0.5 bg-amber-200 text-amber-900 text-[9px] font-black rounded-md">مشمول
                                                                بالباقة</span>
                                                        </template>
                                                    </div>

                                                    @php $hasIndividualMeals = collect(['breakfast','lunch','dinner'])->contains(fn($k) => !empty($mealOptions['individual'][$k]['active'])); @endphp
                                                    @if (!$hasIndividualMeals)
                                                        <p class="text-[11px] font-bold text-slate-400 text-center py-2">لا
                                                            توجد وجبات متاحة لهذه الرحلة.</p>
                                                    @endif

                                                    <div class="space-y-2"
                                                        :class="seatPackageSelection[activeModalSeat] === 'package' ?
                                                            'opacity-80 pointer-events-none' : ''">
                                                        @foreach ($mealsMeta as $mk => $mm)
                                                            @if (!empty($mealOptions['individual'][$mk]['active']))
                                                                <label
                                                                    class="flex items-center justify-between p-2.5 bg-white rounded-xl border border-amber-100 hover:border-amber-300 transition-all cursor-pointer">
                                                                    <div class="flex items-center gap-2">
                                                                        <input type="checkbox"
                                                                            x-model="passengerMeals[activeModalSeat].{{ $mk }}"
                                                                            class="rounded text-amber-600 focus:ring-amber-500 w-4 h-4">
                                                                        <span
                                                                            class="text-xs font-bold text-slate-700">{{ $mm['icon'] }}
                                                                            {{ $mm['label'] }}</span>
                                                                    </div>
                                                                    <span class="text-[11px] font-black text-amber-600"
                                                                        x-text="getMealPrice(activeModalSeat, '{{ $mk }}') + ' ⃁'"></span>
                                                                </label>
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                </div>

                                                {{-- الخدمات الإضافية --}}
                                                <template x-if="extraServices.length > 0">
                                                    <div
                                                        class="bg-slate-50/80 rounded-2xl p-4 border border-slate-100 space-y-3">
                                                        <h4
                                                            class="text-xs font-black text-slate-800 flex items-center gap-2">
                                                            ✨ الخدمات الإضافية</h4>
                                                        <div class="grid grid-cols-1 gap-2">
                                                            <template x-for="(service, sIdx) in extraServices"
                                                                :key="sIdx">
                                                                <label
                                                                    class="flex items-start gap-2.5 p-2.5 bg-white rounded-xl border border-slate-200 hover:border-blue-300 transition-all cursor-pointer">
                                                                    <input type="checkbox"
                                                                        x-model="passengerServices[activeModalSeat][sIdx]"
                                                                        class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 w-4 h-4">
                                                                    <div class="flex-1 min-w-0">
                                                                        <div
                                                                            class="flex justify-between items-center gap-1">
                                                                            <span
                                                                                class="text-xs font-bold text-slate-800 truncate"
                                                                                x-text="service.name"></span>
                                                                            <span
                                                                                class="text-[11px] font-black text-emerald-600 font-mono shrink-0"
                                                                                x-text="(parseFloat(service.price) || 0).toLocaleString() + ' ⃁'"></span>
                                                                        </div>
                                                                        <p class="text-[10px] text-slate-400 font-medium leading-tight mt-0.5"
                                                                            x-text="service.description"></p>
                                                                    </div>
                                                                </label>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- مقاعد إضافية --}}
                                                @if ($trip->allow_to_add_seat)
                                                    <div x-data="{ enableExtraSeats: false }"
                                                        x-effect="enableExtraSeats = Boolean(passengerExtraSeats[activeModalSeat] && passengerExtraSeats[activeModalSeat].length > 0)"
                                                        class="md:col-span-2 bg-indigo-50/60 p-4 rounded-2xl border border-indigo-100 transition-all">

                                                        <label
                                                            class="flex items-center justify-between cursor-pointer select-none">
                                                            <div class="flex items-center gap-2">
                                                                <span>💺</span>
                                                                <span class="text-[11px] text-indigo-800 font-black">إضافة
                                                                    مقاعد إضافية لهذا المسافر (لتوسعة المساحة)</span>
                                                            </div>
                                                            <input type="checkbox" x-model="enableExtraSeats"
                                                                @change="if (!enableExtraSeats) disableExtraSeatsFor(activeModalSeat)"
                                                                class="text-indigo-600 rounded border-slate-300 w-4 h-4 focus:ring-indigo-500 cursor-pointer">
                                                        </label>

                                                        <div x-show="enableExtraSeats" x-transition
                                                            class="mt-3 pt-3 border-t border-indigo-100/80">
                                                            <p class="text-[10px] text-indigo-600 mb-3 font-bold">
                                                                اختر المقاعد الإضافية لتحديدها فوراً لهذا المسافر بدون وجبات
                                                                أو خدمات.</p>
                                                            <div
                                                                class="grid grid-cols-3 sm:grid-cols-5 gap-2 max-h-48 overflow-y-auto">
                                                                <template x-for="seat in getAvailableExtraSeats()"
                                                                    :key="seat">
                                                                    <label
                                                                        class="flex items-center gap-2 p-2 bg-white rounded-xl border border-indigo-100 cursor-pointer hover:border-indigo-300 transition-all">
                                                                        <input type="checkbox" :value="seat"
                                                                            :checked="passengerExtraSeats[activeModalSeat] &&
                                                                                passengerExtraSeats[activeModalSeat]
                                                                                .map(
                                                                                    Number).includes(Number(seat))"
                                                                            @change="toggleExtraSeat(Number(seat))"
                                                                            class="text-indigo-600 rounded border-slate-300 w-4 h-4 focus:ring-indigo-500">
                                                                        <span class="text-xs font-bold text-slate-700"
                                                                            x-text="'مقعد ' + seat"></span>
                                                                    </label>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- التذييل --}}
                                        <div
                                            class="p-3 bg-white border-t border-slate-100 shrink-0 flex items-center gap-2 flex-wrap">
                                            <button type="button" @click="cancelSeat(activeModalSeat)"
                                                title="إلغاء هذا المقعد"
                                                class="px-3 py-3 bg-rose-50 text-rose-700 border border-rose-200 rounded-xl font-black text-xs hover:bg-rose-100 transition-all active:scale-95">🗑</button>

                                            <button type="button" x-show="activeTab !== 'info'" @click="prevStep()"
                                                class="px-4 py-3 bg-slate-100 text-slate-700 rounded-xl font-black text-xs hover:bg-slate-200 transition-all active:scale-95">→
                                                السابق</button>

                                            <button type="button"
                                                x-show="activeTab !== 'extras' && isSeatComplete(activeModalSeat)"
                                                @click="saveSeat(false)"
                                                class="px-4 py-3 text-[11px] font-black text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-xl transition-all">
                                                ✓ حفظ وإغلاق
                                            </button>

                                            <button type="button" @click="nextStep()"
                                                class="flex-1 min-w-[160px] py-3 bg-indigo-600 text-white rounded-xl font-black text-xs shadow-md shadow-indigo-200 hover:bg-indigo-700 transition-all active:scale-95"
                                                x-text="activeTab === 'extras'
                                                    ? (nextIncompleteSeat() !== null ? 'حفظ والانتقال للراكب التالي ←' : 'حفظ وإغلاق ✓')
                                                    : 'التالي ←'"></button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ================= 3. نافذة بيانات المقعد المحجوز مسبقاً ================= --}}
                <div x-show="openBookedTicketModal"
                    class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
                    @click="openBookedTicketModal = false" style="display: none;">

                    <div class="bg-white border border-slate-100 shadow-2xl rounded-[2rem] p-6 max-w-md w-full flex flex-col text-right relative overflow-hidden"
                        @click.stop>

                        <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4 flex-shrink-0">
                            <h3 class="text-base font-black flex items-center gap-2 text-slate-900">
                                <span>🎫</span> بيانات الراكب للمقعد (<span x-text="activeBookedSeat"
                                    class="text-blue-600"></span>)
                            </h3>
                            <button type="button" @click="openBookedTicketModal = false"
                                class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-all text-xs font-bold">✕</button>
                        </div>

                        <div class="space-y-4">
                            <template x-if="activeSeat">
                                <div>
                                    {{-- مقعد مغلق --}}
                                    <template x-if="isBlockedSeat(activeSeat)">
                                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-6 text-center">
                                            <span class="text-4xl mb-3 block">🔒</span>
                                            <h4 class="text-sm font-black text-slate-700 mb-1">المقعد مغلق ومحجوز للوكالة
                                            </h4>
                                            <p class="text-[10px] text-slate-500 font-bold mb-4">هذا المقعد غير متاح
                                                للعملاء حالياً وتم حجبه.</p>
                                            <button type="button"
                                                @click="unlockSeat(activeSeat.booking_id, activeBookedSeat)"
                                                class="w-full py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-xs font-black hover:bg-emerald-100 transition-all shadow-sm flex justify-center items-center gap-1.5 active:scale-95">
                                                <span>🔓</span> فك القفل وإتاحة المقعد
                                            </button>
                                        </div>
                                    </template>

                                    {{-- مقعد لعميل --}}
                                    <template x-if="!isBlockedSeat(activeSeat)">
                                        <div class="space-y-3">

                                            {{-- العميل الأساسي --}}
                                            <template x-if="!activeSeat.is_extra_seat && !activeSeat.is_extra">
                                                <div
                                                    class="bg-indigo-50/50 p-4 rounded-2xl border border-indigo-100 flex items-center gap-4">
                                                    <template x-if="activeSeat.qr_code">
                                                        <div
                                                            class="shrink-0 bg-white p-1.5 rounded-xl border border-indigo-100 shadow-sm">
                                                            <img :src="activeSeat.qr_code"
                                                                class="w-16 h-16 object-cover rounded-lg" alt="QR Code">
                                                        </div>
                                                    </template>
                                                    <div class="flex-1 grid grid-cols-2 gap-3">
                                                        <div>
                                                            <span
                                                                class="text-[10px] font-bold text-slate-400 block mb-1">الاسم
                                                                الكامل</span>
                                                            <span class="text-xs font-black text-slate-800"
                                                                x-text="activeSeat.passenger_name || activeSeat.name || 'غير متوفر'"></span>
                                                        </div>
                                                        <div>
                                                            <span
                                                                class="text-[10px] font-bold text-slate-400 block mb-1">رقم
                                                                الهوية / الجواز</span>
                                                            <span class="text-xs font-black text-slate-800 font-mono"
                                                                x-text="activeSeat.passenger_national_id || activeSeat.identity || 'غير متوفر'"></span>
                                                        </div>
                                                        <div>
                                                            <span
                                                                class="text-[10px] font-bold text-slate-400 block mb-1">الجنس</span>
                                                            <span class="text-[11px] font-black text-slate-800"
                                                                x-text="(activeSeat.gender === 'female' || activeSeat.gender === 'أنثى') ? '👩 أنثى' : '👨 ذكر'"></span>
                                                        </div>
                                                        <div>
                                                            <span
                                                                class="text-[10px] font-bold text-slate-400 block mb-1">التسكين
                                                                / الغرفة</span>
                                                            <span
                                                                class="text-[11px] font-black text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100"
                                                                x-text="seatRoomLabel(activeSeat)"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            {{-- مقعد إضافي --}}
                                            <template x-if="activeSeat.is_extra_seat || activeSeat.is_extra">
                                                <div
                                                    class="bg-amber-50/60 p-4 rounded-2xl border border-amber-200 flex items-center gap-4">
                                                    <template x-if="activeSeat.qr_code">
                                                        <div
                                                            class="shrink-0 bg-white p-1.5 rounded-xl border border-amber-200 shadow-sm">
                                                            <img :src="activeSeat.qr_code"
                                                                class="w-16 h-16 object-cover rounded-lg" alt="QR Code">
                                                        </div>
                                                    </template>
                                                    <div class="flex-1">
                                                        <div class="flex items-center gap-1.5 mb-3">
                                                            <span class="text-amber-500 text-sm">🔗</span>
                                                            <span class="text-[10px] font-black text-amber-800">هذا المقعد
                                                                إضافي ومرتبط بالعميل الأساسي:</span>
                                                        </div>
                                                        <div class="grid grid-cols-2 gap-4">
                                                            <div>
                                                                <span
                                                                    class="text-[9px] font-bold text-amber-600/70 block mb-0.5">اسم
                                                                    العميل الأساسي</span>
                                                                <span class="text-[11px] font-black text-amber-900"
                                                                    x-text="activeSeat.parent_name || activeSeat.passenger_name || 'غير متوفر'"></span>
                                                            </div>
                                                            <div>
                                                                <span
                                                                    class="text-[9px] font-bold text-amber-600/70 block mb-0.5">هوية
                                                                    العميل الأساسي</span>
                                                                <span
                                                                    class="text-[11px] font-black text-amber-900 font-mono"
                                                                    x-text="activeSeat.parent_identity || activeSeat.passenger_national_id || 'غير متوفر'"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <div class="grid grid-cols-2 gap-3">
                                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                                    <span class="text-[10px] font-bold text-slate-400 block mb-1">رقم الحجز
                                                        المرجعي</span>
                                                    <span class="text-xs font-black text-slate-700 font-mono"
                                                        x-text="activeSeat.booking_id ? '#' + activeSeat.booking_id : 'غير متوفر'"></span>
                                                </div>
                                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                                    <span class="text-[10px] font-bold text-slate-400 block mb-1">حالة
                                                        الحجز / التذكرة</span>
                                                    <span class="text-[11px] font-black"
                                                        :class="(activeSeat.status === 'مؤكد' || activeSeat
                                                            .status === 'confirmed') ? 'text-emerald-600' :
                                                        'text-slate-700'"
                                                        x-text="seatStatusLabel(activeSeat)"></span>
                                                </div>
                                            </div>

                                            {{-- العمليات --}}
                                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <button type="button" @click="changeSeatNumber(activeBookedSeat)"
                                                        class="py-2.5 px-3 rounded-xl border text-xs font-black transition-all flex items-center justify-center gap-1.5 bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100 shadow-sm active:scale-95">
                                                        <span>🪑</span><span>تغيير رقم المقعد</span>
                                                    </button>

                                                    <button type="button"
                                                        @click="deleteBookedSeat(activeSeat.id, activeBookedSeat)"
                                                        class="py-2.5 px-3 bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 rounded-xl text-xs font-black transition-all flex items-center justify-center gap-1.5 shadow-sm active:scale-95">
                                                        <span>🗑️</span> حذف المقعد
                                                    </button>
                                                </div>

                                                <template x-if="activeSeat.booking_id">
                                                    <a :href="`/agency/bookings?id=${activeSeat.booking_id}`"
                                                        class="w-full py-2.5 bg-blue-600 text-white rounded-xl text-xs font-black hover:bg-blue-700 transition-all text-center shadow-md shadow-blue-200 active:scale-95 flex items-center justify-center gap-1.5">
                                                        <span>🧾</span> الانتقال لإدارة الحجوزات
                                                    </a>
                                                </template>
                                            </div>

                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ================= 4. نافذة تغيير رقم المقعد ================= --}}
                <div x-show="openChangeSeatModal"
                    class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
                    @click="openChangeSeatModal = false" x-cloak style="display: none;">

                    <div class="bg-white border border-slate-100 shadow-2xl rounded-3xl p-6 max-w-md w-full text-right relative"
                        @click.stop>

                        <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                            <h3 class="text-lg font-black text-slate-900 flex items-center gap-2"><span>🔄</span> تغيير رقم
                                المقعد</h3>
                            <button @click="openChangeSeatModal = false" type="button"
                                class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-100 transition-colors">✕</button>
                        </div>

                        <div class="space-y-4">
                            <p class="text-sm text-slate-600 font-bold">
                                المقعد الحالي: <span class="text-blue-600 font-black"
                                    x-text="seatToMove.currentNum"></span>
                            </p>
                            <div>
                                <label for="target_seat_input" class="text-[11px] text-slate-500 font-bold mb-1 block">رقم
                                    المقعد الجديد المستهدف
                                    *</label>
                                <input id="target_seat_input" type="number" min="1" x-model="targetSeatNumber"
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-xl px-3 py-2 text-sm font-bold outline-none"
                                    placeholder="أدخل رقم المقعد الجديد">
                            </div>
                        </div>

                        <div class="mt-6 flex gap-3">
                            <button type="button" @click="submitChangeSeat()"
                                :disabled="isSubmitting || !targetSeatNumber"
                                class="flex-1 py-2.5 bg-blue-600 text-white rounded-xl font-black text-sm shadow-md hover:bg-blue-700 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                                <span x-show="!isSubmitting">حفظ التغيير</span>
                                <span x-show="isSubmitting">جاري الحفظ...</span>
                            </button>
                            <button @click="openChangeSeatModal = false" type="button"
                                class="flex-1 py-2.5 bg-slate-100 text-slate-700 rounded-xl font-black text-sm hover:bg-slate-200 transition-all">إلغاء</button>
                        </div>
                    </div>
                </div>

            </div>
        @endif
    </div>
@endsection
