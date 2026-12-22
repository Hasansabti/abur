@extends('layouts.client')

@section('content')
    <style>
        /* إظهار وإخفاء النصوص حسب لغة الصفحة (العربي هو الافتراضي) */
        .show-en, html[lang="en"] .show-ar { display: none !important; }
        html[lang="en"] .show-en { display: block !important; }
    </style>

    <div class="w-full min-h-screen bg-slate-50 font-['Tajawal'] text-right overflow-x-hidden" dir="rtl">

        {{-- ===== الواجهة الرئيسية + البحث ===== --}}
        <section class="relative">
            <div class="absolute inset-0 bg-cover bg-center opacity-40 lg:opacity-70 pointer-events-none"
                style="background-image: url('{{ asset('images/main.jpeg') }}');"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-50 via-slate-50/85 to-slate-50/50 pointer-events-none"></div>

            <div class="relative max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-16">
                <h1 class="show-ar text-4xl sm:text-5xl lg:text-6xl font-black text-slate-900 leading-tight">
                    رحلتك تبدأ مع <span class="notranslate text-indigo-600">عبور</span>
                </h1>
                <h1 class="show-en notranslate text-4xl sm:text-5xl lg:text-6xl font-black text-slate-900 leading-tight">
                    Your Journey Starts with <span class="text-indigo-600">Abur</span>
                </h1>
                <p class="mt-4 max-w-2xl text-base sm:text-xl text-slate-700 font-medium leading-relaxed">
                    منصة تجمع وكالات السفر والرحلات في مكان واحد. قارن، اختر مقعدك وغرفتك، واحجز.
                </p>

                {{-- البحث: يرسل لصفحة الرحلات بنفس أسماء الفلاتر --}}
                <form action="{{ route('client.trips') }}" method="GET"
                    class="mt-8 bg-white rounded-2xl shadow-lg border border-slate-100 p-4 sm:p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <label class="block min-w-0">
                        <span class="block mb-1 text-sm font-bold text-slate-600">وسيلة السفر</span>
                        <select name="type" class="w-full h-12 rounded-xl border-slate-200 bg-slate-50">
                            <option value="bus">حافلة</option>
                            <option value="flight">طيران</option>
                        </select>
                    </label>
                    @foreach (['from_city' => ['من', $fromCities], 'to_city' => ['إلى', $toCities]] as $name => [$label, $cities])
                        <label class="block min-w-0">
                            <span class="block mb-1 text-sm font-bold text-slate-600">{{ $label }}</span>
                            <select name="{{ $name }}" class="w-full h-12 rounded-xl border-slate-200 bg-slate-50">
                                <option value="">كل المدن</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city }}">{{ $city }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    <label class="block min-w-0">
                        <span class="block mb-1 text-sm font-bold text-slate-600">تاريخ السفر</span>
                        <input type="date" name="date" min="{{ now()->toDateString() }}"
                            class="w-full h-12 rounded-xl border-slate-200 bg-slate-50">
                    </label>
                    <button type="submit"
                        class="w-full h-12 sm:col-span-2 lg:col-span-1 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-lg">
                        ابحث عن رحلة
                    </button>
                </form>

                <dl class="mt-6 flex flex-wrap gap-x-10 gap-y-3">
                    @foreach ($stats as $label => $count)
                        @if ($count > 0)
                            <div class="flex items-baseline gap-2">
                                <dd class="text-2xl sm:text-3xl font-black text-indigo-600">{{ $count }}</dd>
                                <dt class="text-slate-600 font-bold">{{ $label }}</dt>
                            </div>
                        @endif
                    @endforeach
                </dl>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 pb-14 space-y-14 sm:space-y-20">

            {{-- ===== أقرب الرحلات ===== --}}
            <section>
                <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900">أقرب الرحلات</h2>
                    <a href="{{ route('client.trips') }}" class="font-bold text-indigo-600 hover:underline">عرض كل الرحلات</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    @forelse ($featuredTrips as $trip)
                        <a href="{{ route('client.select_seat', $trip->id) }}"
                            class="flex flex-col bg-white rounded-2xl border border-slate-200 overflow-hidden hover:shadow-lg focus-visible:ring-4 focus-visible:ring-indigo-300 transition-shadow">
                            <img src="{{ $trip->cover ?? 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=800&q=70' }}"
                                alt="{{ $trip->title }}" loading="lazy" class="w-full aspect-video object-cover bg-slate-200">
                            <div class="flex flex-col flex-1 gap-2 p-4">
                                <h3 class="font-black text-lg text-slate-900 line-clamp-2">{{ $trip->title }}</h3>
                                <p class="font-bold text-indigo-600">{{ $trip->from }} ← {{ $trip->to }}</p>
                                <p class="text-sm text-slate-500">
                                    {{ $trip->is_flight ? '✈️' : '🚌' }} {{ $trip->date }}
                                    @if ($trip->agency) <span class="block mt-1">{{ $trip->agency }}</span> @endif
                                </p>
                                <div class="mt-auto pt-3 border-t border-slate-100 flex items-end justify-between gap-2">
                                    <span class="text-sm font-bold {{ $trip->seats <= 5 ? 'text-red-600' : 'text-emerald-600' }}">
                                        المقاعد المتاحة: {{ $trip->seats }}
                                    </span>
                                    @if ($trip->price)
                                        <span class="text-sm text-slate-500">تبدأ من
                                            <strong class="text-xl text-slate-900">{{ $trip->price }}</strong> ر.س</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @empty
                        <p class="col-span-full rounded-2xl border-2 border-dashed border-slate-300 p-8 text-center text-slate-600">
                            لا توجد رحلات قادمة حالياً، تابعنا قريباً.
                        </p>
                    @endforelse
                </div>
            </section>

            {{-- ===== الوكالات ===== --}}
            @if ($topAgencies->isNotEmpty())
                <section>
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <h2 class="text-2xl sm:text-3xl font-black text-slate-900">وكالات السفر</h2>
                        <a href="{{ route('client.agency.agencies') }}" class="font-bold text-indigo-600 hover:underline">عرض كل الوكالات</a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        @foreach ($topAgencies as $agency)
                            <div class="flex items-center gap-4 bg-white rounded-2xl border border-slate-200 p-4">
                                @if ($agency->logo)
                                    <img src="{{ $agency->logo }}" alt="" loading="lazy" class="w-14 h-14 rounded-xl object-cover shrink-0">
                                @else
                                    <span class="w-14 h-14 rounded-xl bg-indigo-50 flex items-center justify-center text-2xl shrink-0">🏢</span>
                                @endif
                                <div class="min-w-0">
                                    <h3 class="font-bold text-slate-900 truncate">{{ $agency->name }}</h3>
                                    <p class="text-sm text-slate-500">
                                        {{ $agency->ratings ? '⭐ ' . number_format($agency->rating, 1) . ' (' . $agency->ratings . ' تقييم)' : 'لا توجد تقييمات بعد' }}
                                    </p>
                                    <p class="text-sm text-slate-500">رحلات قادمة: {{ $agency->trips }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ===== خطوات الحجز ===== --}}
            <section>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mb-6">كيف تحجز؟</h2>
                <ol class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @foreach ([
                        ['اختر رحلتك', 'ابحث بالمدينة والتاريخ وقارن بين عروض الوكالات.'],
                        ['حدد المقاعد والغرف', 'أضف المسافرين واختر مقاعدك ونوع السكن.'],
                        ['ادفع واستلم تذكرتك', 'ادفع بالبطاقة أو تابي أو التحويل البنكي.'],
                    ] as [$title, $text])
                        <li class="flex gap-4 bg-white rounded-2xl border border-slate-200 p-5">
                            <span class="w-10 h-10 shrink-0 rounded-full bg-indigo-600 text-white font-black flex items-center justify-center">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="font-bold text-lg text-slate-900">{{ $title }}</h3>
                                <p class="text-slate-500 leading-relaxed">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- ===== السلايدر ===== --}}
            <section x-data="{
                    active: 0,
                    paused: false,
                    slides: [
                        { src: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80', title: 'اكتشف وجهاتنا', desc: 'رحلات مجدولة ومنظمة من وكالات متعددة.' },
                        { src: 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=1200&q=80', title: 'خطط لرحلتك بكل ثقة', desc: 'كل ما تحتاجه لتبدأ مغامرتك الجديدة.' },
                        { src: 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80', title: 'خيارات تناسبك', desc: 'قارن الأسعار واختر ما يناسب ميزانيتك.' }
                    ],
                    move(step) { this.active = (this.active + step + this.slides.length) % this.slides.length }
                }"
                x-init="if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => { if (!paused) move(1) }, 5000)"
                @mouseenter="paused = true" @mouseleave="paused = false"
                class="relative h-64 sm:h-96 rounded-2xl overflow-hidden bg-slate-900">
                <template x-for="(slide, i) in slides" :key="i">
                    <div class="absolute inset-0 transition-opacity duration-700"
                        :class="active === i ? 'opacity-100' : 'opacity-0'">
                        <img :src="slide.src" :alt="slide.title" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/80 to-transparent flex flex-col justify-end p-5 sm:p-10 pb-16 sm:pb-16">
                            <h2 class="text-white text-xl sm:text-4xl font-black" x-text="slide.title"></h2>
                            <p class="text-slate-200 text-sm sm:text-lg mt-1" x-text="slide.desc"></p>
                        </div>
                    </div>
                </template>
                <div class="absolute bottom-3 inset-x-0 flex justify-center gap-3">
                    <button type="button" @click="move(-1)" aria-label="السابق" class="w-10 h-10 rounded-full bg-white/90 text-slate-900 text-xl">›</button>
                    <button type="button" @click="move(1)" aria-label="التالي" class="w-10 h-10 rounded-full bg-white/90 text-slate-900 text-xl">‹</button>
                </div>
            </section>

            {{-- ===== المميزات ===== --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ([
                    ['📞', 'دعم متواصل', 'فريق في خدمتك للإجابة على استفساراتك.'],
                    ['🤝', 'شركاء موثوقين', 'وكالات سفر ونقل في مكان واحد.'],
                    ['📅', 'رحلات منظمة', 'مواعيد انطلاق واضحة وجداول متعددة.'],
                    ['⭐', 'تقييمات المسافرين', 'تقييم الوكالة يأتي ممن سافر معها.'],
                ] as [$icon, $title, $text])
                    <div class="flex items-start gap-3 bg-white rounded-2xl border border-slate-200 p-5">
                        <span class="text-2xl">{{ $icon }}</span>
                        <div>
                            <h3 class="font-bold text-slate-900">{{ $title }}</h3>
                            <p class="text-sm text-slate-500 leading-relaxed mt-1">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </section>
        </div>
    </div>
@endsection