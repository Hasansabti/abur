@extends('layouts.client')

@section('content')
    @php
        $categories = [
            'general' => 'استفسار عام',
            'changeD' => 'تعديل بيانات',
            'booking' => 'مشكلة في الحجز أو الدفع',
            'technical' => 'عطل تقني في الموقع',
            'complaint' => 'شكوى / اقتراح',
        ];

        $statuses = [
            'open' => [
                'label' => 'مفتوحة',
                'class' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800/40',
                'dot' => 'bg-amber-500',
            ],
            'in_progress' => [
                'label' => 'قيد المعالجة',
                'class' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-800/40',
                'dot' => 'bg-blue-500',
            ],
            'answered' => [
                'label' => 'تم الرد',
                'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800/40',
                'dot' => 'bg-emerald-500',
            ],
            'closed' => [
                'label' => 'مغلقة',
                'class' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
                'dot' => 'bg-slate-400',
            ],
        ];
        $fallbackStatus = $statuses['closed'];
    @endphp

    <div class="container mx-auto px-4 sm:px-6 py-8 sm:py-12 max-w-4xl">

        {{-- ترويسة الصفحة --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div class="flex items-center gap-4">
                <div
                    class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-slate-800 text-blue-600 dark:text-blue-400 flex items-center justify-center border border-blue-100 dark:border-slate-700 shadow-sm shrink-0">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M18.364 5.636l-3.536 3.536m0 0A5 5 0 119.172 9.172m5.656 0L19 13.343M5 19l4.243-4.243M9.172 9.172L5 5m0 0v4m0-4h4" />
                    </svg>
                </div>
                <div>
                    <h1 class="text-2xl font-black text-slate-800 dark:text-slate-100">الدعم الفني</h1>
                    <p class="text-xs font-bold text-slate-400 dark:text-slate-500 mt-1">
                        تابع تذاكرك السابقة أو افتح تذكرة جديدة
                        @if ($tickets->total() > 0)
                            <span class="mx-1">•</span> إجمالي التذاكر: {{ $tickets->total() }}
                        @endif
                    </p>
                </div>
            </div>

            <button type="button" @click="supportModalOpen = true"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl transition-all shadow-md shadow-blue-600/10 active:scale-95">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                </svg>
                تذكرة جديدة
            </button>
        </div>

        {{-- قائمة التذاكر --}}
        @forelse ($tickets as $ticket)
            @php
                $status = $statuses[$ticket->status] ?? $fallbackStatus;
                $categoryLabel = $categories[$ticket->category] ?? $ticket->category;
            @endphp

            <div x-data="{ open: false }"
                class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-100 dark:border-slate-800 shadow-sm hover:shadow-md transition-all mb-4 overflow-hidden">

                <button type="button" @click="open = !open"
                    class="w-full text-start p-5 flex items-start justify-between gap-4 focus:outline-none">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-black {{ $status['class'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $status['dot'] }}"></span>
                                {{ $status['label'] }}
                            </span>
                            <span
                                class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[11px] font-bold">
                                {{ $categoryLabel }}
                            </span>
                            <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500">
                                #{{ $ticket->id }}
                            </span>
                        </div>

                        <h3 class="text-sm font-black text-slate-800 dark:text-slate-100 truncate">
                            {{ $ticket->subject }}
                        </h3>

                        <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 mt-1.5 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            {{ $ticket->created_at->format('Y/m/d - h:i A') }}
                            <span class="mx-1">•</span>
                            {{ $ticket->created_at->diffForHumans() }}
                        </p>
                    </div>

                    <div class="shrink-0 mt-1 text-slate-400 transition-transform duration-300"
                        :class="{ 'rotate-180': open }">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div x-show="open" x-collapse x-cloak>
                    <div class="px-5 pb-5">
                        <div class="border-t border-slate-100 dark:border-slate-800 pt-4">
                            <p class="text-[11px] font-black text-slate-400 dark:text-slate-500 mb-2">تفاصيل التذكرة</p>
                            <p
                                class="text-sm font-medium text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line bg-slate-50 dark:bg-slate-800/60 rounded-xl p-4 border border-slate-100 dark:border-slate-800">{{ $ticket->message }}</p>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            {{-- حالة عدم وجود تذاكر --}}
            <div
                class="bg-white dark:bg-slate-900 rounded-3xl border border-dashed border-slate-200 dark:border-slate-700 p-10 sm:p-14 text-center">
                <div
                    class="w-20 h-20 mx-auto mb-5 rounded-3xl bg-blue-50 dark:bg-slate-800 text-blue-600 dark:text-blue-400 flex items-center justify-center text-4xl">
                    🎧
                </div>
                <h3 class="text-lg font-black text-slate-800 dark:text-slate-100 mb-2">لا توجد تذاكر حتى الآن</h3>
                <p class="text-sm font-bold text-slate-400 dark:text-slate-500 max-w-sm mx-auto leading-relaxed mb-6">
                    إذا واجهتك أي مشكلة أو عندك استفسار، افتح تذكرة وفريق الدعم بيتواصل معك بأقرب وقت.
                </p>
                <button type="button" @click="supportModalOpen = true"
                    class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white text-xs font-black rounded-xl transition-all shadow-md shadow-blue-600/10 active:scale-95">
                    إنشاء تذكرة جديدة 🚀
                </button>
            </div>
        @endforelse

        {{-- الترقيم --}}
        @if ($tickets->hasPages())
            <div class="mt-8">
                {{ $tickets->links() }}
            </div>
        @endif

        {{-- ملاحظة حدود الإنشاء --}}
        <p class="text-center text-[11px] font-bold text-slate-400 dark:text-slate-500 mt-8">
            يمكنك إنشاء تذكرتين كحد أقصى في اليوم، وبفاصل 5 دقائق بين كل تذكرة وأخرى.
        </p>
    </div>
@endsection