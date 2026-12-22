@extends('layouts.client')

@section('content')
    <style>
        /* إظهار وإخفاء النصوص حسب لغة الصفحة (العربي هو الافتراضي) */
        .show-en, html[lang="en"] .show-ar { display: none !important; }
        html[lang="en"] .show-en { display: block !important; }

        .rise { animation: rise .6s ease-out both; }
        @keyframes rise { from { opacity: 0; transform: translateY(14px); } }
        @media (prefers-reduced-motion: reduce) {
            .rise { animation: none; }
            .abur-bus { transition: none !important; }
        }
    </style>

    <div class="w-full min-h-screen py-8 sm:py-12 relative bg-slate-50 font-['Tajawal'] overflow-hidden">

        {{-- ================= الخلفية (بدون تغيير) ================= --}}
        <div class="absolute inset-0 z-0 pointer-events-none">
            <div class="absolute inset-0 bg-cover bg-center lg:bg-right bg-no-repeat opacity-40 lg:opacity-100"
                style="background-image: url('{{ asset('images/main.jpeg') }}');">
            </div>
            <div
                class="absolute inset-0 bg-gradient-to-t from-slate-50 via-slate-50/90 to-slate-50/40 lg:bg-gradient-to-l lg:from-slate-50 lg:via-slate-50/95 lg:to-transparent">
            </div>
        </div>

        <div class="relative z-10 container mx-auto px-4 sm:px-6 max-w-7xl text-right space-y-12 sm:space-y-16" dir="rtl">

            {{-- 1. الواجهة --}}
            <header class="rise max-w-2xl pt-2 lg:pt-10">
                <h1 class="show-ar text-5xl sm:text-6xl lg:text-8xl font-black text-slate-900 leading-[1.25]">
                    رحلتك تبدأ<br>مع <span class="notranslate text-indigo-600">عبور</span>
                </h1>
                <h1 class="show-en notranslate text-4xl sm:text-6xl lg:text-7xl font-black text-slate-900 leading-[1.2]">
                    Your Journey Starts<br>with <span class="text-indigo-600">Abur</span>
                </h1>
                <p class="mt-5 text-lg sm:text-2xl text-slate-700 font-medium leading-relaxed max-w-xl">
                    منصة ذكية تجمع وكالات السفر والرحلات في مكان واحد.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('client.trips') }}"
                        class="group flex items-center justify-center gap-3 px-8 py-4 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-lg shadow-xl shadow-indigo-600/30 focus-visible:ring-4 focus-visible:ring-indigo-300 transition">
                        استكشف الرحلات الحالية
                        <span class="transition-transform group-hover:-translate-x-1" aria-hidden="true">←</span>
                    </a>
                    <a href="{{ route('client.agency.agencies') }}"
                        class="flex items-center justify-center gap-3 px-8 py-4 rounded-2xl bg-white hover:bg-slate-100 border-2 border-slate-200 text-slate-800 font-bold text-lg focus-visible:ring-4 focus-visible:ring-indigo-300 transition">
                        تواصل مع الوكالات 🏢
                    </a>
                </div>
            </header>

            {{-- 2. تذكرة الرحلة التفاعلية --}}
            <section x-data="{
                    step: 0,
                    timer: null,
                    steps: [
                        { icon: '🔎', title: 'اختر رحلتك', text: 'تصفح رحلات الوكالات وحدد وجهتك وموعدك.' },
                        { icon: '💺', title: 'حدد مقعدك', text: 'أضف المسافرين واختر المقاعد ونوع السكن.' },
                        { icon: '🎫', title: 'استلم تذكرتك', text: 'ادفع بالبطاقة أو تابي أو التحويل البنكي.' }
                    ],
                    go(i) { this.step = i; clearInterval(this.timer) }
                }"
                x-init="if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => step = (step + 1) % 3, 3000)"
                class="rise flex flex-col lg:flex-row rounded-3xl bg-white shadow-2xl shadow-slate-900/10 overflow-hidden"
                style="animation-delay:.15s">

                <div class="flex-1 p-4 sm:p-8">
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 mb-6">ثلاث محطات وتنطلق</h2>

                    {{-- خط الرحلة والحافلة --}}
                    <div class="relative h-12" style="margin: 0 16.66%">
                        <div class="absolute inset-x-0 top-1/2 border-t-4 border-dashed border-slate-200"></div>
                        <div class="abur-bus absolute top-1/2 w-12 h-12 rounded-full bg-indigo-600 ring-8 ring-indigo-100 flex items-center justify-center text-2xl transition-all duration-700"
                            :style="`right:${step * 50}%; transform:translate(50%,-50%)`" aria-hidden="true">🚌</div>
                    </div>

                    <div class="grid grid-cols-3 gap-1 sm:gap-3 mt-3">
                        <template x-for="(s, i) in steps" :key="i">
                            <button type="button" @click="go(i)" :aria-pressed="step === i"
                                :class="step === i ? 'bg-indigo-50 text-indigo-700' : 'text-slate-500 hover:bg-slate-50'"
                                class="rounded-2xl p-2 sm:p-4 text-center transition-colors focus-visible:ring-4 focus-visible:ring-indigo-300">
                                <span class="block text-2xl" x-text="s.icon"></span>
                                <span class="block mt-1 font-black text-sm sm:text-lg" x-text="s.title"></span>
                                <span class="hidden sm:block mt-1 text-sm text-slate-500 leading-relaxed" x-text="s.text"></span>
                            </button>
                        </template>
                    </div>
                    <p class="sm:hidden mt-3 min-h-[3rem] text-center text-slate-600" x-text="steps[step].text"></p>
                </div>

                {{-- كعب التذكرة --}}
                <div class="relative lg:w-72 bg-indigo-600 text-white p-6 sm:p-8 flex flex-col justify-center items-center text-center gap-4 border-t-4 lg:border-t-0 lg:border-r-4 border-dashed border-white">
                    <p class="text-4xl font-black notranslate">عبور</p>
                    <p class="text-indigo-100 font-medium">مقعدك بانتظارك</p>
                    <div class="w-full h-12 opacity-90" aria-hidden="true"
                        style="background: repeating-linear-gradient(90deg,#fff 0 3px,transparent 3px 6px,#fff 6px 7px,transparent 7px 12px)"></div>
                    <a href="{{ route('client.trips') }}"
                        class="w-full py-3 rounded-xl bg-white text-indigo-700 font-black hover:bg-indigo-50 focus-visible:ring-4 focus-visible:ring-indigo-300">
                        ابدأ الحجز
                    </a>
                </div>
            </section>

            {{-- 3. السلايدر + المميزات جنباً إلى جنب --}}
            <section class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                <div x-data="{
                        active: 0,
                        paused: false,
                        slides: [
                            { src: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1200&q=80', title: 'اكتشف وجهاتنا الساحلية', desc: 'استمتع بأجمل الشواطئ الهادئة والاسترخاء المثالي.' },
                            { src: 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=1200&q=80', title: 'خطط لرحلتك بكل ثقة', desc: 'كل ما تحتاجه لتبدأ مغامرتك الجديدة بأمان.' },
                            { src: 'https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1200&q=80', title: 'خيارات تناسبك', desc: 'قارن الرحلات واختر ما يناسب ميزانيتك.' }
                        ]
                    }"
                    x-init="if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) setInterval(() => { if (!paused) active = (active + 1) % slides.length }, 5000)"
                    @mouseenter="paused = true" @mouseleave="paused = false"
                    class="lg:col-span-2 relative min-h-[20rem] sm:min-h-[26rem] rounded-3xl overflow-hidden bg-slate-900 shadow-lg">
                    <template x-for="(slide, i) in slides" :key="i">
                        <div class="absolute inset-0 transition-opacity duration-700" :class="active === i ? 'opacity-100' : 'opacity-0'">
                            <img :src="slide.src" :alt="slide.title" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent flex flex-col justify-end p-5 sm:p-8 pb-14 sm:pb-16">
                                <h2 class="text-white text-2xl sm:text-4xl font-black" x-text="slide.title"></h2>
                                <p class="text-slate-200 sm:text-lg mt-2" x-text="slide.desc"></p>
                            </div>
                        </div>
                    </template>
                    <div class="absolute bottom-2 right-4 flex">
                        <template x-for="(slide, i) in slides" :key="i">
                            <button type="button" @click="active = i" :aria-label="slide.title" class="p-2">
                                <span class="block h-2 rounded-full transition-all" :class="active === i ? 'w-8 bg-white' : 'w-2 bg-white/50'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <ul class="bg-white rounded-3xl border border-slate-100 shadow-lg divide-y divide-slate-100 flex flex-col">
                    @foreach ([
                        ['📞', 'bg-blue-50', 'دعم متواصل', 'فريق في خدمتك للإجابة على استفساراتك.'],
                        ['🤝', 'bg-amber-50', 'شركاء موثوقين', 'نعمل مع أفضل وكالات النقل المرخصة.'],
                        ['📅', 'bg-emerald-50', 'رحلات منظمة', 'مواعيد انطلاق دقيقة وجداول مرنة.'],
                        ['⭐', 'bg-purple-50', 'جودة الخدمة', 'تجربة حجز سلسة تضمن لك جودة وراحة.'],
                    ] as [$icon, $color, $title, $text])
                        <li class="flex-1 flex items-center gap-4 p-5">
                            <span class="w-12 h-12 shrink-0 rounded-2xl {{ $color }} flex items-center justify-center text-2xl">{{ $icon }}</span>
                            <div>
                                <h3 class="font-bold text-lg text-slate-900">{{ $title }}</h3>
                                <p class="text-slate-500 leading-relaxed">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection