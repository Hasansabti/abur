@extends('layouts.agency')

@section('content')
    @php
        // خريطة حالات الرحلة (الاسم + الألوان) لتقليل التكرار
        $statusMap = [
            'active' => ['في الطريق', 'bg-emerald-50 border-emerald-100 text-emerald-600'],
            'completed' => ['تمت الرحلة', 'bg-blue-50 border-blue-100 text-blue-600'],
            'تمت الرحلة' => ['تمت الرحلة', 'bg-blue-50 border-blue-100 text-blue-600'],
            'approved' => ['معتمدة', 'bg-emerald-50 border-emerald-100 text-emerald-600'],
            'pending' => ['قيد المراجعة', 'bg-amber-50 border-amber-100 text-amber-600'],
            'published' => ['قيد المراجعة', 'bg-amber-50 border-amber-100 text-amber-600'],
            'draft' => ['مسودة', 'bg-slate-100 border-slate-200 text-slate-600'],
            'cancellation_requested' => ['تم طلب إلغاء الرحلة', 'bg-orange-50 border-orange-100 text-orange-600'],
            'cancelled' => ['ملغاة', 'bg-rose-50 border-rose-100 text-rose-600'],
        ];
        $defaultStatus = ['مرفوضة', 'bg-rose-50 border-rose-100 text-rose-600'];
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
                        <h3 class="text-2xl font-black text-slate-800">إدارة وجدولة الرحلات 🚍 ✈️</h3>
                        <p class="text-slate-400 text-xs font-bold mt-1">
                            تتبع رحلاتك الحالية، المقاعد المتاحة، وإدارة مخططات الحافلات والطائرات .
                        </p>
                    </div>
                    <a href="{{ route('agency.trips.create') }}"
                        class="px-5 py-3 bg-blue-600 text-white rounded-xl font-bold text-sm shadow-md shadow-blue-200 hover:bg-blue-700 transition-all active:scale-95 flex items-center gap-2">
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
                                text: "{{ session('success') }}",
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
                                text: "{{ session('error') }}",
                                confirmButtonText: 'موافق',
                                confirmButtonColor: '#dc3545',
                                target: 'body'
                            });
                        });
                    </script>
                @endif

                {{-- إحصائيات لوحة التحكم التشغيلية --}}
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] font-black uppercase tracking-wider block">إجمالي الرحلات</span>
                            <span class="text-2xl font-black text-slate-800 mt-1 block">{{ $regularCount + $scheduledCount }}</span>
                        </div>
                        <div class="w-11 h-11 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-lg">🗺️</div>
                    </div>

                    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] font-black uppercase tracking-wider block">الرحلات النشطة (الصفحة)</span>
                            <span class="text-2xl font-black text-emerald-600 mt-1 block">{{ $trips->where('status', 'active')->count() }}</span>
                        </div>
                        <div class="w-11 h-11 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-lg">✅</div>
                    </div>

                    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] font-black uppercase tracking-wider block">المقاعد المحجوزة حالياً</span>
                            <span class="text-2xl font-black text-blue-600 mt-1 block">{{ $trips->sum('booked_count') }}
                                <span class="text-[11px] font-bold">مقعد</span></span>
                        </div>
                        <div class="w-11 h-11 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-lg">🎟️</div>
                    </div>

                    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between">
                        <div>
                            <span class="text-slate-400 text-[10px] font-black uppercase tracking-wider block">نسبة إشغال الحجوزات</span>
                            @php
                                $totalSeatsAll = $trips->sum('total_seats');
                                $totalBookedAll = $trips->sum('booked_count');
                                $occupancyRate = $totalSeatsAll > 0 ? round(($totalBookedAll / $totalSeatsAll) * 100) : 0;
                            @endphp
                            <span class="text-2xl font-black text-purple-600 mt-1 block">{{ $occupancyRate }}%</span>
                        </div>
                        <div class="w-11 h-11 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center text-lg">📈</div>
                    </div>
                </div>

                {{-- تبويبات: الرحلات العادية / الرحلات المجدولة --}}
                <div class="flex items-center gap-2 mb-4">
                    <a href="{{ route('agency.trips.index', array_filter(['tab' => 'regular', 'selected_trip_id' => request('selected_trip_id')])) }}"
                        class="px-5 py-2.5 rounded-2xl text-xs font-black transition-all inline-flex items-center gap-2
                        {{ !$isScheduledTab ? 'bg-slate-900 text-white shadow-md' : 'bg-white text-slate-500 border border-slate-100 hover:bg-slate-100' }}">
                        🚍 الرحلات العادية
                        <span class="px-2 py-0.5 rounded-full text-[10px] {{ !$isScheduledTab ? 'bg-white/20' : 'bg-slate-100' }}">{{ $regularCount }}</span>
                    </a>
                    <a href="{{ route('agency.trips.index', array_filter(['tab' => 'scheduled', 'selected_trip_id' => request('selected_trip_id')])) }}"
                        class="px-5 py-2.5 rounded-2xl text-xs font-black transition-all inline-flex items-center gap-2
                        {{ $isScheduledTab ? 'bg-slate-900 text-white shadow-md' : 'bg-white text-slate-500 border border-slate-100 hover:bg-slate-100' }}">
                        🗓️ الرحلات المجدولة
                        <span class="px-2 py-0.5 rounded-full text-[10px] {{ $isScheduledTab ? 'bg-white/20' : 'bg-slate-100' }}">{{ $scheduledCount }}</span>
                    </a>
                </div>

                {{-- شريط البحث والفلترة --}}
                <div class="mb-6 bg-white p-4 rounded-3xl border border-slate-100 shadow-sm">
                    <form action="{{ route('agency.trips.index') }}" method="GET"
                        class="flex flex-col md:flex-row gap-3 items-center justify-between">
                        <input type="hidden" name="tab" value="{{ $tab }}">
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
                                <a href="{{ route('agency.trips.index', array_filter(['tab' => $tab, 'selected_trip_id' => request('selected_trip_id')])) }}"
                                    class="px-4 py-2.5 bg-slate-100 text-slate-600 font-bold text-xs rounded-2xl hover:bg-slate-200 transition-all">
                                    إلغاء البحث ✖
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-[2rem] border border-slate-100 shadow-sm overflow-hidden">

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
                                    <div class="shrink-0 w-24 text-center bg-slate-50 border border-slate-100 rounded-2xl py-3">
                                        <div class="text-sm font-black text-slate-800">{{ $t->date }}</div>
                                        <div class="text-[11px] font-bold text-slate-400 mt-0.5">{{ $t->departure_at }}</div>
                                    </div>

                                    {{-- العنوان والتفاصيل --}}
                                    <div class="flex-1 min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-slate-400 text-xs font-mono">#{{ $t->id }}</span>
                                            <span class="font-black text-slate-800 truncate">{{ $t->title }}</span>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-md border text-[10px] font-black {{ $statusClass }}">● {{ $statusLabel }}</span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3 mt-2 text-[11px] font-bold text-slate-500">
                                            <span>{{ $t->transport_type === 'flight' ? '✈️ طيران' : '🚌 حافلة برية' }}</span>
                                            <span>⏱️ {{ $t->days }} أيام</span>
                                            <span class="inline-flex items-center gap-2">
                                                <span class="w-20 bg-slate-100 h-1.5 rounded-full overflow-hidden inline-block">
                                                    <span class="bg-blue-600 h-full rounded-full block" style="width: {{ $percentage }}%"></span>
                                                </span>
                                                {{ $soldSeats }} / {{ $t->total_seats }}
                                            </span>

                                            @if ($t->needs_resources)
                                                <span class="text-[10px] font-black text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                                    ⚠️ يحتاج تخصيص باص/سائق
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- الإجراءات --}}
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        @if ($canAddBooking && !in_array($t->status, ['cancelled', 'draft', 'cancellation_requested'], true))
                                            <a href="{{ route('agency.addbookings', ['tab' => 'scheduled', 'selected_trip_id' => $t->id]) }}"
                                                title="إضافة حجز"
                                                class="p-2.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                                🎫 حجز
                                            </a>
                                        @endif
                                        <a href="{{ route('agency.trips.edit', $t->id) }}"
                                            class="p-2.5 bg-sky-50 text-sky-600 hover:bg-sky-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                            ✏️ {{ $t->needs_resources ? 'تخصيص' : 'تعديل' }}
                                        </a>
                                        <button type="button"
                                            @click="qrUrl = '{{ route('client.rate.public', ['agency' => $t->agency_id]) }}?trip_id={{ $t->id }}'; qrTitle = '{{ $t->title }}'; qrModal = true"
                                            class="p-2.5 bg-amber-50 text-amber-600 hover:bg-amber-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                            📱 QR
                                        </button>
                                        <button type="button"
                                            @click="deleteUrl = '{{ route('agency.trips.request-cancellation', $t->id) }}'; deleteModal = true"
                                            class="p-2.5 bg-amber-50 text-amber-600 hover:bg-amber-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                            🚫 إلغاء
                                        </button>
                                    </div>
                                </li>
                            @empty
                                <li class="p-12 text-center text-slate-400 font-bold">
                                    <div class="text-3xl mb-2">🗓️</div>
                                    لا توجد رحلات مجدولة حالياً.
                                </li>
                            @endforelse
                        </ul>
                    @else
                        {{-- ========== جدول الرحلات العادية ========== --}}
                        <div class="overflow-x-auto">
                            <table class="w-full text-right border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-400 text-[11px] font-black uppercase tracking-wider">
                                        <th class="p-6">معرف الرحلة</th>
                                        <th class="p-6">عنوان / مسار الرحلة</th>
                                        <th class="p-6">نوع النقل</th>
                                        <th class="p-6">تاريخ ووقت المغادرة</th>
                                        <th class="p-6">المدة</th>
                                        <th class="p-6">المقاعد المباعة</th>
                                        <th class="p-6">حالة الرحلة</th>
                                        <th class="p-6 text-center">إجراءات التحكم</th>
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
                                            <td class="p-6 text-slate-400 text-xs font-mono">#{{ $t->id }}</td>

                                            <td class="p-6">
                                                <div class="font-black text-slate-800">{{ $t->title }}</div>
                                                @if ($t->needs_resources)
                                                    <span class="inline-flex items-center gap-1 mt-2 text-[10px] font-black text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                                                        ⚠️ يحتاج تخصيص باص/سائق
                                                    </span>
                                                @endif
                                            </td>

                                            <td class="p-6">
                                                @if ($t->transport_type === 'flight')
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-indigo-50 border border-indigo-100 text-indigo-600 rounded-full text-[10px] font-black">✈️ طيران</span>
                                                @else
                                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 border border-amber-100 text-amber-600 rounded-full text-[10px] font-black">🚌 حافلة برية</span>
                                                @endif
                                            </td>

                                            <td class="p-6">
                                                <div class="text-slate-700">{{ $t->date }}</div>
                                                <div class="text-slate-400 text-[11px] font-medium mt-0.5">{{ $t->departure_at }}</div>
                                            </td>

                                            <td class="p-6 text-slate-500">{{ $t->days }} أيام</td>

                                            <td class="p-6">
                                                <div class="flex items-center gap-2">
                                                    <div class="w-24 bg-slate-100 h-2 rounded-full overflow-hidden">
                                                        <div class="bg-blue-600 h-full rounded-full" style="width: {{ $percentage }}%"></div>
                                                    </div>
                                                    <span class="text-xs font-black text-slate-800">{{ $soldSeats }} / {{ $t->total_seats }}</span>
                                                </div>
                                            </td>

                                            <td class="p-6">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md border text-[10px] font-black {{ $statusClass }}">● {{ $statusLabel }}</span>
                                            </td>

                                            <td class="p-6 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <a href="{{ route('agency.trips.edit', $t->id) }}"
                                                        class="p-2.5 bg-sky-50 text-sky-600 hover:bg-sky-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                                        ✏️ تعديل
                                                    </a>
                                                    <button type="button"
                                                        @click="qrUrl = '{{ route('client.rate.public', ['agency' => $t->agency_id]) }}?trip_id={{ $t->id }}'; qrTitle = '{{ $t->title }}'; qrModal = true"
                                                        class="p-2.5 bg-amber-50 text-amber-600 hover:bg-amber-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                                        📱 QR التقييم
                                                    </button>
                                                    <button type="button"
                                                        @click="deleteUrl = '{{ route('agency.trips.request-cancellation', $t->id) }}'; deleteModal = true"
                                                        class="p-2.5 bg-amber-50 text-amber-600 hover:bg-amber-100 rounded-xl transition-all active:scale-95 text-xs font-black inline-flex items-center gap-1">
                                                        🚫 طلب إلغاء
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="p-12 text-center text-slate-400 font-bold">
                                                <div class="text-3xl mb-2">📭</div>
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
                        <div class="p-6 border-t border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-4">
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
            <div class="bg-white rounded-[2rem] p-8 max-w-sm w-full shadow-2xl relative z-10 text-center">
                <div class="w-14 h-14 bg-amber-50 text-amber-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4">🚫</div>

                <h3 class="text-lg font-black text-slate-800 mb-2">تأكيد طلب إلغاء الرحلة</h3>
                <p class="text-slate-400 font-bold text-xs mb-6">سيتم تقديم طلب لإلغاء هذه الرحلة وتغيير حالتها في النظام.</p>

                <form :action="deleteUrl" method="POST" class="flex flex-col gap-2">
                    @csrf
                    @method('PATCH')

                    <button type="submit"
                        class="w-full py-3 bg-amber-600 hover:bg-amber-700 text-white font-black rounded-xl text-sm transition-all">
                        نعم، إرسال طلب الإلغاء
                    </button>
                    <button type="button" @click="deleteModal = false"
                        class="w-full py-3 bg-slate-50 text-slate-500 font-black rounded-xl text-sm border border-slate-100 hover:bg-slate-100 transition-all">
                        تراجع
                    </button>
                </form>
            </div>
        </div>

        {{-- مودال عرض وطباعة QR Code --}}
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4" x-show="qrModal" x-transition x-cloak
            style="display: none;">
            <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm" @click="qrModal = false"></div>
            <div class="bg-white rounded-[2.5rem] p-6 max-w-sm w-full shadow-2xl relative z-10 text-center">
                <div class="w-12 h-12 bg-amber-50 text-amber-500 rounded-2xl flex items-center justify-center text-xl mx-auto mb-3">⭐</div>

                <h3 class="text-base font-black text-slate-800" x-text="qrTitle"></h3>
                <p class="text-slate-400 font-bold text-xs mt-1 mb-4">امسح الرمز لتقييم الرحلة من الباص</p>

                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 inline-block my-2">
                    <template x-if="qrUrl">
                        <img :src="'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrUrl)"
                            alt="QR Code" class="w-48 h-48 mx-auto rounded-xl shadow-sm">
                    </template>
                </div>

                <div class="flex flex-col gap-2 mt-4">
                    <button onclick="window.print()" type="button"
                        class="w-full py-3 bg-slate-900 text-white font-black rounded-xl text-xs shadow-md hover:bg-indigo-600 transition-all">
                        🖨️ طباعة ملصق الـ QR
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
            buttonElement.innerHTML = `⏳ جاري التحضير...`;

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
                                <td style="padding: 10px; text-align: center; font-weight: bold;">${p.gender === 'female' ? 'أنثى 👩' : 'ذكر 👨'}</td>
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