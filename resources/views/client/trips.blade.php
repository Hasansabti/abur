@extends('layouts.client')

@section('content')
    @php
        /* ───────── دوال مساعدة ───────── */
        $agencyLogo = function ($trip) {
            if (!empty($trip->agency_logo)) {
                return $trip->agency_logo;
            }
            $icon = $trip->agency?->iconA ?? null;
            if (!empty($icon)) {
                return str_starts_with($icon, 'http')
                    ? $icon
                    : asset(str_starts_with($icon, 'storage/') ? $icon : 'storage/' . $icon);
            }
            return null;
        };
        $agencyName = fn($trip) => $trip->agency_name ?? ($trip->agency->name ?? 'وكالة سفر');

        $globalAvg = $avgRating ?? null;
        $globalCount = $ratingsCount ?? 0;
        $ratingInfo = function ($trip) use ($globalAvg, $globalCount) {
            if ($globalAvg) {
                return ['value' => $globalAvg, 'count' => $globalCount];
            }
            if (isset($trip->rating) && $trip->rating > 0) {
                return ['value' => $trip->rating, 'count' => $trip->ratings_count ?? 0];
            }
            return null;
        };

        $saudiCities = [
            'الرياض', 'جدة', 'مكة المكرمة', 'المدينة المنورة', 'الدمام', 'الخبر', 'الظهران', 'الهفوف', 'الطائف',
            'تبوك', 'أبها', 'خميس مشيط', 'جازان', 'نجران', 'حائل', 'بريدة', 'عنيزة', 'سكاكا', 'عرعر', 'ينبع',
            'الجبيل', 'القطيف', 'بيشة', 'الباحة', 'القريات', 'رابغ', 'الخرج', 'الدوادمي', 'المجمعة',
        ];
        $agenciesList = $agencies ?? [];

        $conditionalTrips = $availableTrips->filter(function ($trip) {
            return !in_array($trip->status, ['pending', 'rejected', 'draft', 'published']) && $trip->is_conditional;
        });
        $scheduledTrips = $scheduledTrips ?? collect();
        $standardTrips = $availableTrips->filter(function ($trip) {
            return !in_array($trip->status, ['pending', 'rejected', 'draft', 'published']) && !$trip->is_conditional;
        });

        $hasFilters = request()->hasAny(['from_city', 'to_city', 'date', 'triptype', 'agency_id']);
    @endphp

    <div class="w-full min-h-screen py-6 md:py-10 main-page-bg" x-data="{
        viewType: 'grid',
        transportType: '{{ request('type', $transport_type ?? 'bus') }}',
        triptype: '{{ request('triptype', '') }}',
        agency_id: '{{ request('agency_id', '') }}',
        sort_by: '{{ request('sort_by', 'latest') }}',
    }">

        <div class="container mx-auto px-4 max-w-7xl">

            {{-- ═════════ 1) نموذج البحث ═════════ --}}
            <form action="{{ url()->current() }}" method="GET"
                class="bg-white/95 backdrop-blur-md rounded-[2rem] md:rounded-[2.5rem] p-5 md:p-8 mb-8 text-slate-800 border border-slate-200/80 shadow-xl relative z-30 animate-fade-in">

                <input type="hidden" name="type" :value="transportType">

                {{-- وسيلة النقل + الترتيب --}}
                <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 mb-6">
                    <div class="flex gap-1.5 bg-slate-100 p-1.5 rounded-2xl w-full sm:w-fit">
                        <button type="button" @click="transportType = 'bus'; $nextTick(() => $el.form.submit())"
                            :class="transportType === 'bus' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' :
                                'text-slate-500 hover:text-slate-800 hover:bg-white'"
                            class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl text-sm font-bold transition-all flex items-center justify-center gap-2">
                            <span>🚌</span> بري (باص)
                        </button>
                        <button type="button" @click="transportType = 'flight'; $nextTick(() => $el.form.submit())"
                            :class="transportType === 'flight' ? 'bg-blue-600 text-white shadow-md shadow-blue-600/25' :
                                'text-slate-500 hover:text-slate-800 hover:bg-white'"
                            class="flex-1 sm:flex-none px-5 py-2.5 rounded-xl text-sm font-bold transition-all flex items-center justify-center gap-2">
                            <span>✈️</span> طيران
                        </button>
                    </div>

                    <div class="flex items-center gap-2 bg-slate-100 px-3 py-2 rounded-2xl">
                        <label class="text-xs font-bold text-slate-500 whitespace-nowrap">ترتيب حسب:</label>
                        <select name="sort_by" x-model="sort_by" @change="$nextTick(() => $el.form.submit())"
                            class="bg-transparent border-none text-sm font-bold text-slate-800 outline-none focus:ring-0 cursor-pointer flex-1">
                            <option value="latest">الرحلات الأحدث</option>
                            <option value="top_rated">الأعلى تقييماً ⭐</option>
                        </select>
                    </div>
                </div>

                {{-- حقول البحث --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 md:gap-4">

                    {{-- الوكالة --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs text-slate-500 font-bold pr-1">وكالة السفر</label>
                        <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200 focus-within:border-blue-500 transition-colors">
                            <select name="agency_id" x-model="agency_id"
                                class="w-full bg-transparent border-none text-slate-800 font-bold p-0 focus:ring-0 outline-none text-sm cursor-pointer">
                                <option value="">كل الوكالات</option>
                                @foreach ($agenciesList as $agency)
                                    <option value="{{ $agency->id }}">{{ $agency->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- من --}}
                    <div x-data="{ open: false, search: '', selected: '{{ request('from_city', '') }}', cities: @js($saudiCities) }" @click.outside="open = false"
                        class="flex flex-col gap-1.5 relative" :class="open ? 'z-40' : 'z-10'">
                        <label class="text-xs text-slate-500 font-bold pr-1">من</label>
                        <div class="relative">
                            <input type="hidden" name="from_city" :value="selected">
                            <button type="button" @click="open = !open"
                                class="w-full bg-slate-50 rounded-2xl p-3.5 border border-slate-200 text-right flex justify-between items-center text-sm font-bold transition-all hover:border-slate-300 focus:outline-none focus:border-blue-500">
                                <span x-text="selected ? selected : 'كل المدن'"
                                    :class="!selected ? 'text-slate-400' : 'text-slate-800'"></span>
                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                    :class="open ? 'rotate-180 text-blue-500' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div x-show="open" x-transition
                                class="absolute z-50 mt-2 w-full bg-white rounded-2xl shadow-xl border border-slate-100 p-2 max-h-64 overflow-y-auto top-full right-0"
                                style="display: none;">
                                <div class="sticky top-0 bg-white pb-2 z-10">
                                    <input type="text" x-model="search" placeholder="ابحث عن مدينة..."
                                        class="w-full bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10">
                                </div>
                                <div class="space-y-0.5">
                                    <button type="button" @click="selected = ''; open = false; search = ''"
                                        class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50 text-slate-600">كل المدن</button>
                                    <template x-for="city in cities.filter(c => c.includes(search))" :key="city">
                                        <button type="button" @click="selected = city; open = false; search = ''"
                                            class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50"
                                            :class="selected === city ? 'bg-blue-50 text-blue-600' : 'text-slate-600'"
                                            x-text="city"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- إلى --}}
                    <div x-data="{ open: false, search: '', selected: '{{ request('to_city', '') }}', cities: @js($saudiCities) }" @click.outside="open = false"
                        class="flex flex-col gap-1.5 relative" :class="open ? 'z-40' : 'z-10'">
                        <label class="text-xs text-slate-500 font-bold pr-1">إلى</label>
                        <div class="relative">
                            <input type="hidden" name="to_city" :value="selected">
                            <button type="button" @click="open = !open"
                                class="w-full bg-slate-50 rounded-2xl p-3.5 border border-slate-200 text-right flex justify-between items-center text-sm font-bold transition-all hover:border-slate-300 focus:outline-none focus:border-blue-500">
                                <span x-text="selected ? selected : 'كل الوجهات'"
                                    :class="!selected ? 'text-slate-400' : 'text-slate-800'"></span>
                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                    :class="open ? 'rotate-180 text-blue-500' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div x-show="open" x-transition
                                class="absolute z-50 mt-2 w-full bg-white rounded-2xl shadow-xl border border-slate-100 p-2 max-h-64 overflow-y-auto top-full right-0"
                                style="display: none;">
                                <div class="sticky top-0 bg-white pb-2 z-10">
                                    <input type="text" x-model="search" placeholder="ابحث عن وجهة..."
                                        class="w-full bg-slate-50 border border-slate-200/80 rounded-xl px-3 py-2 text-xs font-semibold focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10">
                                </div>
                                <div class="space-y-0.5">
                                    <button type="button" @click="selected = ''; open = false; search = ''"
                                        class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50 text-slate-600">كل الوجهات</button>
                                    <template x-for="city in cities.filter(c => c.includes(search))" :key="city">
                                        <button type="button" @click="selected = city; open = false; search = ''"
                                            class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50"
                                            :class="selected === city ? 'bg-blue-50 text-blue-600' : 'text-slate-600'"
                                            x-text="city"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- نوع الرحلة --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs text-slate-500 font-bold pr-1">نوع الرحلة</label>
                        <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200 focus-within:border-blue-500 transition-colors">
                            <select name="triptype" x-model="triptype"
                                class="w-full bg-transparent border-none text-slate-800 font-bold p-0 focus:ring-0 outline-none text-sm cursor-pointer">
                                <option value="">كل الأنواع</option>
                                <option value="one_way">ذهاب فقط 🚌</option>
                                <option value="round_trip">ذهاب وعودة 🔄</option>
                            </select>
                        </div>
                    </div>

                    {{-- التاريخ --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs text-slate-500 font-bold pr-1">التاريخ</label>
                        <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200 focus-within:border-blue-500 transition-colors">
                            <input type="date" name="date" value="{{ request('date') }}"
                                class="w-full bg-transparent border-none text-slate-800 font-bold p-0 focus:ring-0 outline-none text-sm cursor-pointer">
                        </div>
                    </div>

                    {{-- زر البحث --}}
                    <div class="flex flex-col justify-end gap-1.5">
                        <button type="submit"
                            class="w-full h-[52px] bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-2xl transition-all shadow-md shadow-blue-600/20 active:scale-[0.98]">
                            ابحث الآن 🔍
                        </button>
                    </div>
                </div>

                @if ($hasFilters)
                    <div class="mt-4 text-left">
                        <a href="{{ url()->current() }}?type={{ request('type', $transport_type ?? 'bus') }}"
                            class="text-xs font-bold text-slate-500 hover:text-red-600 transition-colors">✕ مسح الفلاتر</a>
                    </div>
                @endif
            </form>

            {{-- ═════════ 2) السلايدر ═════════ --}}
            <div x-data="{
                activeSlide: 0,
                slides: [
                    { src: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=800&q=80', title: 'اكتشف وجهاتنا الساحلية', desc: 'استمتع بأجمل الشواطئ والاسترخاء أمام البحر' },
                    { src: 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=800&q=80', title: 'خطط لرحلتك القادمة', desc: 'كل ما تحتاجه لتبدأ مغامرتك معنا اليوم' },
                    { src: 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=800&q=80', title: 'عروض حصرية ومميزة', desc: 'أفضل الأسعار لرحلات لا تُنسى' }
                ],
                timer: null,
                next() { this.activeSlide = (this.activeSlide + 1) % this.slides.length },
                prev() { this.activeSlide = (this.activeSlide - 1 + this.slides.length) % this.slides.length }
            }" x-init="timer = setInterval(() => next(), 5000)" @mouseenter="clearInterval(timer)"
                @mouseleave="timer = setInterval(() => next(), 5000)"
                class="relative w-full max-w-5xl mx-auto h-[190px] md:h-[320px] rounded-[1.75rem] md:rounded-[2.5rem] overflow-hidden shadow-xl bg-slate-100 group mb-8 md:mb-12">
                <div class="relative w-full h-full flex transition-transform duration-700 ease-in-out"
                    :style="`transform: translateX(${activeSlide * 100}%)`" dir="rtl">
                    <template x-for="(slide, index) in slides" :key="index">
                        <div class="w-full h-full flex-shrink-0 relative">
                            <img :src="slide.src" class="w-full h-full object-cover" loading="lazy" alt="">
                            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/20 to-transparent flex flex-col justify-end p-5 md:p-10 text-right">
                                <h2 class="text-white text-lg md:text-3xl font-black mb-1" x-text="slide.title"></h2>
                                <p class="text-slate-100 text-xs md:text-base font-medium opacity-90" x-text="slide.desc"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <button type="button" @click="prev()"
                    class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 md:w-11 md:h-11 bg-white/80 hover:bg-blue-600 text-slate-700 hover:text-white rounded-full flex items-center justify-center transition-all md:opacity-0 group-hover:opacity-100 backdrop-blur-md z-10 border border-slate-200 shadow-sm">➔</button>
                <button type="button" @click="next()"
                    class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 md:w-11 md:h-11 bg-white/80 hover:bg-blue-600 text-slate-700 hover:text-white rounded-full flex items-center justify-center transition-all md:opacity-0 group-hover:opacity-100 backdrop-blur-md z-10 border border-slate-200 shadow-sm">⬅</button>

                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5 z-10">
                    <template x-for="(slide, index) in slides" :key="'dot' + index">
                        <button type="button" @click="activeSlide = index"
                            class="h-1.5 rounded-full transition-all duration-300"
                            :class="activeSlide === index ? 'w-6 bg-white' : 'w-1.5 bg-white/50'"></button>
                    </template>
                </div>
            </div>

            @if ($conditionalTrips->isEmpty() && $standardTrips->isEmpty() && $scheduledTrips->isEmpty())
                <div class="text-center py-16 bg-white/95 rounded-3xl border border-slate-200 shadow-sm">
                    <div class="text-5xl mb-3">🧭</div>
                    <p class="text-slate-700 font-black text-lg">لا توجد رحلات تطابق بحثك</p>
                    <p class="text-slate-400 font-bold text-sm mt-1">جرّب تغيير المدينة أو التاريخ، أو امسح الفلاتر.</p>
                </div>
            @else
                {{-- ═════════ 3) شريط التنقل بين الأقسام ═════════ --}}
                <div class="sticky top-2 z-20 mb-8 flex justify-center">
                    <div class="flex flex-wrap justify-center gap-2 bg-white/90 backdrop-blur-md p-2 rounded-2xl border border-slate-200 shadow-lg">
                        @if ($conditionalTrips->isNotEmpty())
                            <a href="#conditional-trips"
                                class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-black text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors">
                                ⏳ تجميع المسافرين <span class="text-amber-600">({{ $conditionalTrips->count() }})</span>
                            </a>
                        @endif
                        @if ($scheduledTrips->isNotEmpty())
                            <a href="#scheduled-trips"
                                class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-black text-violet-800 bg-violet-50 hover:bg-violet-100 border border-violet-200 transition-colors">
                                🔁 مجدولة <span class="text-violet-600">({{ $scheduledTrips->count() }})</span>
                            </a>
                        @endif
                        @if ($standardTrips->isNotEmpty())
                            <a href="#standard-trips"
                                class="px-3.5 py-2 rounded-xl text-xs md:text-sm font-black text-blue-800 bg-blue-50 hover:bg-blue-100 border border-blue-200 transition-colors">
                                🚌 الرحلات المتاحة <span class="text-blue-600">({{ $standardTrips->count() }})</span>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- ═════════════════════════════════════════════
                     A) الرحلات المشروطة — بطاقة أفقية، التركيز على التقدّم
                     ═════════════════════════════════════════════ --}}
                @if ($conditionalTrips->isNotEmpty())
                    <section id="conditional-trips" class="mb-14 scroll-mt-24">
                        <div class="flex items-center gap-3 mb-5">
                            <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white text-2xl flex items-center justify-center shadow-lg shadow-orange-500/30">⏳</span>
                            <div>
                                <h2 class="text-xl md:text-2xl font-black text-slate-800">رحلات تجميع المسافرين</h2>
                                <p class="text-xs md:text-sm text-amber-700 font-bold mt-0.5">تنطلق فور اكتمال الحد الأدنى من المقاعد قبل مهلة التأكيد</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                            @foreach ($conditionalTrips as $trip)
                                @php
                                    $bookedSeats = max(0, ($trip->total_seats ?? 0) - ($trip->available_seats ?? 0));
                                    $minRequired = max(1, $trip->min_seats_required ?? 1);
                                    $progressPercent = min(100, round(($bookedSeats / $minRequired) * 100));
                                    $remaining = max(0, $minRequired - $bookedSeats);
                                    $detailsUrl = auth()->check() ? route('client.select_seat', $trip->id) : route('client.auth.login');
                                    $logo = $agencyLogo($trip);
                                @endphp

                                <article @click="window.location.href = '{{ $detailsUrl }}'"
                                    class="cursor-pointer group flex flex-col sm:flex-row bg-amber-50/80 border-2 border-dashed border-amber-300 hover:border-solid hover:border-orange-400 rounded-[2rem] overflow-hidden shadow-sm hover:shadow-xl hover:shadow-orange-500/10 transition-all duration-300">

                                    {{-- الصورة --}}
                                    <div class="relative sm:w-2/5 h-44 sm:h-auto shrink-0 overflow-hidden">
                                        <img src="{{ $trip->cover_image }}" alt="{{ $trip->title }}" loading="lazy"
                                            class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                        <div class="absolute inset-0 bg-gradient-to-t from-amber-950/70 via-transparent to-transparent"></div>
                                        <span class="absolute top-3 right-3 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-black text-[11px] px-3 py-1.5 rounded-full shadow-lg">
                                            🤝 رحلة مشروطة
                                        </span>
                                        <h3 class="absolute bottom-3 right-4 left-4 text-white font-black text-lg drop-shadow">{{ $trip->title }}</h3>
                                    </div>

                                    {{-- المحتوى --}}
                                    <div class="flex-1 p-5 flex flex-col gap-4">
                                        <div class="flex items-center gap-2">
                                            @if ($logo)
                                                <img src="{{ $logo }}" class="w-7 h-7 rounded-full object-cover border border-amber-200 shrink-0" alt="">
                                            @else
                                                <span class="w-7 h-7 rounded-full bg-amber-100 border border-amber-200 flex items-center justify-center text-xs shrink-0">🏢</span>
                                            @endif
                                            <span class="text-xs font-bold text-amber-800 truncate">{{ $agencyName($trip) }}</span>
                                        </div>

                                        <div>
                                            <p class="text-[11px] font-bold text-amber-700/80">{{ $trip->route_type }}</p>
                                            <h4 class="text-slate-800 font-extrabold text-base md:text-lg leading-snug">{{ $trip->route }}</h4>
                                        </div>

                                        {{-- التقدّم --}}
                                        <div class="bg-white/80 rounded-2xl p-3.5 border border-amber-200/80">
                                            <div class="flex items-end justify-between mb-2">
                                                <div class="flex items-baseline gap-1">
                                                    <span class="text-2xl font-black text-amber-900 dir-ltr">{{ $bookedSeats }}</span>
                                                    <span class="text-xs font-bold text-amber-700">من {{ $minRequired }} مقعد</span>
                                                </div>
                                                <span class="text-xs font-black text-orange-600">{{ $progressPercent }}%</span>
                                            </div>
                                            <div class="w-full bg-amber-100 rounded-full h-2.5 overflow-hidden">
                                                <div class="bg-gradient-to-r from-amber-400 to-orange-500 h-full rounded-full relative"
                                                    style="width: {{ $progressPercent }}%">
                                                    <div class="absolute inset-0 bg-white/30 animate-[shimmer_2s_infinite]"></div>
                                                </div>
                                            </div>
                                            <p class="text-[11px] font-bold mt-2 {{ $remaining > 0 ? 'text-orange-600' : 'text-emerald-600' }}">
                                                {{ $remaining > 0 ? "متبقي {$remaining} مقاعد لتأكيد الرحلة" : 'اكتمل الحد الأدنى! 🎉' }}
                                            </p>
                                        </div>

                                        <div class="mt-auto flex items-center justify-between gap-3">
                                            <div>
                                                <p class="text-[10px] text-amber-700 font-bold">تبدأ من</p>
                                                <p class="font-black text-amber-900 text-xl leading-none">{{ $trip->prices }} <small class="text-xs">ر.س</small></p>
                                            </div>
                                            <a href="{{ $detailsUrl }}" @click.stop
                                                class="bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold text-sm px-5 py-3 rounded-xl shadow-lg shadow-orange-500/25 transition-all active:scale-[0.97]">
                                                احجز مقعدك 🚀
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- ═════════════════════════════════════════════
                     B) الرحلات المجدولة — بطاقة بتصميم "جدول مواعيد"
                     ═════════════════════════════════════════════ --}}
                @if ($scheduledTrips->isNotEmpty())
                    <section id="scheduled-trips" class="mb-14 scroll-mt-24">
                        <div class="flex items-center gap-3 mb-5">
                            <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 text-white text-2xl flex items-center justify-center shadow-lg shadow-violet-500/30">🔁</span>
                            <div>
                                <h2 class="text-xl md:text-2xl font-black text-slate-800">الرحلات المجدولة</h2>
                                <p class="text-xs md:text-sm text-violet-700 font-bold mt-0.5">رحلات متكررة، اختر الموعد المناسب لك</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            @foreach ($scheduledTrips as $trip)
                                @php
                                    $n = (int) $trip->recurrence_interval;
                                    $recLabel = match ($trip->recurrence_type) {
                                        'daily' => $n > 1 ? "كل {$n} أيام" : 'يومية',
                                        'weekly' => $n > 1 ? "كل {$n} أسابيع" : 'أسبوعية',
                                        'monthly' => $n > 1 ? "كل {$n} أشهر" : 'شهرية',
                                        default => 'مجدولة',
                                    };
                                    $logo = $agencyLogo($trip);
                                    $extra = ($trip->occurrences_count ?? 0) - count($trip->occurrences);
                                @endphp

                                <article class="bg-white border border-violet-100 rounded-[2rem] overflow-hidden shadow-sm hover:shadow-xl hover:shadow-violet-500/10 transition-all duration-300 flex flex-col">

                                    {{-- رأس بسيط بدون صورة كبيرة --}}
                                    <header class="flex items-center gap-4 p-4 md:p-5 bg-gradient-to-l from-violet-50 to-white border-b border-violet-100">
                                        <img src="{{ $trip->cover_image }}" alt="{{ $trip->title }}" loading="lazy"
                                            class="w-16 h-16 md:w-20 md:h-20 rounded-2xl object-cover shrink-0 shadow-sm border border-violet-100">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <span class="bg-violet-600 text-white font-black text-[11px] px-2.5 py-1 rounded-full">🔁 {{ $recLabel }}</span>
                                                <span class="flex items-center gap-1 text-[11px] font-bold text-slate-500 truncate">
                                                    @if ($logo)
                                                        <img src="{{ $logo }}" class="w-4 h-4 rounded-full object-cover" alt="">
                                                    @endif
                                                    {{ $agencyName($trip) }}
                                                </span>
                                            </div>
                                            <h3 class="text-slate-900 font-black text-base md:text-lg truncate">{{ $trip->title }}</h3>
                                            <p class="text-slate-500 font-bold text-xs md:text-sm truncate">{{ $trip->route }}</p>
                                        </div>
                                        <div class="text-left shrink-0">
                                            <p class="text-[10px] text-violet-700 font-bold">تبدأ من</p>
                                            <p class="font-black text-violet-900 text-lg leading-none">{{ $trip->prices }} <small class="text-[10px]">ر.س</small></p>
                                        </div>
                                    </header>

                                    {{-- المواعيد --}}
                                    <div class="p-4 md:p-5">
                                        <p class="text-xs font-black text-slate-500 mb-3">اختر موعدك:</p>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                            @foreach ($trip->occurrences as $occ)
                                                @php
                                                    $full = $occ->available_seats <= 0;
                                                    $url = auth()->check() ? route('client.select_seat', $occ->id) : route('client.auth.login');
                                                @endphp
                                                @if ($full)
                                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 text-center opacity-70">
                                                        <p class="text-xs font-black text-slate-400 line-through">{{ $occ->date }}</p>
                                                        <p class="text-[10px] font-bold text-red-400 mt-0.5">مكتملة</p>
                                                    </div>
                                                @else
                                                    <a href="{{ $url }}"
                                                        class="group rounded-xl border border-violet-200 bg-violet-50/50 hover:bg-violet-600 hover:border-violet-600 p-2.5 text-center transition-colors">
                                                        <p class="text-xs font-black text-violet-900 group-hover:text-white">{{ $occ->date }}</p>
                                                        <p class="text-[10px] font-bold text-violet-600 group-hover:text-violet-100 mt-0.5">🕐 {{ $occ->time }}</p>
                                                    </a>
                                                @endif
                                            @endforeach
                                        </div>

                                        @if ($extra > 0)
                                            <p class="text-[11px] text-slate-400 font-bold mt-3">+ {{ $extra }} مواعيد أخرى، استخدم فلتر التاريخ لعرضها</p>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- ═════════════════════════════════════════════
                     C) الرحلات العامة — بطاقة عمودية كلاسيكية مع التقييم
                     ═════════════════════════════════════════════ --}}
                @if ($standardTrips->isNotEmpty())
                    <section id="standard-trips" class="scroll-mt-24">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-5 gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white text-2xl flex items-center justify-center shadow-lg shadow-blue-500/30">🚌</span>
                                <div>
                                    <h2 class="text-xl md:text-2xl font-black text-slate-800">الرحلات المتاحة</h2>
                                    <p class="text-xs md:text-sm text-slate-500 font-bold mt-0.5">
                                        يتم عرض رحلات الـ <span class="text-blue-600" x-text="transportType === 'bus' ? 'باص' : 'طيران'"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex md:hidden bg-slate-200/70 p-1 rounded-xl items-center w-fit">
                                <button type="button" @click="viewType = 'grid'"
                                    :class="viewType === 'grid' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500'"
                                    class="px-3 py-2 rounded-lg font-black text-xs transition-all">📊 مصغّرة</button>
                                <button type="button" @click="viewType = 'list'"
                                    :class="viewType === 'list' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500'"
                                    class="px-3 py-2 rounded-lg font-black text-xs transition-all">📱 كاملة</button>
                            </div>
                        </div>

                        <div class="grid gap-3 md:gap-6 mb-16 grid-cols-1 md:grid-cols-2 xl:grid-cols-3"
                            :class="viewType === 'grid' ? 'max-md:grid-cols-2' : 'max-md:grid-cols-1'">
                            @foreach ($standardTrips as $trip)
                                @php
                                    $detailsUrl = auth()->check() ? route('client.select_seat', $trip->id) : route('client.auth.login');
                                    $logo = $agencyLogo($trip);
                                    $rating = $ratingInfo($trip);
                                    $isRound = in_array($trip->trip_type, ['round_trip', 'ذهاب وعودة', 'ذهاب وإياب']);
                                    $days = (int) ($trip->duration_days ?? 0);
                                @endphp

                                <article @click="window.location.href = '{{ $detailsUrl }}'"
                                    class="cursor-pointer group flex flex-col bg-white border border-slate-200/80 rounded-[1.5rem] md:rounded-[2rem] overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-0.5 transition-all duration-300">

                                    {{-- الصورة --}}
                                    <div class="relative overflow-hidden"
                                        :class="viewType === 'grid' ? 'h-28 sm:h-40 md:h-48' : 'h-44 md:h-48'">
                                        <img src="{{ $trip->cover_image }}" alt="{{ $trip->title }}" loading="lazy"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                        <div class="absolute inset-0 bg-gradient-to-t from-slate-900/75 via-slate-900/10 to-transparent"></div>

                                        <span class="absolute top-2.5 right-2.5 bg-white/90 backdrop-blur-sm text-blue-700 font-black text-[10px] md:text-xs px-2.5 py-1 rounded-full shadow-sm">
                                            {{ $trip->transport_type === 'flight' ? '✈️' : '🚌' }}
                                            {{ in_array($trip->trip_type, ['round_trip', 'ذهاب وعودة']) ? 'ذهاب وعودة' : 'ذهاب فقط' }}
                                        </span>

                                        <h3 class="absolute bottom-2.5 right-3 left-3 font-black text-white drop-shadow"
                                            :class="viewType === 'grid' ? 'text-sm md:text-lg' : 'text-base md:text-lg'">
                                            {{ $trip->title }}
                                        </h3>
                                    </div>

                                    {{-- المحتوى --}}
                                    <div class="flex-grow flex flex-col gap-3"
                                        :class="viewType === 'grid' ? 'p-3 md:p-5' : 'p-4 md:p-5'">

                                        {{-- الوكالة + التقييم --}}
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                @if ($logo)
                                                    <img src="{{ $logo }}" class="w-6 h-6 rounded-full object-cover border border-slate-100 shrink-0" alt="">
                                                @else
                                                    <span class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-[10px] shrink-0">🏢</span>
                                                @endif
                                                <span class="text-[10px] md:text-xs font-bold text-slate-500 truncate">{{ $agencyName($trip) }}</span>
                                            </div>

                                            @if ($rating)
                                                <span class="flex items-center gap-1 text-[10px] md:text-xs font-black text-slate-700 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-full shrink-0">
                                                    <span class="text-amber-500">⭐</span>{{ $rating['value'] }}
                                                    <span class="text-slate-400 font-bold">({{ $rating['count'] }})</span>
                                                </span>
                                            @else
                                                <span class="text-[10px] font-bold text-slate-400 bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-full shrink-0">جديدة</span>
                                            @endif
                                        </div>

                                        {{-- المسار --}}
                                        <div>
                                            <p class="text-[10px] md:text-xs font-bold text-slate-400">{{ $trip->route_type }}</p>
                                            <h4 class="text-slate-800 font-extrabold leading-snug"
                                                :class="viewType === 'grid' ? 'text-xs md:text-base' : 'text-sm md:text-base'">
                                                {{ $trip->route }}
                                            </h4>
                                        </div>

                                        {{-- معلومات سريعة --}}
                                        <div class="flex flex-wrap gap-1.5">
                                            <span class="inline-flex items-center gap-1 bg-slate-50 px-2 py-1 rounded-lg text-[10px] md:text-xs text-slate-600 font-bold border border-slate-200/60">
                                                📅 {{ $trip->date ?? \Carbon\Carbon::parse($trip->departure_at)->format('Y-m-d') }}
                                            </span>

                                            @if ($isRound && (!empty($trip->return_date) || !empty($trip->return_at)))
                                                <span class="inline-flex items-center gap-1 bg-amber-50 px-2 py-1 rounded-lg text-[10px] md:text-xs text-amber-700 font-bold border border-amber-200/60">
                                                    🔄 {{ $trip->return_date ?? \Carbon\Carbon::parse($trip->return_at)->format('Y-m-d') }}
                                                </span>
                                            @endif

                                            @if ($days > 0)
                                                <span class="inline-flex items-center gap-1 bg-indigo-50 px-2 py-1 rounded-lg text-[10px] md:text-xs text-indigo-700 font-bold border border-indigo-200/60">
                                                    ⏳ {{ $days }} أيام / {{ max(0, $days - 1) }} ليالٍ
                                                </span>
                                            @endif
                                        </div>

                                        {{-- السعر + الزر --}}
                                        <div class="mt-auto pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                            <div>
                                                <p class="text-[10px] text-slate-400 font-bold">تبدأ من</p>
                                                <p class="font-black text-slate-800 leading-none"
                                                    :class="viewType === 'grid' ? 'text-base md:text-xl' : 'text-lg md:text-xl'">
                                                    {{ $trip->prices }} <small class="text-[10px] md:text-xs font-bold text-slate-500">ر.س</small>
                                                </p>
                                            </div>
                                            <a href="{{ $detailsUrl }}" @click.stop
                                                class="bg-slate-800 hover:bg-blue-600 text-white font-bold text-xs md:text-sm px-3.5 py-2 md:px-5 md:py-2.5 rounded-xl transition-all active:scale-[0.97]">
                                                عرض التفاصيل
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif

        </div>
    </div>

    {{-- التنسيقات المخصصة --}}
    <style>
        html { scroll-behavior: smooth; }

        .main-page-bg {
            background-image: linear-gradient(to bottom, rgba(248, 250, 252, 0.88), rgba(241, 245, 249, 0.95)), url("{{ asset('images/main.jpeg') }}") !important;
            background-size: cover !important;
            background-position: center center !important;
            background-repeat: no-repeat !important;
            background-attachment: fixed !important;
        }

        @media (min-width: 768px) {
            .main-page-bg {
                background-image: linear-gradient(to bottom, rgba(248, 250, 252, 0.85), rgba(241, 245, 249, 0.93)), url("{{ asset('images/main.jpeg') }}") !important;
            }
        }

        .dir-ltr { direction: ltr; unicode-bidi: embed; }

        .animate-fade-in { animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1); }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .animate-fade-in, [class*="animate-"] { animation: none !important; }
        }
    </style>
@endsection