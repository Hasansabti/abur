@extends('layouts.client')

@section('content')
    @php
        $iconPaths = [
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-5-5"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'bus' => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v3M16 18v3"/>',
            'plane' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
            'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
            'building' => '<path d="M5 21V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17M3 21h18M9 7h.01M15 7h.01M9 11h.01M15 11h.01M10 21v-5h4v5"/>',
            'arrow' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
            'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        ];
        $icon = fn($name, $class = 'w-4 h-4') => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $iconPaths[$name] . '</svg>';
        $statusMap = [
            'pending' => ['قيد المعالجة', 'bg-amber-50 text-amber-700', 'bg-amber-400'],
            'accepted' => ['مقبول وجاهز', 'bg-emerald-50 text-emerald-700', 'bg-emerald-500'],
            'rejected' => ['ملغي', 'bg-rose-50 text-rose-700', 'bg-rose-500'],
        ];
        $transportMap = ['bus' => 'حافلة', 'van' => 'فان', 'car_vip' => 'سيارة VIP', 'flight_charter' => 'طيران خاص'];
    @endphp
    <div class="bg-slate-50 min-h-screen px-4 py-8" x-data="{
        privateTripModalOpen: false,
        searchQuery: '',
        statusFilter: 'all',
        matchesFilter(from, to, agency, status) {
            const query = this.searchQuery.toLowerCase().trim();
            const textToSearch = (from + ' ' + to + ' ' + agency).toLowerCase();
            const matchesSearch = !query || textToSearch.includes(query);
            const matchesStatus = this.statusFilter === 'all' || status === this.statusFilter;
            return matchesSearch && matchesStatus;
        }
    }">

        <div class="max-w-6xl mx-auto">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-900">طلباتي للرحلات الخاصة</h1>
                <p class="text-sm font-semibold text-slate-500 mt-1">تابع حالة طلباتك وأكمل الحجز</p>
            </div>
            @if ($user->is_verified === 1)
                <button type="button" @click="privateTripModalOpen = true"
                    class="h-11 px-5 inline-flex items-center justify-center gap-2 bg-sky-700 hover:bg-sky-800 text-white text-sm font-black rounded-xl transition active:scale-95">
                    {!! $icon('plus') !!} طلب رحلة جديدة
                </button>
            @endif
        </div>

        {{-- التبويبات مع الأعداد والبحث --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-2 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-2">
            <div class="flex gap-1 overflow-x-auto">
                @foreach (['all' => ['الكل', $stats['total']], 'pending' => ['قيد الانتظار', $stats['pending']], 'accepted' => ['المقبولة', $stats['accepted']], 'rejected' => ['الملغاة', null]] as $key => [$label, $count])
                    <button type="button" @click="statusFilter = '{{ $key }}'"
                        :class="statusFilter === '{{ $key }}' ? 'bg-sky-50 text-sky-800' : 'text-slate-500 hover:bg-slate-50'"
                        class="h-10 px-4 shrink-0 rounded-xl text-xs font-black flex items-center gap-2 transition">
                        {{ $label }}
                        @if (!is_null($count))
                            <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-slate-100 text-slate-600 text-[10px] flex items-center justify-center">{{ $count }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
            <div class="relative w-full md:w-72">
                <span class="absolute right-3 top-3 text-slate-400">{!! $icon('search') !!}</span>
                <input type="text" x-model="searchQuery" placeholder="ابحث بالمدينة أو الوكالة"
                    class="w-full h-10 bg-slate-50 border border-slate-200 rounded-xl pr-10 pl-3 text-xs font-bold text-slate-700 outline-none focus:bg-white focus:border-sky-500">
            </div>
        </div>

        @if ($requests->count() > 0)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                @foreach ($requests as $request)
                    @php
                        [$stText, $stClass, $stDot] = $statusMap[$request->status] ?? [$request->status, 'bg-slate-100 text-slate-600', 'bg-slate-400'];
                        $agencyName = $request->agency?->name ?? 'جميع الوكالات';
                    @endphp
                    <div x-show="matchesFilter(@js($request->from_city), @js($request->to_city), @js($request->agency?->name ?? 'طلب عام'), @js($request->status))"
                        x-transition
                        class="bg-white rounded-3xl border border-slate-200 p-5 flex flex-col gap-4 hover:shadow-md transition">

                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2 min-w-0 text-lg font-black text-slate-900">
                                <span class="truncate">{{ $request->from_city }}</span>
                                <span class="text-sky-600 shrink-0">{!! $icon('arrow', 'w-5 h-5') !!}</span>
                                <span class="truncate">{{ $request->to_city }}</span>
                            </div>
                            <span class="shrink-0 inline-flex items-center gap-1.5 text-[11px] font-black px-3 py-1 rounded-full {{ $stClass }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $stDot }}"></span>{{ $stText }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-x-4 gap-y-3 py-4 border-y border-slate-100">
                            @foreach ([
                                ['calendar', 'المغادرة', $request->departure_date ? \Carbon\Carbon::parse($request->departure_date)->format('Y-m-d') : '-'],
                                [$request->transport_type === 'flight_charter' ? 'plane' : 'bus', 'الوسيلة', $transportMap[$request->transport_type] ?? $request->transport_type],
                                ['users', 'المسافرون', $request->passengers_count],
                                ['building', 'الوكالة', $agencyName],
                            ] as [$ic, $label, $value])
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="w-9 h-9 shrink-0 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center">{!! $icon($ic) !!}</span>
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold text-slate-400">{{ $label }}</p>
                                        <p class="text-xs font-black text-slate-800 truncate" title="{{ $value }}">{{ $value }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($request->notes)
                            <p class="text-xs font-semibold text-slate-500 truncate" title="{{ $request->notes }}">ملاحظة: {{ $request->notes }}</p>
                        @endif

                        @if ($request->status == 'accepted')
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400">التكلفة</p>
                                    <p class="text-lg font-black text-slate-900">{{ isset($request->price) ? number_format($request->price, 2) . ' ر.س' : 'محددة بالعرض' }}</p>
                                </div>
                                <a href="{{ auth()->check() ? route('client.select_seat', $request->trip?->id ?? $request->id) : route('client.auth.login') }}"
                                    class="h-10 px-5 inline-flex items-center gap-2 bg-sky-700 hover:bg-sky-800 text-white text-xs font-black rounded-xl transition">
                                    التفاصيل {!! $icon('arrow') !!}
                                </a>
                            </div>
                        @endif

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-slate-400">
                            <span>{{ $request->contact_name }} · <span dir="ltr">{{ $request->contact_phone }}</span></span>
                            <span>{{ $request->created_at ? $request->created_at->format('Y/m/d') : '-' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            @if ($requests->hasPages())
                <div
                    class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
                    <div class="text-xs font-bold text-slate-500">
                        عرض الصفحة <span class="font-black text-slate-800">{{ $requests->currentPage() }}</span> من أصل
                        <span class="font-black text-slate-800">{{ $requests->lastPage() }}</span>
                    </div>

                    <div class="flex items-center gap-1.5 dir-rtl">
                        @if ($requests->onFirstPage())
                            <span
                                class="px-3 py-1 bg-slate-100 text-slate-400 rounded-lg text-xs font-bold cursor-not-allowed">السابق</span>
                        @else
                            <a href="{{ $requests->previousPageUrl() }}"
                                class="px-3 py-1 bg-slate-100 hover:bg-sky-700 hover:text-white text-slate-700 rounded-lg text-xs font-bold transition-all">السابق</a>
                        @endif

                        @foreach ($requests->getUrlRange(1, $requests->lastPage()) as $page => $url)
                            @if ($page == $requests->currentPage())
                                <span
                                    class="w-7 h-7 flex items-center justify-center bg-sky-700 text-white rounded-lg text-xs font-black shadow-md shadow-sky-700/20">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}"
                                    class="w-7 h-7 flex items-center justify-center bg-slate-100 hover:bg-sky-50 hover:text-sky-700 text-slate-700 rounded-lg text-xs font-bold transition-all">{{ $page }}</a>
                            @endif
                        @endforeach

                        @if ($requests->hasMorePages())
                            <a href="{{ $requests->nextPageUrl() }}"
                                class="px-3 py-1 bg-slate-100 hover:bg-sky-700 hover:text-white text-slate-700 rounded-lg text-xs font-bold transition-all">التالي</a>
                        @else
                            <span
                                class="px-3 py-1 bg-slate-100 text-slate-400 rounded-lg text-xs font-bold cursor-not-allowed">التالي</span>
                        @endif
                    </div>
                </div>
            @endif
        @else
            <!-- Empty State -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center max-w-lg mx-auto my-8 shadow-sm">
                <div
                    class="w-14 h-14 bg-sky-50 text-sky-700 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3">
                    {!! $icon('bus', 'w-6 h-6') !!}
                </div>
                <h3 class="text-sm font-black text-slate-800 mb-1">لا توجد لديك طلبات رحلات خاصة حالياً</h3>
                <p class="text-xs font-bold text-slate-400 mb-5 leading-relaxed">يمكنك إنشاء طلب جديد لتلقي العروض والتواصل
                    المباشر من شركات النقل والوكالات.</p>

                @if ($user->is_verified === 1)
                    <button type="button" @click="privateTripModalOpen = true"
                        class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-700 hover:bg-sky-800 text-white text-xs font-black rounded-xl transition-all shadow-md shadow-sky-700/20 cursor-pointer active:scale-95">
                        <span>إنشاء طلب رحلة خاصة الآن</span>
                    </button>
                @endif
            </div>
        @endif

        </div>

        <!-- نافذة تقديم طلب رحلة خاصة (Modal) -->
        <div x-show="privateTripModalOpen" style="display: none;"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/70 backdrop-blur-sm p-4"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

            <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-100 p-6 md:p-8 max-h-[90vh] overflow-y-auto text-slate-800"
                @click.outside="privateTripModalOpen = false">

                <button type="button" @click="privateTripModalOpen = false"
                    class="absolute top-6 left-6 w-8 h-8 bg-slate-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600 rounded-full flex items-center justify-center text-lg transition-all font-bold cursor-pointer">
                    {!! $icon('x') !!}
                </button>

                <div class="flex items-center gap-3 mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center text-2xl shrink-0">
                        {!! $icon('bus', 'w-6 h-6') !!}
                    </div>
                    <div>
                        <h3 class="text-lg md:text-xl font-black text-slate-800">طلب رحلة خاصة</h3>
                        <p class="text-xs text-slate-500 font-bold mt-0.5">حدد متطلباتك وسنقوم بتوصيل طلبك لشركات النقل
                            لتقديم العروض</p>
                    </div>
                </div>

                <form action="{{ route('client.private_trip.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">مدينة الانطلاق</label>
                            <select name="from_city" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                                <option value="">اختر مدينة الانطلاق</option>
                                @if (isset($saudiCities))
                                    @foreach ($saudiCities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">الوجهة</label>
                            <select name="to_city" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                                <option value="">اختر الوجهة</option>
                                @if (isset($saudiCities))
                                    @foreach ($saudiCities as $city)
                                        <option value="{{ $city }}">{{ $city }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">الوكالة المستهدفة</label>
                        <select name="agency_id"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                            <option value="">جميع الوكالات (طلب عام)</option>
                            @if (isset($agencies))
                                @foreach ($agencies as $agency)
                                    <option value="{{ $agency->id }}"
                                        {{ old('agency_id') == $agency->id ? 'selected' : '' }}>
                                        {{ $agency->name }}
                                    </option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">تاريخ المغادرة</label>
                            <input type="date" name="departure_date" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">عدد الأفراد (المسافرين)</label>
                            <input type="number" name="passengers_count" min="1" value="1" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">نوع المركبة المفضلة</label>
                            <select name="transport_type" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                                <option value="bus">حافلة (باص)</option>
                                <option value="van">فان (عائلي)</option>
                                <option value="car_vip">سيارة خاصة VIP</option>
                                <option value="flight_charter">طيران خاص</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">الاسم</label>
                            <input type="text" name="contact_name" value="{{ auth()->user()->name ?? '' }}" required
                                placeholder="اسم صاحب الطلب"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">رقم التواصل (واتساب/جوال)</label>
                            <input type="tel" name="contact_phone" value="{{ auth()->user()->phone ?? '' }}"
                                required placeholder="05xxxxxxxx"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none text-left" dir="ltr">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">ملاحظات إضافية (اختياري)</label>
                        <textarea name="notes" rows="2" placeholder="أي تفاصيل خاصة مثل نقطة الانطلاق الدقيقة أو متطلبات إضافية..."
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 outline-none"></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full py-3.5 bg-sky-700 hover:bg-sky-800 text-white font-black rounded-xl transition-all shadow-md shadow-sky-700/20 active:scale-[0.98] text-sm cursor-pointer">
                            إرسال طلب الرحلة الخاصة
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection