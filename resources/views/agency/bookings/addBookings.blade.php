@extends('layouts.agency')

@section('content')
    {{-- كل حالة الصفحة داخل مكوّن Alpine واحد (bookingManager) لتفادي مشاكل النطاقات المتداخلة --}}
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

                {{-- شريط البحث والفلترة --}}
                <div class="bg-white p-4 rounded-3xl border border-slate-100 shadow-sm">
                    <form action="{{ route('agency.bookings.index') }}" method="GET"
                        class="flex flex-col md:flex-row gap-3 items-center justify-between">
                        @if (request('selected_trip_id'))
                            <input type="hidden" name="selected_trip_id" value="{{ request('selected_trip_id') }}">
                        @endif

                        <div class="relative w-full md:w-96">
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="ابحث عن رحلة باسمها أو رقم التعريف (#)..."
                                class="w-full pr-10 pl-4 py-2.5 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold text-slate-700 focus:outline-none focus:border-blue-500 transition-all">
                            <span class="absolute right-3.5 top-2.5 text-slate-400 text-sm">🔍</span>
                        </div>

                        <div class="flex items-center gap-2 w-full md:w-auto">
                            <button type="submit"
                                class="px-5 py-2.5 bg-blue-600 text-white font-bold text-xs rounded-2xl hover:bg-blue-700 transition-all shadow-sm active:scale-95">
                                بحث
                            </button>
                            @if (request('search'))
                                <a href="{{ route('agency.trips.index', request()->only('selected_trip_id')) }}"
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

                            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-xs font-mono font-black text-slate-400 bg-slate-100 px-2.5 py-1 rounded-xl">#{{ $t->id }}</span>
                                    @if ($t->transport_type === 'flight')
                                        <span
                                            class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-50 border border-indigo-100 text-indigo-600 rounded-full text-[11px] font-black">✈️ طيران</span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-3 py-1 bg-amber-50 border border-amber-100 text-amber-600 rounded-full text-[11px] font-black">🚌 حافلة برية</span>
                                    @endif
                                </div>

                                @if ($t->status === 'completed' || $t->status === 'تمت الرحلة')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-blue-50 text-blue-600 border border-blue-100">● تمت الرحلة</span>
                                @elseif ($t->status === 'active')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">● في الطريق</span>
                                @elseif ($t->status === 'approved')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">● معتمدة</span>
                                @elseif($t->status === 'pending' || $t->status === 'published')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-amber-50 text-amber-600 border border-amber-100">● قيد المراجعة</span>
                                @elseif($t->status === 'draft')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-slate-100 text-slate-600 border border-slate-200">● مسودة</span>
                                @elseif($t->status === 'cancellation_requested')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-orange-50 text-orange-600 border border-orange-100">● تم طلب إلغاء الرحلة</span>
                                @elseif($t->status === 'cancelled')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-600 border border-rose-100">● ملغاة</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-black bg-rose-50 text-rose-600 border border-rose-100">● مرفوضة</span>
                                @endif
                            </div>

                            <div class="space-y-2">
                                <h4 class="text-base font-black text-slate-800 leading-snug">{{ $t->title }}</h4>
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

                            <div class="grid grid-cols-2 gap-2 text-xs font-bold text-slate-600 bg-slate-50/50 p-3 rounded-2xl">
                                <div>
                                    <span class="text-[10px] text-slate-400 block mb-0.5">تاريخ المغادرة</span>
                                    <span>📅 {{ $t->date }}</span>
                                    <span class="text-[10px] text-slate-400 block font-mono font-normal mt-0.5">{{ $t->departure_at }}</span>
                                </div>
                                <div class="border-r border-slate-200/60 pr-2">
                                    <span class="text-[10px] text-slate-400 block mb-0.5">المدة / السعر</span>
                                    <span>⏱️ {{ $t->days }} أيام</span>
                                    <span class="text-[11px] text-emerald-600 font-black block mt-0.5">{{ number_format($t->price, 2) }} ⃁</span>
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <div class="flex justify-between items-center text-xs font-bold">
                                    <span class="text-slate-400">المقاعد المحجوزة:</span>
                                    <span class="text-slate-800 font-black font-mono">{{ $bookedSeatsCount }} / {{ $t->total_seats }}</span>
                                </div>
                                <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="bg-blue-600 h-full rounded-full transition-all duration-300" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>

                            <div class="pt-2">
                                @if ($t->transport_type == 'bus' || $t->transport_type == 'flight')
                                    <a href="{{ route('agency.addbookings', array_merge(request()->query(), ['selected_trip_id' => $t->id])) }}"
                                        class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-2xl font-black text-xs transition-all shadow-md shadow-blue-100 flex items-center justify-center gap-2 active:scale-95">
                                        <span>🎫</span> إدارة وحجز المسافرين
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full bg-white rounded-3xl p-12 text-center text-slate-400 font-bold border border-slate-100">
                            <div class="text-4xl mb-3">📭</div>
                            <p class="text-sm">لا توجد أي رحلات مسجلة مطابقة للبحث حالياً.</p>
                        </div>
                    @endforelse
                </div>

                @if ($trips->hasPages())
                    <div class="bg-white p-4 rounded-3xl border border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                        <div class="text-xs text-slate-500 font-bold">
                            عرض من {{ $trips->firstItem() ?? 0 }} إلى {{ $trips->lastItem() ?? 0 }} من إجمالي {{ $trips->total() }} رحلة
                        </div>
                        <div>{{ $trips->links() }}</div>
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
                        '...SS', 'SS.SS', 'SS.SS', 'SS.SS', 'SS.SS', 'SS.SS', 'SS.SS',
                        'SS...', 'SS...', 'SS...', 'SS.SS', 'SS.SS', 'SS.SS', 'SSSSS',
                    ];
                }

                $halfSeats = isset($trip->split_boundary) && $trip->split_boundary > 0 ? (int) $trip->split_boundary : 28;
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
                    : (json_decode($trip->room_options, true) ?: []);
                $mealOptions = is_array($trip->meal_options)
                    ? $trip->meal_options
                    : (json_decode($trip->meal_options, true) ?: []);
                $extraServicesData = is_array($trip->extra_services)
                    ? $trip->extra_services
                    : (json_decode($trip->extra_services, true) ?: []);
                $extraServicesData = array_values($extraServicesData);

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

                $mealPricesJs = [];
                foreach (['breakfast', 'lunch', 'dinner'] as $mk) {
                    $mealPricesJs[$mk] = !empty($mealOptions['individual'][$mk]['active'])
                        ? (float) ($mealOptions['individual'][$mk]['price'] ?? 0)
                        : 0;
                }

                $mealsMeta = [
                    'breakfast' => ['icon' => '🍳', 'label' => 'إفطار'],
                    'lunch' => ['icon' => '🍗', 'label' => 'غداء'],
                    'dinner' => ['icon' => '🍔', 'label' => 'عشاء'],
                ];

                $hasVisibleRooms = collect($roomPricesJs)->contains(fn($p) => $p > 0);
                $hasExtrasTab = $trip->allow_to_add_seat || count($extraServicesData) > 0;

                // الجنسيات تُرسم من السيرفر مرة واحدة (أخف بكثير من x-for) والسعودية أولاً
                $nationalitiesList = collect($nationalities ?? [])
                    ->values()
                    ->sortBy(fn($n) => data_get($n, 'code') === 'SA' ? 0 : 1)
                    ->values();
            @endphp

            <script>
                document.addEventListener('alpine:init', () => {

                    Alpine.data('bookingManager', () => ({

                        // ===== حالة الواجهة =====
                        openBusModal: new URLSearchParams(window.location.search).has('selected_trip_id'),
                        activeSeatZone: 'any',
                        openPassengerModal: false,
                        activeModalSeat: null,
                        modalTab: 'passenger',
                        showErrors: false,
                        docOpen: false,
                        lockOpen: false,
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
                        autoSplit: @json($isAutoSplit),
                        halfSeats: {{ (int) $halfSeats }},
                        lookupUrl: @json(route('agency.passengers.lookup')),
                        companionStoreUrl: @json(route('agency.companions.store')),
                        discountUrl: @json(route('agency.discount.preview')),
                        extraServices: @json($extraServicesData),
                        allSeatsArray: Array.from({
                            length: {{ (int) ($trip->total_seats ?? 45) }}
                        }, (_, i) => i + 1),
                        bookedSeatsDetails: @json((object) ($booked_seats_details ?? [])),
                        bookedIds: [],
                        allowsSharedRooms: @json((bool) $trip->allows_shared_rooms),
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

                        // ===== العميل المسجل / التابعون =====
                        lookupLoading: false,
                        lookupMessage: '',
                        lookupOk: null,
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
                            // هويات الركاب المسجلين مسبقاً في الرحلة (لمنع التكرار قبل الإرسال)
                            this.bookedIds = Object.values(this.bookedSeatsDetails)
                                .map(s => String(s.passenger_national_id || s.identity || ''))
                                .filter(x => x && x !== '0000000000');

                            this.$watch('roomQuantities', () => this.reconcileRoomAssignments());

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
                            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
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

                        // الغرف تُحسب مرة واحدة: عدد الغرف × سعر الغرفة
                        roomsTotal() {
                            return this.roomKeys.reduce((s, k) =>
                                s + (parseInt(this.roomQuantities[k]) || 0) * this.getRoomPrice(k), 0);
                        },

                        // المشارك يدفع سعر الغرفة المشتركة، الإضافي سعر المقعد، وراكب الغرفة الخاصة 0 (غرفته في roomsTotal)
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

                                if (this.isPrivateRoomKey(a) && this.seatPackageSelection[seat] === 'package' && this.roomPackages[a]) {
                                    total += this.roomPackages[a].price || 0;
                                } else if (this.passengerMeals[seat]) {
                                    ['breakfast', 'lunch', 'dinner'].forEach(m => {
                                        if (this.passengerMeals[seat][m]) total += this.getMealPrice(seat, m);
                                    });
                                }

                                if (this.passengerServices[seat]) {
                                    this.extraServices.forEach((srv, idx) => {
                                        if (this.passengerServices[seat][idx]) total += parseFloat(srv.price) || 0;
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
                                const q = Math.min(Number(this.passengerExtraBeds[seat]) || 0, this.maxExtraBeds);
                                return s + q * this.extraBedPrice;
                            }, 0);
                        },
                        grossTotal() {
                            return Number(this.calculateBaseTotal()) + this.customServicesTotal() + this.extraBedsTotal();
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
                            if (prev !== value && this.seatPackageSelection[seat] === 'package') {
                                this.seatPackageSelection[seat] = 'custom';
                                this.resetMeals(seat);
                            }
                        },
                        startPrivateRoom() {
                            const cur = this.seatRoomAssignments[this.activeModalSeat];
                            if (cur === 'shared' || cur === 'blocked') this.setAssignment(this.activeModalSeat, '');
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
                        toggleMeal(seat, meal) {
                            if (this.seatPackageSelection[seat] === 'package') return;
                            if (!this.passengerMeals[seat]) this.resetMeals(seat);
                            this.passengerMeals[seat][meal] = !this.passengerMeals[seat][meal];
                        },
                        toggleService(seat, idx) {
                            if (!this.passengerServices[seat]) this.passengerServices[seat] = {};
                            this.passengerServices[seat][idx] = !this.passengerServices[seat][idx];
                        },
                        changeExtraBeds(seat, delta) {
                            const cur = Number(this.passengerExtraBeds[seat]) || 0;
                            this.passengerExtraBeds[seat] = Math.min(this.maxExtraBeds, Math.max(0, cur + delta));
                        },
                        reconcileRoomAssignments() {
                            this.roomKeys.forEach(key => {
                                const cap = (this.roomCapacities[key] || 1) * (parseInt(this.roomQuantities[key]) || 0);
                                Object.keys(this.seatRoomAssignments)
                                    .filter(s => this.seatRoomAssignments[s] === key)
                                    .slice(cap)
                                    .forEach(s => this.setAssignment(s, this.allowsSharedRooms ? 'shared' : ''));
                            });
                        },
                        getAssignedCount(roomKey) {
                            return this.selectedSeats.filter(s => this.seatRoomAssignments[s] === roomKey).length;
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

                        // ================= التحقق (مصدر واحد للحقيقة) =================
                        zoneOf(n) {
                            return this.autoSplit ? (Number(n) > this.halfSeats ? 'female' : 'male') : 'any';
                        },
                        isExtraSeat(s) {
                            return this.seatRoomAssignments[s] === 'additional';
                        },
                        mainSeats() {
                            return this.selectedSeats.map(Number).filter(s => !this.isExtraSeat(s)).sort((a, b) => a - b);
                        },
                        hasData(seat) {
                            return String(this.passengerNames[seat] || '').trim() !== '' || String(this.passengerIds[seat] || '') !== '';
                        },
                        seatErrors(seat) {
                            const e = {};
                            if (this.isExtraSeat(seat)) return e;

                            const name = String(this.passengerNames[seat] || '').trim();
                            const id = String(this.passengerIds[seat] || '');

                            if (name.length < 3) e.name = 'أدخل الاسم الكامل للمسافر (3 أحرف على الأقل).';
                            else if (/[0-9]/.test(name)) e.name = 'الاسم لا يجب أن يحتوي على أرقام.';

                            if (!/^[0-9]{10}$/.test(id)) {
                                e.id = 'رقم الهوية / الإقامة يجب أن يكون 10 أرقام.';
                            } else if (this.bookedIds.includes(id)) {
                                e.id = 'هذا الراكب مسجل مسبقاً في كشف هذه الرحلة.';
                            } else {
                                const dup = this.mainSeats().find(s => s !== Number(seat) && String(this.passengerIds[s] || '') === id);
                                if (dup) e.id = 'رقم الهوية مكرر مع راكب المقعد ' + dup + ' في هذا الحجز.';
                            }

                            const dob = this.passengerBirthDates[seat];
                            if (dob && new Date(dob) >= new Date(new Date().toDateString())) {
                                e.dob = 'تاريخ الميلاد لا يمكن أن يكون اليوم أو في المستقبل.';
                            }

                            const v = this.seatRoomAssignments[seat];
                            if (v === 'shared') {
                                if (!this.sharedRoomTypes[seat]) e.housing = 'اختر نوع الغرفة المشتركة.';
                            } else if (!this.isPrivateRoomKey(v)) {
                                e.housing = 'اختر السكن: غرفة مشتركة أو غرفة محجوزة.';
                            }
                            return e;
                        },
                        get modalErrors() {
                            return this.activeModalSeat ? this.seatErrors(this.activeModalSeat) : {};
                        },
                        seatValid(seat) {
                            return Object.keys(this.seatErrors(seat)).length === 0;
                        },
                        invalidSeats() {
                            return this.mainSeats().filter(s => !this.seatValid(s));
                        },
                        tabOfErrors(e) {
                            return (e.name || e.id || e.dob) ? 'passenger' : 'housing';
                        },

                        // التالي / حفظ في النافذة
                        nextOrSave() {
                            const e = this.modalErrors;
                            if (this.modalTab === 'passenger') {
                                if (e.name || e.id || e.dob) {
                                    this.showErrors = true;
                                    return;
                                }
                                this.modalTab = 'housing';
                                return;
                            }
                            if (Object.keys(e).length) {
                                this.showErrors = true;
                                this.modalTab = this.tabOfErrors(e);
                                return;
                            }
                            this.openPassengerModal = false;
                        },

                        // ================= المقاعد =================
                        initModalSeat(seatId) {
                            if (!this.passengerMeals[seatId]) this.resetMeals(seatId);
                            if (typeof this.passengerNames[seatId] === 'undefined') this.passengerNames[seatId] = '';
                            if (typeof this.passengerIds[seatId] === 'undefined') this.passengerIds[seatId] = '';
                            if (!this.passengerGenders[seatId]) this.passengerGenders[seatId] = 'male';
                            if (typeof this.seatRoomAssignments[seatId] === 'undefined' || this.seatRoomAssignments[seatId] === null) {
                                this.seatRoomAssignments[seatId] = this.allowsSharedRooms ? 'shared' : '';
                            }
                            if (!this.seatPackageSelection[seatId]) this.seatPackageSelection[seatId] = 'custom';
                            if (!this.passengerServices[seatId]) this.passengerServices[seatId] = {};
                            if (!this.passengerExtraSeats[seatId]) this.passengerExtraSeats[seatId] = [];
                            if (typeof this.passengerNationalities[seatId] === 'undefined') this.passengerNationalities[seatId] = 'SA';
                            if (typeof this.passengerIdentityVersions[seatId] === 'undefined') this.passengerIdentityVersions[seatId] = '';
                            if (typeof this.passengerIssuePlaces[seatId] === 'undefined') this.passengerIssuePlaces[seatId] = '';
                            if (typeof this.passengerExpiryDates[seatId] === 'undefined') this.passengerExpiryDates[seatId] = '';
                            if (typeof this.passengerBirthDates[seatId] === 'undefined') this.passengerBirthDates[seatId] = '';
                            if (typeof this.passengerCompanionIds[seatId] === 'undefined') this.passengerCompanionIds[seatId] = '';
                            if (typeof this.passengerBedTypes[seatId] === 'undefined') this.passengerBedTypes[seatId] = '';
                            if (typeof this.passengerExtraBeds[seatId] === 'undefined') this.passengerExtraBeds[seatId] = 0;
                        },

                        clearSeatData(seat) {
                            [
                                this.passengerMeals, this.passengerServices, this.seatRoomAssignments,
                                this.seatPackageSelection, this.passengerNames, this.passengerIds,
                                this.passengerGenders, this.passengerNationalities, this.passengerIdentityVersions,
                                this.passengerIssuePlaces, this.passengerExpiryDates, this.passengerBirthDates,
                                this.passengerCompanionIds, this.passengerBedTypes, this.passengerExtraBeds,
                                this.sharedRoomTypes, this.passengerData, this.passengerExtraSeats
                            ].forEach(map => {
                                delete map[seat];
                            });
                        },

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
                            this.lookupMessage = '';
                            this.lookupOk = null;
                            this.companionOpen = false;
                            this.companionList = [];
                            this.ownerUserId = null;
                            this.showErrors = false;
                        },

                        openSeat(seatId, zone = null, tab = 'passenger', showErr = false) {
                            const n = Number(seatId);
                            if (!this.isSelected(n)) this.toggleSeat(n);
                            this.activeModalSeat = n;
                            this.initModalSeat(n);
                            this.activeSeatZone = zone || this.zoneOf(n);
                            if (this.activeSeatZone === 'female' || this.activeSeatZone === 'male') {
                                this.passengerGenders[n] = this.activeSeatZone;
                            }
                            this.lookupMessage = '';
                            this.lookupOk = null;
                            this.companionOpen = false;
                            this.companionList = [];
                            this.ownerUserId = null;
                            this.docOpen = false;
                            this.lockOpen = false;
                            this.modalTab = tab;
                            this.showErrors = showErr;
                            this.openPassengerModal = true;
                        },

                        isSelected(seatId) {
                            return this.selectedSeats.some(id => Number(id) === Number(seatId));
                        },

                        toggleSeat(seatId) {
                            const seatNum = Number(seatId);

                            if (this.isSelected(seatNum)) {
                                (this.passengerExtraSeats[seatNum] || []).forEach(extra => {
                                    const extraNum = Number(extra);
                                    this.selectedSeats = this.selectedSeats.filter(s => Number(s) !== extraNum);
                                    this.clearSeatData(extraNum);
                                });

                                this.selectedSeats = this.selectedSeats.filter(id => Number(id) !== seatNum);

                                for (let parentSeat in this.passengerExtraSeats) {
                                    if (Array.isArray(this.passengerExtraSeats[parentSeat])) {
                                        this.passengerExtraSeats[parentSeat] = this.passengerExtraSeats[parentSeat]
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
                            const isActive = Number(this.activeModalSeat) === n;
                            if (!seat || !this.isSelected(n)) {
                                if (isActive) this.openPassengerModal = false;
                                return;
                            }
                            if (this.hasData(n) && !confirm('سيتم حذف بيانات هذا الراكب وإلغاء المقعد. متابعة؟')) return;
                            this.toggleSeat(n);
                            if (isActive) {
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

                        extraSeatsOf(seat) {
                            return (this.passengerExtraSeats[seat] || []).map(Number);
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

                        // ================= العميل المسجل / التابعون =================
                        setLookup(msg, ok) {
                            this.lookupMessage = msg;
                            this.lookupOk = ok;
                        },
                        isIdentityExpired(seat) {
                            const d = this.passengerExpiryDates[seat];
                            return d && new Date(d) < new Date(new Date().toDateString());
                        },

                        onIdInput(ev) {
                            const seat = this.activeModalSeat;
                            const v = ev.target.value.replace(/\D/g, '').slice(0, 10);
                            ev.target.value = v;
                            this.passengerIds[seat] = v;
                            // عند اكتمال 10 أرقام نبحث تلقائياً (دون الكتابة فوق اسم أُدخل يدوياً)
                            if (v.length === 10) this.lookupCurrentPassenger(false);
                        },

                        async lookupCurrentPassenger(manual = false) {
                            const seat = this.activeModalSeat;
                            if (!seat) return;

                            const id = String(this.passengerIds[seat] || '').replace(/\D/g, '');
                            if (id.length < 8) {
                                if (manual) this.setLookup('اكتب رقم الهوية أولاً ثم اضغط بحث.', false);
                                return;
                            }
                            if (!manual && (this.passengerNames[seat] || '').trim() !== '') return;

                            this.lookupLoading = true;
                            if (manual) this.setLookup('جاري البحث...', null);
                            try {
                                const res = await fetch(`${this.lookupUrl}?national_id=${encodeURIComponent(id)}`, {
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
                                    if (manual) this.setLookup('لا يوجد عميل مسجل بهذه الهوية. أكمل البيانات يدوياً.', false);
                                    return;
                                }
                                if (this.applyPersonToSeat(seat, src, data.user?.id ? null : src.id)) {
                                    this.setLookup('✓ تمت تعبئة البيانات من: ' + (src.name || 'العميل المسجل'), true);
                                }
                            } catch (e) {
                                this.setLookup('تعذر الاتصال بالخادم للبحث عن العميل.', false);
                            } finally {
                                this.lookupLoading = false;
                            }
                        },

                        applyPersonToSeat(seat, person, companionId = null) {
                            const zone = this.activeSeatZone;
                            if (zone !== 'any' && person.gender && person.gender !== zone) {
                                this.setLookup('جنس هذا العميل لا يطابق قسم المقعد (' + (zone === 'female' ? 'نساء' : 'رجال') + '). اختر مقعداً في القسم المناسب.', false);
                                return false;
                            }
                            this.passengerNames[seat] = person.name || this.passengerNames[seat];
                            this.passengerIds[seat] = person.national_id || this.passengerIds[seat];
                            this.passengerGenders[seat] = person.gender || this.passengerGenders[seat];
                            if (person.birth_date) this.passengerBirthDates[seat] = person.birth_date;
                            if (person.nationality_code) this.passengerNationalities[seat] = person.nationality_code;
                            if (person.identity_version) this.passengerIdentityVersions[seat] = person.identity_version;
                            if (person.identity_issue_place) this.passengerIssuePlaces[seat] = person.identity_issue_place;
                            if (person.identity_expiry_date) this.passengerExpiryDates[seat] = person.identity_expiry_date;
                            this.passengerCompanionIds[seat] = companionId || '';
                            return true;
                        },

                        companionAlreadyUsed(id, exceptSeat = null) {
                            return Object.entries(this.passengerCompanionIds).some(([s, v]) =>
                                String(v) === String(id) && String(v) !== '' && Number(s) !== Number(exceptSeat) && this.isSelected(s));
                        },

                        applyCompanion(c) {
                            if (this.companionAlreadyUsed(c.id, this.activeModalSeat)) {
                                alert('هذا التابع مضاف بالفعل إلى الحجز.');
                                return;
                            }
                            if (this.applyPersonToSeat(this.activeModalSeat, c, c.id)) {
                                this.setLookup('✓ تمت تعبئة بيانات التابع: ' + c.name, true);
                                this.companionOpen = false;
                            }
                        },

                        async createCompanion() {
                            if (!this.newCompanion.name || !this.newCompanion.national_id) {
                                alert('أدخل اسم التابع ورقم الهوية.');
                                return;
                            }
                            if (!this.ownerUserId) {
                                alert('ابحث عن العميل المسجل أولاً بكتابة هويته، ثم أنشئ التابع.');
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
                                    alert(data.message || 'تعذر إنشاء التابع');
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
                                alert('تعذر إنشاء التابع');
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
                                        if (this.passengerServices[s][idx]) summary.push(srv.name + ' (مـ' + s + ')');
                                    });
                                }
                            });
                            return summary.length ? summary.join(' - ') : 'لا يوجد خدمات إضافية';
                        },
                        getMealsSummary() {
                            const summary = [];
                            this.selectedSeats.forEach(s => {
                                const rType = this.seatRoomAssignments[s];
                                if (this.isPrivateRoomKey(rType) && this.seatPackageSelection[s] === 'package') {
                                    summary.push('باقة ' + (this.roomPackages[rType]?.name || rType) + ' (مـ' + s + ')');
                                } else if (this.passengerMeals[s]) {
                                    if (this.passengerMeals[s].breakfast) summary.push('فطور (مـ' + s + ')');
                                    if (this.passengerMeals[s].lunch) summary.push('غداء (مـ' + s + ')');
                                    if (this.passengerMeals[s].dinner) summary.push('عشاء (مـ' + s + ')');
                                }
                            });
                            return summary.length ? summary.join(' - ') : 'لا يوجد وجبات محددة';
                        },

                        // ================= تذاكر المقاعد المحجوزة =================
                        get activeSeat() {
                            return this.activeBookedSeat ? (this.bookedSeatsDetails[this.activeBookedSeat] || null) : null;
                        },
                        isBlockedSeat(s) {
                            return !!s && (['blocked', 'closed'].includes(s.assignment) || String(s.name || '').includes('مغلق'));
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
                            if (s.assignment === 'shared' || rt === 'shared' || rt.includes('مشترك') || rt.includes('مشاركة')) {
                                return 'مشارك' + (s.shared_room_type ? ' (' + (names[s.shared_room_type] || s.shared_room_type) + ')' : '');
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
                            const seatObj = this.bookedSeatsDetails[rawSeat] || this.bookedSeatsDetails[cleanKey];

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
                            if (!confirm(`هل أنت متأكد من حذف المقعد رقم (${seatNumber})؟ سيتم خصم قيمته من الحجز.`)) return;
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
                            if (!confirm('هل أنت متأكد من إلغاء قفل هذا المقعد وإعادة إتاحته للجميع؟')) return;
                            try {
                                const response = await fetch(`/agency/bookings/release-locked/${targetId}`, {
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
                            const fail = (msg, seat = null, tab = 'passenger') => {
                                e.preventDefault();
                                if (seat !== null) this.openSeat(seat, null, tab, true);
                                setTimeout(() => alert(msg), 60);
                                return false;
                            };

                            if (this.isBooking) {
                                e.preventDefault();
                                return false;
                            }
                            if (this.selectedSeats.length === 0) return fail('اختر مقعداً واحداً على الأقل.');
                            if (!/^[0-9]{10}$/.test(this.customerPhone)) return fail('أدخل رقم هاتف العميل (10 أرقام).');

                            const selectedSeatsNums = this.selectedSeats.map(Number).sort((a, b) => a - b);

                            // المقاعد الإضافية
                            const cleanExtraSeatsMap = {};
                            const allExtraSeats = [];
                            for (const mainSeat in this.passengerExtraSeats) {
                                const mainSeatNum = Number(mainSeat);
                                if (selectedSeatsNums.includes(mainSeatNum) && Array.isArray(this.passengerExtraSeats[mainSeat])) {
                                    const validExtras = this.passengerExtraSeats[mainSeat].map(Number)
                                        .filter(n => selectedSeatsNums.includes(n));
                                    if (validExtras.length > 0) {
                                        cleanExtraSeatsMap[mainSeatNum] = validExtras;
                                        allExtraSeats.push(...validExtras);
                                    }
                                }
                            }
                            const mainSeatsOnly = selectedSeatsNums.filter(s => !allExtraSeats.includes(s));

                            // التحقق من كل راكب (نفس قواعد النافذة)
                            for (const s of mainSeatsOnly) {
                                const errs = this.seatErrors(s);
                                const keys = Object.keys(errs);
                                if (keys.length) {
                                    return fail('المقعد ' + s + ': ' + errs[keys[0]], s, this.tabOfErrors(errs));
                                }
                            }

                            // الخدمات المخصصة
                            for (const svc of this.customServices) {
                                const hasName = (svc.name || '').trim() !== '';
                                if (!hasName && (Number(svc.unit_price) || 0) > 0) return fail('أدخل اسم الخدمة المخصصة التي لها سعر.');
                                if (hasName && ((Number(svc.quantity) || 0) <= 0 || (Number(svc.unit_price) || 0) < 0)) {
                                    return fail('الخدمة المخصصة «' + svc.name + '»: الكمية والسعر يجب أن يكونا موجبين.');
                                }
                            }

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

                            const sharedOut = {};
                            selectedSeatsNums.forEach(s => {
                                if (this.seatRoomAssignments[s] === 'shared') sharedOut[s] = this.sharedRoomTypes[s];
                            });
                            this.$refs.inputSharedRoomTypes.value = JSON.stringify(sharedOut);

                            this.$refs.inputPassengerNames.value = mainSeatsOnly.map(s => String(this.passengerNames[s]).trim().replace(/,/g, ' ')).join(',');
                            this.$refs.inputPassengerIds.value = mainSeatsOnly.map(s => this.passengerIds[s]).join(',');
                            this.$refs.inputPassengerGenders.value = mainSeatsOnly.map(s => this.passengerGenders[s] || 'male').join(',');

                            this.$refs.inputRoomQuantities.value = JSON.stringify(this.roomQuantities);
                            this.$refs.inputRoomAssignments.value = JSON.stringify(pick(this.seatRoomAssignments));
                            this.$refs.inputPassengerMeals.value = JSON.stringify(pick(this.passengerMeals));
                            this.$refs.inputPackageSelections.value = JSON.stringify(pick(this.seatPackageSelection));

                            const servicesOut = {};
                            mainSeatsOnly.forEach(s => {
                                const chosen = [];
                                this.extraServices.forEach((srv, idx) => {
                                    if (this.passengerServices[s] && this.passengerServices[s][idx]) chosen.push(idx);
                                });
                                if (chosen.length) servicesOut[s] = chosen;
                            });
                            this.$refs.inputPassengerServices.value = JSON.stringify(servicesOut);

                            this.$refs.inputParentSeats.value = JSON.stringify(cleanExtraSeatsMap);
                            this.$refs.inputPayments.value = JSON.stringify(this.payments);

                            const profiles = {};
                            const beds = {};
                            const extraBeds = {};
                            for (const seat of mainSeatsOnly) {
                                const isPrivate = this.isPrivateRoomKey(this.seatRoomAssignments[seat]);
                                const qty = isPrivate ? Math.min(Number(this.passengerExtraBeds[seat]) || 0, this.maxExtraBeds) : 0;
                                profiles[seat] = {
                                    name: String(this.passengerNames[seat]).trim(),
                                    national_id: this.passengerIds[seat],
                                    gender: this.passengerGenders[seat] || 'male',
                                    nationality_code: this.passengerNationalities[seat] || '',
                                    identity_version: this.passengerIdentityVersions[seat] || '',
                                    identity_issue_place: this.passengerIssuePlaces[seat] || '',
                                    identity_expiry_date: this.passengerExpiryDates[seat] || '',
                                    date_of_birth: this.passengerBirthDates[seat] || '',
                                    companion_id: this.passengerCompanionIds[seat] || null,
                                    bed_type: isPrivate ? (this.passengerBedTypes[seat] || '') : '',
                                    extra_bed_quantity: qty,
                                };
                                beds[seat] = isPrivate ? (this.passengerBedTypes[seat] || '') : '';
                                extraBeds[seat] = qty;
                            }
                            this.$refs.inputPassengerProfiles.value = JSON.stringify(profiles);
                            this.$refs.inputBedTypes.value = JSON.stringify(beds);
                            this.$refs.inputExtraBeds.value = JSON.stringify(extraBeds);
                            this.$refs.inputCustomServices.value = JSON.stringify(this.validCustomServices());
                            this.$refs.inputDiscountCode.value = this.discountAmount > 0 ? (this.discountCode || '') : '';

                            const payState = this.paymentState();
                            if (payState.remaining > 0 && !this.confirmPartial) {
                                if (!confirm('يوجد مبلغ متبقٍ ' + payState.remaining.toLocaleString() + ' ر.س. هل تعتمد الحجز غير مكتمل الدفع؟')) {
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
                    class="fixed inset-0 z-[80] flex items-center justify-center p-4 bg-slate-900/60"
                    x-cloak>

                    <div class="bg-white border border-slate-100 shadow-2xl rounded-[2.5rem] p-6 max-w-4xl w-full max-h-[92vh] flex flex-col relative text-right"
                        @click.stop>

                        <div class="flex justify-between items-center border-b border-slate-100 pb-4 mb-4 flex-shrink-0">
                            <div>
                                <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">🎫 لوحة حجز وإصدار تذاكر الرحلة</h3>
                                @if ($errors->any())
                                    <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 text-right" role="alert">
                                        <ul class="list-disc list-inside">
                                            @foreach ($errors->all() as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                @if (session('error'))
                                    <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50 text-right">{{ session('error') }}</div>
                                @endif
                                <p class="text-slate-400 text-[11px] font-bold mt-0.5"> الرحلة: <span
                                        class="text-blue-600 font-black">{{ $trip->title }}</span> | سعر المقعد الأساسي:
                                    <span class="text-emerald-600 font-black">{{ number_format($trip->price, 2) }} ⃁</span>
                                </p>
                            </div>
                            <button @click="openBusModal = false" type="button"
                                class="w-9 h-9 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-100 font-bold transition-colors">✕</button>
                        </div>

                        <form action="{{ route('agency.trips.addstoreBooking') }}" method="POST"
                            enctype="multipart/form-data" @submit="prepareAndSubmit($event)"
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
                            <input type="hidden" x-ref="inputConfirmPartial" name="confirm_partial_payment" value="0">

                            {{-- الشق الأيمن --}}
                            <div class="flex-1 overflow-y-auto space-y-4 pr-1 pl-3" style="scrollbar-width: thin;">

                                {{-- بيانات العميل والدفع --}}
                                <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-100 space-y-3.5">
                                    <h4 class="text-xs font-black text-slate-800 flex items-center gap-2 border-b border-slate-200/60 pb-2">👤 بيانات العميل وطريقة الدفع</h4>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="text-[11px] text-slate-500 font-bold mb-1 block">رقم هاتف العميل *</label>
                                            <input type="tel" name="customer_phone" x-model="customerPhone"
                                                @input="customerPhone = customerPhone.replace(/[^0-9]/g, '').slice(0, 10)"
                                                required pattern="[0-9]{10}" minlength="10" maxlength="10"
                                                inputmode="numeric" placeholder="05xxxxxxxx"
                                                title="يرجى إدخال رقم هاتف مكون من 10 أرقام فقط"
                                                class="w-full bg-white border border-slate-200 focus:border-blue-500 rounded-xl px-3 py-2 text-xs font-medium outline-none">
                                        </div>
                                        <div>
                                            <label class="text-[11px] text-slate-500 font-bold mb-1 block">البريد الإلكتروني للعميل</label>
                                            <input type="email" name="customer_email" x-model="customerEmail"
                                                placeholder="name@domain.com"
                                                class="w-full bg-white border border-slate-200 focus:border-blue-500 rounded-xl px-3 py-2 text-xs font-medium outline-none">
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-200/60 space-y-3">
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="text-[11px] text-slate-500 font-bold block">💳 طرق الدفع (يمكنك الدفع بأكثر من طريقة) *</label>
                                            <button type="button" @click="addPayment()"
                                                class="text-[10px] font-black text-blue-600 bg-blue-50 hover:bg-blue-100 px-2 py-1.5 rounded-lg transition-colors flex items-center gap-1 active:scale-95">
                                                <span>➕</span> إضافة دفعة أخرى
                                            </button>
                                        </div>

                                        <div class="space-y-2 max-h-40 overflow-y-auto pr-1" style="scrollbar-width: thin;">
                                            <template x-for="(payment, index) in payments" :key="index">
                                                <div class="flex flex-wrap sm:flex-nowrap items-end gap-2 bg-white p-2.5 rounded-xl border border-blue-100 shadow-sm relative">
                                                    <div class="w-full sm:w-auto flex-1">
                                                        <label class="text-[9px] text-slate-500 font-bold mb-1 block">طريقة الدفع</label>
                                                        <select x-model="payment.method"
                                                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-lg px-2 py-1.5 text-xs font-bold outline-none">
                                                            <option value="moyasar">إلكتروني (Moyasar)</option>
                                                            <option value="balance">محفظة الوكالة</option>
                                                            <option value="bank_transfer">تحويل بنكي</option>
                                                            <option value="cash">نقدي (كاش)</option>
                                                        </select>
                                                    </div>
                                                    <div class="w-full sm:w-auto flex-1">
                                                        <label class="text-[9px] text-slate-500 font-bold mb-1 block">المبلغ (ر.س)</label>
                                                        <input type="number" step="0.01" min="0" x-model.number="payment.amount"
                                                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-lg px-2 py-1.5 text-xs font-bold outline-none text-blue-900"
                                                            placeholder="0.00">
                                                    </div>
                                                    <div class="w-full sm:w-auto flex-1" x-show="payment.method !== 'cash'">
                                                        <label class="text-[9px] text-slate-500 font-bold mb-1 block">رقم المرجع (اختياري)</label>
                                                        <input type="text" x-model="payment.reference"
                                                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-lg px-2 py-1.5 text-xs outline-none"
                                                            placeholder="رقم الحوالة/العملية">
                                                    </div>
                                                    <button type="button" @click="removePayment(index)" x-show="payments.length > 1"
                                                        class="w-7 h-7 flex items-center justify-center bg-rose-50 text-rose-600 hover:bg-rose-100 rounded-lg shrink-0 transition-colors text-xs font-bold"
                                                        title="حذف هذه الدفعة">✕</button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- باقات السكن --}}
                                @if ($hasVisibleRooms)
                                    <div class="bg-slate-50/70 rounded-2xl p-4 border border-slate-100 space-y-4">
                                        <div>
                                            <h4 class="text-xs font-black text-slate-800 flex items-center gap-2">🏢 حجز وتخصيص باقات السكن المتاحة</h4>
                                            <p class="text-[10px] text-slate-400 font-bold mt-0.5">حدد عدد الغرف المطلوبة لتسكين أفراد عائلة العميل. تُحسب الغرفة مرة واحدة بغض النظر عن عدد من فيها.</p>
                                        </div>

                                        <div class="grid grid-cols-2 gap-3">
                                            @foreach ($roomTypesMeta as $rk => $rm)
                                                @php
                                                    $rPrice = $roomPricesJs[$rk];
                                                    $rCount = (int) ($roomOptions[$rk]['count'] ?? 0);
                                                @endphp
                                                @if ($rPrice > 0)
                                                    <div class="bg-white p-3 rounded-xl border border-slate-100 shadow-sm flex flex-col justify-between">
                                                        <div class="flex flex-col mb-2">
                                                            <span class="text-xs font-black text-slate-700">{{ $rm['name'] }} {{ $rm['icon'] }}</span>
                                                            <span class="text-[11px] font-black text-emerald-600 mt-0.5"
                                                                x-text="getRoomPrice('{{ $rk }}').toLocaleString() + ' ⃁'"></span>
                                                            @if ($rCount > 0)
                                                                <span class="text-[9px] font-bold text-slate-400 mt-0.5">متبقي: {{ $rCount }}</span>
                                                            @endif
                                                        </div>
                                                        @if ($rCount > 0)
                                                            <div class="flex items-center bg-slate-50 border border-slate-200 rounded-lg p-1 focus-within:border-blue-500 transition-colors w-full">
                                                                <button type="button"
                                                                    @click="roomQuantities.{{ $rk }} = Math.max(0, (parseInt(roomQuantities.{{ $rk }}) || 0) - 1)"
                                                                    :disabled="roomQuantities.{{ $rk }} <= 0"
                                                                    class="w-7 h-7 flex items-center justify-center bg-white hover:bg-slate-200 text-slate-700 disabled:opacity-30 disabled:cursor-not-allowed rounded-md shadow-sm transition-all font-black text-sm shrink-0 active:scale-95">-</button>
                                                                <input type="number" min="0" max="{{ $rCount }}"
                                                                    x-model.number="roomQuantities.{{ $rk }}"
                                                                    @change="roomQuantities.{{ $rk }} = Math.min({{ $rCount }}, Math.max(0, parseInt(roomQuantities.{{ $rk }}) || 0))"
                                                                    class="w-full bg-transparent border-0 text-center font-mono font-bold text-xs outline-none focus:ring-0 p-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                                                <button type="button"
                                                                    @click="roomQuantities.{{ $rk }} = Math.min({{ $rCount }}, (parseInt(roomQuantities.{{ $rk }}) || 0) + 1)"
                                                                    :disabled="roomQuantities.{{ $rk }} >= {{ $rCount }}"
                                                                    class="w-7 h-7 flex items-center justify-center bg-white hover:bg-slate-200 text-slate-700 disabled:opacity-30 disabled:cursor-not-allowed rounded-md shadow-sm transition-all font-black text-sm shrink-0 active:scale-95">+</button>
                                                            </div>
                                                        @else
                                                            <div class="w-full bg-red-50 text-red-600 font-black text-center rounded-xl py-1.5 text-[11px] border border-red-100/70 select-none">غير متاح ❌</div>
                                                        @endif
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                {{-- كشف الركاب والتفاصيل المختارة --}}
                                <div x-show="selectedSeats.length > 0 || getSelectedRoomsList().length > 0" x-transition
                                    class="bg-amber-50/50 rounded-2xl p-4 border border-amber-200/70 space-y-2 text-xs">
                                    <h4 class="font-black text-slate-800 flex items-center gap-1.5 border-b border-amber-200 pb-1.5">📋 الركاب والتفاصيل المختارة:</h4>

                                    <div x-show="selectedSeats.length > 0" class="space-y-1.5">
                                        <span class="font-bold text-slate-600 block">{{ $isFlight ? 'مقاعد الطائرة' : 'مقاعد الباص' }} <span class="text-[10px] text-slate-400">(اضغط على المقعد لتعديل بيانات راكبه)</span></span>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="s in [...selectedSeats].map(Number).sort((a,b)=>a-b)" :key="'chip-' + s">
                                                <span class="inline-flex items-stretch rounded-lg border overflow-hidden text-[11px] font-black"
                                                    :class="isExtraSeat(s) ? 'border-amber-300 bg-amber-100 text-amber-900' : (seatValid(s) ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-rose-300 bg-rose-50 text-rose-700')">
                                                    <template x-if="!isExtraSeat(s)">
                                                        <button type="button" @click="openSeat(s, null, 'passenger', !seatValid(s))"
                                                            :title="passengerNames[s] || 'بيانات ناقصة'"
                                                            class="px-2 py-1 flex items-center gap-1 hover:bg-white/60 transition-colors">
                                                            <span class="font-mono" x-text="s"></span>
                                                            <span x-text="seatValid(s) ? '✓' : '!'"></span>
                                                            <span class="font-bold max-w-[80px] truncate" x-text="(passengerNames[s] || '').trim()"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="isExtraSeat(s)">
                                                        <span class="px-2 py-1 flex items-center gap-1"><span class="font-mono" x-text="s"></span><span>إضافي</span></span>
                                                    </template>
                                                    <button type="button" @click="cancelSeat(s)" title="إلغاء المقعد"
                                                        class="px-1.5 border-r border-current/20 hover:bg-white/60 transition-colors">✕</button>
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
                                                <span class="font-black text-slate-800" x-text="room.count + ' غرف'"></span>
                                            </div>
                                        </template>
                                    </div>

                                    <div x-show="selectedSeats.length > 0"
                                        class="pt-1.5 border-t border-dashed border-amber-200 flex justify-between items-center text-slate-500 text-[11px]">
                                        <span class="font-bold">الوجبات والباقات:</span>
                                        <span class="font-black text-amber-800" x-text="getMealsSummary()"></span>
                                    </div>
                                </div>

                                {{-- خدمات مخصصة --}}
                                <div class="bg-white border border-slate-100 rounded-2xl p-3 space-y-2">
                                    <div class="flex justify-between items-center">
                                        <span class="text-[11px] font-black">خدمات مخصصة</span>
                                        <button type="button" @click="addCustomService()" class="text-[10px] font-black text-indigo-600">+ إضافة خدمة مخصصة</button>
                                    </div>
                                    <template x-for="(svc, i) in customServices" :key="i">
                                        <div class="grid grid-cols-12 gap-1">
                                            <input class="col-span-4 text-[10px] border rounded-lg px-2 py-1" placeholder="الاسم" x-model="svc.name">
                                            <input class="col-span-3 text-[10px] border rounded-lg px-2 py-1" placeholder="وصف" x-model="svc.description">
                                            <input type="number" min="1" title="الكمية" class="col-span-2 text-[10px] border rounded-lg px-2 py-1" x-model.number="svc.quantity">
                                            <input type="number" min="0" step="0.01" title="سعر الوحدة" class="col-span-2 text-[10px] border rounded-lg px-2 py-1" x-model.number="svc.unit_price">
                                            <button type="button" class="col-span-1 text-rose-500 text-xs" @click="removeCustomService(i)">×</button>
                                        </div>
                                    </template>
                                </div>

                                {{-- كود الخصم --}}
                                <div class="bg-white border border-slate-100 rounded-2xl p-3 space-y-2">
                                    <label class="text-[11px] font-black">كود الخصم</label>
                                    <div class="flex gap-2">
                                        <input x-model="discountCode" class="flex-1 text-xs border rounded-xl px-2 py-2" placeholder="CODE">
                                        <button type="button" @click="applyDiscount()" :disabled="discountApplying"
                                            class="px-3 py-2 bg-amber-500 text-white rounded-xl text-[10px] font-black disabled:opacity-50">تطبيق</button>
                                        <button type="button" @click="clearDiscount()" class="px-3 py-2 bg-slate-100 rounded-xl text-[10px] font-black">إزالة</button>
                                    </div>
                                    <p class="text-[10px] font-bold" :class="discountAmount > 0 ? 'text-emerald-600' : 'text-rose-600'" x-text="discountMessage"></p>
                                </div>

                                {{-- التكلفة الإجمالية --}}
                                <div class="bg-blue-900 text-white rounded-2xl p-4 space-y-3 shadow-lg shadow-blue-900/20">
                                    <div class="flex items-center justify-between">
                                        <div class="space-y-0.5">
                                            <span class="text-[10px] font-bold text-blue-200 block">ملخص مالي — صافي الفاتورة</span>
                                            <span class="text-xs font-bold text-white block">المقاعد المحجوزة: <span x-text="selectedSeats.length" class="font-mono text-amber-300 font-black"></span> تذاكر</span>
                                        </div>
                                        <div class="text-left">
                                            <span class="text-xl font-black text-amber-300 font-mono" x-text="(Number(calculateTotal()) || 0).toLocaleString()">0</span>
                                            <span class="text-[16px] font-black text-blue-100 mr-1">ر.س</span>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-blue-800/80 space-y-1 text-[11px]">
                                        <div class="flex justify-between text-blue-200"><span>تكلفة الغرف</span><span x-text="roomsTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-blue-200"><span>المقاعد والوجبات والخدمات</span><span x-text="seatsTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-blue-200" x-show="extraBedsTotal() > 0"><span>الأسرّة الإضافية</span><span x-text="extraBedsTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-blue-200" x-show="customServicesTotal() > 0"><span>خدمات مخصصة</span><span x-text="customServicesTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between border-t border-blue-800/60 pt-1"><span>قبل الخصم</span><span x-text="grossTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between"><span>الخصومات</span><span x-text="(Number(discountAmount)||0).toLocaleString()"></span></div>
                                        <div class="flex justify-between"><span>الضرائب</span><span>0</span></div>
                                        <div class="flex justify-between font-black"><span>الصافي</span><span x-text="netTotal().toLocaleString()"></span></div>
                                        <div class="flex justify-between text-emerald-300"><span>المدفوع</span><span x-text="(calculateTotalPaid()||0).toLocaleString()"></span></div>
                                        <div class="flex justify-between font-black" :class="paymentState().remaining > 0 ? 'text-rose-300' : 'text-slate-300'">
                                            <span>المتبقي</span><span x-text="paymentState().remaining.toLocaleString()"></span>
                                        </div>
                                        <div class="flex justify-between" x-show="paymentState().over > 0"><span>مبلغ زائد</span><span x-text="paymentState().over.toLocaleString()"></span></div>
                                        <div class="text-amber-200 font-black" x-text="'حالة الدفع: ' + paymentState().label"></div>
                                    </div>
                                </div>

                                <div class="pt-1">
                                    <button type="submit" :disabled="selectedSeats.length === 0 || isBooking"
                                        class="w-full py-3.5 bg-blue-600 text-white rounded-2xl font-black text-sm shadow-md shadow-blue-200 hover:bg-blue-700 transition-all active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                                        <span>✨</span>
                                        <span x-text="isBooking ? 'جاري الحفظ...' : 'اعتماد وتثبيت حجز التذاكر الآن'"></span>
                                    </button>
                                </div>
                                <p x-show="invalidSeats().length > 0" class="text-[11px] font-black text-rose-600 text-center mt-2">
                                    ⚠️ بيانات ناقصة في المقاعد: <span x-text="invalidSeats().join('، ')"></span> — اضغط على المقعد في الكشف لاستكمالها
                                </p>
                            </div>

                            {{-- الشق الأيسر: خريطة المقاعد --}}
                            <div class="w-full md:w-[380px] bg-slate-50 rounded-3xl p-4 border border-slate-100 flex flex-col items-center justify-between overflow-hidden" dir="ltr">
                                <div class="w-full mb-3" dir="rtl">
                                    <div class="text-center text-[10px] font-bold p-2.5 bg-white rounded-xl border shadow-sm tracking-wide flex flex-wrap items-center justify-center gap-3">
                                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-amber-400 rounded-full"></span> مقعد محدد</span>
                                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-pink-200 rounded-full"></span> حجز نساء</span>
                                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-blue-200 rounded-full"></span> حجز رجال</span>
                                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 bg-slate-700 rounded-full"></span> مقعد مغلق 🔒</span>
                                    </div>
                                </div>

                                <div class="w-full flex-1 overflow-y-auto pb-2" style="scrollbar-width: thin;">
                                    <div class="relative shadow-xl overflow-hidden rounded-[2rem] max-w-[310px] mx-auto scale-95 origin-top"
                                        style="@if ($isFlight) background: #f8fafc; border: 2px solid #e2e8f0; @else background-image: url('{{ $busUrlImage }}'); background-size: 100% 100%; background-position: top center; background-repeat: no-repeat; @endif">

                                        @if ($isFlight)
                                            <div class="w-full bg-slate-800 text-white text-center py-4 rounded-t-[2rem] font-black text-xs tracking-wider flex flex-col items-center justify-center gap-1">
                                                <span>✈️ مقدمة وعجلة الطائرة (COCKPIT)</span>
                                                <div class="w-12 h-1 bg-slate-600 rounded-full mt-1"></div>
                                            </div>
                                        @endif

                                        <div class="grid @if ($isFlight) grid-cols-7 px-4 pt-4 @else grid-cols-5 px-6 pr-[3.25rem] pt-[11rem] @endif gap-y-3.5 gap-x-1.5 relative z-10 pb-8 seat-grid">
                                            @foreach ($layout_config as $rowString)
                                                @foreach (str_split($rowString) as $cellType)
                                                    @if ($cellType == 'S' || $cellType == 'X')
                                                        @php
                                                            $i = $seatCounter++;
                                                            $isBooked = $cellType == 'X' ? false : isset($bookedSeatsMap[$i]);
                                                            $seatDetail = $booked_seats_details[$i] ?? null;
                                                            $roomType = is_array($seatDetail)
                                                                ? $seatDetail['room_type'] ?? ($seatDetail['assignment'] ?? null)
                                                                : $seatDetail->room_type ?? ($seatDetail->assignment ?? null);
                                                            $rawGender = is_array($seatDetail)
                                                                ? $seatDetail['gender'] ?? null
                                                                : $seatDetail->gender ?? null;
                                                            $bookedGender = $rawGender ? strtolower(trim($rawGender)) : null;
                                                            $isFemaleZone = $isAutoSplit && $i > $halfSeats;
                                                            $seatShape = $isFemaleZone ? 'female' : 'male';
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
                                                                $btnClass = 'bg-slate-700 border-slate-800 text-slate-100 cursor-pointer hover:bg-slate-800 transition-all';
                                                                $iconClass = 'text-slate-400';
                                                            } elseif ($isBooked) {
                                                                if ($bookedGender === 'female' || ($isFemaleZone && !$bookedGender)) {
                                                                    $btnClass = 'bg-gradient-to-b from-pink-100 to-pink-200 border-pink-400 text-pink-800 cursor-pointer';
                                                                    $iconClass = 'text-pink-500';
                                                                    $seatShape = 'female';
                                                                } else {
                                                                    $btnClass = 'bg-gradient-to-b from-blue-100 to-blue-200 border-blue-400 text-blue-800 cursor-pointer';
                                                                    $iconClass = 'text-blue-600';
                                                                }
                                                            } else {
                                                                $btnClass = $isFemaleZone
                                                                    ? 'bg-white border-pink-200 text-pink-700 hover:bg-pink-50'
                                                                    : 'bg-white border-blue-200 text-blue-700 hover:bg-blue-50';
                                                                $iconClass = $isFemaleZone ? 'text-pink-300' : 'text-blue-300';
                                                            }
                                                        @endphp

                                                        <button type="button"
                                                            class="relative w-full h-11 rounded-t-xl rounded-b-md transition-all flex flex-col items-center justify-center border shadow-sm"
                                                            @if ($isBooked) @click="showTicket({{ $i }})" :class="'{{ $btnClass }}'" @else @click="openSeat({{ $i }})" :class="isSelected({{ $i }}) ? 'bg-gradient-to-b from-amber-400 to-amber-500 border-amber-600 text-amber-950 shadow-md scale-95' : '{{ $btnClass }}'" @endif>
                                                            <span class="text-[10px] font-black z-10 mb-0.5">{{ $i }}</span>
                                                            <div class="flex flex-col items-center scale-75"
                                                                :class="isSelected({{ $i }}) ? 'text-amber-100' : '{{ $iconClass }}'">
                                                                @if ($isBlocked)
                                                                    <span class="text-xs">🔒</span>
                                                                @elseif ($seatShape === 'female')
                                                                    <div class="w-2.5 h-2.5 bg-current rounded-full"></div>
                                                                    <div class="w-3.5 h-2 bg-current rounded-t-full -mt-0.5"></div>
                                                                @else
                                                                    <div class="w-2 h-2 bg-current rounded-sm"></div>
                                                                    <div class="w-3.5 h-1.5 bg-current rounded-t-md -mt-0.5"></div>
                                                                @endif
                                                            </div>
                                                        </button>
                                                    @elseif ($cellType == '.')
                                                        <div class="w-full h-11 flex items-center justify-center">
                                                            <span class="text-[9px] text-slate-300 font-bold tracking-widest rotate-90">•••</span>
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

                {{-- ================= 2. نافذة بيانات المسافر (مبسّطة بتبويبات) ================= --}}
                <div x-show="openPassengerModal" @keydown.escape.window="openPassengerModal = false"
                    class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center sm:p-4 bg-slate-900/50"
                    @click="openPassengerModal = false" style="display: none;">

                    <div class="bg-white w-full sm:max-w-2xl rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[94vh] sm:max-h-[88vh] flex flex-col overflow-hidden text-right text-slate-800"
                        @click.stop>

                        <template x-if="activeModalSeat">
                            <div class="flex flex-col flex-1 min-h-0">

                                {{-- الرأس --}}
                                <div class="flex items-center justify-between gap-3 px-5 pt-5 pb-3 shrink-0">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-12 h-12 shrink-0 rounded-2xl flex flex-col items-center justify-center font-black leading-none"
                                            :class="activeSeatZone === 'female' ? 'bg-rose-50 text-rose-600' : (activeSeatZone === 'male' ? 'bg-blue-50 text-blue-600' : 'bg-indigo-50 text-indigo-600')">
                                            <span class="text-[9px] font-bold opacity-70">مقعد</span>
                                            <span class="text-lg" x-text="activeModalSeat"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-black text-slate-900 truncate"
                                                x-text="(passengerNames[activeModalSeat] || '').trim() || 'راكب جديد'"></h3>
                                            <p class="text-[11px] font-bold text-slate-400">
                                                <template x-if="activeSeatZone === 'female'"><span>🚺 قسم النساء</span></template>
                                                <template x-if="activeSeatZone === 'male'"><span>🚹 قسم الرجال</span></template>
                                                <template x-if="activeSeatZone === 'any'"><span>أدخل بيانات الراكب ثم اختر السكن</span></template>
                                            </p>
                                        </div>
                                    </div>
                                    <button type="button" @click="openPassengerModal = false"
                                        class="w-9 h-9 shrink-0 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-all text-sm font-bold">✕</button>
                                </div>

                                {{-- التبويبات --}}
                                <div class="flex gap-1 px-5 shrink-0 border-b border-slate-100">
                                    <button type="button" @click="modalTab = 'passenger'"
                                        class="flex-1 py-2.5 text-xs font-black border-b-2 transition-colors flex items-center justify-center gap-1.5"
                                        :class="modalTab === 'passenger' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-400 hover:text-slate-600'">
                                        <span>👤 الراكب</span>
                                        <span class="text-[10px]" :class="(modalErrors.name || modalErrors.id || modalErrors.dob) ? 'text-rose-500' : 'text-emerald-500'"
                                            x-text="(modalErrors.name || modalErrors.id || modalErrors.dob) ? '●' : '✓'"></span>
                                    </button>
                                    <button type="button" @click="modalTab = 'housing'"
                                        class="flex-1 py-2.5 text-xs font-black border-b-2 transition-colors flex items-center justify-center gap-1.5"
                                        :class="modalTab === 'housing' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-400 hover:text-slate-600'">
                                        <span>🏢 السكن والوجبات</span>
                                        <span class="text-[10px]" :class="modalErrors.housing ? 'text-rose-500' : 'text-emerald-500'"
                                            x-text="modalErrors.housing ? '●' : '✓'"></span>
                                    </button>
                                    @if ($hasExtrasTab)
                                        <button type="button" @click="modalTab = 'extras'"
                                            class="flex-1 py-2.5 text-xs font-black border-b-2 transition-colors"
                                            :class="modalTab === 'extras' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-400 hover:text-slate-600'">
                                            ✨ إضافات
                                        </button>
                                    @endif
                                </div>

                                {{-- المحتوى --}}
                                <div class="flex-1 overflow-y-auto px-5 py-4 min-h-0" style="scrollbar-width: thin;">

                                    {{-- ===== تبويب الراكب ===== --}}
                                    <div x-show="modalTab === 'passenger'" class="space-y-4">

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            {{-- الهوية + بحث --}}
                                            <div>
                                                <label class="text-[11px] text-slate-500 font-black mb-1 block">رقم الهوية / الإقامة *</label>
                                                <div class="flex gap-2">
                                                    <input type="text" :value="passengerIds[activeModalSeat]" @input="onIdInput($event)"
                                                        placeholder="10 أرقام" maxlength="10" inputmode="numeric" autocomplete="off"
                                                        class="flex-1 min-w-0 font-mono font-bold text-center tracking-widest bg-slate-50 border rounded-xl px-3 py-3 text-base sm:text-sm outline-none focus:border-indigo-500 focus:bg-white transition-colors"
                                                        :class="showErrors && modalErrors.id ? 'border-rose-400 bg-rose-50' : 'border-slate-200'">
                                                    <button type="button" @click="lookupCurrentPassenger(true)" :disabled="lookupLoading"
                                                        title="تعبئة من عميل مسجل"
                                                        class="px-3 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-black disabled:opacity-50 shrink-0">
                                                        <span x-text="lookupLoading ? '...' : '🔍 بحث'"></span>
                                                    </button>
                                                </div>
                                                <p x-show="showErrors && modalErrors.id" x-text="modalErrors.id" class="text-[11px] font-black text-rose-600 mt-1"></p>
                                            </div>

                                            {{-- الجنس --}}
                                            <div>
                                                <label class="text-[11px] text-slate-500 font-black mb-1 block">الجنس</label>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <button type="button" @click="activeSeatZone === 'any' || activeSeatZone === 'male' ? passengerGenders[activeModalSeat] = 'male' : null"
                                                        :disabled="activeSeatZone === 'female'"
                                                        class="py-3 rounded-xl border text-sm font-black transition-all disabled:opacity-30 disabled:cursor-not-allowed"
                                                        :class="passengerGenders[activeModalSeat] === 'male' ? 'bg-indigo-50 border-indigo-300 text-indigo-700 ring-1 ring-indigo-400' : 'bg-slate-50 border-slate-200 text-slate-600'">👨 ذكر</button>
                                                    <button type="button" @click="activeSeatZone === 'any' || activeSeatZone === 'female' ? passengerGenders[activeModalSeat] = 'female' : null"
                                                        :disabled="activeSeatZone === 'male'"
                                                        class="py-3 rounded-xl border text-sm font-black transition-all disabled:opacity-30 disabled:cursor-not-allowed"
                                                        :class="passengerGenders[activeModalSeat] === 'female' ? 'bg-rose-50 border-rose-300 text-rose-700 ring-1 ring-rose-400' : 'bg-slate-50 border-slate-200 text-slate-600'">👩 أنثى</button>
                                                </div>
                                            </div>
                                        </div>

                                        <p x-show="lookupMessage" x-text="lookupMessage" class="text-[11px] font-black"
                                            :class="lookupOk === true ? 'text-emerald-600' : (lookupOk === false ? 'text-rose-600' : 'text-slate-500')"></p>

                                        {{-- الاسم --}}
                                        <div>
                                            <label class="text-[11px] text-slate-500 font-black mb-1 block">الاسم الكامل *</label>
                                            <input type="text" x-model="passengerNames[activeModalSeat]" placeholder="الاسم الرباعي كما في الهوية"
                                                autocomplete="off"
                                                class="w-full bg-slate-50 border rounded-xl px-4 py-3 text-base sm:text-sm font-medium outline-none focus:border-indigo-500 focus:bg-white transition-colors"
                                                :class="showErrors && modalErrors.name ? 'border-rose-400 bg-rose-50' : 'border-slate-200'">
                                            <p x-show="showErrors && modalErrors.name" x-text="modalErrors.name" class="text-[11px] font-black text-rose-600 mt-1"></p>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <div>
                                                <label class="text-[11px] text-slate-500 font-black mb-1 block">الجنسية</label>
                                                <select x-model="passengerNationalities[activeModalSeat]"
                                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-3 text-base sm:text-sm outline-none focus:border-indigo-500">
                                                    @foreach ($nationalitiesList as $n)
                                                        <option value="{{ data_get($n, 'code') }}">{{ data_get($n, 'name_ar') ?: data_get($n, 'name_en') }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="text-[11px] text-slate-500 font-black mb-1 block">تاريخ الميلاد</label>
                                                <input type="date" x-model="passengerBirthDates[activeModalSeat]"
                                                    :max="new Date().toISOString().slice(0,10)"
                                                    class="w-full bg-slate-50 border rounded-xl px-3 py-3 text-base sm:text-sm outline-none focus:border-indigo-500"
                                                    :class="showErrors && modalErrors.dob ? 'border-rose-400 bg-rose-50' : 'border-slate-200'">
                                                <p x-show="modalErrors.dob" x-text="modalErrors.dob" class="text-[11px] font-black text-rose-600 mt-1"></p>
                                            </div>
                                        </div>

                                        {{-- بيانات الوثيقة (اختيارية) --}}
                                        <div class="rounded-2xl border border-slate-100">
                                            <button type="button" @click="docOpen = !docOpen"
                                                class="w-full flex items-center justify-between px-4 py-3 text-xs font-black text-slate-600">
                                                <span>🪪 بيانات الوثيقة (اختياري)</span>
                                                <span x-text="docOpen ? '▲' : '▼'" class="text-slate-400"></span>
                                            </button>
                                            <div x-show="docOpen" class="grid grid-cols-1 sm:grid-cols-3 gap-3 px-4 pb-4">
                                                <div>
                                                    <label class="text-[10px] text-slate-400 font-black block mb-1">رقم النسخة</label>
                                                    <input type="text" x-model="passengerIdentityVersions[activeModalSeat]" placeholder="001"
                                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-base sm:text-sm font-mono outline-none focus:border-indigo-500">
                                                </div>
                                                <div>
                                                    <label class="text-[10px] text-slate-400 font-black block mb-1">مصدر الإصدار</label>
                                                    <input type="text" x-model="passengerIssuePlaces[activeModalSeat]"
                                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-base sm:text-sm outline-none focus:border-indigo-500">
                                                </div>
                                                <div>
                                                    <label class="text-[10px] text-slate-400 font-black block mb-1">انتهاء الوثيقة</label>
                                                    <input type="date" x-model="passengerExpiryDates[activeModalSeat]"
                                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-base sm:text-sm outline-none focus:border-indigo-500">
                                                </div>
                                                <p x-show="isIdentityExpired(activeModalSeat)" class="sm:col-span-3 text-[11px] text-amber-600 font-black">
                                                    ⚠️ الوثيقة منتهية. يمكن المتابعة ما لم تمنع سياسة النظام ذلك.</p>
                                            </div>
                                        </div>

                                        {{-- التابعون (تظهر بعد العثور على عميل مسجل) --}}
                                        <div x-show="ownerUserId" class="rounded-2xl border border-indigo-100 bg-indigo-50/50 p-3 space-y-2">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[11px] font-black text-indigo-800">👨‍👩‍👧 التابعون المرتبطون بهذا العميل</span>
                                                <button type="button" @click="companionOpen = !companionOpen"
                                                    class="text-[11px] font-black text-indigo-700" x-text="companionOpen ? 'إخفاء' : '+ تابع جديد'"></button>
                                            </div>
                                            <p x-show="!companionList.length" class="text-[11px] text-slate-500">لا يوجد تابعون مسجلون.</p>
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="c in companionList" :key="c.id">
                                                    <button type="button" @click="applyCompanion(c)"
                                                        :disabled="companionAlreadyUsed(c.id, activeModalSeat)"
                                                        class="px-3 py-1.5 bg-white border border-indigo-200 rounded-lg text-xs font-bold text-slate-700 hover:bg-indigo-100 disabled:opacity-40 disabled:cursor-not-allowed">
                                                        <span x-text="c.name"></span>
                                                        <span class="text-slate-400" x-text="c.relationship ? ' — ' + c.relationship : ''"></span>
                                                    </button>
                                                </template>
                                            </div>
                                            <div x-show="companionOpen" class="grid grid-cols-2 gap-2 pt-2 border-t border-indigo-100">
                                                <input class="col-span-2 text-sm border border-slate-200 rounded-lg px-3 py-2" placeholder="الاسم" x-model="newCompanion.name">
                                                <input class="text-sm border border-slate-200 rounded-lg px-3 py-2 font-mono" placeholder="رقم الهوية" inputmode="numeric" maxlength="10" x-model="newCompanion.national_id">
                                                <input class="text-sm border border-slate-200 rounded-lg px-3 py-2" placeholder="صلة القرابة" x-model="newCompanion.relationship">
                                                <input type="date" class="text-sm border border-slate-200 rounded-lg px-3 py-2" x-model="newCompanion.birth_date">
                                                <select class="text-sm border border-slate-200 rounded-lg px-3 py-2" x-model="newCompanion.gender">
                                                    <option value="male">ذكر</option>
                                                    <option value="female">أنثى</option>
                                                </select>
                                                <button type="button" @click="createCompanion()"
                                                    class="col-span-2 py-2 bg-indigo-600 text-white rounded-lg text-xs font-black">حفظ التابع وتعبئة المقعد</button>
                                            </div>
                                        </div>

                                        {{-- أدوات المقعد --}}
                                        <div class="flex flex-wrap items-center gap-2 pt-1">
                                            <button type="button" @click="resetPassenger(activeModalSeat)"
                                                class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-black">🧹 مسح بيانات الراكب</button>
                                            <button type="button" @click="lockOpen = !lockOpen"
                                                class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-black">🔒 إغلاق المقعد للوكالة</button>
                                        </div>

                                        <div x-show="lockOpen" class="rounded-2xl bg-slate-100 border border-slate-200 p-3 space-y-2">
                                            <p class="text-[11px] text-slate-600 font-bold">سيُحجب هذا المقعد عن الحجوزات العامة (حد أقصى 6 مقاعد مغلقة للرحلة).</p>
                                            <form action="{{ route('agency.trips.addstoreBooking') }}" method="POST"
                                                onsubmit="return confirm('هل تريد إغلاق هذا المقعد وحجبه عن الحجز؟');">
                                                @csrf
                                                <input type="hidden" name="trip_id" value="{{ $trip->id }}">
                                                <input type="hidden" name="selected_seats[]" :value="activeModalSeat">
                                                <input type="hidden" name="customer_phone" value="0500000000">
                                                <input type="hidden" name="passenger_names" value="مقعد مغلق للوكالة">
                                                <input type="hidden" name="passenger_ids" value="0000000000">
                                                <input type="hidden" name="passenger_genders" value="male">
                                                <input type="hidden" name="room_type" value="">
                                                <input type="hidden" name="is_locked" value="1">
                                                <input type="hidden" name="room_assignments" :value="JSON.stringify({ [activeModalSeat]: null })">
                                                <input type="hidden" name="seat_package_selection" :value="JSON.stringify({ [activeModalSeat]: 'custom' })">
                                                <input type="hidden" name="payment_method" value="balance">
                                                <input type="hidden" name="room_quantities" value='{"single":0,"double":0,"triple":0,"quad":0}'>
                                                <button type="submit"
                                                    class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-black text-xs rounded-xl">تأكيد إغلاق المقعد</button>
                                            </form>
                                        </div>
                                    </div>

                                    {{-- ===== تبويب السكن والوجبات ===== --}}
                                    <div x-show="modalTab === 'housing'" class="space-y-4">

                                        <div>
                                            <label class="text-[11px] text-slate-500 font-black mb-2 block">نوع السكن *</label>
                                            <div class="grid gap-2" :class="{{ $trip->allows_shared_rooms ? 'true' : 'false' }} ? 'grid-cols-2' : 'grid-cols-1'">
                                                @if ($trip->allows_shared_rooms)
                                                    <button type="button" @click="setAssignment(activeModalSeat, 'shared')"
                                                        class="py-3.5 border rounded-xl text-xs font-black transition-all flex items-center justify-center gap-2"
                                                        :class="seatRoomAssignments[activeModalSeat] === 'shared' ? 'border-indigo-500 bg-indigo-50 text-indigo-700 ring-2 ring-indigo-500/20' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'">
                                                        <span class="text-base">👥</span><span>غرفة مشتركة</span>
                                                    </button>
                                                @endif
                                                <button type="button" @click="startPrivateRoom()"
                                                    class="py-3.5 border rounded-xl text-xs font-black transition-all flex items-center justify-center gap-2"
                                                    :class="seatRoomAssignments[activeModalSeat] !== 'shared' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'">
                                                    <span class="text-base">🏢</span><span>ضمن غرفة محجوزة</span>
                                                </button>
                                            </div>
                                            <p x-show="showErrors && modalErrors.housing" x-text="modalErrors.housing" class="text-[11px] font-black text-rose-600 mt-2"></p>
                                        </div>

                                        {{-- مشتركة: اختيار النوع --}}
                                        <div x-show="seatRoomAssignments[activeModalSeat] === 'shared'" class="rounded-2xl bg-indigo-50/60 border border-indigo-100 p-3 space-y-2">
                                            <p class="text-[11px] font-black text-indigo-800">اختر نوع الغرفة المشتركة *</p>
                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                <template x-for="type in getAvailableSharedRoomTypes()" :key="type.id">
                                                    <button type="button" @click="sharedRoomTypes[activeModalSeat] = type.id"
                                                        class="py-2.5 border rounded-xl text-xs font-black transition-all flex flex-col items-center"
                                                        :class="sharedRoomTypes[activeModalSeat] === type.id ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'">
                                                        <span x-text="type.name"></span>
                                                        <span class="text-[10px] font-mono opacity-80" x-text="type.price.toLocaleString() + ' ⃁'"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>

                                        {{-- غرفة محجوزة --}}
                                        <div x-show="seatRoomAssignments[activeModalSeat] !== 'shared'" class="rounded-2xl bg-emerald-50/60 border border-emerald-200 p-3 space-y-3">
                                            <p class="text-[11px] font-black text-emerald-800">اختر الغرفة التي سيسكن بها هذا الراكب *</p>

                                            <template x-if="getSelectedRoomsList().length === 0">
                                                <p class="text-[11px] font-bold text-rose-600 bg-white p-2.5 rounded-lg border border-rose-100 text-center">
                                                    ⚠️ لم تحدد أي غرف بعد. أغلق النافذة واختر عدد الغرف من لوحة الحجز.</p>
                                            </template>

                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                <template x-for="room in getSelectedRoomsList()" :key="room.key">
                                                    <button type="button"
                                                        @click="setAssignment(activeModalSeat, room.key)"
                                                        :disabled="isRoomFull(room.key, room.count, activeModalSeat)"
                                                        class="flex items-center justify-between p-3 rounded-xl border text-xs font-bold transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                                                        :class="seatRoomAssignments[activeModalSeat] === room.key ? 'border-emerald-500 bg-white ring-2 ring-emerald-400 text-emerald-900' : 'border-slate-200 bg-white text-slate-700 hover:bg-emerald-50'">
                                                        <span x-text="room.name"></span>
                                                        <span class="text-[10px] font-black px-2 py-0.5 rounded-md"
                                                            :class="isRoomFull(room.key, room.count, activeModalSeat) ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-500'"
                                                            x-text="isRoomFull(room.key, room.count, activeModalSeat) ? 'مكتملة' : getAssignedCount(room.key) + ' / ' + getRoomMaxCapacity(room.key, room.count)"></span>
                                                    </button>
                                                </template>
                                            </div>

                                            {{-- السرير (للغرف الخاصة) --}}
                                            <div x-show="isPrivateRoomKey(seatRoomAssignments[activeModalSeat])" class="rounded-xl bg-white border border-slate-100 p-3 space-y-3">
                                                <div>
                                                    <label class="text-[11px] font-black text-slate-600 block mb-1.5">نوع السرير</label>
                                                    <div class="grid grid-cols-2 gap-2">
                                                        <button type="button" @click="passengerBedTypes[activeModalSeat] = (passengerBedTypes[activeModalSeat] === 'single' ? '' : 'single')"
                                                            class="py-2.5 rounded-xl border text-xs font-black transition-all"
                                                            :class="passengerBedTypes[activeModalSeat] === 'single' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200'">سرير مفرد</button>
                                                        <button type="button" @click="passengerBedTypes[activeModalSeat] = (passengerBedTypes[activeModalSeat] === 'double' ? '' : 'double')"
                                                            class="py-2.5 rounded-xl border text-xs font-black transition-all"
                                                            :class="passengerBedTypes[activeModalSeat] === 'double' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200'">سرير مزدوج</button>
                                                    </div>
                                                </div>
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <p class="text-[11px] font-black text-slate-600">سرير إضافي <span class="text-slate-400">(حتى {{ (int) ($max_extra_beds ?? 1) }})</span></p>
                                                        <p class="text-[10px] text-slate-400">السعر: <span x-text="extraBedPrice"></span> ر.س للسرير</p>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <button type="button" @click="changeExtraBeds(activeModalSeat, -1)"
                                                            class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 font-black text-lg">−</button>
                                                        <span class="w-6 text-center font-mono font-black" x-text="passengerExtraBeds[activeModalSeat] || 0"></span>
                                                        <button type="button" @click="changeExtraBeds(activeModalSeat, 1)"
                                                            class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 font-black text-lg">+</button>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- باقة الغرفة --}}
                                            <template x-if="isPrivateRoomKey(seatRoomAssignments[activeModalSeat]) && roomPackages[seatRoomAssignments[activeModalSeat]]">
                                                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 space-y-2">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="text-xs font-black text-amber-900">🎁 باقة <span x-text="roomPackages[seatRoomAssignments[activeModalSeat]].name"></span>
                                                            <span class="font-mono text-emerald-700" x-text="'(+' + (roomPackages[seatRoomAssignments[activeModalSeat]].price || 0) + ' ⃁)'"></span></span>
                                                        <button type="button" @click="togglePackage(activeModalSeat)"
                                                            class="px-3 py-1.5 rounded-lg text-[11px] font-black transition-all"
                                                            :class="seatPackageSelection[activeModalSeat] === 'package' ? 'bg-amber-600 text-white' : 'bg-white text-amber-800 border border-amber-300'"
                                                            x-text="seatPackageSelection[activeModalSeat] === 'package' ? '✓ مفعّلة' : 'تفعيل'"></button>
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5 text-[10px] font-bold">
                                                        @foreach ($mealsMeta as $mk => $mm)
                                                            <span class="px-2 py-1 rounded-lg border"
                                                                :class="roomPackages[seatRoomAssignments[activeModalSeat]]?.meals?.{{ $mk }} ? 'bg-emerald-100 border-emerald-300 text-emerald-800' : 'bg-slate-100 border-slate-200 text-slate-400 line-through'">{{ $mm['icon'] }} {{ $mm['label'] }}</span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </template>
                                        </div>

                                        {{-- الوجبات --}}
                                        @if (collect($mealPricesJs)->contains(fn($p, $k) => !empty($mealOptions['individual'][$k]['active'])))
                                            <div>
                                                <div class="flex items-center justify-between mb-2">
                                                    <label class="text-[11px] text-slate-500 font-black">🍽 الوجبات</label>
                                                    <span x-show="seatPackageSelection[activeModalSeat] === 'package'" class="px-2 py-0.5 bg-amber-200 text-amber-900 text-[10px] font-black rounded-md">مشمولة بالباقة</span>
                                                </div>
                                                <div class="grid grid-cols-3 gap-2" :class="seatPackageSelection[activeModalSeat] === 'package' ? 'opacity-60 pointer-events-none' : ''">
                                                    @foreach ($mealsMeta as $mk => $mm)
                                                        @if (!empty($mealOptions['individual'][$mk]['active']))
                                                            <button type="button" @click="toggleMeal(activeModalSeat, '{{ $mk }}')"
                                                                class="py-3 rounded-xl border text-xs font-black transition-all flex flex-col items-center gap-0.5"
                                                                :class="passengerMeals[activeModalSeat] && passengerMeals[activeModalSeat].{{ $mk }} ? 'bg-amber-100 border-amber-400 text-amber-900 ring-1 ring-amber-300' : 'bg-white border-slate-200 text-slate-600 hover:bg-amber-50'">
                                                                <span class="text-lg">{{ $mm['icon'] }}</span>
                                                                <span>{{ $mm['label'] }}</span>
                                                                <span class="text-[10px] font-mono text-amber-700" x-text="getMealPrice(activeModalSeat, '{{ $mk }}') + ' ⃁'"></span>
                                                            </button>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- ===== تبويب الإضافات ===== --}}
                                    @if ($hasExtrasTab)
                                        <div x-show="modalTab === 'extras'" class="space-y-5">

                                            @if (count($extraServicesData) > 0)
                                                <div>
                                                    <label class="text-[11px] text-slate-500 font-black mb-2 block">✨ الخدمات الإضافية</label>
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                        <template x-for="(service, sIdx) in extraServices" :key="sIdx">
                                                            <button type="button" @click="toggleService(activeModalSeat, sIdx)"
                                                                class="text-right p-3 rounded-xl border transition-all"
                                                                :class="passengerServices[activeModalSeat] && passengerServices[activeModalSeat][sIdx] ? 'bg-blue-50 border-blue-400 ring-1 ring-blue-300' : 'bg-white border-slate-200 hover:bg-slate-50'">
                                                                <div class="flex items-center justify-between gap-2">
                                                                    <span class="text-xs font-black text-slate-800" x-text="service.name"></span>
                                                                    <span class="text-[11px] font-black text-emerald-600 font-mono shrink-0" x-text="(parseFloat(service.price) || 0).toLocaleString() + ' ⃁'"></span>
                                                                </div>
                                                                <p class="text-[10px] text-slate-400 mt-0.5" x-text="service.description"></p>
                                                            </button>
                                                        </template>
                                                    </div>
                                                </div>
                                            @endif

                                            @if ($trip->allow_to_add_seat)
                                                <div>
                                                    <div class="flex items-center justify-between mb-2">
                                                        <label class="text-[11px] text-slate-500 font-black">💺 مقاعد إضافية لهذا الراكب (لتوسعة المساحة)</label>
                                                        <span class="text-[11px] font-black text-indigo-700" x-text="extraSeatsOf(activeModalSeat).length ? 'المحدد: ' + extraSeatsOf(activeModalSeat).join('، ') : ''"></span>
                                                    </div>
                                                    <p class="text-[10px] text-slate-400 mb-2">كل مقعد إضافي يُحتسب بسعر المقعد الأساسي ({{ number_format($trip->price, 2) }} ⃁) بدون وجبات أو خدمات.</p>
                                                    <div class="grid grid-cols-6 sm:grid-cols-8 gap-1.5 max-h-44 overflow-y-auto" style="scrollbar-width: thin;">
                                                        <template x-for="seat in getAvailableExtraSeats()" :key="seat">
                                                            <button type="button" @click="toggleExtraSeat(seat)"
                                                                class="py-2 rounded-lg border text-xs font-black font-mono transition-all"
                                                                :class="extraSeatsOf(activeModalSeat).includes(Number(seat)) ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-indigo-50'"
                                                                x-text="seat"></button>
                                                        </template>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                {{-- التذييل --}}
                                <div class="shrink-0 border-t border-slate-100 bg-slate-50 px-5 py-3 flex items-center justify-between gap-3">
                                    <button type="button" @click="cancelSeat(activeModalSeat)"
                                        class="px-4 py-3 bg-white text-rose-700 border border-rose-200 rounded-xl font-black text-xs hover:bg-rose-50 transition-all">
                                        🗑 إلغاء المقعد
                                    </button>
                                    <div class="hidden sm:block text-[11px] font-bold text-slate-500">
                                        إجمالي الفاتورة: <span class="font-black text-slate-800 font-mono" x-text="netTotal().toLocaleString()"></span> ر.س
                                    </div>
                                    <button type="button" @click="nextOrSave()"
                                        class="flex-1 sm:flex-none sm:min-w-[210px] px-5 py-3 bg-indigo-600 text-white rounded-xl font-black text-sm shadow-md shadow-indigo-200 hover:bg-indigo-700 transition-all active:scale-95"
                                        x-text="modalTab === 'passenger' ? 'التالي: السكن والوجبات ←' : 'حفظ ✓'"></button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ================= 3. نافذة بيانات المقعد المحجوز مسبقاً ================= --}}
                <div x-show="openBookedTicketModal"
                    class="fixed inset-0 z-[110] flex items-center justify-center p-4 bg-slate-900/60"
                    @click="openBookedTicketModal = false" style="display: none;">

                    <div class="bg-white border border-slate-100 shadow-2xl rounded-[2rem] p-6 max-w-md w-full flex flex-col text-right relative overflow-hidden" @click.stop>

                        <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4 flex-shrink-0">
                            <h3 class="text-base font-black flex items-center gap-2 text-slate-900">
                                <span>🎫</span> بيانات الراكب للمقعد (<span x-text="activeBookedSeat" class="text-blue-600"></span>)
                            </h3>
                            <button type="button" @click="openBookedTicketModal = false"
                                class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-all text-xs font-bold">✕</button>
                        </div>

                        <div class="space-y-4">
                            <template x-if="activeSeat">
                                <div>
                                    <template x-if="isBlockedSeat(activeSeat)">
                                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-6 text-center">
                                            <span class="text-4xl mb-3 block">🔒</span>
                                            <h4 class="text-sm font-black text-slate-700 mb-1">المقعد مغلق ومحجوز للوكالة</h4>
                                            <p class="text-[10px] text-slate-500 font-bold mb-4">هذا المقعد غير متاح للعملاء حالياً وتم حجبه.</p>
                                            <button type="button" @click="unlockSeat(activeSeat.booking_id, activeBookedSeat)"
                                                class="w-full py-2 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl text-xs font-black hover:bg-emerald-100 transition-all shadow-sm flex justify-center items-center gap-1.5 active:scale-95">
                                                <span>🔓</span> فك القفل وإتاحة المقعد
                                            </button>
                                        </div>
                                    </template>

                                    <template x-if="!isBlockedSeat(activeSeat)">
                                        <div class="space-y-3">

                                            <template x-if="!activeSeat.is_extra_seat && !activeSeat.is_extra">
                                                <div class="bg-indigo-50/50 p-4 rounded-2xl border border-indigo-100 flex items-center gap-4">
                                                    <template x-if="activeSeat.qr_code">
                                                        <div class="shrink-0 bg-white p-1.5 rounded-xl border border-indigo-100 shadow-sm">
                                                            <img :src="activeSeat.qr_code" class="w-16 h-16 object-cover rounded-lg" alt="QR Code">
                                                        </div>
                                                    </template>
                                                    <div class="flex-1 grid grid-cols-2 gap-3">
                                                        <div>
                                                            <span class="text-[10px] font-bold text-slate-400 block mb-1">الاسم الكامل</span>
                                                            <span class="text-xs font-black text-slate-800" x-text="activeSeat.passenger_name || activeSeat.name || 'غير متوفر'"></span>
                                                        </div>
                                                        <div>
                                                            <span class="text-[10px] font-bold text-slate-400 block mb-1">رقم الهوية / الجواز</span>
                                                            <span class="text-xs font-black text-slate-800 font-mono" x-text="activeSeat.passenger_national_id || activeSeat.identity || 'غير متوفر'"></span>
                                                        </div>
                                                        <div>
                                                            <span class="text-[10px] font-bold text-slate-400 block mb-1">الجنس</span>
                                                            <span class="text-[11px] font-black text-slate-800"
                                                                x-text="(activeSeat.gender === 'female' || activeSeat.gender === 'أنثى') ? '👩 أنثى' : '👨 ذكر'"></span>
                                                        </div>
                                                        <div>
                                                            <span class="text-[10px] font-bold text-slate-400 block mb-1">التسكين / الغرفة</span>
                                                            <span class="text-[11px] font-black text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-100"
                                                                x-text="seatRoomLabel(activeSeat)"></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <template x-if="activeSeat.is_extra_seat || activeSeat.is_extra">
                                                <div class="bg-amber-50/60 p-4 rounded-2xl border border-amber-200 flex items-center gap-4">
                                                    <template x-if="activeSeat.qr_code">
                                                        <div class="shrink-0 bg-white p-1.5 rounded-xl border border-amber-200 shadow-sm">
                                                            <img :src="activeSeat.qr_code" class="w-16 h-16 object-cover rounded-lg" alt="QR Code">
                                                        </div>
                                                    </template>
                                                    <div class="flex-1">
                                                        <div class="flex items-center gap-1.5 mb-3">
                                                            <span class="text-amber-500 text-sm">🔗</span>
                                                            <span class="text-[10px] font-black text-amber-800">هذا المقعد إضافي ومرتبط بالعميل الأساسي:</span>
                                                        </div>
                                                        <div class="grid grid-cols-2 gap-4">
                                                            <div>
                                                                <span class="text-[9px] font-bold text-amber-600/70 block mb-0.5">اسم العميل الأساسي</span>
                                                                <span class="text-[11px] font-black text-amber-900" x-text="activeSeat.parent_name || activeSeat.passenger_name || 'غير متوفر'"></span>
                                                            </div>
                                                            <div>
                                                                <span class="text-[9px] font-bold text-amber-600/70 block mb-0.5">هوية العميل الأساسي</span>
                                                                <span class="text-[11px] font-black text-amber-900 font-mono" x-text="activeSeat.parent_identity || activeSeat.passenger_national_id || 'غير متوفر'"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>

                                            <div class="grid grid-cols-2 gap-3">
                                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                                    <span class="text-[10px] font-bold text-slate-400 block mb-1">رقم الحجز المرجعي</span>
                                                    <span class="text-xs font-black text-slate-700 font-mono" x-text="activeSeat.booking_id ? '#' + activeSeat.booking_id : 'غير متوفر'"></span>
                                                </div>
                                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                                                    <span class="text-[10px] font-bold text-slate-400 block mb-1">حالة الحجز / التذكرة</span>
                                                    <span class="text-[11px] font-black"
                                                        :class="(activeSeat.status === 'مؤكد' || activeSeat.status === 'confirmed') ? 'text-emerald-600' : 'text-slate-700'"
                                                        x-text="seatStatusLabel(activeSeat)"></span>
                                                </div>
                                            </div>

                                            <div class="pt-3 border-t border-slate-100 space-y-2">
                                                <div class="grid grid-cols-2 gap-2">
                                                    <button type="button" @click="changeSeatNumber(activeBookedSeat)"
                                                        class="py-2.5 px-3 rounded-xl border text-xs font-black transition-all flex items-center justify-center gap-1.5 bg-amber-50 text-amber-700 border-amber-200 hover:bg-amber-100 shadow-sm active:scale-95">
                                                        <span>🪑</span><span>تغيير رقم المقعد</span>
                                                    </button>
                                                    <button type="button" @click="deleteBookedSeat(activeSeat.id, activeBookedSeat)"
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
                    class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-900/60"
                    @click="openChangeSeatModal = false" x-cloak style="display: none;">

                    <div class="bg-white border border-slate-100 shadow-2xl rounded-3xl p-6 max-w-md w-full text-right relative" @click.stop>

                        <div class="flex justify-between items-center border-b border-slate-100 pb-3 mb-4">
                            <h3 class="text-lg font-black text-slate-900 flex items-center gap-2"><span>🔄</span> تغيير رقم المقعد</h3>
                            <button @click="openChangeSeatModal = false" type="button"
                                class="w-8 h-8 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-100 transition-colors">✕</button>
                        </div>

                        <div class="space-y-4">
                            <p class="text-sm text-slate-600 font-bold">
                                المقعد الحالي: <span class="text-blue-600 font-black" x-text="seatToMove.currentNum"></span>
                            </p>
                            <div>
                                <label class="text-[11px] text-slate-500 font-bold mb-1 block">رقم المقعد الجديد المستهدف *</label>
                                <input type="number" min="1" x-model="targetSeatNumber"
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 rounded-xl px-3 py-2 text-sm font-bold outline-none"
                                    placeholder="أدخل رقم المقعد الجديد">
                            </div>
                        </div>

                        <div class="mt-6 flex gap-3">
                            <button type="button" @click="submitChangeSeat()" :disabled="isSubmitting || !targetSeatNumber"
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
