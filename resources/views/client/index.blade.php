@extends('layouts.client')

@section('content')
    <style>
        /* إظهار وإخفاء النصوص حسب لغة الصفحة (العربي هو الافتراضي) */
        .show-en, html[lang="en"] .show-ar { display: none !important; }
        html[lang="en"] .show-en { display: block !important; }
    </style>

    <div class="w-full min-h-screen bg-slate-50 font-['Tajawal'] text-right overflow-x-hidden" dir="rtl">

        {{-- ===== الواجهة الرئيسية ===== --}}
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

                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <a href="{{ route('client.trips') }}"
                        class="px-8 py-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-lg text-center">
                        استكشف الرحلات
                    </a>
                    <a href="{{ route('client.agency.agencies') }}"
                        class="px-8 py-4 rounded-xl bg-white hover:bg-slate-50 border-2 border-slate-200 text-slate-800 font-bold text-lg text-center">
                        تصفح الوكالات
                    </a>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 pb-14 space-y-14 sm:space-y-20">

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