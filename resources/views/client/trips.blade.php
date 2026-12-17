@extends('layouts.client')

@section('content')
    @php
        /* ───────── مكتبة الأيقونات (SVG مضمّنة، بنمط Lucide) ───────── */
        $iconPaths = [
            'bus' =>
                '<path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/>',
            'plane' =>
                '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
            'hourglass' =>
                '<path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/><path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>',
            'repeat' =>
                '<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
            'compass' =>
                '<circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/>',
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'swap' => '<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
            'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
            'calendar' =>
                '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
            'calendar-x' =>
                '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m14 14-4 4"/><path d="m10 14 4 4"/>',
            'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
            'building' =>
                '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01"/><path d="M16 6h.01"/><path d="M12 6h.01"/><path d="M12 10h.01"/><path d="M12 14h.01"/><path d="M16 10h.01"/><path d="M16 14h.01"/><path d="M8 10h.01"/><path d="M8 14h.01"/>',
            'star' =>
                '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
            'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'ticket' =>
                '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>',
            'arrow-left' => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
            'arrow-up' => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
            'badge-check' =>
                '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
            'flame' =>
                '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
            'check' => '<path d="M20 6 9 17l-5-5"/>',
            'layout-grid' =>
                '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>',
            'rows' =>
                '<rect width="18" height="7" x="3" y="3" rx="1"/><rect width="18" height="7" x="3" y="14" rx="1"/>',
        ];
        $icon = fn(string $name, string $class = 'w-4 h-4', $stroke = 2) => new \Illuminate\Support\HtmlString(
            '<svg xmlns="http://www.w3.org/2000/svg" class="' .
                $class .
                '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' .
                $stroke .
                '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' .
                ($iconPaths[$name] ?? '') .
                '</svg>',
        );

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

        $arMonths = [
            'يناير',
            'فبراير',
            'مارس',
            'أبريل',
            'مايو',
            'يونيو',
            'يوليو',
            'أغسطس',
            'سبتمبر',
            'أكتوبر',
            'نوفمبر',
            'ديسمبر',
        ];
        $arDays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

        $saudiCities = [
            'الرياض',
            'جدة',
            'مكة المكرمة',
            'المدينة المنورة',
            'الدمام',
            'الخبر',
            'الظهران',
            'الهفوف',
            'الطائف',
            'تبوك',
            'أبها',
            'خميس مشيط',
            'جازان',
            'نجران',
            'حائل',
            'بريدة',
            'عنيزة',
            'سكاكا',
            'عرعر',
            'ينبع',
            'الجبيل',
            'القطيف',
            'بيشة',
            'الباحة',
            'القريات',
            'رابغ',
            'الخرج',
            'الدوادمي',
            'المجمعة',
        ];
        $agenciesList = $agencies ?? [];

        $conditionalTrips = $availableTrips->filter(function ($trip) {
            return !in_array($trip->status, ['pending', 'rejected', 'draft', 'published']) && $trip->is_conditional;
        });
        $scheduledTrips = $scheduledTrips ?? collect();
        $standardTrips = $availableTrips->filter(function ($trip) {
            return !in_array($trip->status, ['pending', 'rejected', 'draft', 'published']) && !$trip->is_conditional;
        });

        $totalCount = $conditionalTrips->count() + $scheduledTrips->count() + $standardTrips->count();
        $hasFilters = request()->hasAny(['from_city', 'to_city', 'date', 'triptype', 'agency_id']);
    @endphp

    <div class="w-full min-h-screen py-6 md:py-10 main-page-bg" @scroll.window="toTop = window.scrollY > 700"
        x-data="{
            viewType: 'grid',
            searchOpen: false,
            searchClip: true,
            toggleSearch() {
                this.searchOpen = !this.searchOpen;
                this.searchClip = true;
                if (this.searchOpen) setTimeout(() => { if (this.searchOpen) this.searchClip = false; }, 520);
            },
            tab: 'all',
            q: '',
            toTop: false,
            from: '{{ request('from_city', '') }}',
            to: '{{ request('to_city', '') }}',
            transportType: '{{ request('type', $transport_type ?? 'bus') }}',
            triptype: '{{ request('triptype', '') }}',
            agency_id: '{{ request('agency_id', '') }}',
            sort_by: '{{ request('sort_by', 'latest') }}',
            match(s) { const k = this.q.trim(); return !k || (s || '').includes(k); },
            swap() {
                const t = this.from;
                this.from = this.to;
                this.to = t;
            }
        }">

        <div class="container mx-auto px-4 max-w-7xl">

            {{-- ═════════ HERO ═════════ --}}
            <div class="relative text-center mb-6 md:mb-8 animate-fade-in">
                <span class="absolute right-[8%] top-0 float-a select-none text-blue-500/70">
                    {{ $icon('bus', 'w-10 h-10 md:w-14 md:h-14', 1.5) }}
                </span>
                <span class="absolute left-[8%] top-2 float-b select-none text-indigo-500/70">
                    {{ $icon('plane', 'w-10 h-10 md:w-14 md:h-14', 1.5) }}
                </span>
                <h1 class="text-2xl md:text-5xl font-black text-slate-800 tracking-tight">وين وجهتك الجاية؟</h1>
                <p class="text-slate-500 font-bold text-xs md:text-base mt-2">اختر رحلتك، وشوف المقاعد تنحجز لحظة بلحظة</p>

                @if ($totalCount > 0)
                    @php
                        // نفس ألوان أيقونات عناوين الأقسام أسفل الصفحة لتناسق الشكل
                        $heroStats = [
                            [
                                'tab' => 'conditional',
                                'id' => 'conditional-trips',
                                'count' => $conditionalTrips->count(),
                                'icon' => 'hourglass',
                                'label' => 'مشروطة',
                                'grad' => 'from-amber-400 to-orange-500',
                                'shadow' => 'shadow-orange-500/30',
                                'hover' => 'hover:bg-amber-50 dark:hover:bg-slate-800',
                                'active' => 'bg-amber-50 ring-2 ring-amber-300 dark:bg-slate-800',
                            ],
                            [
                                'tab' => 'scheduled',
                                'id' => 'scheduled-trips',
                                'count' => $scheduledTrips->count(),
                                'icon' => 'repeat',
                                'label' => 'مجدولة',
                                'grad' => 'from-violet-500 to-purple-600',
                                'shadow' => 'shadow-violet-500/30',
                                'hover' => 'hover:bg-violet-50 dark:hover:bg-slate-800',
                                'active' => 'bg-violet-50 ring-2 ring-violet-300 dark:bg-slate-800',
                            ],
                            [
                                'tab' => 'standard',
                                'id' => 'standard-trips',
                                'count' => $standardTrips->count(),
                                'icon' => 'bus',
                                'label' => 'متاحة',
                                'grad' => 'from-blue-500 to-indigo-600',
                                'shadow' => 'shadow-blue-500/30',
                                'hover' => 'hover:bg-blue-50 dark:hover:bg-slate-800',
                                'active' => 'bg-blue-50 ring-2 ring-blue-300 dark:bg-slate-800',
                            ],
                        ];
                    @endphp

                    <div
                        class="grid grid-cols-3 gap-1.5 max-w-sm md:max-w-lg mx-auto mt-6 p-1.5 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md rounded-[1.75rem] border border-slate-200/80 dark:border-slate-700 shadow-lg">
                        @foreach ($heroStats as $s)
                            <button type="button" {{ $s['count'] > 0 ? '' : 'disabled' }}
                                @click="tab = '{{ $s['tab'] }}'; $nextTick(() => document.getElementById('{{ $s['id'] }}')?.scrollIntoView({ behavior: 'smooth', block: 'start' }))"
                                :class="tab === '{{ $s['tab'] }}' ? '{{ $s['active'] }}' : ''"
                                class="h-[6.25rem] md:h-28 flex flex-col items-center justify-center gap-1.5 rounded-[1.4rem] transition-all duration-300 {{ $s['hover'] }} disabled:opacity-45 disabled:cursor-default disabled:hover:bg-transparent active:scale-[0.97]">
                                <span
                                    class="w-9 h-9 md:w-11 md:h-11 rounded-xl bg-gradient-to-br {{ $s['grad'] }} text-white flex items-center justify-center shadow-md {{ $s['shadow'] }}">
                                    {{ $icon($s['icon'], 'w-5 h-5 md:w-6 md:h-6') }}
                                </span>
                                <span class="text-xl md:text-2xl font-black text-slate-800 dark:text-slate-100 leading-none"
                                    data-count="{{ $s['count'] }}">{{ $s['count'] }}</span>
                                <span
                                    class="text-[11px] md:text-xs font-bold text-slate-500 dark:text-slate-400 leading-none">{{ $s['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ═════════ البحث: شريط مطوي ينفتح بسلاسة ═════════ --}}
            <div class="mb-8 relative z-30">

                <button type="button" @click="toggleSearch()" :aria-expanded="searchOpen" aria-controls="search-panel"
                    class="group w-full max-w-2xl mx-auto flex items-center gap-3 p-2 pe-4 rounded-full bg-white/95 backdrop-blur-md border border-slate-200/80 shadow-xl text-slate-800 hover:border-blue-300 transition-all duration-300 active:scale-[0.985]"
                    :class="searchOpen ? 'border-blue-300' : ''">

                    <span
                        class="relative w-11 h-11 shrink-0 rounded-full bg-gradient-to-l from-blue-600 to-indigo-600 text-white shadow-lg shadow-blue-600/30 transition-transform duration-300 group-hover:scale-105">
                        <span class="absolute inset-0 flex items-center justify-center transition-all duration-300"
                            :class="searchOpen ? 'opacity-0 rotate-90 scale-50' : 'opacity-100 rotate-0 scale-100'">
                            {{ $icon('search', 'w-5 h-5', 2.5) }}
                        </span>
                        <span class="absolute inset-0 flex items-center justify-center transition-all duration-300"
                            :class="searchOpen ? 'opacity-100 rotate-0 scale-100' : 'opacity-0 -rotate-90 scale-50'">
                            {{ $icon('x', 'w-5 h-5', 2.5) }}
                        </span>
                    </span>

                    <span class="flex-1 min-w-0 text-start">
                        <span class="block text-[10px] font-bold text-slate-400 leading-none mb-1"
                            x-text="searchOpen ? 'عدّل تفاصيل رحلتك' : 'البحث عن رحلة'"></span>
                        <span class="block text-sm md:text-base font-black truncate"
                            x-text="(from || to) ? `من ${from || 'أي مدينة'} إلى ${to || 'أي وجهة'}` : 'وين وجهتك الجاية؟'"></span>
                    </span>

                    @if ($hasFilters)
                        <span
                            class="hidden sm:inline-flex items-center gap-1 bg-blue-50 text-blue-600 text-[10px] font-black px-2.5 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span> فلاتر مفعّلة
                        </span>
                    @endif

                    <svg class="w-5 h-5 shrink-0 text-slate-400 transition-all duration-500"
                        :class="searchOpen ? 'rotate-180 text-blue-600' : ''" fill="none" stroke="currentColor"
                        stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
                    </svg>
                </button>

                {{-- غلاف الطي: يتمدد بالارتفاع الفعلي للنموذج (بدون قفز) --}}
                <div id="search-panel" x-cloak
                    class="grid transition-[grid-template-rows,opacity,visibility,margin] duration-500 ease-[cubic-bezier(.22,1,.36,1)] motion-reduce:transition-none"
                    :class="searchOpen ? 'grid-rows-[1fr] opacity-100 visible mt-4' : 'grid-rows-[0fr] opacity-0 invisible mt-0'">
                    <div class="min-h-0" :class="searchClip ? 'overflow-hidden' : ''">

            <form action="{{ url()->current() }}" method="GET"
                class="bg-white/95 backdrop-blur-md rounded-[2rem] md:rounded-[2.5rem] p-5 md:p-8 text-slate-800 border border-slate-200/80 shadow-xl relative origin-top transition-transform duration-500 ease-[cubic-bezier(.22,1,.36,1)]"
                :class="searchOpen ? 'translate-y-0 scale-100' : '-translate-y-4 scale-[0.98]'">

                <input type="hidden" name="type" :value="transportType">

                <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3 mb-6">
                    {{-- مبدّل وسيلة النقل مع مؤشر منزلق --}}
                    <div class="relative grid grid-cols-2 bg-slate-100 p-1.5 rounded-2xl w-full sm:w-72">
                        <span
                            class="absolute top-1.5 bottom-1.5 w-[calc(50%-0.375rem)] bg-blue-600 rounded-xl shadow-md shadow-blue-600/30 transition-all duration-300 ease-out"
                            :class="transportType === 'bus' ? 'right-1.5' : 'right-[calc(50%+0.0625rem)]'"></span>
                        <button type="button" @click="transportType = 'bus'; $nextTick(() => $el.form.submit())"
                            :class="transportType === 'bus' ? 'text-white' : 'text-slate-500 hover:text-slate-800'"
                            class="relative z-10 py-2.5 rounded-xl text-sm font-bold transition-colors flex items-center justify-center gap-2">
                            {{ $icon('bus', 'w-4 h-4') }} بري (باص)
                        </button>
                        <button type="button" @click="transportType = 'flight'; $nextTick(() => $el.form.submit())"
                            :class="transportType === 'flight' ? 'text-white' : 'text-slate-500 hover:text-slate-800'"
                            class="relative z-10 py-2.5 rounded-xl text-sm font-bold transition-colors flex items-center justify-center gap-2">
                            {{ $icon('plane', 'w-4 h-4') }} طيران
                        </button>
                    </div>

                    <div class="flex items-center gap-2 bg-slate-100 px-3 py-2 rounded-2xl">
                        <label class="text-xs font-bold text-slate-500 whitespace-nowrap">ترتيب حسب:</label>
                        <select name="sort_by" x-model="sort_by" @change="$nextTick(() => $el.form.submit())"
                            class="bg-transparent border-none text-sm font-bold text-slate-800 outline-none focus:ring-0 cursor-pointer flex-1">
                            <option value="latest">الرحلات الأحدث</option>
                            <option value="top_rated">الأعلى تقييماً</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 md:gap-4">

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs text-slate-500 font-bold pr-1">وكالة السفر</label>
                        <div
                            class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200 focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-500/10 transition-all">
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
                    <div x-data="{ open: false, search: '', cities: @js($saudiCities) }" @click.outside="open = false" class="flex flex-col gap-1.5 relative"
                        :class="open ? 'z-40' : 'z-10'">
                        <label class="text-xs text-slate-500 font-bold pr-1">من</label>
                        <div class="relative">
                            <input type="hidden" name="from_city" :value="from">
                            <button type="button" @click="open = !open"
                                class="w-full bg-slate-50 rounded-2xl p-3.5 border border-slate-200 text-right flex justify-between items-center text-sm font-bold transition-all hover:border-slate-300 focus:outline-none focus:border-blue-500">
                                <span x-text="from ? from : 'كل المدن'"
                                    :class="!from ? 'text-slate-400' : 'text-slate-800'"></span>
                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                    :class="open ? 'rotate-180 text-blue-500' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7"></path>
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
                                    <button type="button" @click="from = ''; open = false; search = ''"
                                        class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50 text-slate-600">كل
                                        المدن</button>
                                    <template x-for="city in cities.filter(c => c.includes(search))" :key="city">
                                        <button type="button" @click="from = city; open = false; search = ''"
                                            class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50"
                                            :class="from === city ? 'bg-blue-50 text-blue-600' : 'text-slate-600'"
                                            x-text="city"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- إلى --}}
                    <div x-data="{ open: false, search: '', cities: @js($saudiCities) }" @click.outside="open = false" class="flex flex-col gap-1.5 relative"
                        :class="open ? 'z-40' : 'z-10'">
                        <div class="flex items-center justify-between pr-1">
                            <label class="text-xs text-slate-500 font-bold">إلى</label>
                            <button type="button" @click="swap()" title="تبديل الوجهتين"
                                class="text-[11px] font-black text-blue-600 hover:text-blue-800 flex items-center gap-1 group">
                                <span class="inline-block transition-transform duration-500 group-hover:rotate-180">
                                    {{ $icon('swap', 'w-3.5 h-3.5', 2.5) }}
                                </span>
                                تبديل
                            </button>
                        </div>
                        <div class="relative">
                            <input type="hidden" name="to_city" :value="to">
                            <button type="button" @click="open = !open"
                                class="w-full bg-slate-50 rounded-2xl p-3.5 border border-slate-200 text-right flex justify-between items-center text-sm font-bold transition-all hover:border-slate-300 focus:outline-none focus:border-blue-500">
                                <span x-text="to ? to : 'كل الوجهات'"
                                    :class="!to ? 'text-slate-400' : 'text-slate-800'"></span>
                                <svg class="w-4 h-4 text-slate-400 transition-transform duration-200"
                                    :class="open ? 'rotate-180 text-blue-500' : ''" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7"></path>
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
                                    <button type="button" @click="to = ''; open = false; search = ''"
                                        class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50 text-slate-600">كل
                                        الوجهات</button>
                                    <template x-for="city in cities.filter(c => c.includes(search))"
                                        :key="city">
                                        <button type="button" @click="to = city; open = false; search = ''"
                                            class="w-full text-right px-3 py-2 text-xs font-bold rounded-xl hover:bg-slate-50"
                                            :class="to === city ? 'bg-blue-50 text-blue-600' : 'text-slate-600'"
                                            x-text="city"></button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs text-slate-500 font-bold pr-1">نوع الرحلة</label>
                        <div
                            class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200 focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-500/10 transition-all">
                            <select name="triptype" x-model="triptype"
                                class="w-full bg-transparent border-none text-slate-800 font-bold p-0 focus:ring-0 outline-none text-sm cursor-pointer">
                                <option value="">كل الأنواع</option>
                                <option value="one_way">ذهاب فقط</option>
                                <option value="round_trip">ذهاب وعودة</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label class="text-xs text-slate-500 font-bold pr-1">التاريخ</label>
                        <div
                            class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200 focus-within:border-blue-500 focus-within:ring-4 focus-within:ring-blue-500/10 transition-all">
                            <input type="date" name="date" value="{{ request('date') }}"
                                class="w-full bg-transparent border-none text-slate-800 font-bold p-0 focus:ring-0 outline-none text-sm cursor-pointer">
                        </div>
                    </div>

                    <div class="flex flex-col justify-end">
                        <button type="submit"
                            class="w-full h-[52px] bg-gradient-to-l from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold rounded-2xl transition-all shadow-lg shadow-blue-600/25 active:scale-[0.97] flex items-center justify-center gap-2">
                            {{ $icon('search', 'w-4 h-4', 2.5) }} ابحث الآن
                        </button>
                    </div>
                </div>

                @if ($hasFilters)
                    <div class="mt-4 text-left">
                        <a href="{{ url()->current() }}?type={{ request('type', $transport_type ?? 'bus') }}"
                            class="inline-flex items-center gap-1 text-xs font-bold text-slate-500 hover:text-red-600 transition-colors">
                            {{ $icon('x', 'w-3.5 h-3.5', 2.5) }} مسح الفلاتر
                        </a>
                    </div>
                @endif
            </form>

                    </div>
                </div>
            </div>

            {{-- ═════════ السلايدر (Ken Burns + شريط تقدّم) ═════════ --}}
            <div x-data="{
                activeSlide: 0,
                slides: [
                    { src: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=800&q=80', title: 'اكتشف وجهاتنا الساحلية', desc: 'استمتع بأجمل الشواطئ والاسترخاء أمام البحر' },
                    { src: 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=800&q=80', title: 'خطط لرحلتك القادمة', desc: 'كل ما تحتاجه لتبدأ مغامرتك معنا اليوم' },
                    { src: 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=800&q=80', title: 'عروض حصرية ومميزة', desc: 'أفضل الأسعار لرحلات لا تُنسى' }
                ],
                timer: null,
                start() {
                    this.stop();
                    this.timer = setInterval(() => this.next(), 5000)
                },
                stop() { clearInterval(this.timer) },
                next() { this.activeSlide = (this.activeSlide + 1) % this.slides.length },
                prev() { this.activeSlide = (this.activeSlide - 1 + this.slides.length) % this.slides.length }
            }" x-init="start()" @mouseenter="stop()" @mouseleave="start()"
                class="relative w-full max-w-5xl mx-auto h-[190px] md:h-[320px] rounded-[1.75rem] md:rounded-[2.5rem] overflow-hidden shadow-xl bg-slate-100 group mb-8 md:mb-12">
                <div class="relative w-full h-full flex transition-transform duration-700 ease-in-out"
                    :style="`transform: translateX(${activeSlide * 100}%)`" dir="rtl">
                    <template x-for="(slide, index) in slides" :key="index">
                        <div class="w-full h-full flex-shrink-0 relative overflow-hidden">
                            <img :src="slide.src" class="w-full h-full object-cover"
                                :class="activeSlide === index ? 'kenburns' : ''" loading="lazy" alt="">
                            <div
                                class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/20 to-transparent flex flex-col justify-end p-5 md:p-10 text-right">
                                <h2 class="text-white text-lg md:text-3xl font-black mb-1" x-text="slide.title"></h2>
                                <p class="text-slate-100 text-xs md:text-base font-medium opacity-90" x-text="slide.desc">
                                </p>
                            </div>
                        </div>
                    </template>
                </div>

                <button type="button" @click="prev()" aria-label="السابق"
                    class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 md:w-11 md:h-11 bg-white/85 hover:bg-blue-600 text-slate-700 hover:text-white rounded-full flex items-center justify-center transition-all duration-200 md:opacity-0 group-hover:opacity-100 backdrop-blur-md z-10 border border-white/60 shadow-lg active:scale-90">
                    <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M9 5l7 7-7 7" />
                    </svg>
                </button>
                <button type="button" @click="next()" aria-label="التالي"
                    class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 md:w-11 md:h-11 bg-white/85 hover:bg-blue-600 text-slate-700 hover:text-white rounded-full flex items-center justify-center transition-all duration-200 md:opacity-0 group-hover:opacity-100 backdrop-blur-md z-10 border border-white/60 shadow-lg active:scale-90">
                    <svg class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" stroke-width="2.5"
                        stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <path d="M15 5l-7 7 7 7" />
                    </svg>
                </button>
                <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5 z-10">
                    <template x-for="(slide, index) in slides" :key="'dot' + index">
                        <button type="button" @click="activeSlide = index"
                            class="h-1.5 rounded-full transition-all duration-300"
                            :class="activeSlide === index ? 'w-6 bg-white' : 'w-1.5 bg-white/50'"></button>
                    </template>
                </div>

                <div class="absolute top-0 inset-x-0 h-1 bg-white/20 z-10">
                    <template x-for="i in [activeSlide]" :key="i">
                        <div class="slide-progress h-full bg-white/90"></div>
                    </template>
                </div>
            </div>

            @if ($totalCount === 0)
                <div class="text-center py-16 bg-white/95 rounded-3xl border border-slate-200 shadow-sm">
                    <div class="mb-3 float-a inline-block text-slate-400">{{ $icon('compass', 'w-14 h-14', 1.5) }}</div>
                    <p class="text-slate-700 font-black text-lg">لا توجد رحلات تطابق بحثك</p>
                    <p class="text-slate-400 font-bold text-sm mt-1">جرّب تغيير المدينة أو التاريخ، أو امسح الفلاتر.</p>
                </div>
            @else
                {{-- ═════════ شريط التبويبات + البحث السريع ═════════ --}}
                <div class="sticky top-2 z-30 mb-8">
                    <div
                        class="mx-auto max-w-4xl flex flex-col md:flex-row gap-2 bg-white/90 backdrop-blur-md p-2 rounded-3xl border border-slate-200 shadow-lg">
                        <div class="flex gap-1.5 overflow-x-auto no-scrollbar flex-1">
                            <button type="button" @click="tab = 'all'" class="tab-pill"
                                :class="tab === 'all' ? 'bg-slate-800 text-white shadow-md' :
                                    'text-slate-600 hover:bg-slate-100'">
                                الكل <span class="opacity-70">({{ $totalCount }})</span>
                            </button>
                            @if ($conditionalTrips->isNotEmpty())
                                <button type="button" @click="tab = 'conditional'" class="tab-pill"
                                    :class="tab === 'conditional' ?
                                        'bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-md shadow-orange-500/30' :
                                        'text-amber-800 hover:bg-amber-50'">
                                    {{ $icon('hourglass', 'w-4 h-4') }} تجميع <span
                                        class="opacity-70">({{ $conditionalTrips->count() }})</span>
                                </button>
                            @endif
                            @if ($scheduledTrips->isNotEmpty())
                                <button type="button" @click="tab = 'scheduled'" class="tab-pill"
                                    :class="tab === 'scheduled' ?
                                        'bg-gradient-to-r from-violet-600 to-purple-600 text-white shadow-md shadow-violet-500/30' :
                                        'text-violet-800 hover:bg-violet-50'">
                                    {{ $icon('repeat', 'w-4 h-4') }} مجدولة <span
                                        class="opacity-70">({{ $scheduledTrips->count() }})</span>
                                </button>
                            @endif
                            @if ($standardTrips->isNotEmpty())
                                <button type="button" @click="tab = 'standard'" class="tab-pill"
                                    :class="tab === 'standard' ?
                                        'bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-md shadow-blue-500/30' :
                                        'text-blue-800 hover:bg-blue-50'">
                                    {{ $icon('bus', 'w-4 h-4') }} متاحة <span
                                        class="opacity-70">({{ $standardTrips->count() }})</span>
                                </button>
                            @endif
                        </div>

                        <div class="relative md:w-64">
                            <span
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">{{ $icon('search', 'w-4 h-4') }}</span>
                            <input type="text" x-model="q" placeholder="ابحث في النتائج..."
                                class="w-full bg-slate-100 rounded-2xl border border-transparent focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pr-10 pl-9 py-2.5 text-sm font-bold text-slate-800 outline-none transition-all">
                            <button type="button" x-show="q" @click="q = ''" style="display:none"
                                aria-label="مسح"
                                class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-red-500">{{ $icon('x', 'w-4 h-4', 2.5) }}</button>
                        </div>
                    </div>
                </div>

                {{-- ═══════════════════════════════════════════════
                     A) المشروطة — حلقة تقدّم متحركة + مقاعد تمتلئ + ميلان ثلاثي الأبعاد
                     ═══════════════════════════════════════════════ --}}
                @if ($conditionalTrips->isNotEmpty())
                    <section id="conditional-trips" class="mb-14 scroll-mt-28"
                        x-show="tab === 'all' || tab === 'conditional'" x-transition.opacity.duration.300ms>
                        <div class="flex items-center gap-3 mb-5">
                            <span
                                class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white flex items-center justify-center shadow-lg shadow-orange-500/30 pulse-soft">
                                {{ $icon('hourglass', 'w-6 h-6') }}
                            </span>
                            <div>
                                <h2 class="text-xl md:text-2xl font-black text-slate-800">رحلات تجميع المسافرين</h2>
                                <p class="text-xs md:text-sm text-amber-700 font-bold mt-0.5">تنطلق فور اكتمال الحد الأدنى
                                    من المقاعد قبل مهلة التأكيد</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
                            @foreach ($conditionalTrips as $trip)
                                @php
                                    $bookedSeats = max(0, ($trip->total_seats ?? 0) - ($trip->available_seats ?? 0));
                                    $minRequired = max(1, $trip->min_seats_required ?? 1);
                                    $progressPercent = min(100, round(($bookedSeats / $minRequired) * 100));
                                    $remaining = max(0, $minRequired - $bookedSeats);
                                    $detailsUrl = auth()->check()
                                        ? route('client.select_seat', $trip->id)
                                        : route('client.auth.login');
                                    $logo = $agencyLogo($trip);
                                    $dotsN = min($minRequired, 24);
                                    $filledDots = (int) round(($bookedSeats / $minRequired) * $dotsN);
                                    $search = $trip->title . ' ' . $trip->route . ' ' . $agencyName($trip);
                                @endphp

                                <div class="reveal h-full" style="--d: {{ $loop->index * 100 }}ms"
                                    data-s="{{ $search }}" x-show="match($el.dataset.s)">
                                    <article data-tilt @click="window.location.href = '{{ $detailsUrl }}'"
                                        class="glare cursor-pointer group relative h-full flex flex-col sm:flex-row bg-amber-50/90 border-2 border-dashed border-amber-300 hover:border-solid hover:border-orange-400 rounded-[2rem] overflow-hidden shadow-md hover:shadow-2xl hover:shadow-orange-500/20">

                                        <div class="relative sm:w-2/5 h-48 sm:h-auto shrink-0 overflow-hidden">
                                            <img src="{{ $trip->cover_image }}" alt="{{ $trip->title }}"
                                                loading="lazy"
                                                class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[1200ms]">
                                            <div
                                                class="absolute inset-0 bg-gradient-to-t from-amber-950/75 via-transparent to-transparent">
                                            </div>
                                            <span
                                                class="absolute top-3 right-3 flex items-center gap-1.5 bg-gradient-to-r from-amber-500 to-orange-500 text-white font-black text-[11px] px-3 py-1.5 rounded-full shadow-lg">
                                                <span class="relative flex h-2 w-2">
                                                    <span
                                                        class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                                                    <span
                                                        class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                                                </span>
                                                رحلة مشروطة
                                            </span>
                                            <h3
                                                class="absolute bottom-3 right-4 left-4 text-white font-black text-lg drop-shadow">
                                                {{ $trip->title }}</h3>
                                        </div>

                                        <div class="flex-1 p-5 flex flex-col gap-4">
                                            <div class="flex items-center gap-2">
                                                @if ($logo)
                                                    <img src="{{ $logo }}"
                                                        class="w-7 h-7 rounded-full object-cover border border-amber-200 shrink-0"
                                                        alt="">
                                                @else
                                                    <span
                                                        class="w-7 h-7 rounded-full bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0">{{ $icon('building', 'w-3.5 h-3.5') }}</span>
                                                @endif
                                                <span
                                                    class="text-xs font-bold text-amber-800 truncate">{{ $agencyName($trip) }}</span>
                                            </div>

                                            <div>
                                                <p class="text-[11px] font-bold text-amber-700/80">{{ $trip->route_type }}
                                                </p>
                                                <h4
                                                    class="text-slate-800 font-extrabold text-base md:text-lg leading-snug">
                                                    {{ $trip->route }}</h4>
                                            </div>

                                            {{-- الحلقة + المقاعد --}}
                                            <div
                                                class="flex items-center gap-4 bg-white/80 rounded-2xl p-3.5 border border-amber-200/80">
                                                <div class="relative w-[84px] h-[84px] shrink-0"
                                                    style="--p: {{ $progressPercent }}">
                                                    <svg viewBox="0 0 88 88" class="w-full h-full -rotate-90">
                                                        <defs>
                                                            <linearGradient id="ringGrad" x1="0" y1="0"
                                                                x2="1" y2="1">
                                                                <stop offset="0%" stop-color="#fbbf24" />
                                                                <stop offset="100%" stop-color="#ea580c" />
                                                            </linearGradient>
                                                        </defs>
                                                        <circle cx="44" cy="44" r="38" fill="none"
                                                            stroke="#fde68a" stroke-width="8" />
                                                        <circle cx="44" cy="44" r="38" fill="none"
                                                            stroke="url(#ringGrad)" stroke-width="8"
                                                            stroke-linecap="round" class="ring-fg" />
                                                    </svg>
                                                    <div class="absolute inset-0 flex items-center justify-center dir-ltr">
                                                        <span class="text-lg font-black text-amber-900"><span
                                                                data-count="{{ $progressPercent }}">{{ $progressPercent }}</span>%</span>
                                                    </div>
                                                </div>

                                                <div class="flex-1 min-w-0">
                                                    <p
                                                        class="text-xs font-black flex items-center gap-1 {{ $remaining > 0 ? 'text-orange-600' : 'text-emerald-600' }}">
                                                        @if ($remaining > 0)
                                                            باقي {{ $remaining }} مقاعد لتأكيد الرحلة
                                                        @else
                                                            {{ $icon('badge-check', 'w-4 h-4') }} اكتمل الحد الأدنى!
                                                        @endif
                                                    </p>
                                                    <p class="text-[11px] font-bold text-amber-700/80 mb-2">
                                                        {{ $bookedSeats }} من {{ $minRequired }} مقعد محجوز</p>
                                                    <div class="flex flex-wrap gap-1 dir-ltr">
                                                        @for ($d = 1; $d <= $dotsN; $d++)
                                                            <span class="seat-dot {{ $d <= $filledDots ? 'filled' : '' }}"
                                                                style="--i: {{ $d }}"></span>
                                                        @endfor
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mt-auto flex items-center justify-between gap-3">
                                                <div>
                                                    <p class="text-[10px] text-amber-700 font-bold">تبدأ من</p>
                                                    <p class="font-black text-amber-900 text-xl leading-none">
                                                        {{ $trip->prices }} <small class="text-xs">ر.س</small></p>
                                                </div>
                                                <a href="{{ $detailsUrl }}" @click.stop
                                                    class="cta-shine relative overflow-hidden inline-flex items-center gap-2 bg-gradient-to-r from-orange-500 to-red-500 hover:from-orange-600 hover:to-red-600 text-white font-bold text-sm px-5 py-3 rounded-xl shadow-lg shadow-orange-500/30 transition-all active:scale-[0.96]">
                                                    احجز مقعدك {{ $icon('arrow-left', 'w-4 h-4', 2.5) }}
                                                </a>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- ═══════════════════════════════════════════════
                     B) المجدولة — سلايدر عريض: صورة كبيرة + تقويم تفاعلي لكل رحلة
                     ═══════════════════════════════════════════════ --}}
                @if ($scheduledTrips->isNotEmpty())
                    @php
                        $schedSearch = $scheduledTrips
                            ->map(fn($t) => $t->title . ' ' . $t->route . ' ' . $agencyName($t))
                            ->values();
                    @endphp

                    <section id="scheduled-trips" class="mb-14 scroll-mt-28"
                        x-show="tab === 'all' || tab === 'scheduled'" x-transition.opacity.duration.300ms>
                        <div class="flex items-center gap-3 mb-5">
                            <span
                                class="w-12 h-12 rounded-2xl bg-gradient-to-br from-violet-500 to-purple-600 text-white flex items-center justify-center shadow-lg shadow-violet-500/30">
                                <span class="inline-block spin-slow">{{ $icon('repeat', 'w-6 h-6') }}</span>
                            </span>
                            <div>
                                <h2 class="text-xl md:text-2xl font-black text-slate-800">الرحلات المجدولة</h2>
                                <p class="text-xs md:text-sm text-violet-700 font-bold mt-0.5">رحلات متكررة، تنقّل بين
                                    الرحلات واختر الموعد من التقويم</p>
                            </div>
                        </div>

                        {{-- السلايدر: idx = الرحلة الظاهرة، ويتوقف التشغيل التلقائي عند أول تفاعل --}}
                        <div x-data="{
                            idx: 0,
                            total: {{ $scheduledTrips->count() }},
                            searches: @js($schedSearch),
                            auto: true,
                            hover: false,
                            tx: 0,
                            go(i) { this.idx = (i + this.total) % this.total },
                            next() { this.go(this.idx + 1) },
                            prev() { this.go(this.idx - 1) },
                            stopAuto() { this.auto = false },
                            tick() { if (this.auto && !this.hover && !document.hidden && this.total > 1) this.next() }
                        }" x-init="setInterval(() => tick(), 7000);
                        $watch('q', () => { const i = searches.findIndex(s => match(s)); if (i > -1) idx = i; })" x-show="searches.some(s => match(s))"
                            @mouseenter="hover = true" @mouseleave="hover = false">

                            <div class="relative overflow-hidden rounded-[2rem] md:rounded-[2.5rem] shadow-xl border border-violet-100 bg-white"
                                @touchstart.passive="tx = $event.touches[0].clientX"
                                @touchend.passive="const dx = $event.changedTouches[0].clientX - tx; if (Math.abs(dx) > 60) { stopAuto(); dx > 0 ? next() : prev(); }">

                                <div class="flex transition-transform duration-[800ms] ease-[cubic-bezier(.22,1,.36,1)]"
                                    dir="rtl" :style="`transform: translateX(${idx * 100}%)`">

                                    @foreach ($scheduledTrips as $trip)
                                        @php
                                            $slideIndex = $loop->index;
                                            $n = (int) $trip->recurrence_interval;
                                            $recLabel = match ($trip->recurrence_type) {
                                                'daily' => $n > 1 ? "كل {$n} أيام" : 'يومية',
                                                'weekly' => $n > 1 ? "كل {$n} أسابيع" : 'أسبوعية',
                                                'monthly' => $n > 1 ? "كل {$n} أشهر" : 'شهرية',
                                                default => 'مجدولة',
                                            };
                                            $logo = $agencyLogo($trip);
                                            $extra = ($trip->occurrences_count ?? 0) - count($trip->occurrences);

                                            $occData = collect($trip->occurrences)
                                                ->map(function ($occ) use ($arMonths, $arDays) {
                                                    // نفضّل departure_at لأنه تاريخ كامل، وإلا نجرّب date بعدة صيغ
                                                    $raw = $occ->departure_at ?? ($occ->date ?? null);
                                                    $c = null;

                                                    if ($raw instanceof \Carbon\CarbonInterface) {
                                                        $c = $raw;
                                                    } else {
                                                        $str = trim((string) $raw);
                                                        foreach (
                                                            [
                                                                'Y-m-d H:i:s',
                                                                'Y-m-d H:i',
                                                                'Y-m-d',
                                                                'd/m/Y',
                                                                'd-m-Y',
                                                                'Y/m/d',
                                                            ]
                                                            as $f
                                                        ) {
                                                            try {
                                                                $c = \Carbon\Carbon::createFromFormat($f, $str);
                                                                if ($c) {
                                                                    break;
                                                                }
                                                            } catch (\Throwable $e) {
                                                            }
                                                        }
                                                        if (!$c) {
                                                            try {
                                                                $c = \Carbon\Carbon::parse($str);
                                                            } catch (\Throwable $e) {
                                                            }
                                                        }
                                                    }

                                                    $parts = $c
                                                        ? [
                                                            'day' => $c->day,
                                                            'month' => $arMonths[$c->month - 1],
                                                            'wd' => $arDays[$c->dayOfWeek],
                                                        ]
                                                        : ['day' => '—', 'month' => '', 'wd' => ''];

                                                    return $parts + [
                                                        'date' => (string) $occ->date,
                                                        'time' => (string) $occ->time,
                                                        'seats' => (int) $occ->available_seats,
                                                        'total' => isset($occ->total_seats)
                                                            ? (int) $occ->total_seats
                                                            : null,
                                                        'url' => auth()->check()
                                                            ? route('client.select_seat', $occ->id)
                                                            : route('client.auth.login'),
                                                    ];
                                                })
                                                ->values();
                                            $firstFree = $occData->search(fn($o) => $o['seats'] > 0);
                                            $firstFree = $firstFree === false ? -1 : $firstFree;
                                        @endphp

                                        <div class="w-full shrink-0 min-w-0">
                                            <article x-data="{
                                                occ: @js($occData),
                                                sel: {{ $firstFree }},
                                                pulse: false,
                                                get cur() { return this.sel >= 0 ? this.occ[this.sel] : null },
                                                pick(i) {
                                                    if (this.occ[i].seats <= 0) return;
                                                    this.sel = i;
                                                    this.pulse = true;
                                                    setTimeout(() => this.pulse = false, 450);
                                                },
                                                scrollStrip(px) { this.$refs.strip.scrollBy({ left: px, behavior: 'smooth' }) }
                                            }" class="grid grid-cols-1 md:grid-cols-5">

                                                {{-- الصورة الكبيرة (3/5) --}}
                                                <div
                                                    class="relative md:col-span-3 h-64 sm:h-80 md:h-auto md:min-h-[27rem] overflow-hidden group">
                                                    <img src="{{ $trip->cover_image }}" alt="{{ $trip->title }}"
                                                        loading="lazy" class="absolute inset-0 w-full h-full object-cover"
                                                        :class="idx === {{ $slideIndex }} ? 'kenburns' : ''">
                                                    <div
                                                        class="absolute inset-0 bg-gradient-to-t from-violet-950/90 via-violet-900/25 to-transparent">
                                                    </div>
                                                    <div
                                                        class="absolute inset-0 bg-gradient-to-l from-violet-950/35 to-transparent">
                                                    </div>

                                                    <span
                                                        class="absolute top-4 right-4 flex items-center gap-1.5 bg-white/95 text-violet-700 font-black text-xs px-3.5 py-2 rounded-full shadow-lg">
                                                        <span
                                                            class="inline-block spin-slow">{{ $icon('repeat', 'w-3.5 h-3.5', 2.5) }}</span>
                                                        {{ $recLabel }}
                                                    </span>

                                                    <span
                                                        class="absolute top-4 left-4 flex items-center gap-1.5 bg-black/35 backdrop-blur-md text-white font-bold text-[11px] px-3 py-1.5 rounded-full">
                                                        @if ($logo)
                                                            <img src="{{ $logo }}"
                                                                class="w-5 h-5 rounded-full object-cover" alt="">
                                                        @endif
                                                        {{ $agencyName($trip) }}
                                                    </span>

                                                    {{-- أسهم التنقل --}}
                                                    @if ($scheduledTrips->count() > 1)
                                                        <button type="button" @click="stopAuto(); prev()"
                                                            aria-label="السابق"
                                                            class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 md:w-12 md:h-12 rounded-full bg-white/85 hover:bg-violet-600 text-slate-700 hover:text-white backdrop-blur-md flex items-center justify-center transition-all duration-200 shadow-lg border border-white/60 z-10 active:scale-90">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                stroke-width="2.5" stroke-linecap="round"
                                                                stroke-linejoin="round" viewBox="0 0 24 24">
                                                                <path d="M9 5l7 7-7 7" />
                                                            </svg>
                                                        </button>
                                                        <button type="button" @click="stopAuto(); next()"
                                                            aria-label="التالي"
                                                            class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 md:w-12 md:h-12 rounded-full bg-white/85 hover:bg-violet-600 text-slate-700 hover:text-white backdrop-blur-md flex items-center justify-center transition-all duration-200 shadow-lg border border-white/60 z-10 active:scale-90">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                stroke-width="2.5" stroke-linecap="round"
                                                                stroke-linejoin="round" viewBox="0 0 24 24">
                                                                <path d="M15 5l-7 7 7 7" />
                                                            </svg>
                                                        </button>
                                                    @endif

                                                    <div
                                                        class="absolute bottom-0 inset-x-0 p-5 md:p-8 flex items-end justify-between gap-4">
                                                        <div class="min-w-0">
                                                            <h3
                                                                class="text-white font-black text-2xl md:text-4xl leading-tight drop-shadow">
                                                                {{ $trip->title }}</h3>
                                                            <p class="text-violet-100 font-bold text-sm md:text-lg mt-1.5">
                                                                {{ $trip->route }}</p>
                                                        </div>
                                                        <div
                                                            class="shrink-0 text-center bg-white/15 backdrop-blur-md border border-white/25 rounded-2xl px-4 py-2.5">
                                                            <p class="text-[10px] text-violet-100 font-bold">تبدأ من</p>
                                                            <p
                                                                class="font-black text-white text-xl md:text-2xl leading-none">
                                                                {{ $trip->prices }} <small class="text-xs">ر.س</small></p>
                                                        </div>
                                                    </div>
                                                </div>

                                                {{-- المواعيد (2/5) --}}
                                                <div
                                                    class="md:col-span-2 p-5 md:p-7 flex flex-col gap-4 bg-gradient-to-b from-violet-50/70 to-white">
                                                    <div>
                                                        <div class="flex items-center justify-between mb-2">
                                                            <p class="text-sm font-black text-slate-700 flex items-center gap-1.5">
                                                                <span class="text-violet-600">{{ $icon('calendar', 'w-4 h-4') }}</span>
                                                                اختر موعدك
                                                            </p>
                                                            <div class="flex gap-1.5">
                                                                <button type="button" @click="scrollStrip(200)"
                                                                    aria-label="السابق"
                                                                    class="w-8 h-8 rounded-full bg-white border border-violet-100 hover:bg-violet-600 hover:text-white text-violet-700 flex items-center justify-center shadow-sm transition-all duration-200 active:scale-90">
                                                                    <svg class="w-4 h-4" fill="none"
                                                                        stroke="currentColor" stroke-width="2.5"
                                                                        stroke-linecap="round" stroke-linejoin="round"
                                                                        viewBox="0 0 24 24">
                                                                        <path d="M9 5l7 7-7 7" />
                                                                    </svg>
                                                                </button>
                                                                <button type="button" @click="scrollStrip(-200)"
                                                                    aria-label="التالي"
                                                                    class="w-8 h-8 rounded-full bg-white border border-violet-100 hover:bg-violet-600 hover:text-white text-violet-700 flex items-center justify-center shadow-sm transition-all duration-200 active:scale-90">
                                                                    <svg class="w-4 h-4" fill="none"
                                                                        stroke="currentColor" stroke-width="2.5"
                                                                        stroke-linecap="round" stroke-linejoin="round"
                                                                        viewBox="0 0 24 24">
                                                                        <path d="M15 5l-7 7 7 7" />
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        </div>

                                                        <div x-ref="strip"
                                                            class="flex gap-2.5 overflow-x-auto snap-x snap-mandatory no-scrollbar py-2 px-1 -mx-1">
                                                            @foreach ($occData as $i => $o)
                                                                @if ($o['seats'] <= 0)
                                                                    <div
                                                                        class="date-tile snap-start bg-slate-100 text-slate-300 cursor-not-allowed relative">
                                                                        <span
                                                                            class="text-[10px] font-bold">{{ $o['wd'] }}</span>
                                                                        <span
                                                                            class="text-2xl font-black leading-none line-through">{{ $o['day'] }}</span>
                                                                        <span
                                                                            class="text-[10px] font-bold">{{ $o['month'] }}</span>
                                                                        <span
                                                                            class="absolute -top-1 -left-1 bg-red-100 text-red-500 text-[8px] font-black px-1.5 py-0.5 rounded-full">مكتمل</span>
                                                                    </div>
                                                                @else
                                                                    <button type="button"
                                                                        @click="stopAuto(); pick({{ $i }})"
                                                                        class="date-tile snap-start"
                                                                        :class="sel === {{ $i }} ?
                                                                            'bg-gradient-to-b from-violet-600 to-purple-700 text-white shadow-lg shadow-violet-500/40 -translate-y-1 scale-105' :
                                                                            'bg-white border border-violet-100 text-violet-900 hover:bg-violet-100 hover:-translate-y-0.5'">
                                                                        <span
                                                                            class="text-[10px] font-bold opacity-80">{{ $o['wd'] }}</span>
                                                                        <span
                                                                            class="text-2xl font-black leading-none">{{ $o['day'] }}</span>
                                                                        <span
                                                                            class="text-[10px] font-bold opacity-80">{{ $o['month'] }}</span>
                                                                    </button>
                                                                @endif
                                                            @endforeach
                                                        </div>
                                                    </div>

                                                    <div class="mt-auto rounded-2xl bg-gradient-to-br from-violet-600 to-purple-700 text-white p-4 md:p-5 transition-transform duration-300 shadow-lg shadow-violet-500/20"
                                                        :class="pulse ? 'scale-[1.025]' : 'scale-100'">
                                                        <template x-if="cur">
                                                            <div class="flex flex-col gap-3.5">
                                                                <div class="flex items-start justify-between gap-3">
                                                                    <div>
                                                                        <p class="font-black text-lg"
                                                                            x-text="cur.month ? (cur.wd + ' ' + cur.day + ' ' + cur.month) : cur.date">
                                                                        </p>
                                                                        <p class="text-violet-100 text-xs font-bold mt-0.5 flex items-center gap-1">
                                                                            {{ $icon('clock', 'w-3.5 h-3.5') }}
                                                                            <span x-text="'الانطلاق ' + cur.time"></span>
                                                                        </p>
                                                                    </div>
                                                                    <span
                                                                        class="text-[11px] font-black px-2.5 py-1 rounded-full inline-flex items-center gap-1"
                                                                        :class="cur.seats <= 3 ?
                                                                            'bg-amber-400 text-amber-950 animate-pulse' :
                                                                            'bg-white/20 text-white'">
                                                                        <span x-show="cur.seats <= 3"
                                                                            class="inline-flex items-center gap-1">آخر المقاعد
                                                                            {{ $icon('flame', 'w-3.5 h-3.5') }}</span>
                                                                        <span x-show="cur.seats > 3"
                                                                            class="inline-flex items-center gap-1">{{ $icon('check', 'w-3.5 h-3.5', 2.5) }}
                                                                            متاح</span>
                                                                    </span>
                                                                </div>

                                                                <div>
                                                                    <div
                                                                        class="flex justify-between text-[11px] font-bold text-violet-100 mb-1">
                                                                        <span x-text="cur.seats + ' مقعد متبقي'"></span>
                                                                        <span x-show="cur.total"
                                                                            x-text="'من ' + cur.total"></span>
                                                                    </div>
                                                                    <div
                                                                        class="h-2 rounded-full bg-white/20 overflow-hidden">
                                                                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-300 to-emerald-400 transition-all duration-700"
                                                                            :style="`width: ${cur.total ? Math.min(100, Math.round(cur.seats / cur.total * 100)) : 100}%`">
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <a :href="cur.url"
                                                                    class="cta-shine relative overflow-hidden inline-flex items-center justify-center gap-2 bg-white text-violet-700 hover:bg-violet-50 font-black text-sm py-3 rounded-xl shadow-md transition-all active:scale-[0.97]">
                                                                    {{ $icon('ticket', 'w-4 h-4') }} احجز هذا الموعد
                                                                </a>
                                                            </div>
                                                        </template>
                                                        <template x-if="!cur">
                                                            <p
                                                                class="flex items-center justify-center gap-2 text-center font-black text-sm py-3">
                                                                {{ $icon('calendar-x', 'w-5 h-5') }} كل المواعيد
                                                                مكتملة حالياً
                                                            </p>
                                                        </template>
                                                    </div>

                                                    @if ($extra > 0)
                                                        <p class="text-[11px] text-slate-400 font-bold -mt-2">+
                                                            {{ $extra }} مواعيد أخرى، استخدم فلتر التاريخ لعرضها</p>
                                                    @endif
                                                </div>
                                            </article>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- شريط الرحلات المصغّر للتنقل السريع --}}
                            @if ($scheduledTrips->count() > 1)
                                <div class="flex gap-2.5 overflow-x-auto no-scrollbar mt-4 pb-1">
                                    @foreach ($scheduledTrips as $t)
                                        <button type="button" @click="stopAuto(); go({{ $loop->index }})"
                                            class="shrink-0 flex items-center gap-2.5 rounded-2xl p-1.5 pl-4 border transition-all duration-300"
                                            :class="idx === {{ $loop->index }} ?
                                                'bg-violet-600 text-white border-violet-600 shadow-lg shadow-violet-500/30 scale-[1.03]' :
                                                'bg-white/90 border-violet-100 text-slate-700 hover:bg-violet-50'">
                                            <img src="{{ $t->cover_image }}" alt="" loading="lazy"
                                                class="w-11 h-11 rounded-xl object-cover">
                                            <span
                                                class="text-xs font-black max-w-[8.5rem] truncate">{{ $t->title }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                {{-- ═══════════════════════════════════════════════
                     C) العادية — صورة تتكبّر + ميلان وإضاءة
                     ═══════════════════════════════════════════════ --}}
                @if ($standardTrips->isNotEmpty())
                    <section id="standard-trips" class="scroll-mt-28" x-show="tab === 'all' || tab === 'standard'"
                        x-transition.opacity.duration.300ms>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-5 gap-3">
                            <div class="flex items-center gap-3">
                                <span
                                    class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center shadow-lg shadow-blue-500/30">{{ $icon('bus', 'w-6 h-6') }}</span>
                                <div>
                                    <h2 class="text-xl md:text-2xl font-black text-slate-800">الرحلات المتاحة</h2>
                                    <p class="text-xs md:text-sm text-slate-500 font-bold mt-0.5">
                                        يتم عرض رحلات الـ <span class="text-blue-600"
                                            x-text="transportType === 'bus' ? 'باص' : 'طيران'"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex md:hidden bg-slate-200/70 p-1 rounded-xl items-center w-fit">
                                <button type="button" @click="viewType = 'grid'"
                                    :class="viewType === 'grid' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500'"
                                    class="px-3 py-2 rounded-lg font-black text-xs transition-all inline-flex items-center gap-1.5">
                                    {{ $icon('layout-grid', 'w-3.5 h-3.5') }} مصغّرة</button>
                                <button type="button" @click="viewType = 'list'"
                                    :class="viewType === 'list' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500'"
                                    class="px-3 py-2 rounded-lg font-black text-xs transition-all inline-flex items-center gap-1.5">
                                    {{ $icon('rows', 'w-3.5 h-3.5') }} كاملة</button>
                            </div>
                        </div>

                        <div class="grid gap-3 md:gap-6 mb-16 grid-cols-1 md:grid-cols-2 xl:grid-cols-3"
                            :class="viewType === 'grid' ? 'max-md:grid-cols-2' : 'max-md:grid-cols-1'">
                            @foreach ($standardTrips as $trip)
                                @php
                                    $detailsUrl = auth()->check()
                                        ? route('client.select_seat', $trip->id)
                                        : route('client.auth.login');
                                    $logo = $agencyLogo($trip);
                                    $rating = $ratingInfo($trip);
                                    $isRound = in_array($trip->trip_type, ['round_trip', 'ذهاب وعودة', 'ذهاب وإياب']);
                                    $days = (int) ($trip->duration_days ?? 0);
                                    $search = $trip->title . ' ' . $trip->route . ' ' . $agencyName($trip);
                                @endphp

                                <div class="reveal h-full" style="--d: {{ ($loop->index % 6) * 80 }}ms"
                                    data-s="{{ $search }}" x-show="match($el.dataset.s)">
                                    <article data-tilt @click="window.location.href = '{{ $detailsUrl }}'"
                                        class="glare cursor-pointer group h-full flex flex-col bg-white border border-slate-200/80 rounded-[1.5rem] md:rounded-[2rem] overflow-hidden shadow-sm hover:shadow-2xl hover:shadow-blue-500/10">

                                        <div class="relative overflow-hidden"
                                            :class="viewType === 'grid' ? 'h-28 sm:h-40 md:h-52' : 'h-44 md:h-52'">
                                            <img src="{{ $trip->cover_image }}" alt="{{ $trip->title }}"
                                                loading="lazy"
                                                class="w-full h-full object-cover group-hover:scale-110 group-hover:rotate-1 transition-transform duration-[1000ms]">
                                            <div
                                                class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/10 to-transparent">
                                            </div>

                                            <span
                                                class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 bg-white/90 backdrop-blur-sm text-blue-700 font-black text-[10px] md:text-xs px-2.5 py-1 rounded-full shadow-sm">
                                                {{ $icon($trip->transport_type === 'flight' ? 'plane' : 'bus', 'w-3.5 h-3.5') }}
                                                {{ in_array($trip->trip_type, ['round_trip', 'ذهاب وعودة']) ? 'ذهاب وعودة' : 'ذهاب فقط' }}
                                            </span>

                                            <div
                                                class="hidden md:flex absolute inset-0 items-center justify-center bg-slate-900/30 backdrop-blur-[2px] opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none">
                                                <span
                                                    class="inline-flex items-center gap-2 bg-white text-slate-800 font-black text-sm px-5 py-2.5 rounded-full shadow-xl translate-y-3 group-hover:translate-y-0 transition-transform duration-300">
                                                    {{ $icon('eye', 'w-4 h-4') }} شاهد التفاصيل
                                                </span>
                                            </div>

                                            <h3 class="absolute bottom-2.5 right-3 left-3 font-black text-white drop-shadow pointer-events-none"
                                                :class="viewType === 'grid' ? 'text-sm md:text-lg' : 'text-base md:text-lg'">
                                                {{ $trip->title }}
                                            </h3>
                                        </div>

                                        <div class="flex-grow flex flex-col gap-3"
                                            :class="viewType === 'grid' ? 'p-3 md:p-5' : 'p-4 md:p-5'">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    @if ($logo)
                                                        <img src="{{ $logo }}"
                                                            class="w-6 h-6 rounded-full object-cover border border-slate-100 shrink-0"
                                                            alt="">
                                                    @else
                                                        <span
                                                            class="w-6 h-6 rounded-full bg-slate-100 border border-slate-200 text-slate-500 flex items-center justify-center shrink-0">{{ $icon('building', 'w-3 h-3') }}</span>
                                                    @endif
                                                    <span
                                                        class="text-[10px] md:text-xs font-bold text-slate-500 truncate">{{ $agencyName($trip) }}</span>
                                                </div>

                                                @if ($rating)
                                                    <span
                                                        class="flex items-center gap-1 text-[10px] md:text-xs font-black text-slate-700 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-full shrink-0">
                                                        <span
                                                            class="text-amber-500">{{ $icon('star', 'w-3 h-3 fill-current', 1.5) }}</span>{{ $rating['value'] }}
                                                        <span
                                                            class="text-slate-400 font-bold">({{ $rating['count'] }})</span>
                                                    </span>
                                                @else
                                                    <span
                                                        class="text-[10px] font-bold text-slate-400 bg-slate-50 border border-slate-200 px-2 py-0.5 rounded-full shrink-0">جديدة</span>
                                                @endif
                                            </div>

                                            <div>
                                                <p class="text-[10px] md:text-xs font-bold text-slate-400">
                                                    {{ $trip->route_type }}</p>
                                                <h4 class="text-slate-800 font-extrabold leading-snug"
                                                    :class="viewType === 'grid' ? 'text-xs md:text-base' :
                                                        'text-sm md:text-base'">
                                                    {{ $trip->route }}
                                                </h4>
                                            </div>

                                            <div class="flex flex-wrap gap-1.5">
                                                <span
                                                    class="inline-flex items-center gap-1 bg-slate-50 px-2 py-1 rounded-lg text-[10px] md:text-xs text-slate-600 font-bold border border-slate-200/60">
                                                    {{ $icon('calendar', 'w-3.5 h-3.5') }}
                                                    {{ $trip->date ?? \Carbon\Carbon::parse($trip->departure_at)->format('Y-m-d') }}
                                                </span>
                                                @if ($isRound && (!empty($trip->return_date) || !empty($trip->return_at)))
                                                    <span
                                                        class="inline-flex items-center gap-1 bg-amber-50 px-2 py-1 rounded-lg text-[10px] md:text-xs text-amber-700 font-bold border border-amber-200/60">
                                                        {{ $icon('repeat', 'w-3.5 h-3.5') }}
                                                        {{ $trip->return_date ?? \Carbon\Carbon::parse($trip->return_at)->format('Y-m-d') }}
                                                    </span>
                                                @endif
                                                @if ($days > 0)
                                                    <span
                                                        class="inline-flex items-center gap-1 bg-indigo-50 px-2 py-1 rounded-lg text-[10px] md:text-xs text-indigo-700 font-bold border border-indigo-200/60">
                                                        {{ $icon('hourglass', 'w-3.5 h-3.5') }} {{ $days }} أيام /
                                                        {{ max(0, $days - 2) }} ليالٍ
                                                    </span>
                                                @endif
                                            </div>

                                            <div
                                                class="mt-auto pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                                <div>
                                                    <p class="text-[10px] text-slate-400 font-bold">تبدأ من</p>
                                                    <p class="font-black text-slate-800 leading-none"
                                                        :class="viewType === 'grid' ? 'text-base md:text-xl' :
                                                            'text-lg md:text-xl'">
                                                        {{ $trip->prices }} <small
                                                            class="text-[10px] md:text-xs font-bold text-slate-500">ر.س</small>
                                                    </p>
                                                </div>
                                                <a href="{{ $detailsUrl }}" @click.stop
                                                    class="bg-slate-800 hover:bg-blue-600 text-white font-bold text-xs md:text-sm px-3.5 py-2 md:px-5 md:py-2.5 rounded-xl transition-all active:scale-[0.95]">
                                                    إحجز الأن 
                                                </a>
                                            </div>
                                        </div>
                                    </article>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endif
        </div>

        {{-- زر الرجوع للأعلى --}}
        <button type="button" x-show="toTop" x-transition @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            style="display:none" aria-label="الرجوع للأعلى"
            class="fixed bottom-5 left-5 z-40 w-12 h-12 rounded-full bg-slate-900 text-white shadow-2xl hover:bg-blue-600 transition-colors flex items-center justify-center">
            {{ $icon('arrow-up', 'w-5 h-5', 2.5) }}
        </button>
    </div>

    {{-- ═════════ التنسيقات ═════════ --}}
    <style>
        html {
            scroll-behavior: smooth;
        }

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

        /* ═════════ الوضع الليلي: إصلاحات خاصة بهذه الصفحة ═════════ */

        /* 1) خلفية الصفحة: طبقة داكنة بدل الفاتحة (كانت تُخفي كل نص يقع مباشرة عليها) */
        .dark .main-page-bg {
            background-image: linear-gradient(to bottom, rgba(2, 6, 23, 0.88), rgba(2, 6, 23, 0.95)), url("{{ asset('images/main.jpeg') }}") !important;
        }

        @media (min-width: 768px) {
            .dark .main-page-bg {
                background-image: linear-gradient(to bottom, rgba(2, 6, 23, 0.85), rgba(2, 6, 23, 0.93)), url("{{ asset('images/main.jpeg') }}") !important;
            }
        }

        /* 2) تدرّج قسم "اختر موعدك": بداية بنفسجية فاتحة لم تكن تتحوّل فيضيع النص عليها */
        .dark .from-violet-50\/70 {
            --tw-gradient-from: rgba(139, 92, 246, 0.14) var(--tw-gradient-from-position);
        }

        /* 3) نص العنبر الشفاف (text-amber-700/80) كان يبقى داكناً فوق خلفية داكنة */
        .dark .text-amber-700\/80 {
            color: #fcd34d;
        }

        .dir-ltr {
            direction: ltr;
            unicode-bidi: embed;
        }

        .no-scrollbar {
            scrollbar-width: none;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        /* ظهور تدريجي عند التمرير */
        .reveal {
            opacity: 0;
            transform: translateY(28px);
            transition: opacity .7s ease var(--d, 0ms), transform .7s cubic-bezier(.16, 1, .3, 1) var(--d, 0ms);
        }

        .reveal.in {
            opacity: 1;
            transform: none;
        }

        /* ميلان ثلاثي الأبعاد + لمعان يتبع الماوس */
        [data-tilt] {
            transition: transform .25s ease, box-shadow .3s ease, border-color .3s ease;
            will-change: transform;
            position: relative;
        }

        .glare::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 30;
            opacity: 0;
            transition: opacity .3s;
            background: radial-gradient(circle at var(--mx, 50%) var(--my, 50%), rgba(255, 255, 255, .35), transparent 45%);
        }

        .glare:hover::after {
            opacity: 1;
        }

        /* حلقة التقدّم */
        .ring-fg {
            stroke-dasharray: 238.76;
            stroke-dashoffset: 238.76;
            transition: stroke-dashoffset 1.5s cubic-bezier(.22, 1, .36, 1) .3s;
        }

        .in .ring-fg {
            stroke-dashoffset: calc(238.76 * (1 - var(--p) / 100));
        }

        /* مربعات المقاعد */
        .seat-dot {
            width: 13px;
            height: 13px;
            border-radius: 4px;
            background: #fef3c7;
            border: 1px solid #fcd34d;
        }

        .seat-dot.filled {
            background: linear-gradient(135deg, #f59e0b, #ea580c);
            border-color: #ea580c;
            transform: scale(0);
        }

        .in .seat-dot.filled {
            animation: pop .45s cubic-bezier(.34, 1.56, .64, 1) forwards;
            animation-delay: calc(var(--i) * 45ms + 400ms);
        }

        @keyframes pop {
            to {
                transform: scale(1);
            }
        }

        /* بلاطات التقويم */
        .date-tile {
            flex: 0 0 64px;
            width: 64px;
            min-width: 64px;
            overflow: hidden;
            padding: 10px 4px;
            border-radius: 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            transition: all .25s cubic-bezier(.34, 1.56, .64, 1);
        }

        .date-tile>span {
            white-space: nowrap;
            max-width: 100%;
            text-align: center;
        }

        /* تبويبات */
        .tab-pill {
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .6rem 1rem;
            border-radius: 1rem;
            font-size: .8rem;
            font-weight: 800;
            transition: all .25s ease;
            white-space: nowrap;
        }

        /* حركات */
        .float-a {
            animation: floatA 4s ease-in-out infinite;
        }

        .float-b {
            animation: floatB 5s ease-in-out infinite;
        }

        @keyframes floatA {

            0%,
            100% {
                transform: translateY(0) rotate(-4deg);
            }

            50% {
                transform: translateY(-12px) rotate(4deg);
            }
        }

        @keyframes floatB {

            0%,
            100% {
                transform: translate(0, 0) rotate(6deg);
            }

            50% {
                transform: translate(-10px, -10px) rotate(-3deg);
            }
        }

        .spin-slow {
            animation: spin 6s linear infinite;
        }

        .pulse-soft {
            animation: pulseSoft 2.4s ease-in-out infinite;
        }

        @keyframes pulseSoft {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(249, 115, 22, .45);
            }

            50% {
                box-shadow: 0 0 0 12px rgba(249, 115, 22, 0);
            }
        }

        .kenburns {
            animation: kb 8s ease-out forwards;
        }

        @keyframes kb {
            from {
                transform: scale(1);
            }

            to {
                transform: scale(1.14);
            }
        }

        .slide-progress {
            animation: prog 5s linear forwards;
            transform-origin: right;
        }

        @keyframes prog {
            from {
                transform: scaleX(0);
            }

            to {
                transform: scaleX(1);
            }
        }

        /* لمعة على الأزرار */
        .cta-shine::before {
            content: "";
            position: absolute;
            top: 0;
            bottom: 0;
            width: 40%;
            left: -60%;
            background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent);
            transform: skewX(-20deg);
            animation: shineMove 3.2s ease-in-out infinite;
        }

        @keyframes shineMove {

            0%,
            60% {
                left: -60%;
            }

            100% {
                left: 130%;
            }
        }

        .animate-fade-in {
            animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes shimmer {
            0% {
                transform: translateX(-100%);
            }

            100% {
                transform: translateX(100%);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            *,
            *::before,
            *::after {
                animation: none !important;
                transition-duration: .01ms !important;
            }

            .reveal {
                opacity: 1;
                transform: none;
            }

            .seat-dot.filled {
                transform: scale(1);
            }

            .ring-fg {
                stroke-dashoffset: calc(238.76 * (1 - var(--p) / 100));
            }
        }
    </style>

    {{-- ═════════ سكربت التفاعلات (بدون مكتبات) ═════════ --}}
    <script>
        (function() {
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            function countUp(el) {
                var target = +el.dataset.count,
                    start = null;

                function step(ts) {
                    if (!start) start = ts;
                    var p = Math.min((ts - start) / 1100, 1);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
                    if (p < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            }

            function tilt(el) {
                el.addEventListener('mousemove', function(e) {
                    var r = el.getBoundingClientRect();
                    var x = (e.clientX - r.left) / r.width - .5;
                    var y = (e.clientY - r.top) / r.height - .5;
                    el.style.transform = 'perspective(900px) rotateX(' + (-y * 6) + 'deg) rotateY(' + (x * 6) +
                        'deg) translateY(-4px)';
                    el.style.setProperty('--mx', (x + .5) * 100 + '%');
                    el.style.setProperty('--my', (y + .5) * 100 + '%');
                });
                el.addEventListener('mouseleave', function() {
                    el.style.transform = '';
                });
            }

            function init() {
                var reveals = document.querySelectorAll('.reveal');
                var counters = document.querySelectorAll('[data-count]');

                if (reduce || !('IntersectionObserver' in window)) {
                    reveals.forEach(function(e) {
                        e.classList.add('in');
                    });
                    return;
                }

                var io = new IntersectionObserver(function(entries) {
                    entries.forEach(function(en) {
                        if (en.isIntersecting) {
                            en.target.classList.add('in');
                            io.unobserve(en.target);
                        }
                    });
                }, {
                    threshold: .12
                });
                reveals.forEach(function(e) {
                    io.observe(e);
                });

                var co = new IntersectionObserver(function(entries) {
                    entries.forEach(function(en) {
                        if (en.isIntersecting) {
                            co.unobserve(en.target);
                            countUp(en.target);
                        }
                    });
                }, {
                    threshold: .4
                });
                counters.forEach(function(c) {
                    co.observe(c);
                });

                if (window.matchMedia('(hover: hover)').matches) {
                    document.querySelectorAll('[data-tilt]').forEach(tilt);
                }
            }

            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
            else init();
        })();
    </script>
@endsection