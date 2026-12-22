@extends('layouts.client')

@section('content')
    @php
        $activeAgencies = $agencies->where('status', 'active');
    @endphp

    <div class="bg-slate-50 min-h-screen px-4 py-8" dir="rtl" x-data="{ q: '' }">
        <div class="max-w-6xl mx-auto">

            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-black text-slate-900">وكالات السفر</h1>
                    <p class="text-sm font-semibold text-slate-500 mt-1">{{ $activeAgencies->count() }} وكالة معتمدة تقدر تتواصل معها مباشرة</p>
                </div>
                @if ($activeAgencies->isNotEmpty())
                    <input type="text" x-model="q" placeholder="ابحث باسم الوكالة" aria-label="ابحث باسم الوكالة"
                        class="w-full md:w-72 h-11 bg-white border border-slate-200 rounded-xl px-4 text-sm font-semibold text-slate-700 outline-none focus:border-sky-500">
                @endif
            </div>

            @if ($activeAgencies->isEmpty())
                <div class="bg-white border border-dashed border-slate-200 rounded-3xl p-12 text-center">
                    <p class="text-slate-600 font-bold">لا توجد وكالات سفر متاحة حالياً</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($activeAgencies as $agency)
                        @php
                            $waNumber = preg_replace('/[^0-9]/', '', (string) $agency->phone);
                            $waNumber = preg_replace(['/^00/', '/^0?(5\d{8})$/'], ['', '966$1'], $waNumber);
                        @endphp
                        <div x-show="@js(mb_strtolower($agency->name)).includes(q.trim().toLowerCase())"
                            class="bg-white border border-slate-200 rounded-3xl p-5 flex flex-col gap-4 hover:shadow-md transition">

                            <div class="flex items-center gap-3">
                                @if (!empty($agency->iconA))
                                    <img src="{{ asset('storage/' . $agency->iconA) }}" alt="{{ $agency->name }}"
                                        class="w-14 h-14 shrink-0 rounded-2xl object-cover border border-slate-100">
                                @else
                                    <div class="w-14 h-14 shrink-0 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center text-xl font-black">
                                        {{ mb_substr($agency->name, 0, 1) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <h3 class="font-black text-slate-900 truncate">{{ $agency->name }}</h3>
                                    <div class="flex items-center gap-1 mt-1 text-xs font-bold text-slate-500">
                                        @if ($agency->ratings_count > 0)
                                            <svg class="w-4 h-4 text-amber-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z" />
                                            </svg>
                                            <span class="text-slate-800">{{ $agency->average_rating }}</span>
                                            <span>({{ $agency->ratings_count }} تقييم)</span>
                                        @else
                                            <span>لا توجد تقييمات بعد</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2 py-4 border-y border-slate-100 text-xs font-semibold text-slate-600">
                                <a href="mailto:{{ $agency->email }}" class="flex justify-between gap-3 hover:text-sky-700">
                                    <span class="text-slate-400">البريد</span>
                                    <span class="truncate" dir="ltr">{{ $agency->email }}</span>
                                </a>
                                <p class="flex justify-between gap-3">
                                    <span class="text-slate-400">الهاتف</span>
                                    <span dir="ltr">{{ $agency->phone ?? 'غير متوفر' }}</span>
                                </p>
                            </div>

                            @if ($waNumber)
                                <div class="grid grid-cols-2 gap-2 mt-auto">
                                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener"
                                        class="h-11 inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl transition">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                        <path
                                            d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.513 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.717-1.454L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.825 1.451 5.436 0 9.86-4.37 9.864-9.799.002-2.63-1.023-5.101-2.885-6.965C16.528 1.977 14.07 1.01 11.45 1.01c-5.44 0-9.866 4.372-9.87 9.802 0 1.698.459 3.35 1.33 4.816l-.993 3.63 3.733-.964z" />
                                    </svg>
                                        واتساب
                                    </a>
                                    <a href="tel:{{ $agency->phone }}"
                                        class="h-11 inline-flex items-center justify-center gap-2 bg-sky-700 hover:bg-sky-800 text-white text-xs font-black rounded-xl transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                        </svg>
                                        اتصال
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection