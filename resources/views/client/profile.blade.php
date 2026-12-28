@extends('layouts.client')

@section('content')
    <style>
        html:not(.dark) body { background: linear-gradient(180deg, #dbeafe 0, #eff6ff 420px, #f8fafc 100%) fixed; }
        #active-ticket > div:not(:first-child) { border-top: 4px solid #2563eb; }
    </style>
    @php
        $iconPaths = [
            'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/>',
            'ticket' => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M14 6v12" stroke-dasharray="2 3"/>',
            'plane' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
            'bus' => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v3M16 18v3M8 14.5h.01M16 14.5h.01"/>',
            'return' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
            'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/>',
            'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
            'refresh' => '<path d="M21 12a9 9 0 1 1-2.6-6.4L21 8M21 3v5h-5"/>',
            'file' => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M8 13h8M8 17h5"/>',
            'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
            'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
            'check' => '<path d="m5 12 5 5 9-10"/>',
            'alert' => '<path d="M10.3 4 2 18a2 2 0 0 0 1.7 3h16.6a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
            'id' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 5.500-1.5 6 0M15 10h3M15 14h3"/>',
            'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'wallet' => '<path d="M20 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h15v12H5a2 2 0 0 1-2-2V6"/><path d="M16 14h.01"/>',
            'settings' => '<path d="M4 6h10M18 6h2M4 12h2M10 12h10M4 18h12M20 18h0"/><circle cx="16" cy="6" r="2"/><circle cx="8" cy="12" r="2"/><circle cx="18" cy="18" r="2"/>',
            'chevron' => '<path d="m15 6-6 6 6 6"/>',
            'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'building' => '<path d="M5 21V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17M3 21h18M9 7h.01M15 7h.01M9 11h.01M15 11h.01M10 21v-5h4v5"/>',
            'meal' => '<path d="M6 3v7a2 2 0 0 0 4 0V3M8 3v18M18 21V3c-2 1-4 4-4 8v3h4"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'tool' => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4L15 12l-3-3z"/>',
        ];
        $icon = fn($name, $class = 'w-4 h-4') => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $iconPaths[$name] . '</svg>';
        $companionsList = collect($companions ?? []);
        $unverifiedCompanions = $companionsList->filter(fn($c) => empty($c->id_document_path) && empty($c->id_image));
        $unverifiedCount = $unverifiedCompanions->count();

        $notificationsCount = collect($notifications ?? [])->count();

        $paymentsHistory = collect($paymentsHistory ?? []);
        $totalPaid = $totalPaid ?? 0;
        $extraPaidTotal = $extraPaidTotal ?? 0;
    @endphp

    <div class="container mx-auto px-4 py-8 max-w-6xl animate-fade-in" x-data="{
        showCompanions: false,
        showSettings: false,
        showPayments: false,
        showNotifications: false,
        openRating: false,
        openEditModal: false,
        openCompanionModal: false,
        editBookingId: null,
        editNotes: '',
        editLoading: false,
        selectedTrip: {},
        idUploaded: false,
        editCompanion: null,
        companionForm: { id: null, name: '', national_id: '', relationship: '', gender: 'male', birth_date: '', has_document: false },
        openCompanion(companion = null) {
            if (companion) {
                this.editCompanion = companion;
                this.companionForm = {
                    id: companion.id,
                    name: companion.name || '',
                    national_id: companion.national_id || '',
                    relationship: companion.relationship || companion.relation || '',
                    gender: companion.gender || 'male',
                    birth_date: (companion.birth_date || '').substring(0, 10),
                    has_document: !!(companion.id_document_path || companion.id_image)
                };
            } else {
                this.editCompanion = null;
                this.companionForm = { id: null, name: '', national_id: '', relationship: '', gender: 'male', birth_date: '', has_document: false };
            }
            this.openCompanionModal = true;
        }
    }">

        {{-- 1. الهيدر وصندوق معلومات المستخدم الأساسية --}}
        <div class="bg-white rounded-3xl mb-5 text-slate-900 relative z-30 shadow-lg shadow-blue-900/10 border border-blue-100">
            <div class="h-28 rounded-t-3xl bg-gradient-to-l from-blue-700 via-blue-600 to-sky-400 px-6 pt-5 text-left text-white/90 text-sm font-black">عُبور | Abur</div>
            <div class="px-5 pb-5 sm:px-8">
                <div class="flex items-start gap-4">
                    <!-- الصورة الشخصية -->
                    <div class="relative shrink-0 -mt-10">
                        <img src="{{ $user->avatar ? asset($user->avatar) : 'https://ui-avatars.com/api/?name=' . urlencode($user->name) . '&background=0369a1&color=fff' }}"
                            class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl border-4 border-white bg-white shadow-lg object-cover" alt="Profile">
                        <span class="absolute -bottom-1 -left-1 w-4 h-4 rounded-full bg-emerald-500 border-2 border-white"></span>
                    </div>

                    <div class="flex-1 min-w-0 self-center">
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 mb-2 break-words">{{ $user->name }}</h1>
                        @if ($user->is_verified === 1)
                            <span
                                class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-700 text-xs px-3 py-1 rounded-full font-bold border border-emerald-500/20">
                                <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span>
                                موثق 
                            </span>
                        @else
                            <span
                                class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 text-xs px-3 py-1 rounded-full font-bold border border-amber-500/20">
                                <span class="w-2 h-2 bg-amber-400 rounded-full"></span>
                                حساب غير موثق
                            </span>
                        @endif
                    </div>

                    {{-- 🔔 الإشعارات --}}
            {{-- 🔔 الجرس وصندوق الإشعارات --}}
            <div class="relative z-40 shrink-0" @click.outside="showNotifications = false"
                @keydown.escape.window="showNotifications = false">
                <button type="button" @click="showNotifications = !showNotifications"
                    :aria-expanded="showNotifications" aria-label="الإشعارات"
                    class="relative w-11 h-11 rounded-2xl bg-slate-50 border border-slate-200 hover:bg-slate-100 text-xl flex items-center justify-center transition-colors">
                    {!! $icon('bell', 'w-6 h-6 inline-block') !!}
                    @if ($notificationsCount > 0)
                        <span
                            class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 px-1.5 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center">{{ $notificationsCount }}</span>
                    @endif
                </button>

                <div x-show="showNotifications" x-cloak x-transition.origin.top.left
                    class="absolute top-full left-0 mt-2 w-[calc(100vw-4rem)] max-w-sm max-h-[70vh] overflow-y-auto rounded-3xl bg-white text-slate-800 text-right shadow-2xl border border-slate-200">
                    @if ($notificationsCount > 0)
                        @include('client.partials.notifications', ['notifications' => $notifications])
                    @else
                        <p class="p-8 text-center text-xs font-bold text-slate-500">لا توجد إشعارات حالياً</p>
                    @endif
                </div>
            </div>
                </div>

                <div class="mt-5 flex flex-col sm:flex-row sm:flex-wrap gap-2 text-slate-600 text-xs font-semibold">
                        <div class="flex items-center gap-2 bg-slate-50 border border-slate-100 rounded-xl px-3 h-9 min-w-0">
                            <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.94.725l.548 2.2a1 1 0 01-.321.988l-1.305.98a10.582 10.582 0 004.872 4.872l.98-1.305a1 1 0 01.988-.321l2.2.548a1 1 0 01.725.94V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z">
                                </path>
                            </svg>
                            <span dir="ltr">{{ $user->phone }}</span>
                        </div>
                        <div class="flex items-center gap-2 bg-slate-50 border border-slate-100 rounded-xl px-3 h-9 min-w-0">
                            <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2">
                                </path>
                            </svg>
                            <span x-data="{ show: false, copied: false, id: @js((string) $user->national_id) }" class="flex items-center gap-2">
                                <span dir="ltr" x-text="show ? id : '••••••' + id.slice(-4)"></span>
                                <button type="button" @click="show = !show" x-text="show ? 'إخفاء' : 'إظهار'" class="font-bold text-blue-600">إظهار</button>
                                <button type="button" x-show="show" x-cloak @click="navigator.clipboard.writeText(id); copied = true; setTimeout(() => copied = false, 1500)"
                                    x-text="copied ? 'تم النسخ' : 'نسخ'" class="font-bold text-blue-600"></button>
                            </span>
                        </div>
                        <div class="flex items-center gap-2 bg-slate-50 border border-slate-100 rounded-xl px-3 h-9 min-w-0">
                            <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                                </path>
                            </svg>
                            <span>{{ $user->email }}</span>
                        </div>
                </div>
            </div>

            <!-- الإحصائيات -->
            <div class="grid grid-cols-2 divide-x divide-x-reverse divide-slate-100 border-t border-slate-100">
                <div class="px-4 py-4 text-center">
                    <p class="text-3xl font-black text-blue-700 leading-none">{{ $user->trips_count }}</p>
                    <p class="text-[11px] text-slate-500 font-bold mt-2">إجمالي الرحلات</p>
                </div>
                @if (\App\Models\Client\Loyalty\LoyaltySetting::current()->enabled)

                <div class="px-4 py-4 text-center">
                    <p class="text-2xl font-black text-amber-600 leading-none">{{ $user->points ?? 0 }}</p>
                    <p class="text-[11px] text-slate-500 font-bold mt-2">رصيد النقاط</p>
                </div>
                @endif
            </div>
        </div>

        {{-- اكتمال الحساب والاختصارات --}}
        @php
            $steps = [
                'صورة شخصية'   => (bool) $user->avatar,
                'توثيق الهوية'  => (int) $user->is_verified === 1,
                'توثيق المرافقين' => $unverifiedCount === 0,
            ];
            $percent = (int) round(count(array_filter($steps)) / count($steps) * 100);
        @endphp
        @if ($percent < 100)
            <div class="mb-5 rounded-2xl border border-blue-100 bg-white p-4 shadow-sm" x-data="{ w: 0 }" x-init="setTimeout(() => w = {{ $percent }}, 200)">
                <div class="mb-2 flex justify-between text-xs font-black text-slate-700"><span>اكتمال حسابك</span><span class="text-blue-600">{{ $percent }}%</span></div>
                <div class="h-2 overflow-hidden rounded-full bg-blue-50">
                    <div class="h-full rounded-full bg-gradient-to-l from-blue-600 to-sky-400 transition-all duration-1000" :style="{ width: w + '%' }"></div>
                </div>
                <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-bold">
                    @foreach ($steps as $label => $done)
                        <span class="rounded-full px-3 py-1 {{ $done ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $done ? '✓' : '○' }} {{ $label }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="mb-8 grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ([
                ['showCompanions', 'users', 'المرافقون', 'أضف ووثّق من يسافر معك', 'bg-violet-600', 'hover:border-violet-300'],
                ['showPayments', 'wallet', 'المدفوعات', 'سجل عملياتك ومبالغك', 'bg-emerald-600', 'hover:border-emerald-300'],
                ['showSettings', 'settings', 'إعدادات الحساب', 'عدّل بياناتك الشخصية', 'bg-amber-500', 'hover:border-amber-300'],
            ] as [$flag, $ic, $title, $hint, $color, $border])
                <button type="button" @click="{{ $flag }} = true"
                    class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-right shadow-sm transition hover:-translate-y-1 hover:shadow-lg active:scale-[0.98] {{ $border }}">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-white transition group-hover:rotate-6 {{ $color }}">{!! $icon($ic, 'w-6 h-6') !!}</span>
                    <span class="flex-1">
                        <span class="block text-sm font-black text-slate-900">{{ $title }}</span>
                        <span class="block text-[11px] text-slate-500">{{ $hint }}</span>
                    </span>
                    @if ($flag === 'showCompanions' && $unverifiedCount > 0)
                        <span class="rounded-full bg-rose-500 px-2 py-0.5 text-[10px] font-black text-white">{{ $unverifiedCount }}</span>
                    @endif
                </button>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            {{-- المحتوى الرئيسي (التبويبات) --}}
            <div class="lg:col-span-8 space-y-6">

                {{-- أحدث تذكرة فعالة (ظاهرة دائماً في مكانها) --}}
                <div id="active-ticket" class="animate-fade-in space-y-4">
                    <div class="flex justify-between items-center h-8">
                        <h2 class="text-lg font-black text-blue-800 flex items-center gap-2">
                            <span>{!! $icon('ticket', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span> أحدث تذكرة فعالة
                        </h2>
                        @if ($latestBooking)
                            @if ($latestBooking->is_upcoming)
                                <span
                                    class="text-[11px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-200 px-3 py-1 rounded-full flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    تذكرة نشطة
                                </span>
                            @else
                                <span
                                    class="text-[11px] font-bold text-slate-600 bg-slate-100 border border-slate-200 px-3 py-1 rounded-full">
                                    آخر حجز
                                </span>
                            @endif
                        @endif
                    </div>

                    @if ($latestBooking)
                        @php
                            $booking = $latestBooking;
                            $isFlight = $booking->type === 'flight';
                            $isRound = in_array($booking->typetrip ?? '', ['round_trip', 'ذهاب وعودة']);
                            [$from, $to] = array_pad(explode(' ⬅️ ', $booking->route), 2, '');

                            $stMap = [
                                'upcoming' => ['رحلة قادمة', 'bg-sky-50 text-sky-700 border-sky-200'],
                                'ongoing' => ['رحلة جارية', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                'completed' => ['رحلة مكتملة', 'bg-slate-100 text-slate-600 border-slate-200'],
                                'requestC' => ['طلب إلغاء قيد المراجعة', 'bg-amber-50 text-amber-700 border-amber-200'],
                                'cancelled' => ['ملغاة', 'bg-rose-50 text-rose-700 border-rose-200'],
                            ];
                            [$stText, $stClass] = $stMap[$booking->status] ?? [
                                '—',
                                'bg-slate-100 text-slate-600 border-slate-200',
                            ];

                            $payClass = match ($booking->payment_class) {
                                'success' => 'text-emerald-700',
                                'warning' => 'text-amber-700',
                                'danger' => 'text-rose-700',
                                default => 'text-slate-600',
                            };
                        @endphp

                        <div
                            class="bg-white rounded-3xl border border-slate-200 shadow-sm hover:shadow-md transition overflow-hidden">

                            {{-- الهيدر --}}
                            <div class="p-5 pb-0 flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-11 h-11 shrink-0 rounded-2xl flex items-center justify-center text-xl border
                {{ $isFlight ? 'bg-sky-50 border-sky-100' : 'bg-amber-50 border-amber-100' }}">
                                        @if ($isFlight) {!! $icon('plane', 'w-5 h-5 text-sky-600') !!} @else {!! $icon('bus', 'w-5 h-5 text-amber-600') !!} @endif
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-black text-slate-900 truncate">{{ $booking->title }}</h3>
                                        <p class="text-[11px] font-mono font-bold text-slate-400 mt-0.5">
                                            #TRP-{{ $booking->id }}</p>
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 text-[11px] font-black px-3 py-1 rounded-full border {{ $stClass }}">{{ $stText }}</span>
                            </div>

                            {{-- المسار --}}
                            <div class="mx-5 mt-4 p-4 bg-slate-50 rounded-2xl border border-slate-100">
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-base sm:text-lg font-black text-slate-900 truncate">
                                            {{ $from }}</p>
                                        <p class="text-[11px] font-semibold text-slate-500 mt-1">
                                            {{ $booking->date }} · <span dir="ltr"
                                                class="inline-block">{{ $booking->time }}</span>
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-1 w-16 sm:w-24 shrink-0">
                                        <span class="w-2 h-2 rounded-full bg-slate-300"></span>
                                        <span class="flex-1 border-t-2 border-dashed border-slate-300"></span>
                                        <span class="w-2 h-2 rounded-full bg-slate-800"></span>
                                    </div>

                                    <div class="flex-1 min-w-0 text-left">
                                        <p class="text-base sm:text-lg font-black text-slate-900 truncate">
                                            {{ $to }}</p>
                                        <p class="text-[11px] font-semibold text-slate-500 mt-1">
                                            {{ $isRound && $booking->return_date ? 'العودة ' . $booking->return_date : 'ذهاب فقط' }}
                                        </p>
                                    </div>
                                </div>
                            </div>

                            {{-- المبلغ والدفع --}}
                            <div class="mx-5 mt-3 grid grid-cols-3 gap-2">
                                <div class="col-span-1 p-3 rounded-2xl border border-slate-100 bg-white text-center flex flex-col justify-center min-h-[72px]">
                                    <span class="block text-[10px] font-bold text-slate-400 mb-1">الإجمالي</span>
                                    <p class="text-base font-black text-slate-900 leading-none">
                                        {{ $booking->price }} <span
                                            class="text-[10px] font-bold text-emerald-600">ر.س</span>
                                    </p>
                                    @if (($booking->extra_paid_raw ?? 0) > 0)
                                        <p class="text-[9px] font-bold text-amber-700 mt-1 leading-tight">
                                            {{ $booking->base_price }} + {{ $booking->extra_paid }} إضافي
                                        </p>
                                    @endif
                                </div>
                                <div class="col-span-1 p-3 rounded-2xl border border-slate-100 bg-white text-center flex flex-col justify-center min-h-[72px]">
                                    <span class="block text-[10px] font-bold text-slate-400 mb-1">حالة الدفع</span>
                                    <p class="text-xs font-black {{ $payClass }}">{{ $booking->payment_text }}</p>
                                </div>
                                <div class="col-span-1 p-3 rounded-2xl border border-slate-100 bg-white text-center flex flex-col justify-center min-h-[72px]">
                                    <span class="block text-[10px] font-bold text-slate-400 mb-1">طريقة الدفع</span>
                                    <p class="text-xs font-black text-slate-800">{{ $booking->payment_method }}</p>
                                </div>
                            </div>

                            @if ($isRound && $booking->return_date)
                                <p
                                    class="mx-5 mt-3 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-100 rounded-xl px-3 py-2">
                                    {!! $icon('return', 'w-4 h-4 inline-block align-middle shrink-0') !!} رحلة العودة: {{ $booking->return_date }} · <span dir="ltr"
                                        class="inline-block">{{ $booking->return_time }}</span>
                                </p>
                            @endif

                            {{-- الأزرار (نفس شروطك) --}}
                            <div
                                class="mt-5 px-5 py-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                                @if ($booking->has_ended && $booking->status === 'completed' && $booking->payment_status === 'paid')
                                    <button type="button"
                                        @click="openRating = true; selectedTrip = {id: {{ $booking->id }}, route: @js($booking->route)}"
                                        class="px-4 py-2 bg-amber-400 hover:bg-amber-500 text-amber-950 rounded-xl text-xs font-black active:scale-95 transition">
                                        {!! $icon('star', 'w-4 h-4 inline-block align-middle shrink-0') !!} قيم رحلتك
                                    </button>
                                @endif

                                @if ($booking->status === 'upcoming' && $booking->is_upcoming)
                                    <form action="{{ route('client.cancel', $booking->id) }}" method="POST"
                                        onsubmit="return confirm('هل أنت متأكد من رغبتك في طلب إلغاء هذا الحجز؟');">
                                        @csrf @method('DELETE')
                                        <button type="submit"
                                            class="px-4 py-2 bg-white hover:bg-rose-50 text-rose-600 border border-slate-200 hover:border-rose-200 rounded-xl text-xs font-bold active:scale-95 transition">
                                            إلغاء الحجز
                                        </button>
                                    </form>
                                @endif

                                @if ($booking->status === 'upcoming')
                                    <button type="button"
                                        @click="openEditModal = true; editBookingId = {{ $booking->id }}; editNotes = ''"
                                        class="px-4 py-2 bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold active:scale-95 transition">
                                        طلب تعديل {!! $icon('edit', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                                    </button>
                                @endif

                                @if (
                                    ($booking->trip_id ?? null) &&
                                        in_array($booking->payment_status, ['unpaid', 'pending', 'failed']) &&
                                        !in_array($booking->status, ['cancelled', 'completed']))
                                    <a href="{{ route('client.select_seat', ['id' => $booking->trip_id, 'booking_id' => $booking->id]) }}"
                                        class="px-4 py-2 bg-amber-400 hover:bg-amber-500 text-amber-950 rounded-xl text-xs font-black active:scale-95 transition">
                                        إكمال الحجز {!! $icon('refresh', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                                    </a>
                                @endif

                                @if (in_array($booking->status, ['confirmed', 'completed']) || $booking->payment_status === 'paid')
                                    <a href="{{ route('client.success', ['id' => $booking->id]) }}"
                                        class="px-5 py-2 bg-sky-700 hover:bg-sky-800 text-white rounded-xl text-xs font-black active:scale-95 transition">
                                        عرض التذكرة {!! $icon('file', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                                    </a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="text-center py-16 bg-white rounded-3xl border border-dashed border-slate-200 p-6">
                            <div class="text-5xl mb-3">{!! $icon('ticket', 'w-6 h-6 inline-block') !!}</div>
                            <h3 class="text-slate-800 font-black text-base mb-1">لا توجد تذكرة فعالة حالياً</h3>
                            <p class="text-slate-500 font-medium text-xs max-w-sm mx-auto mb-6">استكشف جميع الرحلات
                                والوجهات المتاحة عبر منصة عبور وابدأ رحلتك الآن.</p>
                            <a href="{{ route('client.trips') }}"
                                class="inline-block px-6 py-3 bg-sky-700 text-white rounded-xl text-xs font-black shadow-md shadow-sky-700/20 hover:bg-sky-800 transition-all active:scale-95">
                                احجز رحلتك الجديدة
                            </a>
                        </div>
                    @endif
                </div>



            </div>

            {{-- 3. القسم الجانبي (بطاقة التوثيق والخروج) --}}
            <div class="lg:col-span-4 space-y-4">
                <div class="flex items-center h-8">
                    <h2 class="text-lg font-black text-slate-900">حسابي</h2>
                </div>

                @if ($user->is_verified !== 1)
                <div id="id-upload"
                    class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm text-center relative overflow-hidden">
                        @error('id_image')
                            <p role="alert" class="mb-3 rounded-xl bg-rose-50 border border-rose-100 px-3 py-2 text-xs font-bold text-rose-700">{{ $message }}</p>
                        @enderror

                    <div class="relative z-10">

                        @if ($user->is_verified === 0)
                            <div
                                class="w-14 h-14 bg-amber-50 text-amber-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3 border border-amber-100">
                                {!! $icon('id', 'w-6 h-6') !!}
                            </div>
                            <h3 class="text-base font-black text-slate-900 mb-1">توثيق الهوية/الإقامة</h3>
                            <p class="text-xs text-slate-500 leading-relaxed mb-5">ارفع صورة هويتك الوطنية أو الإقامة
                                لتأكيد الحساب ومطابقة بياناتك لدى الإدارة.</p>

                            <form action="{{ route('client.profile.id') }}" method="POST" enctype="multipart/form-data"
                                class="block">
                                @csrf
                                <label class="cursor-pointer block">
                                    <span
                                        class="block py-3 px-4 bg-sky-700 text-white rounded-xl text-xs font-black shadow-md shadow-sky-700/20 hover:bg-sky-800 transition-all">
                                        رفع صورة الهوية/الإقامة الآن {!! $icon('upload', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                                    </span>
                                    <input type="file" name="id_image" accept="image/jpeg,image/png" class="hidden"
                                        @change="idUploaded = true; $el.form.submit()">
                                </label>
                            </form>
                        @elseif($user->is_verified === 2)
                            <div
                                class="w-14 h-14 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3 border border-rose-100">
                                {!! $icon('x', 'w-6 h-6 inline-block') !!}
                            </div>
                            <h3 class="text-base font-black text-slate-900 mb-1">تم رفض المستند المرفوع</h3>
                            <p
                                class="text-xs text-rose-700 font-semibold leading-relaxed mb-5 bg-rose-50 py-2.5 px-3 rounded-xl border border-rose-100">
                                تم رفض صورة الهوية لعدم وضوح البيانات، يرجى إعادة رفع صورة واضحة. {!! $icon('alert', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                            </p>

                            <form action="{{ route('client.profile.id') }}" method="POST" enctype="multipart/form-data"
                                class="block">
                                @csrf
                                <label class="cursor-pointer block">
                                    <span
                                        class="block py-3 px-4 bg-sky-700 text-white rounded-xl text-xs font-black shadow-md shadow-sky-700/20 hover:bg-sky-800 transition-all">
                                        إعادة رفع الهوية {!! $icon('upload', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                                    </span>
                                    <input type="file" name="id_image" accept="image/jpeg,image/png" class="hidden"
                                        @change="idUploaded = true; $el.form.submit()">
                                </label>
                            </form>
                        @else
                            <div
                                class="w-14 h-14 bg-amber-50 text-amber-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3 border border-amber-100 animate-pulse">
                                {!! $icon('clock', 'w-6 h-6 inline-block') !!}
                            </div>
                            <h3 class="text-base font-black text-slate-900 mb-1">قيد المراجعة</h3>
                            <p
                                class="text-xs text-amber-700 font-semibold leading-relaxed mb-4 bg-amber-50 py-2 px-3 rounded-xl border border-amber-100">
                                تم استلام الهوية بنجاح، وهي الآن قيد تدقيق البيانات {!! $icon('settings', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                            </p>

                            <div x-data="{ showIdModal: false }">
                                <div @click="showIdModal = true"
                                    class="relative rounded-xl overflow-hidden mb-4 border border-slate-200 cursor-pointer group shadow-2xs">
                                    <img src="{{ route('client.id_image') }}"
                                        class="w-full h-24 object-cover filter blur-[4px] group-hover:scale-105 transition duration-300"
                                        alt="ID Preview">
                                    <div class="absolute inset-0 bg-slate-950/30 flex items-center justify-center">
                                        <span
                                            class="bg-white/95 text-slate-800 text-[10px] font-bold px-2.5 py-1 rounded-lg shadow-sm">
                                            {!! $icon('lock', 'w-4 h-4 inline-block align-middle shrink-0') !!} معاينة المستند
                                        </span>
                                    </div>
                                </div>

                                <template x-teleport="body">
                                    <div x-show="showIdModal" x-cloak style="display: none;"
                                        @keydown.escape.window="showIdModal = false"
                                        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm">
                                        <div class="fixed inset-0" @click="showIdModal = false"></div>
                                        <div
                                            class="relative bg-white rounded-3xl max-w-xl w-full p-6 shadow-2xl z-10 border border-slate-100">
                                            <div
                                                class="flex items-center justify-between mb-4 pb-2 border-b border-slate-100">
                                                <h3 class="font-black text-slate-800 text-sm flex items-center gap-1.5">
                                                    <span>{!! $icon('id', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span> معاينة صورة الهوية/الإقامة
                                                </h3>
                                                <button @click="showIdModal = false" type="button"
                                                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 font-bold">
                                                    {!! $icon('x', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                                                </button>
                                            </div>
                                            <div
                                                class="rounded-2xl overflow-hidden border border-slate-200 bg-slate-950 flex items-center justify-center">
                                                <img src="{{ route('client.id_image') }}"
                                                    class="w-full h-auto max-h-[75vh] object-contain" alt="صورة الهوية">
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @endif

                        <template x-if="idUploaded">
                            <div
                                class="mt-3 p-2.5 bg-emerald-50 text-emerald-700 rounded-xl text-xs font-bold animate-pulse flex items-center justify-center gap-1 border border-emerald-100">
                                <span>{!! $icon('clock', 'w-4 h-4 inline-block align-middle shrink-0') !!} جاري معالجة ورفع المستند...</span>
                            </div>
                        </template>
                    </div>
                </div>
                @endif

                <button type="button" onclick="document.getElementById('user-logout-form').submit();"
                    class="w-full h-12 rounded-2xl bg-white border border-slate-200 text-xs font-bold text-rose-600 hover:bg-rose-50 transition-colors">
                    تسجيل الخروج {!! $icon('logout', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                </button>
                        <form id="user-logout-form" action="{{ route('client.logout') }}" method="POST"
                            class="hidden">
                            @csrf
                        </form>
            </div>
        </div>

        <style>
            .modal-scroll { scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
        </style>

        {{-- 👨‍👩‍👧‍👦 نافذة المرافقين المسجلين (مستقلة) --}}
        <div x-show="showCompanions" x-cloak x-transition.opacity
            @keydown.escape.window="if (!openCompanionModal) showCompanions = false"
            @click.self="showCompanions = false"
            class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            role="dialog" aria-modal="true" aria-label="المرافقون المسجلون">
            <div class="bg-white w-full max-w-3xl rounded-3xl shadow-2xl border border-slate-100 text-right max-h-[88vh] flex flex-col overflow-hidden"
                dir="rtl">
                    {{-- رأس ثابت --}}
                <div class="shrink-0 flex items-center justify-between gap-3 px-5 sm:px-8 py-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-lg font-black text-slate-900">المرافقون الدائمون {!! $icon('users', 'w-4 h-4 inline-block align-middle shrink-0') !!}</h2>
                        <p class="text-xs text-slate-500 font-medium mt-1">إدارة قائمة المرافقين لتسريع عملية الحجز في الرحلات القادمة</p>
                    </div>
                    <button type="button" @click="showCompanions = false" aria-label="إغلاق"
                            class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-black transition-colors">{!! $icon('x', 'w-4 h-4 inline-block align-middle shrink-0') !!}</button>
                </div>

                {{-- المحتوى (سكرول داخلي) --}}
                <div class="modal-scroll flex-1 min-h-0 overflow-y-auto overscroll-contain ml-2 mb-3 pt-5 pb-3 pr-5 pl-3 sm:pr-8 sm:pl-6">
                        <button type="button" @click="openCompanion(null)"
                            class="mb-5 w-full sm:w-auto px-5 py-2.5 bg-sky-700 hover:bg-sky-800 text-white rounded-xl text-xs font-black transition-all shadow-md shadow-sky-700/20 active:scale-95">
                            + إضافة مرافق جديد
                        </button>

                        {{-- ملخص التوثيق --}}
                        @if ($companionsList->count() > 0)
                            @if ($unverifiedCount > 0)
                                <div
                                    class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-2xl flex items-start gap-3">
                                    <span class="text-2xl shrink-0">{!! $icon('alert', 'w-6 h-6 inline-block') !!}</span>
                                    <div class="flex-1">
                                        <h4 class="text-sm font-black text-rose-900">
                                            التوثيق إجباري: {{ $unverifiedCount }} من أصل {{ $companionsList->count() }}
                                            {{ $unverifiedCount === 1 ? 'مرافق غير موثق' : 'مرافقين غير موثقين' }}
                                        </h4>
                                        <p class="text-xs font-bold text-rose-700/80 mt-1 leading-relaxed">
                                            يجب رفع صورة الهوية أو الإقامة لكل مرافق غير موثق (اضغط "وثّق الآن" في كرت
                                            المرافق).
                                        </p>
                                    </div>
                                </div>
                            @else
                                <div
                                    class="mb-5 p-3.5 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-2.5 text-xs font-black text-emerald-800">
                                    <span class="text-lg">{!! $icon('check', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span> جميع المرافقين ({{ $companionsList->count() }}) موثقون
                                </div>
                            @endif
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @forelse($companionsList as $companion)
                                @php
                                    $isUnverified = empty($companion->id_image) && empty($companion->id_document_path);
                                @endphp
                                <div
                                    class="rounded-2xl p-4 border transition-all group relative {{ $isUnverified ? 'bg-white border-rose-200 hover:border-rose-300' : 'bg-slate-50 border-slate-200/80 hover:border-sky-300 hover:shadow-sm' }}">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-10 h-10 rounded-xl bg-sky-100 text-sky-700 font-bold flex items-center justify-center text-lg shrink-0">
                                                {!! $icon('user', 'w-5 h-5') !!}
                                            </div>
                                            <div>
                                                <h3
                                                    class="font-black text-slate-800 text-sm group-hover:text-sky-600 transition-colors flex items-center gap-2 flex-wrap">
                                                    {{ $companion->name }}
                                                    @if ($isUnverified)
                                                        <span
                                                            class="text-[9px] bg-rose-50 text-rose-600 px-1.5 py-0.5 rounded-md border border-rose-200 font-bold"
                                                            title="يرجى إرفاق صورة الهوية">غير موثق {!! $icon('alert', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span>
                                                    @else
                                                        <span
                                                            class="text-[9px] bg-emerald-50 text-emerald-600 px-1.5 py-0.5 rounded-md border border-emerald-200 font-bold">موثق
                                                            {!! $icon('check', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span>
                                                    @endif
                                                </h3>
                                                <span
                                                    class="inline-block text-[10px] font-bold text-sky-700 bg-sky-50 px-2 py-0.5 rounded-md mt-0.5 border border-sky-100">
                                                    {{ $companion->relationship ?? ($companion->relation ?? 'مرافق') }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1">
                                            <button @click="openCompanion({{ json_encode($companion) }})"
                                                class="text-slate-400 hover:text-sky-600 transition-colors p-1"
                                                title="تعديل البيانات">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                </svg>
                                            </button>

                                            @if (Route::has('client.companions.destroy'))
                                                <form action="{{ route('client.companions.destroy', $companion->id) }}"
                                                    method="POST"
                                                    onsubmit="return confirm('هل أنت متأكد من حذف هذا المرافق؟');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit"
                                                        class="text-slate-400 hover:text-rose-600 transition-colors p-1"
                                                        title="حذف المرافق">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                            viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>

                                    <div
                                        class="mt-3 pt-3 border-t border-slate-200/60 grid grid-cols-2 gap-2 text-xs font-semibold text-slate-500">
                                        <div>
                                            <span class="block text-[10px] font-normal text-slate-400">رقم الهوية /
                                                الإقامة</span>
                                            <span class="text-slate-800 font-mono">{{ $companion->national_id }}</span>
                                        </div>
                                        @if (!empty($companion->birth_date))
                                            <div>
                                                <span class="block text-[10px] font-normal text-slate-400">تاريخ
                                                    الميلاد</span>
                                                <span
                                                    class="text-slate-800 font-mono">{{ \Carbon\Carbon::parse($companion->birth_date)->format('Y-m-d') }}</span>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($isUnverified)
                                        <button type="button" @click="openCompanion({{ json_encode($companion) }})"
                                            class="mt-3 w-full py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-black transition-all active:scale-95 flex items-center justify-center gap-1.5">
                                            {!! $icon('id', 'w-4 h-4 inline-block align-middle shrink-0') !!} وثّق الآن (إجباري)
                                        </button>
                                    @endif
                                </div>
                            @empty
                                <div
                                    class="col-span-full text-center py-10 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200">
                                    <div class="text-3xl mb-2">{!! $icon('users', 'w-6 h-6 inline-block') !!}</div>
                                    <p class="text-slate-500 font-bold text-xs">لا يوجد مرافقون مسجلون حالياً</p>
                                    <button @click="openCompanion(null)"
                                        class="mt-2 text-xs font-bold text-sky-600 hover:underline">
                                        + إضافة مرافقك الأول الآن
                                    </button>
                                </div>
                            @endforelse
                        </div>
                    </div>
            </div>
        </div>

        {{-- ⚙️ نافذة إعدادات الحساب (مستقلة) --}}
        <div x-show="showSettings" x-cloak x-transition.opacity
            @keydown.escape.window="showSettings = false"
            @click.self="showSettings = false"
            class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            role="dialog" aria-modal="true" aria-label="إعدادات الحساب">
            <div class="bg-white w-full max-w-3xl rounded-3xl shadow-2xl border border-slate-100 text-right max-h-[88vh] flex flex-col overflow-hidden"
                dir="rtl">
                    {{-- رأس ثابت --}}
                <div class="shrink-0 flex items-center justify-between gap-3 px-5 sm:px-8 py-4 border-b border-slate-100">
                    <h2 class="text-lg font-black text-slate-900">بيانات المسافر الشخصية {!! $icon('user', 'w-4 h-4 inline-block align-middle shrink-0') !!}</h2>
                    <button type="button" @click="showSettings = false" aria-label="إغلاق"
                            class="w-10 h-10 shrink-0 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center text-sm font-black transition-colors">{!! $icon('x', 'w-4 h-4 inline-block align-middle shrink-0') !!}</button>
                </div>

                {{-- المحتوى (سكرول داخلي) --}}
                <div class="modal-scroll flex-1 min-h-0 overflow-y-auto overscroll-contain ml-2 mb-3 pt-5 pb-3 pr-5 pl-3 sm:pr-8 sm:pl-6">
                        <form action="{{ route('client.profile.update') }}" method="POST" class="space-y-5">
                            @csrf @method('PUT')

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الاسم الكامل <span
                                            class="text-rose-500">*</span></label>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition-all">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">تاريخ الميلاد</label>
                                    <input type="date" name="birth_date"
                                        value="{{ old('birth_date', $user->birth_date) }}"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition-all">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الجنس <span
                                            class="text-rose-500">*</span></label>
                                    <select name="gender" required
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition-all">
                                        <option value="">اختر الجنس</option>
                                        <option value="male"
                                            {{ old('gender', $user->gender) == 'male' || old('gender', $user->gender) == 'ذكر' ? 'selected' : '' }}>
                                            ذكر</option>
                                        <option value="female"
                                            {{ old('gender', $user->gender) == 'female' || old('gender', $user->gender) == 'أنثى' ? 'selected' : '' }}>
                                            أنثى</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">المدينة</label>
                                    <input type="text" name="city" value="{{ old('city', $user->city ?? '') }}"
                                        placeholder="مثال: الرياض"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 focus:ring-2 focus:ring-sky-500/10 transition-all">
                                </div>
                            </div>

                            <div class="flex items-center justify-end pt-4 border-t border-slate-100">
                                <button type="submit"
                                    class="px-6 py-3 bg-sky-700 hover:bg-sky-800 text-white rounded-xl text-xs font-black transition-all shadow-md shadow-sky-700/20 active:scale-95">
                                    حفظ التغييرات
                                </button>
                            </div>
                        </form>
                    </div>
            </div>
        </div>


        {{-- 💰 مودال المدفوعات (مخفي افتراضياً) --}}
        <div x-show="showPayments" x-cloak x-transition @keydown.escape.window="showPayments = false"
            class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">

            <div @click.away="showPayments = false"
                class="bg-white w-full max-w-2xl rounded-3xl shadow-2xl relative border border-slate-100 text-right max-h-[85vh] flex flex-col"
                dir="rtl">

                {{-- رأس ثابت --}}
                <div class="p-5 sm:px-6 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3">
                        <span
                            class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg border border-emerald-100">{!! $icon('wallet', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span>
                        <h3 class="text-sm font-black text-slate-900">المدفوعات وسجل العمليات</h3>
                    </div>
                    <button type="button" @click="showPayments = false"
                        class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center text-slate-500 font-bold">
                        {!! $icon('x', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                    </button>
                </div>

                {{-- المحتوى (سكرول داخلي) --}}
                <div class="p-4 sm:p-6 space-y-4 overflow-y-auto">
                    {{-- ملخص --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="bg-emerald-50 border border-emerald-100 rounded-2xl p-3.5 text-center">
                            <p class="text-[10px] font-bold text-emerald-700 mb-1">إجمالي المدفوع</p>
                            <p class="text-lg font-black text-emerald-800">{{ number_format($totalPaid, 2) }}
                                <span class="text-[10px]">ر.س</span>
                            </p>
                        </div>
                        <div class="bg-amber-50 border border-amber-100 rounded-2xl p-3.5 text-center">
                            <p class="text-[10px] font-bold text-amber-700 mb-1">مدفوعات إضافية مسددة</p>
                            <p class="text-lg font-black text-amber-800">
                                {{ number_format($extraPaidTotal, 2) }} <span class="text-[10px]">ر.س</span>
                            </p>
                        </div>
                        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-center">
                            <p class="text-[10px] font-bold text-slate-500 mb-1">طلبات دفع معلّقة</p>
                            <p class="text-lg font-black text-slate-800">
                                {{ isset($pendingCharges) ? $pendingCharges->count() : 0 }}</p>
                        </div>
                    </div>

                    {{-- القائمة --}}
                    @forelse ($paymentsHistory as $payment)
                        <div
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 rounded-2xl border {{ $payment['type'] === 'extra' ? 'bg-amber-50/40 border-amber-200' : 'bg-slate-50 border-slate-200' }}">
                            <div class="flex items-start gap-3">
                                <span
                                    class="w-9 h-9 shrink-0 rounded-xl flex items-center justify-center text-base {{ $payment['type'] === 'extra' ? 'bg-amber-100 text-amber-700' : 'bg-sky-100 text-sky-700' }}">
                                    @if ($payment['type'] === 'extra') {!! $icon('plus', 'w-4 h-4 inline-block align-middle shrink-0') !!} @else {!! $icon('ticket', 'w-4 h-4 inline-block align-middle shrink-0') !!} @endif
                                </span>
                                <div>
                                    <p class="text-xs font-black text-slate-900 flex items-center gap-2 flex-wrap">
                                        {{ $payment['label'] }}
                                        <span class="font-mono text-[10px] text-slate-500 font-bold">
                                            #BK-{{ $payment['booking_id'] }}
                                        </span>
                                        @if ($payment['status'] === 'refunded')
                                            <span
                                                class="text-[9px] bg-sky-50 text-sky-700 px-1.5 py-0.5 rounded-md border border-sky-200 font-bold">تم
                                                الاسترداد</span>
                                        @else
                                            <span
                                                class="text-[9px] bg-emerald-50 text-emerald-700 px-1.5 py-0.5 rounded-md border border-emerald-200 font-bold">مدفوع
                                                {!! $icon('check', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span>
                                        @endif
                                    </p>
                                    @if (!empty($payment['description']))
                                        <p class="text-[11px] font-semibold text-slate-500 mt-0.5 leading-relaxed">
                                            {{ $payment['description'] }}</p>
                                    @endif
                                    <p class="text-[10px] font-semibold text-slate-400 mt-1" dir="ltr"
                                        style="text-align: right">
                                        {{ $payment['date'] }}
                                        @if (!empty($payment['method']))
                                            • {{ $payment['method'] }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <p
                                class="text-base font-black shrink-0 {{ $payment['status'] === 'refunded' ? 'text-sky-700 line-through' : 'text-slate-900' }}">
                                {{ number_format($payment['amount'], 2) }}
                                <span class="text-[10px] font-bold text-emerald-600 no-underline">ر.س</span>
                            </p>
                        </div>
                    @empty
                        <div class="text-center py-8 bg-slate-50 rounded-2xl border-2 border-dashed border-slate-200">
                            <div class="text-3xl mb-2">{!! $icon('wallet', 'w-6 h-6 inline-block') !!}</div>
                            <p class="text-slate-500 font-bold text-xs">لا توجد مدفوعات مسجلة حتى الآن</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 4. مودال إضافة وتعديل المرافق (موحّد، مع توثيق إجباري) --}}
        <div x-show="openCompanionModal"
            class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            x-transition x-cloak x-init="$watch('openCompanionModal', v => {
                if (v) {
                    idImagePreview = null;
                    isScanning = false;
                    scanSuccess = false;
                    scanError = '';
                    scanWarning = '';
                    fileChosen = false;
                }
            })" x-data="{
                idImagePreview: null,
                isScanning: false,
                scanSuccess: false,
                scanError: '',
                scanWarning: '',
                fileChosen: false,

                // الملف إجباري إلا إذا كان المرافق موثقاً مسبقاً وهو في وضع التعديل
                get docRequired() {
                    return !(editCompanion && companionForm.has_document);
                },
                // الحفظ مسموح فقط بعد نجاح فحص المستند، أو إذا كان موثقاً مسبقاً ولم يُرفع ملف جديد
                get canSubmit() {
                    if (this.isScanning) return false;
                    if (this.fileChosen) return !this.scanError;
                    return !this.docRequired;
                },

                async processIDCard(event) {
                    const file = event.target.files[0];
                    if (!file) {
                        this.fileChosen = false;
                        this.idImagePreview = null;
                        this.scanSuccess = false;
                        this.scanError = '';
                        this.scanWarning = '';
                        return;
                    }

                    this.fileChosen = true;
                    this.isScanning = true;
                    this.scanSuccess = false;
                    this.scanError = '';
                    this.scanWarning = '';

                    // 1. معاينة الصورة
                    const reader = new FileReader();
                    reader.onload = (e) => { this.idImagePreview = e.target.result; };
                    reader.readAsDataURL(file);

                    try {
                        // 2. معالجة الصورة وتحسين التباين
                        const img = await new Promise((resolve, reject) => {
                            const i = new Image();
                            i.onload = () => resolve(i);
                            i.onerror = reject;
                            i.src = URL.createObjectURL(file);
                        });

                        const canvas = document.createElement('canvas');
                        const ctx = canvas.getContext('2d');
                        const maxDim = 1200;
                        let width = img.width,
                            height = img.height;

                        if (width > maxDim || height > maxDim) {
                            if (width > height) {
                                height = Math.round((height * maxDim) / width);
                                width = maxDim;
                            } else {
                                width = Math.round((width * maxDim) / height);
                                height = maxDim;
                            }
                        }

                        canvas.width = width;
                        canvas.height = height;
                        ctx.drawImage(img, 0, 0, width, height);

                        const imgData = ctx.getImageData(0, 0, width, height);
                        const d = imgData.data;
                        for (let i = 0; i < d.length; i += 4) {
                            let avg = (d[i] + d[i + 1] + d[i + 2]) / 3;
                            avg = avg > 120 ? 255 : (avg < 80 ? 0 : avg);
                            d[i] = d[i + 1] = d[i + 2] = avg;
                        }
                        ctx.putImageData(imgData, 0, 0);

                        // 3. قراءة النص عبر Tesseract
                        if (typeof Tesseract === 'undefined') {
                            this.scanWarning = 'تعذر تشغيل الفحص التلقائي. يمكنك المتابعة وسيتم تدقيق المستند من الإدارة.';
                            return;
                        }
                        const result = await Tesseract.recognize(canvas, 'ara+eng');
                        let normText = (result.data.text || '')
                            .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                            .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));

                        // 4.1 استخراج رقم الهوية
                        let lines = normText.split('\n');
                        let foundID = '';
                        for (let line of lines) {
                            let sanitizedLine = line
                                .replace(/[OoQ]/g, '0')
                                .replace(/[Il|!\/]/g, '1')
                                .replace(/[Zz]/g, '2')
                                .replace(/[Ss]/g, '5')
                                .replace(/B/g, '8');

                            let match = sanitizedLine.match(/\b[12]\d{9}\b/);
                            if (match) { foundID = match[0]; break; }

                            let digitsOnly = sanitizedLine.replace(/[^\d]/g, '');
                            let matchSub = digitsOnly.match(/[12]\d{9}/);
                            if (matchSub) { foundID = matchSub[0]; break; }
                        }

                        // 4.2 استخراج تاريخ الميلاد الميلادي (أقدم تاريخ في الهوية)
                        const dateMatches = [...normText.matchAll(/(\d{1,4})[\/\-\.\\\|](\d{1,2})[\/\-\.\\\|](\d{1,4})/g)];
                        let gregorianDates = [];

                        for (let m of dateMatches) {
                            let p1 = parseInt(m[1]),
                                p2 = parseInt(m[2]),
                                p3 = parseInt(m[3]);
                            let y, month, dd;
                            if (p1 >= 1930 && p1 <= 2050) {
                                y = p1;
                                month = p2;
                                dd = p3;
                            } else if (p3 >= 1930 && p3 <= 2050) {
                                y = p3;
                                month = p2;
                                dd = p1;
                            }

                            if (y && month >= 1 && month <= 12 && dd >= 1 && dd <= 31) {
                                gregorianDates.push({ y, month, d: dd });
                            }
                        }

                        let extractedBirthDate = '';
                        if (gregorianDates.length > 0) {
                            gregorianDates.sort((a, b) => (a.y * 10000 + a.month * 100 + a.d) - (b.y * 10000 + b.month * 100 + b.d));
                            let gDob = gregorianDates[0];
                            extractedBirthDate = `${gDob.y}-${String(gDob.month).padStart(2, '0')}-${String(gDob.d).padStart(2, '0')}`;
                        }

                        // 5. المطابقة والتعبئة التلقائية
                        let hasError = false;
                        let currentNationalId = companionForm.national_id;
                        let currentName = companionForm.name;
                        let currentBirthDate = companionForm.birth_date;

                        // أ. رقم الهوية
                        if (foundID) {
                            if (currentNationalId && currentNationalId !== foundID) {
                                this.scanError = `رقم الهوية في المستند (${foundID}) لا يطابق الرقم المدخل (${currentNationalId})`;
                                hasError = true;
                            } else if (!currentNationalId) {
                                companionForm.national_id = foundID;
                            }
                        }

                        // ب. تاريخ الميلاد
                        if (!hasError && extractedBirthDate) {
                            if (currentBirthDate && currentBirthDate !== extractedBirthDate) {
                                this.scanError = `تاريخ الميلاد في المستند (${extractedBirthDate}) لا يطابق التاريخ المدخل (${currentBirthDate})`;
                                hasError = true;
                            } else if (!currentBirthDate) {
                                companionForm.birth_date = extractedBirthDate;
                            }
                        }

                        // ج. الاسم
                        if (!hasError && currentName) {
                            let firstName = currentName.trim().split(' ')[0];
                            let cleanNormText = normText.replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');
                            let cleanFirstName = firstName.replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي');

                            if (cleanFirstName.length > 2 && !cleanNormText.includes(cleanFirstName)) {
                                this.scanError = `الاسم المدخل (${firstName}) غير موجود داخل مستند الهوية المرفق.`;
                                hasError = true;
                            }
                        }

                        if (!hasError) {
                            if (!foundID && !extractedBirthDate) {
                                // تعذرت القراءة: تحذير فقط، لا يمنع الحفظ (الملف مرفق وسيُراجع من الإدارة)
                                this.scanWarning = 'تعذر قراءة بيانات المستند تلقائياً. يمكنك المتابعة وسيتم تدقيقه من الإدارة، أو ارفع صورة أوضح.';
                            } else {
                                this.scanSuccess = true;
                            }
                        }

                    } catch (err) {
                        console.error('OCR Error:', err);
                        this.scanError = 'حدث خطأ أثناء قراءة المستند، يرجى اختيار صورة واضحة.';
                    } finally {
                        this.isScanning = false;
                    }
                }
            }">
            <div @click.away="openCompanionModal = false"
                class="bg-white w-full max-w-lg rounded-3xl p-6 sm:p-8 shadow-2xl relative border border-slate-100 text-right max-h-[90vh] overflow-y-auto"
                dir="rtl">

                <button type="button" @click="openCompanionModal = false"
                    class="absolute top-6 left-6 text-slate-400 hover:text-slate-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>

                <div class="text-center mb-6">
                    <div
                        class="w-12 h-12 bg-sky-50 text-sky-600 text-xl flex items-center justify-center rounded-2xl mx-auto mb-2 border border-sky-100">
                        {!! $icon('users', 'w-6 h-6 inline-block') !!}
                    </div>
                    <h2 class="text-lg font-black text-slate-900"
                        x-text="editCompanion ? 'تعديل بيانات المرافق' : 'إضافة مرافق جديد'"></h2>
                </div>

                <form
                    :action="editCompanion ? '/client/companions/update/' + companionForm.id :
                        '{{ route('client.companions.store') }}'"
                    method="POST" enctype="multipart/form-data" class="space-y-4"
                    @submit="if (!canSubmit) { $event.preventDefault(); }">

                    @csrf
                    <template x-if="editCompanion">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">الاسم الكامل <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="name" x-model="companionForm.name" required
                            placeholder="مثل: أحمد محمد علي"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 transition-all">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">رقم الهوية / الإقامة <span
                                    class="text-rose-500">*</span></label>
                            <input type="text" name="national_id" x-model="companionForm.national_id" required
                                placeholder="10 أرقام" maxlength="10" minlength="10" pattern="[0-9]{10}"
                                inputmode="numeric"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-mono font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 transition-all">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">صلة القرابة <span
                                    class="text-rose-500">*</span></label>
                            <select name="relationship" x-model="companionForm.relationship" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 transition-all">
                                <option value="" disabled>اختر الصلة</option>
                                <option value="أب">أب</option>
                                <option value="أم">أم</option>
                                <option value="زوج/زوجة">زوج / زوجة</option>
                                <option value="ابن/ابنة">ابن / ابنة</option>
                                <option value="أخ/أخت">أخ / أخت</option>
                                <option value="مرافق">مرافق آخر</option>
                            </select>
                        </div>
                    </div>

                    <!-- رفع وتوثيق المستند (إجباري) -->
                    <div class="border-2 rounded-2xl p-4 text-right transition-all my-2"
                        :class="scanError ? 'bg-rose-50/50 border-rose-300' :
                            (docRequired && !fileChosen ? 'bg-amber-50/50 border-amber-300' :
                                'bg-sky-50/50 border-sky-100')">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-1.5">
                                <span class="text-base">{!! $icon('id', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span>
                                <h3 class="text-xs font-bold text-slate-800">
                                    صورة الهوية / الإقامة للتوثيق
                                    <span class="text-rose-500" x-show="docRequired">* إجباري</span>
                                </h3>
                            </div>
                            <span class="text-[10px] bg-sky-100 text-sky-700 px-2 py-0.5 rounded-lg font-bold">فحص
                                الـ OCR</span>
                        </div>

                        <!-- حالة المرافق الموثق مسبقاً -->
                        <div x-show="editCompanion && companionForm.has_document && !fileChosen"
                            class="mb-2 text-[11px] text-emerald-700 font-bold bg-emerald-50 border border-emerald-200 rounded-lg p-2">
                            {!! $icon('check', 'w-4 h-4 inline-block align-middle shrink-0') !!} هذا المرافق موثق ولديه مستند مرفوع مسبقاً.
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-3">
                            <label class="w-full flex-1 cursor-pointer">
                                <div
                                    class="flex items-center justify-center gap-2 px-3 py-2.5 bg-white border-2 border-dashed border-sky-200 hover:border-sky-500 rounded-xl transition-all shadow-sm group">
                                    <svg class="w-4 h-4 text-sky-500 group-hover:scale-110 transition-transform"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 9a2 2 0 012-2h0.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span class="text-xs font-bold text-slate-700"
                                        x-text="fileChosen ? 'تغيير صورة الهوية' : 'اختر صورة الهوية للتحقق'"></span>
                                    <input type="file" name="id_document" accept="image/*" class="hidden"
                                        :required="docRequired" @change="processIDCard($event)">
                                </div>
                            </label>

                            <template x-if="idImagePreview">
                                <div
                                    class="w-10 h-10 rounded-xl border border-slate-200 overflow-hidden shrink-0 shadow-sm">
                                    <img :src="idImagePreview" class="w-full h-full object-cover">
                                </div>
                            </template>
                        </div>

                        <div x-show="isScanning"
                            class="mt-2.5 flex items-center gap-2 text-[11px] text-sky-600 font-bold">
                            <svg class="animate-spin w-3.5 h-3.5 text-sky-600" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            جاري مطابقة بيانات المستند وتاريخ الميلاد تلقائياً...
                        </div>
                        <div x-show="scanSuccess"
                            class="mt-2 text-[11px] text-emerald-600 font-bold flex items-center gap-1">
                            <span>{!! $icon('check', 'w-4 h-4 inline-block align-middle shrink-0') !!}</span> تم التحقق وتطابق البيانات بنجاح!
                        </div>
                        <div x-show="scanWarning"
                            class="mt-2 text-[11px] text-amber-700 font-bold bg-amber-50 p-2 rounded-lg border border-amber-200"
                            x-text="scanWarning"></div>
                        <div x-show="scanError"
                            class="mt-2 text-[11px] text-rose-600 font-bold bg-rose-50 p-2 rounded-lg border border-rose-100"
                            x-text="scanError"></div>

                        <p class="text-[10px] text-rose-600 mt-2 font-bold" x-show="docRequired && !fileChosen">
                            لا يمكن حفظ المرافق بدون رفع صورة الهوية.
                        </p>
                        <template x-if="editCompanion && companionForm.has_document">
                            <p class="text-[10px] text-amber-600 mt-1.5 font-bold">ارفع صورة جديدة فقط إذا كنت
                                ترغب في تحديث المستند الحالي.</p>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">الجنس <span
                                    class="text-rose-500">*</span></label>
                            <select name="gender" x-model="companionForm.gender" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 transition-all">
                                <option value="male">ذكر</option>
                                <option value="female">أنثى</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">تاريخ الميلاد</label>
                            <input type="date" name="birth_date" x-model="companionForm.birth_date"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-sky-500 transition-all">
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-3">
                        <button type="submit" :disabled="!canSubmit"
                            class="flex-1 py-3 bg-sky-700 hover:bg-sky-800 disabled:bg-slate-300 disabled:cursor-not-allowed text-white rounded-xl font-black text-xs shadow-md shadow-sky-700/20 transition-all active:scale-95"
                            x-text="isScanning ? 'جاري فحص المستند...' : (editCompanion ? 'حفظ التعديلات' : 'حفظ المرافق')">
                        </button>
                        <button type="button" @click="openCompanionModal = false"
                            class="px-5 py-3 bg-slate-100 text-slate-600 hover:bg-slate-200 rounded-xl font-bold text-xs transition-all">
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- 5. نافذة التقييم المنبثقة --}}
        <div x-show="openRating"
            class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm"
            x-transition x-cloak x-data="{
                ratings: { accommodation: 0, meals: 0, staff: 0, organization: 0, price_value: 0, transport: 0, services: 0 },
                hovers: { accommodation: 0, meals: 0, staff: 0, organization: 0, price_value: 0, transport: 0, services: 0 }
            }">

            <div @click.away="openRating = false"
                class="bg-white w-full max-w-2xl rounded-3xl p-6 sm:p-8 shadow-2xl relative border border-slate-100 max-h-[90vh] overflow-y-auto text-right"
                dir="rtl">

                <button @click="openRating = false"
                    class="absolute top-6 left-6 text-slate-400 hover:text-slate-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12">
                        </path>
                    </svg>
                </button>

                <div class="text-center mb-6">
                    <div
                        class="w-12 h-12 bg-amber-50 text-amber-500 text-xl flex items-center justify-center rounded-2xl mx-auto mb-2 border border-amber-100">
                        {!! $icon('star', 'w-4 h-4 inline-block align-middle shrink-0') !!}
                    </div>
                    <h2 class="text-lg font-black text-slate-900">تقييم تجربة الرحلة مع الوكالة</h2>
                    <p class="text-sky-600 text-xs font-bold mt-1 bg-sky-50 inline-block px-3 py-1 rounded-full"
                        x-text="selectedTrip.route"></p>
                </div>

                <form action="{{ route('client.ratings') }}" method="POST" class="space-y-5">
                    @csrf
                    <input type="hidden" name="booking_id" :value="selectedTrip.id">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('building', 'w-4 h-4 inline-block align-middle shrink-0') !!} السكن الإقامي</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.accommodation = i"
                                        @mouseleave="hovers.accommodation = 0" @click="ratings.accommodation = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.accommodation >= i || ratings.accommodation >= i) ? 'text-amber-400' :
                                        'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="accommodation_rating" :value="ratings.accommodation">
                        </div>

                        <div class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('meal', 'w-4 h-4 inline-block align-middle shrink-0') !!} الوجبات الغذائية</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.meals = i" @mouseleave="hovers.meals = 0"
                                        @click="ratings.meals = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.meals >= i || ratings.meals >= i) ? 'text-amber-400' : 'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="meals_rating" :value="ratings.meals">
                        </div>

                        <div class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('users', 'w-4 h-4 inline-block align-middle shrink-0') !!} كادر العمل والمشرفين</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.staff = i" @mouseleave="hovers.staff = 0"
                                        @click="ratings.staff = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.staff >= i || ratings.staff >= i) ? 'text-amber-400' : 'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="staff_rating" :value="ratings.staff">
                        </div>

                        <div class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('calendar', 'w-4 h-4 inline-block align-middle shrink-0') !!} التنظيم والالتزام</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.organization = i"
                                        @mouseleave="hovers.organization = 0" @click="ratings.organization = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.organization >= i || ratings.organization >= i) ? 'text-amber-400' :
                                        'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="organization_rating" :value="ratings.organization">
                        </div>

                        <div class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('wallet', 'w-4 h-4 inline-block align-middle shrink-0') !!} السعر مقابل الخدمة</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.price_value = i"
                                        @mouseleave="hovers.price_value = 0" @click="ratings.price_value = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.price_value >= i || ratings.price_value >= i) ? 'text-amber-400' :
                                        'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="price_value_rating" :value="ratings.price_value">
                        </div>

                        <div class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('bus', 'w-4 h-4 inline-block align-middle shrink-0') !!} جودة وراحة النقل</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.transport = i"
                                        @mouseleave="hovers.transport = 0" @click="ratings.transport = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.transport >= i || ratings.transport >= i) ? 'text-amber-400' :
                                        'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="transport_rating" :value="ratings.transport">
                        </div>

                        <div
                            class="flex items-center justify-between bg-slate-50 p-3 rounded-xl border border-slate-100 md:col-span-2">
                            <span class="text-xs font-bold text-slate-700">{!! $icon('tool', 'w-4 h-4 inline-block align-middle shrink-0') !!} الخدمات الإضافية</span>
                            <div class="flex gap-1" dir="ltr">
                                <template x-for="i in 5">
                                    <button type="button" @mouseenter="hovers.services = i"
                                        @mouseleave="hovers.services = 0" @click="ratings.services = i"
                                        class="text-xl transition transform hover:scale-110 focus:outline-none"
                                        :class="(hovers.services >= i || ratings.services >= i) ? 'text-amber-400' :
                                        'text-slate-200'"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/></svg></button>
                                </template>
                            </div>
                            <input type="hidden" name="services_rating" :value="ratings.services">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1.5">ملاحظات إضافية (اختياري)</label>
                        <textarea rows="3" name="comment" placeholder="اكتب ملاحظاتك لمساعدتنا في تحسين خدمات الرحلات..."
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-medium focus:bg-white focus:border-sky-500 outline-none transition-all resize-none text-right"></textarea>
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 bg-sky-700 hover:bg-sky-800 text-white rounded-xl font-black text-xs shadow-md transition-all active:scale-95">
                        إرسال التقييم
                    </button>
                </form>
            </div>
        </div>

        {{-- 6. نافذة طلب التعديل المنبثقة --}}
        @include('client.partials.modification-modal')

    </div>

    {{-- التنسيقات والأنيميشن --}}
    <style>
        [x-cloak] {
            display: none !important;
        }

        .animate-fade-in {
            animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
@endsection