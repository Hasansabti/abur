@extends('layouts.client')

@section('content')
    <div class="container mx-auto px-4 py-8">
        <div x-data="{
            statusFilter: 'all',
            currentPage: 1,
            itemsPerPage: 4,
            bookingsData: {{ json_encode(
                $bookings->map(
                    fn($b) => [
                        'id' => $b->id,
                        'status' => (string) ($b->status ?? 'pending'),
                        'payment_status' => (string) ($b->payment_status ?? 'unpaid'),
                    ],
                ),
            ) }},
        
            openRating: false,
            selectedTrip: {},
            openEditModal: false,
            editBookingId: null,
            editNotes: '',
            editLoading: false,
        
            get filteredBookings() {
                return this.bookingsData.filter(b => {
                    if (this.statusFilter === 'all') return true;
                    if (this.statusFilter === 'upcoming') return b.status === 'upcoming' || b.status === 'confirmed' || b.status === 'requestC';
                    if (this.statusFilter === 'done') return b.status === 'completed' && b.payment_status === 'paid';
                    if (this.statusFilter === 'refunded') return b.payment_status === 'refunded';
                    if (this.statusFilter === 'cancelled') return b.status === 'cancelled';
                    return false;
                });
            },
        
            get totalPages() {
                return Math.ceil(this.filteredBookings.length / this.itemsPerPage) || 1;
            },
        
            get paginatedIds() {
                const start = (this.currentPage - 1) * this.itemsPerPage;
                return this.filteredBookings.slice(start, start + this.itemsPerPage).map(b => b.id);
            },
        
            isVisible(id) {
                return this.paginatedIds.includes(id);
            }
        }" class="space-y-5 animate-fade-in max-w-5xl mx-auto">

            {{-- 5. نافذة التقييم المنبثقة --}}
            @php
                $ratingFields = [
                    'accommodation' => '🏢 السكن الإقامي',
                    'meals' => '🍽️ الوجبات الغذائية',
                    'staff' => '👨‍💼 كادر العمل والمشرفين',
                    'organization' => '📅 التنظيم والالتزام بالوقت',
                    'price_value' => '💰 قيمة السعر مقابل الخدمة',
                    'transport' => '🚌 جودة وراحة وسائل النقل',
                    'services' => '🛠️ الخدمات الإضافية العامة',
                ];
            @endphp

            <template x-teleport="body">
            <div x-show="openRating"
                class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-md"
                x-transition x-cloak x-data="{
                    ratings: { accommodation: 0, meals: 0, staff: 0, organization: 0, price_value: 0, transport: 0, services: 0 },
                    hovers: { accommodation: 0, meals: 0, staff: 0, organization: 0, price_value: 0, transport: 0, services: 0 }
                }">

                <div @click.away="openRating = false"
                    class="bg-white dark:bg-slate-900 w-full max-w-2xl rounded-[2rem] p-6 sm:p-8 shadow-2xl relative animate-scale-up border border-slate-100 dark:border-slate-800 max-h-[90vh] overflow-y-auto text-right"
                    dir="rtl">

                    <button type="button" @click="openRating = false"
                        class="absolute top-6 left-6 text-slate-400 hover:text-slate-600 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                            </path>
                        </svg>
                    </button>

                    <div class="text-center mb-6">
                        <div
                            class="w-14 h-14 bg-amber-50 text-amber-500 text-2xl flex items-center justify-center rounded-2xl mx-auto mb-3 shadow-inner">
                            ⭐
                        </div>
                        <h2 class="text-xl font-black text-slate-900 dark:text-slate-100">تقييم تجربة الرحلة مع الوكالة</h2>
                        <p class="text-indigo-600 text-xs font-bold mt-1.5 bg-indigo-50 inline-block px-3 py-1 rounded-full"
                            x-text="selectedTrip.route"></p>
                    </div>

                    <form action="{{ route('client.ratings') }}" method="POST" class="space-y-6">
                        @csrf
                        <input type="hidden" name="booking_id" :value="selectedTrip.id">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($ratingFields as $key => $label)
                                <div
                                    class="flex items-center justify-between bg-slate-50/80 p-3.5 rounded-2xl border border-slate-100 {{ $loop->last ? 'md:col-span-2' : '' }}">
                                    <span class="text-xs font-black text-slate-700">{{ $label }}</span>
                                    <div class="flex gap-1" dir="ltr">
                                        <template x-for="i in 5">
                                            <button type="button" @mouseenter="hovers.{{ $key }} = i"
                                                @mouseleave="hovers.{{ $key }} = 0"
                                                @click="ratings.{{ $key }} = i"
                                                class="text-2xl transition-all transform hover:scale-110 focus:outline-none"
                                                :class="(hovers.{{ $key }} >= i || ratings.{{ $key }} >= i) ?
                                                'text-amber-400' : 'text-slate-200'">★</button>
                                        </template>
                                    </div>
                                    <input type="hidden" name="{{ $key }}_rating" :value="ratings.{{ $key }}">
                                </div>
                            @endforeach
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-500 mr-1 mb-2">ملاحظات إضافية
                                (اختياري)</label>
                            <textarea rows="3" name="comment" placeholder="اكتب لنا بالتفصيل عن تجربتك لمساعدتنا في تحسين الجودة..."
                                class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-sm focus:bg-white focus:border-indigo-500 outline-none transition-all resize-none font-medium text-right shadow-inner"></textarea>
                        </div>

                        <button type="submit"
                            class="w-full py-4 bg-slate-900 text-white hover:bg-indigo-600 rounded-2xl font-black text-sm shadow-lg transition-all transform active:scale-[0.99]">
                            إرسال التقييم الشامل ✨
                        </button>
                    </form>
                </div>
            </div>
            </template>

            {{-- 6. نافذة طلب التعديل المنبثقة --}}
            <template x-teleport="body">
                <div dir="rtl">
                    @include('client.partials.modification-modal')
                </div>
            </template>

            <!-- ترويسة الصفحة وشريط التصفية -->
            <div
                class="bg-white dark:bg-slate-900 p-6 rounded-3xl shadow-sm border border-slate-200/80 dark:border-slate-800 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div>
                    <h1 class="text-2xl font-black text-slate-900 dark:text-slate-100 tracking-tight">سجل الحجوزات والتذاكر 🎫</h1>
                    <p class="text-xs font-bold text-slate-500 mt-1">إدارة رحلاتك وتفاصيل تذاكر السفر بكل سهولة</p>
                </div>

                <!-- أزرار التصفية -->
                <div class="bg-slate-100 p-1.5 rounded-2xl flex gap-1 flex-wrap w-full md:w-auto">
                    @foreach (['all' => 'الكل', 'upcoming' => 'النشطة', 'done' => 'المكتملة', 'refunded' => 'المستردة', 'cancelled' => 'الملغية'] as $filterKey => $filterLabel)
                        <button @click="statusFilter = '{{ $filterKey }}'; currentPage = 1"
                            :class="statusFilter === '{{ $filterKey }}' ? 'bg-white shadow-sm text-slate-900' :
                                'text-slate-600 hover:text-slate-900'"
                            class="px-4 py-2 rounded-xl text-xs font-black transition-all">{{ $filterLabel }}</button>
                    @endforeach
                </div>
            </div>

            <!-- قائمة بطاقات الحجز -->
            @forelse($bookings as $booking)
                @php
                    $trip = $booking->trip;

                    $routeTitle =
                        $trip->title ??
                        ($trip->route ??
                            trim(
                                ($trip->from_city ?? ($trip->from ?? '')) .
                                    ' ➔ ' .
                                    ($trip->to_city ?? ($trip->to ?? '')),
                            ));
                    if ($routeTitle === '➔' || $routeTitle === '') {
                        $routeTitle = 'تفاصيل الرحلة غير متوفرة';
                    }

                    $isBus = ($trip->transport_type ?? 'bus') == 'bus';

                    // المبلغ الأساسي + الدفعات الإضافية المسددة
                    $baseAmount = (float) ($booking->total_amount ?? 0);
                    $extraPaid = (float) ($booking->extra_paid ?? 0);
                    $displayTotal = (float) ($booking->display_total ?? $baseAmount + $extraPaid);

                    // حالة الحجز
                    if ($booking->status == 'cancelled' || $booking->payment_status == 'refunded') {
                        $statusLabel = 'ملغية';
                        $statusClass = 'bg-rose-50 text-rose-700 border-rose-200';
                        $statusDot = 'bg-rose-500';
                    } elseif ($booking->status == 'completed') {
                        $statusLabel = 'تم الانتهاء';
                        $statusClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                        $statusDot = 'bg-emerald-500';
                    } elseif ($booking->status == 'requestC') {
                        $statusLabel = 'طلب إلغاء';
                        $statusClass = 'bg-amber-50 text-amber-700 border-amber-200';
                        $statusDot = 'bg-amber-500';
                    } else {
                        $statusLabel = 'مؤكد';
                        $statusClass = 'bg-sky-50 text-sky-700 border-sky-200';
                        $statusDot = 'bg-sky-500';
                    }

                    // حالة الدفع
                    $payMap = [
                        'paid' => ['تم الدفع', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                        'pending' => ['قيد الانتظار', 'bg-amber-50 text-amber-700 border-amber-200'],
                        'refunded' => ['مسترد', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
                    ];
                    [$payLabel, $payClass] = $payMap[$booking->payment_status] ?? [
                        'غير مدفوع',
                        'bg-rose-50 text-rose-700 border-rose-200',
                    ];
                @endphp

                <div x-show="isVisible({{ $booking->id }})"
                    class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm hover:shadow-lg hover:border-indigo-200 transition-all duration-300 overflow-hidden">

                    <div class="p-5 md:p-6 space-y-5">

                        {{-- الصف العلوي: رقم الحجز + الشارات --}}
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span
                                class="bg-slate-100 text-slate-600 text-xs font-mono px-3 py-1.5 rounded-xl font-black tracking-wide">
                                BN-{{ $booking->id }}
                            </span>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($booking->edit_notes === 'done')
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl text-[11px] font-black">
                                        ✏️ تم تعديل التذكرة
                                    </span>
                                @elseif(!empty($booking->edit_notes))
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-xl text-[11px] font-black">
                                        ⏳ التعديل قيد المراجعة
                                    </span>
                                @endif

                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-xl text-[11px] font-black {{ $payClass }}">
                                    💳 {{ $payLabel }}
                                </span>

                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 border rounded-xl text-[11px] font-black {{ $statusClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $statusDot }}"></span>
                                    {{ $statusLabel }}
                                </span>
                            </div>
                        </div>

                        {{-- المحتوى: الرحلة + السعر --}}
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">

                            <div class="flex items-start gap-4 min-w-0">
                                <div
                                    class="w-14 h-14 shrink-0 rounded-2xl flex items-center justify-center text-2xl {{ $isBus ? 'bg-amber-50 text-amber-600' : 'bg-sky-50 text-sky-600' }}">
                                    {{ $isBus ? '🚌' : '✈️' }}
                                </div>

                                <div class="min-w-0 space-y-2.5">
                                    <h3 class="text-lg md:text-xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                                        {{ $routeTitle }}
                                    </h3>

                                    @if ($trip)
                                        <div class="flex flex-wrap items-center gap-2 text-xs font-bold text-slate-600">
                                            @if (!empty($trip->departure_at))
                                                @php
                                                    $dep = \Carbon\Carbon::parse($trip->departure_at);
                                                @endphp
                                                <span
                                                    class="inline-flex items-center gap-1 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-100">
                                                    🛫 الذهاب: {{ $dep->format('Y-m-d') }}
                                                    <span class="text-slate-400">•</span>
                                                    <span dir="ltr">{{ $dep->format('h:i A') }}</span>
                                                </span>
                                            @endif

                                            @if (($trip->trip_type ?? '') === 'round_trip' && !empty($trip->return_at))
                                                @php
                                                    $ret = \Carbon\Carbon::parse($trip->return_at);
                                                @endphp
                                                <span
                                                    class="inline-flex items-center gap-1 bg-amber-50 text-amber-900 px-2.5 py-1.5 rounded-lg border border-amber-100">
                                                    🛬 العودة: {{ $ret->format('Y-m-d') }}
                                                    <span class="text-amber-400">•</span>
                                                    <span dir="ltr">{{ $ret->format('h:i A') }}</span>
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- السعر --}}
                            <div
                                class="shrink-0 bg-slate-50 dark:bg-slate-800/60 rounded-2xl border border-slate-100 dark:border-slate-800 px-5 py-4 md:min-w-[190px]">
                                <span class="block text-[11px] font-bold text-slate-400 mb-1">التكلفة الإجمالية</span>
                                <div class="flex items-baseline gap-1">
                                    <span class="text-3xl font-black text-slate-900 dark:text-slate-100 tracking-tight">
                                        {{ number_format($displayTotal, 2) }}
                                    </span>
                                    <span class="text-sm font-black text-emerald-600">ر.س</span>
                                </div>

                                @if ($extraPaid > 0)
                                    <div class="mt-2 pt-2 border-t border-slate-200/70 text-[11px] font-bold text-amber-800 space-y-0.5">
                                        <div class="flex justify-between gap-3">
                                            <span>قيمة الحجز</span>
                                            <span>{{ number_format($baseAmount, 2) }}</span>
                                        </div>
                                        <div class="flex justify-between gap-3">
                                            <span>+ مدفوعات إضافية</span>
                                            <span>{{ number_format($extraPaid, 2) }}</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- الأسفل: طريقة الدفع + الإجراءات --}}
                    <div
                        class="px-5 md:px-6 py-4 bg-slate-50/70 dark:bg-slate-800/40 flex flex-col md:flex-row md:items-center justify-between gap-3">

                        <div class="flex items-center gap-2 text-xs font-bold text-slate-500">
                            <span>طريقة الدفع:</span>
                            <span class="text-slate-800 font-black bg-white px-2.5 py-1 rounded-lg border border-slate-200">
                                {{ $booking->payment_method ?? 'غير محددة' }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 md:justify-end">

                            {{-- التقييم --}}
                            @if ($booking->status === 'completed' && $booking->payment_status === 'paid')
                                @if (!empty($booking->rating) || !empty($booking->is_rated))
                                    <span
                                        class="px-4 py-2.5 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl text-xs font-black flex items-center justify-center gap-1.5">
                                        تم التقييم ⭐️
                                    </span>
                                @else
                                    <button type="button"
                                        @click="openRating = true; selectedTrip = {id: {{ $booking->id }}, route: '{{ addslashes($routeTitle) }}'}"
                                        class="px-4 py-2.5 bg-amber-400 hover:bg-amber-500 text-amber-950 rounded-xl text-xs font-black transition-all flex items-center justify-center gap-1.5 shadow-sm active:scale-95">
                                        ⭐ قيّم الرحلة
                                    </button>
                                @endif
                            @endif

                            {{-- إكمال الحجز / إعادة المحاولة --}}
                            @if (in_array($booking->payment_status, ['unpaid', 'pending', 'failed']) &&
                                    !in_array($booking->status, ['cancelled', 'completed']))
                                <a href="{{ route('client.select_seat', ['id' => $booking->trip->id, 'booking_id' => $booking->id]) }}"
                                    class="px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-xs font-black text-center transition-all shadow-md shadow-amber-500/20 flex items-center justify-center gap-1.5 active:scale-95">
                                    إكمال الحجز 🔄
                                </a>
                            @endif

                            {{-- طلب تعديل --}}
                            @if (in_array($booking->status, ['upcoming', 'pending', 'confirmed', 'approved']) && empty($booking->edit_notes))
                                <button type="button"
                                    @click="openEditModal = true; editBookingId = {{ $booking->id }}; editNotes = ''"
                                    class="px-4 py-2.5 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-black transition-all active:scale-95">
                                    طلب تعديل ✏️
                                </button>
                            @endif

                            {{-- إلغاء الحجز --}}
                            @if (in_array($booking->status, ['upcoming', 'pending', 'confirmed', 'approved', 'paid']))
                                <form action="{{ route('client.cancel', $booking->id) }}" method="POST"
                                    onsubmit="return confirm('هل أنت متأكد من رغبتك في تقديم طلب إلغاء لهذا الحجز؟');"
                                    class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="px-4 py-2.5 bg-white hover:bg-rose-50 text-rose-600 border border-slate-200 hover:border-rose-200 rounded-xl text-xs font-black transition-all active:scale-95">
                                        إلغاء الحجز ❌
                                    </button>
                                </form>
                            @elseif($booking->status === 'requestC')
                                <span
                                    class="px-3 py-2.5 bg-amber-50 text-amber-700 border border-amber-200 rounded-xl text-xs font-bold">
                                    طلب الإلغاء قيد المراجعة ⏳
                                </span>
                            @endif

                            {{-- استعراض التذكرة --}}
                            @if (in_array($booking->status, ['confirmed', 'completed']) || $booking->payment_status === 'paid')
                                <a href="{{ route('client.success', ['id' => $booking->id]) }}"
                                    class="px-5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-black text-center transition-all shadow-md shadow-sky-600/20 flex items-center justify-center gap-1.5 active:scale-95">
                                    استعراض التذكرة 📄
                                </a>
                            @else
                                <button type="button"
                                    class="px-5 py-2.5 bg-slate-100 text-slate-400 cursor-not-allowed rounded-xl text-xs font-black"
                                    disabled>
                                    استعراض التذكرة 📄
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-20 bg-white dark:bg-slate-900 rounded-3xl border-2 border-dashed border-slate-200 p-8">
                    <div class="text-5xl mb-3">🌍</div>
                    <h3 class="text-base font-black text-slate-800 dark:text-slate-100 mb-1">لا توجد حجوزات مسجلة</h3>
                    <p class="text-slate-400 font-bold text-xs mb-6">يمكنك استكشاف الرحلات المتاحة وحجز رحلتك الأولى الآن
                    </p>
                    <a href="{{ route('client.trips') }}"
                        class="inline-block px-6 py-3 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-xs font-black shadow-lg shadow-sky-600/20 transition-all">
                        تصفح الرحلات المتاحة 🚌
                    </a>
                </div>
            @endforelse

            <!-- حالة لا توجد نتائج للفلتر المحدد -->
            <div x-show="filteredBookings.length === 0 && {{ $bookings->count() }} > 0"
                class="text-center py-16 bg-white dark:bg-slate-900 rounded-3xl border-2 border-dashed border-slate-200">
                <div class="text-4xl mb-2">🔍</div>
                <p class="text-slate-500 font-black text-xs">لا توجد حجوزات تطابق هذا الفلتر</p>
            </div>

            <!-- أزرار الترقيم Pagination -->
            <div x-show="totalPages > 1" class="mt-8 flex items-center justify-center gap-2">
                <button @click="if(currentPage > 1) currentPage--" :disabled="currentPage === 1"
                    :class="currentPage === 1 ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' :
                        'bg-white text-slate-700 hover:bg-slate-100 border-slate-200 active:scale-95'"
                    class="px-4 py-2 rounded-xl border text-xs font-black transition-all shadow-sm">
                    السابق
                </button>

                <template x-for="page in totalPages" :key="page">
                    <button @click="currentPage = page"
                        :class="currentPage === page ? 'bg-sky-600 text-white shadow-md shadow-sky-600/20' :
                            'bg-white text-slate-600 hover:bg-slate-100 border-slate-200'"
                        class="w-9 h-9 rounded-xl border text-xs font-black transition-all flex items-center justify-center"
                        x-text="page">
                    </button>
                </template>

                <button @click="if(currentPage < totalPages) currentPage++" :disabled="currentPage === totalPages"
                    :class="currentPage === totalPages ? 'opacity-40 cursor-not-allowed bg-slate-100 text-slate-400' :
                        'bg-white text-slate-700 hover:bg-slate-100 border-slate-200 active:scale-95'"
                    class="px-4 py-2 rounded-xl border text-xs font-black transition-all shadow-sm">
                    التالي
                </button>
            </div>

        </div>
    </div>
@endsection