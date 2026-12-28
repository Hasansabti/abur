@extends('layouts.agency')

@section('content')
    @php
        // خريطة حالات الرحلة (الاسم + الألوان) لتقليل التكرار
        $statusMap = [
            'active' => ['في الطريق', 'bg-emerald-50 text-emerald-700'],
            'completed' => ['تمت الرحلة', 'bg-blue-50 text-blue-700'],
            'تمت الرحلة' => ['تمت الرحلة', 'bg-blue-50 text-blue-700'],
            'approved' => ['معتمدة', 'bg-emerald-50 text-emerald-700'],
            'pending' => ['قيد المراجعة', 'bg-amber-50 text-amber-700'],
            'published' => ['قيد المراجعة', 'bg-amber-50 text-amber-700'],
            'draft' => ['مسودة', 'bg-slate-100 text-slate-600'],
            'cancellation_requested' => ['تم طلب إلغاء الرحلة', 'bg-orange-50 text-orange-700'],
            'cancelled' => ['ملغاة', 'bg-rose-50 text-rose-700'],
        ];
        $defaultStatus = ['مرفوضة', 'bg-rose-50 text-rose-700'];
        $isScheduledTab = ($tab ?? 'regular') === 'scheduled';

        $employee = auth('employee')->user();
        $employeePerms = $employee?->permissions ?? [];
        if (is_string($employeePerms)) {
            $employeePerms = json_decode($employeePerms, true) ?? [];
        }
        $canAddBooking = !auth('employee')->check()
            || ($employee->role ?? null) === 'admin'
            || in_array('bookings', (array) $employeePerms, true);
    @endphp

    {{-- الحاوية الرئيسية للتحكم بالصفحة والمودالات العامة --}}
    <div x-data="{
        deleteModal: false,
        qrModal: false,
        qrUrl: '',
        qrTitle: '',
        activeSeatZone: 'any',
        deleteUrl: '',
        openBusModal: new URLSearchParams(window.location.search).has('selected_trip_id')
    }" x-cloak>

        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-8">
            <div class="max-w-7xl mx-auto">

                {{-- رأس الصفحة --}}
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
                    <div>
                        <h3 class="text-2xl font-bold text-slate-800">إدارة وجدولة الرحلات</h3>
                        <p class="text-slate-400 text-xs font-bold mt-1">
                            تتبع رحلاتك الحالية، المقاعد المتاحة، وإدارة مخططات الحافلات والطائرات.
                        </p>
                    </div>
                    <a href="{{ route('agency.trips.create') }}"
                        class="px-5 py-3 bg-primary-600 text-white rounded-xl font-bold text-sm hover:bg-primary-700 transition-all flex items-center gap-2">
                        إضافة رحلة جديدة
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
                                text: "{{ session('success') }}",
                                confirmButtonText: 'حسناً',
                                confirmButtonColor: '#2563eb',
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
                                text: "{{ session('error') }}",
                                confirmButtonText: 'موافق',
                                confirmButtonColor: '#2563eb',
                                target: 'body'
                            });
                        });
                    </script>
                @endif

                {{-- إحصائيات لوحة التحكم التشغيلية --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-px mb-8 bg-slate-200 border border-slate-200 rounded-xl overflow-hidden">
                    <div class="bg-white p-5">
                        <div>
                            <span class="text-slate-500 text-xs font-medium block">إجمالي الرحلات</span>
                            <span class="text-2xl font-bold text-primary-600 mt-1 block">{{ $regularCount + $scheduledCount }}</span>
                        </div>
                    </div>

                    <div class="bg-white p-5">
                        <div>
                            <span class="text-slate-500 text-xs font-medium block">الرحلات النشطة (الصفحة)</span>
                            <span class="text-2xl font-bold text-emerald-600 mt-1 block">{{ $trips->where('status', 'active')->count() }}</span>
                        </div>
                    </div>

                    <div class="bg-white p-5">
                        <div>
                            <span class="text-slate-500 text-xs font-medium block">المقاعد المحجوزة حالياً</span>
                            <span class="text-2xl font-bold text-sky-600 mt-1 block">{{ $trips->sum('booked_count') }}
                                <span class="text-xs font-bold">مقعد</span></span>
                        </div>
                    </div>

                    <div class="bg-white p-5">
                        <div>
                            <span class="text-slate-500 text-xs font-medium block">نسبة إشغال الحجوزات</span>
                            @php
                                $totalSeatsAll = $trips->sum('total_seats');
                                $totalBookedAll = $trips->sum('booked_count');
                                $occupancyRate = $totalSeatsAll > 0 ? round(($totalBookedAll / $totalSeatsAll) * 100) : 0;
                            @endphp
                            <span class="text-2xl font-bold text-violet-600 mt-1 block">{{ $occupancyRate }}%</span>
                        </div>
                    </div>
                </div>

                {{-- تبويبات: الرحلات العادية / الرحلات المجدولة --}}
                <div class="flex items-center gap-2 mb-4">
                    <a href="{{ route('agency.trips.index', array_filter(['tab' => 'regular', 'selected_trip_id' => request('selected_trip_id')])) }}"
                        class="px-5 py-2.5 rounded-lg text-xs font-semibold transition-all inline-flex items-center gap-2
                        {{ !$isScheduledTab ? 'bg-primary-600 text-white shadow-md' : 'bg-white text-slate-500 border border-slate-100 hover:bg-slate-100' }}">
                        الرحلات العادية
                        <span class="px-2 py-0.5 rounded-full text-xs {{ !$isScheduledTab ? 'bg-white/20' : 'bg-slate-100' }}">{{ $regularCount }}</span>
                    </a>
                    <a href="{{ route('agency.trips.index', array_filter(['tab' => 'scheduled', 'selected_trip_id' => request('selected_trip_id')])) }}"
                        class="px-5 py-2.5 rounded-lg text-xs font-semibold transition-all inline-flex items-center gap-2
                        {{ $isScheduledTab ? 'bg-primary-600 text-white shadow-md' : 'bg-white text-slate-500 border border-slate-100 hover:bg-slate-100' }}">
                        الرحلات المجدولة
                        <span class="px-2 py-0.5 rounded-full text-xs {{ $isScheduledTab ? 'bg-white/20' : 'bg-slate-100' }}">{{ $scheduledCount }}</span>
                    </a>
                </div>

                {{-- شريط البحث والفلترة --}}
                <div class="mb-6 bg-white p-4 rounded-xl border border-slate-100 shadow-sm">
                    <form action="{{ route('agency.trips.index') }}" method="GET"
                        class="flex flex-col md:flex-row gap-3 items-center justify-between">
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        @if (request('selected_trip_id'))
                            <input type="hidden" name="selected_trip_id" value="{{ request('selected_trip_id') }}">
                        @endif

                        <div class="relative w-full md:w-96">
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="ابحث عن رحلة باسمها أو رقم التعريف (#)..."
                                class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold text-slate-700 focus:outline-none focus:border-primary-500 transition-all">
                        </div>

                        <div class="flex items-center gap-2 w-full md:w-auto">
                            <button type="submit"
                                class="px-5 py-2.5 bg-primary-600 text-white font-bold text-xs rounded-lg hover:bg-primary-700 transition-all shadow-sm">
                                بحث
                            </button>
                            @if (request('search'))
                                <a href="{{ route('agency.trips.index', array_filter(['tab' => $tab, 'selected_trip_id' => request('selected_trip_id')])) }}"
                                    class="px-4 py-2.5 bg-slate-100 text-slate-600 font-bold text-xs rounded-lg hover:bg-slate-200 transition-all">
                                    إلغاء البحث
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">

                    @if ($isScheduledTab)
                        {{-- ========== قائمة الرحلات المجدولة ========== --}}
                        <ul class="divide-y divide-slate-50">
                            @forelse ($trips as $t)
                                @php
                                    $soldSeats = $t->total_seats - $t->available_seats;
                                    $percentage = $t->total_seats > 0 ? ($soldSeats / $t->total_seats) * 100 : 0;
                                    [$statusLabel, $statusClass] = $statusMap[$t->status] ?? $defaultStatus;
                                @endphp

                                <li class="p-5 flex flex-col lg:flex-row lg:items-center gap-4 hover:bg-slate-50/50 transition-colors">

                                    {{-- التاريخ --}}
                                    <div class="shrink-0 w-24 text-center bg-slate-50 border border-slate-100 rounded-lg py-3">
                                        <div class="text-sm font-semibold text-slate-800">{{ $t->date }}</div>
                                        <div class="text-xs font-bold text-slate-400 mt-0.5">{{ $t->departure_at }}</div>
                                    </div>

                                    {{-- العنوان والتفاصيل --}}
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-slate-400 text-xs font-mono">#{{ $t->id }}</span>
                                            <span class="font-semibold text-slate-800 truncate">{{ $t->title }}</span>
                                            <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusClass }}">{{ $statusLabel }}</span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3 mt-2 text-xs font-bold text-slate-500">
                                            <span>{{ $t->transport_type === 'flight' ? 'طيران' : 'حافلة برية' }}</span>
                                            <span>{{ $t->days }} أيام</span>
                                            <span class="inline-flex items-center gap-2">
                                                <span class="w-20 bg-slate-100 h-1.5 rounded-full overflow-hidden inline-block">
                                                    <span class="bg-primary-600 h-full rounded-full block" style="width: {{ $percentage }}%"></span>
                                                </span>
                                                {{ $soldSeats }} / {{ $t->total_seats }}
                                            </span>

                                            @if ($t->needs_resources)
                                                <span class="block mt-1 text-xs font-medium text-amber-700">يحتاج تخصيص باص/سائق</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- الإجراءات --}}
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($canAddBooking && !in_array($t->status, ['cancelled', 'draft', 'cancellation_requested'], true))
                                            <a href="{{ route('agency.addbookings', ['tab' => 'scheduled', 'selected_trip_id' => $t->id]) }}"
                                                title="إضافة حجز"
                                                class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors bg-primary-600 border-primary-600 text-white hover:bg-primary-700">
                                                حجز
                                            </a>
                                        @endif
                                        <a href="{{ route('agency.trips.edit', $t->id) }}"
                                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors bg-primary-50 border-primary-100 text-primary-700 hover:bg-primary-100">
                                            {{ $t->needs_resources ? 'تخصيص' : 'تعديل' }}
                                        </a>
                                        <button type="button"
                                            @click="qrUrl = '{{ route('client.rate.public', ['agency' => $t->agency_id]) }}?trip_id={{ $t->id }}'; qrTitle = @js($t->title); qrModal = true"
                                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors bg-white border-slate-200 text-slate-700 hover:bg-slate-50">
                                            QR التقييم
                                        </button>
                                        <button type="button"
                                            @click="deleteUrl = '{{ route('agency.trips.request-cancellation', $t->id) }}'; deleteModal = true"
                                            class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors border-transparent text-rose-600 hover:bg-rose-50">
                                            إلغاء
                                        </button>
                                    </div>
                                </li>
                            @empty
                                <li class="p-12 text-center text-slate-400 font-bold">
                                    لا توجد رحلات مجدولة حالياً.
                                </li>
                            @endforelse
                        </ul>
                    @else
                        {{-- ========== جدول الرحلات العادية ========== --}}
                        <div class="overflow-x-auto">
                            <table class="w-full text-right border-collapse">
                                <thead>
                                    <tr class="bg-primary-50/60 border-b border-primary-100 text-slate-600 text-xs font-semibold">
                                        <th class="px-4 py-3.5">معرف الرحلة</th>
                                        <th class="px-4 py-3.5">عنوان / مسار الرحلة</th>
                                        <th class="px-4 py-3.5">نوع النقل</th>
                                        <th class="px-4 py-3.5">تاريخ ووقت المغادرة</th>
                                        <th class="px-4 py-3.5">المدة</th>
                                        <th class="px-4 py-3.5">المقاعد المباعة</th>
                                        <th class="px-4 py-3.5">حالة الرحلة</th>
                                        <th class="px-4 py-3.5 text-center">إجراءات التحكم</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-50 text-sm font-bold text-slate-700">
                                    @forelse ($trips as $t)
                                        @php
                                            $soldSeats = $t->total_seats - $t->available_seats;
                                            $percentage = $t->total_seats > 0 ? ($soldSeats / $t->total_seats) * 100 : 0;
                                            [$statusLabel, $statusClass] = $statusMap[$t->status] ?? $defaultStatus;
                                        @endphp

                                        <tr class="hover:bg-slate-50/50 transition-colors">
                                            <td class="px-4 py-3.5 text-slate-400 text-xs font-mono">#{{ $t->id }}</td>

                                            <td class="px-4 py-3.5">
                                                <div class="font-semibold text-slate-800">{{ $t->title }}</div>
                                                @if ($t->needs_resources)
                                                    <span class="block mt-1 text-xs font-medium text-amber-700">يحتاج تخصيص باص/سائق</span>
                                                @endif
                                            </td>

                                            <td class="px-4 py-3.5">
                                                @if ($t->transport_type === 'flight')
                                                    <span class="text-slate-600">طيران</span>
                                                @else
                                                    <span class="text-slate-600">حافلة برية</span>
                                                @endif
                                            </td>

                                            <td class="px-4 py-3.5">
                                                <div class="text-slate-700">{{ $t->date }}</div>
                                                <div class="text-slate-400 text-xs font-medium mt-0.5">{{ $t->departure_at }}</div>
                                            </td>

                                            <td class="px-4 py-3.5 text-slate-500">{{ $t->days }} أيام</td>

                                            <td class="px-4 py-3.5">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-24 bg-slate-100 h-2 rounded-full overflow-hidden">
                                                        <div class="bg-primary-600 h-full rounded-full" style="width: {{ $percentage }}%"></div>
                                                    </div>
                                                    <span class="text-xs font-semibold text-slate-800">{{ $soldSeats }} / {{ $t->total_seats }}</span>
                                                </div>
                                            </td>

                                            <td class="px-4 py-3.5">
                                                <span class="inline-block px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap {{ $statusClass }}">{{ $statusLabel }}</span>
                                            </td>

                                            <td class="px-4 py-3.5 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <a href="{{ route('agency.trips.edit', $t->id) }}"
                                                        class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors bg-primary-50 border-primary-100 text-primary-700 hover:bg-primary-100">
                                                        تعديل
                                                    </a>
                                                    <button type="button"
                                                        @click="qrUrl = '{{ route('client.rate.public', ['agency' => $t->agency_id]) }}?trip_id={{ $t->id }}'; qrTitle = @js($t->title); qrModal = true"
                                                        class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors bg-white border-slate-200 text-slate-700 hover:bg-slate-50">
                                                        QR التقييم
                                                    </button>
                                                    <button type="button"
                                                        @click="deleteUrl = '{{ route('agency.trips.request-cancellation', $t->id) }}'; deleteModal = true"
                                                        class="px-3 py-1.5 rounded-lg border text-xs font-semibold whitespace-nowrap transition-colors border-transparent text-rose-600 hover:bg-rose-50">
                                                        طلب إلغاء
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="p-12 text-center text-slate-400 font-bold">
                                                لا توجد أي رحلات مسجلة مطابقة للبحث حالياً.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif

                    {{-- الترقيم --}}
                    @if ($trips->hasPages())
                        <div class="px-4 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-4">
                            <div class="text-xs text-slate-500 font-bold">
                                عرض من {{ $trips->firstItem() ?? 0 }} إلى {{ $trips->lastItem() ?? 0 }} من إجمالي
                                {{ $trips->total() }} رحلة
                            </div>
                            <div>{{ $trips->links() }}</div>
                        </div>
                    @endif
                </div>

            </div>
        </main>

        {{-- مودال الحذف الرئيسي للرحلة --}}
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4" x-show="deleteModal" x-transition x-cloak
            style="display: none;">
            <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm" @click="deleteModal = false"></div>
            <div class="bg-white rounded-xl p-8 max-w-sm w-full shadow-2xl relative z-10 text-center">
                <h3 class="text-lg font-semibold text-slate-800 mb-2">تأكيد طلب إلغاء الرحلة</h3>
                <p class="text-slate-400 font-bold text-xs mb-6">سيتم تقديم طلب لإلغاء هذه الرحلة وتغيير حالتها في النظام.</p>

                <form :action="deleteUrl" method="POST" class="flex flex-col gap-2">
                    @csrf
                    @method('PATCH')

                    <button type="submit"
                        class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white font-semibold rounded-xl text-sm transition-all">
                        نعم، إرسال طلب الإلغاء
                    </button>
                    <button type="button" @click="deleteModal = false"
                        class="w-full py-3 bg-slate-50 text-slate-500 font-semibold rounded-xl text-sm border border-slate-100 hover:bg-slate-100 transition-all">
                        تراجع
                    </button>
                </form>
            </div>
        </div>

        {{-- مودال عرض وطباعة QR Code --}}
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4" x-show="qrModal" x-transition x-cloak
            style="display: none;">
            <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm" @click="qrModal = false"></div>
            <div class="bg-white rounded-lg px-4 py-3.5 max-w-sm w-full shadow-2xl relative z-10 text-center">
                <h3 class="text-base font-semibold text-slate-800" x-text="qrTitle"></h3>
                <p class="text-slate-400 font-bold text-xs mt-1 mb-4">امسح الرمز لتقييم الرحلة من الباص</p>

                <div class="bg-slate-50 p-4 rounded-lg border border-slate-100 inline-block my-2">
                    <template x-if="qrUrl">
                        <img :src="'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrUrl)"
                            alt="QR Code" class="w-48 h-48 mx-auto rounded-xl shadow-sm">
                    </template>
                </div>

                <div class="flex flex-col gap-2 mt-4">
                    <button onclick="window.print()" type="button"
                        class="w-full py-3 bg-primary-600 text-white font-semibold rounded-xl text-xs shadow-md hover:bg-primary-700 transition-all">
                        طباعة ملصق الـ QR
                    </button>
                    <button type="button" @click="qrModal = false"
                        class="w-full py-2.5 bg-slate-100 text-slate-600 font-bold rounded-xl text-xs">
                        إغلاق
                    </button>
                </div>
            </div>
        </div>

    </div>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    {{-- مكتبة توليد ملفات الـ PDF مباشرة من المتصفح --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <script>
        function downloadSecurityReport(tripId, buttonElement) {
            const originalText = buttonElement.innerHTML;
            buttonElement.disabled = true;
            buttonElement.innerHTML = 'جاري التحضير...';

            fetch('/agency/trips/' + tripId + '/security-manifest-data')
                .then(response => {
                    if (!response.ok) throw new Error('فشل في جلب البيانات');
                    return response.json();
                })
                .then(data => {
                    let passengerRows = '';

                    if (data.passengers && data.passengers.length > 0) {
                        data.passengers.forEach((p, index) => {
                            if (String(p.seat_number).toUpperCase().startsWith('H')) {
                                return;
                            }

                            passengerRows += `
                            <tr style="background: ${index % 2 === 0 ? '#ffffff' : '#f8fafc'}; border-bottom: 1.5px solid #e2e8f0;">
                                <td style="padding: 10px; border-left: 1px solid #e2e8f0; text-align: center; font-weight: bold; color: #475569;">${index + 1}</td>
                                <td style="padding: 10px; border-left: 1px solid #e2e8f0; text-align: center; font-weight: 900; color: #2563eb;">${p.seat_number}</td>
                                <td style="padding: 10px; border-left: 1px solid #e2e8f0; text-align: right; padding-right: 15px; font-weight: 800; color: #1e293b;">${p.name}</td>
                                <td style="padding: 10px; border-left: 1px solid #e2e8f0; text-align: center; font-family: monospace; font-weight: bold; color: #334155; letter-spacing: 1px;">${p.identity}</td>
                                <td style="padding: 10px; text-align: center; font-weight: bold;">${p.gender === 'female' ? 'أنثى' : 'ذكر'}</td>
                            </tr>`;
                        });
                    } else {
                        passengerRows = `
                        <tr>
                            <td colspan="5" style="padding: 25px; text-align: center; color: #64748b; font-weight: bold;">
                                لا يوجد ركاب مسجلين في هذه الرحلة حتى الآن
                            </td>
                        </tr>`;
                    }

                    const trip = data.trip || {};
                    const agency = data.agency || {};
                    const isFlightTrip = trip.transport_type === 'flight';

                    const plateLetters = trip.plate_letters || '---';
                    const plateNumbers = trip.plate_numbers || '----';

                    const passengersList = data.passengers || data.bookings || [];
                    const totalPassengers = passengersList.length;

                    const maleCount = passengersList.filter(p => p.gender === 'male' || p.gender === 'ذكر' || p
                        .gender === 'M').length;
                    const femaleCount = passengersList.filter(p => p.gender === 'female' || p.gender === 'أنثى' || p
                        .gender === 'F').length;

                    const busCapacity = (trip.bus && trip.bus.capacity) ? trip.bus.capacity : (trip.total_seats || 0);
                    const remainingSeats = busCapacity - totalPassengers;

                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalText;
                })
                .catch(error => {
                    console.error('خطأ:', error);
                    alert('حدث خطأ أثناء جلب البيانات، الرجاء التحقق من اتصالك بالإنترنت أو الخادم.');
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalText;
                });
        }
    </script>
@endsection