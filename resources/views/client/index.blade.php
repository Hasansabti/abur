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
                <h1 class="show-ar text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-800 leading-snug lg:leading-snug">
                    رحلتك تبدأ<br>مع <span class="notranslate text-indigo-600">عبور</span>
                </h1>
                <h1 class="show-en notranslate text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-800 leading-snug lg:leading-snug">
                    Your Journey Starts<br>with <span class="text-indigo-600">Abur</span>
                </h1>
                <p class="mt-5 text-base sm:text-lg text-slate-600 font-medium leading-relaxed max-w-xl">
                    منصة ذكية تجمع وكالات السفر والرحلات في مكان واحد.
                </p>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('client.trips') }}"
                        class="group flex items-center justify-center gap-3 px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold focus-visible:ring-4 focus-visible:ring-indigo-300 transition">
                        استكشف الرحلات الحالية
                        <span class="transition-transform group-hover:-translate-x-1" aria-hidden="true">←</span>
                    </a>
                    <a href="{{ route('client.agency.agencies') }}"
                        class="flex items-center justify-center gap-3 px-6 py-3 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold focus-visible:ring-4 focus-visible:ring-indigo-300 transition">
                        تواصل مع الوكالات
                    </a>
                </div>
            </header>

            {{-- 2. خطوات الحجز --}}
            <section class="rise bg-white rounded-2xl border border-slate-200 p-5 sm:p-6" style="animation-delay:.15s">
                <h2 class="text-lg sm:text-xl font-bold text-slate-800 mb-5">كيف تحجز؟</h2>
                <ol class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ([
                        ['اختر رحلتك', 'تصفح رحلات الوكالات وحدد وجهتك وموعدك.'],
                        ['حدد مقعدك', 'أضف المسافرين واختر المقاعد ونوع السكن.'],
                        ['استلم تذكرتك', 'ادفع بالبطاقة أو تابي أو التحويل البنكي.'],
                    ] as [$title, $text])
                        <li class="flex gap-3">
                            <span class="w-8 h-8 shrink-0 rounded-full border border-slate-300 text-slate-600 font-bold flex items-center justify-center">{{ $loop->iteration }}</span>
                            <div>
                                <h3 class="font-bold text-slate-800">{{ $title }}</h3>
                                <p class="text-sm text-slate-500 leading-relaxed mt-1">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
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
                    class="lg:col-span-2 relative min-h-[16rem] sm:min-h-[22rem] rounded-2xl overflow-hidden bg-slate-900">
                    <template x-for="(slide, i) in slides" :key="i">
                        <div class="absolute inset-0 transition-opacity duration-700" :class="active === i ? 'opacity-100' : 'opacity-0'">
                            <img :src="slide.src" :alt="slide.title" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent flex flex-col justify-end p-5 sm:p-8 pb-14 sm:pb-16">
                                <h2 class="text-white text-lg sm:text-2xl font-bold" x-text="slide.title"></h2>
                                <p class="text-slate-200 text-sm sm:text-base mt-1" x-text="slide.desc"></p>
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

                <ul class="bg-white rounded-2xl border border-slate-200 divide-y divide-slate-100 flex flex-col">
                    @foreach ([
                        ['📞', 'دعم متواصل', 'فريق في خدمتك للإجابة على استفساراتك.'],
                        ['🤝', 'شركاء موثوقين', 'نعمل مع أفضل وكالات النقل المرخصة.'],
                        ['📅', 'رحلات منظمة', 'مواعيد انطلاق دقيقة وجداول مرنة.'],
                        ['⭐', 'جودة الخدمة', 'تجربة حجز سلسة تضمن لك جودة وراحة.'],
                    ] as [$icon, $title, $text])
                        <li class="flex-1 flex items-center gap-4 p-5">
                            <span class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 flex items-center justify-center text-lg">{{ $icon }}</span>
                            <div>
                                <h3 class="font-bold text-slate-800">{{ $title }}</h3>
                                <p class="text-sm text-slate-500 leading-relaxed">{{ $text }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection