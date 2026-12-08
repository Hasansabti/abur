@extends('layouts.admin')
@php
    $fmtDate = fn($d) => blank($d) ? null : \Carbon\Carbon::parse($d)->format('Y-m-d');
    $resolveStorage = function ($path) {
        if (!$path) return null;
        if (str_starts_with($path, 'http')) return $path;
        if (str_starts_with($path, 'storage/')) return asset($path);
        return asset('storage/' . ltrim($path, '/'));
    };
    $isPdf = fn($p) => $p && strtolower(pathinfo(parse_url($p, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'pdf';
    $expiryInfo = function ($d) {
        if (blank($d)) return null;
        $days = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($d)->startOfDay(), false);
        return ['days' => $days, 'class' => $days < 0 ? 'text-red-600' : ($days <= 30 ? 'text-amber-600' : 'text-emerald-600')];
    };
    $inp = 'w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none';
@endphp
@section('content')
<div class="container mx-auto px-4 py-6 animate-fade-in"
     x-data="{ view: 'all', search: '', agencyModal: {{ old('_agency_id') ?? 'null' }}, editMode: {{ old('_agency_id') ? 'true' : 'false' }}, imagePreview: null }"
     x-effect="document.body.style.overflow = (agencyModal || imagePreview) ? 'hidden' : ''"
     @keydown.escape.window="if (imagePreview) { imagePreview = null } else { agencyModal = null; editMode = false }">
        {{-- رأس الصفحة --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    إدارة شركاء النجاح
                    <span class="text-xs bg-indigo-600 text-white px-2.5 py-0.5 rounded-full font-bold">الوكالات</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1">مراقبة أداء الوكالات، اعتماد التحديثات، وإدارة التراخيص بمرونة.</p>
            </div>

            {{-- أزرار الفلترة السريعة عبر AlpineJS --}}
            <div class="flex flex-wrap items-center gap-1.5 bg-white p-1.5 rounded-2xl shadow-sm border border-slate-100">
                <button @click="view = 'all'"
                    :class="view === 'all' ? 'bg-slate-900 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all">
                    الكل
                </button>

                <button @click="view = 'cr_pending'"
                    :class="view === 'cr_pending' ? 'bg-amber-500 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                    <span>طلبات السجل المعلقة</span>
                    @php
                        $crPendingCount = $agencies->where('cr_status', 'pending')->count();
                    @endphp
                    @if($crPendingCount > 0)
                        <span class="bg-white text-amber-600 px-1.5 py-0.2 rounded-full text-[10px] font-black animate-bounce">
                            {{ $crPendingCount }}
                        </span>
                    @endif
                </button>

                <button @click="view = 'pending'"
                    :class="view === 'pending' ? 'bg-orange-500 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                    طلبات الانضمام
                    <span class="w-1.5 h-1.5 bg-white rounded-full" :class="view === 'pending' ? 'animate-pulse' : ''"></span>
                </button>
            </div>
        </div>

        {{-- تنبيهات النظام --}}
        @if (session('success'))
            <div class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold flex items-center gap-2 shadow-sm">
                <span>✨</span> {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold flex items-center gap-2 shadow-sm">
                <span>⚠️</span> {{ session('error') }}
            </div>
        @endif

        {{-- كروت الإحصائيات --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-10 h-10 bg-green-50 text-green-600 rounded-xl flex items-center justify-center text-lg shrink-0">✅</div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">وكالات موثقة ونشطة</p>
                    <h4 class="text-xl font-black text-slate-800">{{ $activeCount }}</h4>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-lg shrink-0">📜</div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">تحديثات سجل بانتظار الاعتماد</p>
                    <h4 class="text-xl font-black text-slate-800">{{ $agencies->where('cr_status', 'pending')->count() }}</h4>
                </div>
            </div>

            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div class="w-10 h-10 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center text-lg shrink-0">⏳</div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">بانتظار انضمام الحساب</p>
                    <h4 class="text-xl font-black text-slate-800">{{ $pendingCount }}</h4>
                </div>
            </div>

            <div class="bg-indigo-600 p-4 rounded-2xl shadow-lg shadow-indigo-100 flex items-center gap-4 text-white">
                <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center text-lg shrink-0">📈</div>
                <div class="overflow-hidden">
                    <p class="text-[10px] font-bold text-indigo-200 uppercase tracking-wider">الأكثر نشاطاً بالرحلات</p>
                    <h4 class="text-sm font-black truncate">{{ $topAgencyName }}</h4>
                </div>
            </div>
        </div>

        {{-- شريط البحث --}}
        <div class="bg-white p-2.5 rounded-2xl shadow-sm border border-slate-100 flex flex-col md:flex-row gap-3 mb-6">
            <div class="relative flex-1">
                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">🔍</span>
                <input type="text" x-model="search" placeholder="ابحث باسم الوكالة، صاحب الوكالة، البريد، أو رقم السجل التجاري..."
                    class="w-full bg-slate-50 border-none rounded-xl pr-10 pl-4 py-2.5 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
            </div>
        </div>

        {{-- عرض بطاقات الوكالات (Grid Layout) بدلاً من الجدول التقليدي --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @forelse($agencies as $agency)
                <div x-show="(view === 'all' || (view === 'cr_pending' && '{{ $agency->cr_status }}' === 'pending') || (view === '{{ $agency->status }}')) && 
                             ('{{ strtolower($agency->name) }}'.includes(search.toLowerCase()) || 
                              '{{ strtolower($agency->email ?? '') }}'.includes(search.toLowerCase()) || 
                              '{{ strtolower($agency->commercial_name ?? '') }}'.includes(search.toLowerCase()) || 
                              '{{ $agency->commercial_id }}'.includes(search) ||
                              '{{ $agency->pending_commercial_id }}'.includes(search))"
                    class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden">
                    
                    {{-- شريط الحالة العلوية للبطاقة --}}
                    <div>
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-4 mb-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 bg-slate-100 text-slate-700 rounded-2xl flex items-center justify-center text-xl shrink-0 font-black">
                                    🏢
                                </div>
                                <div>
                                    <h3 class="font-black text-slate-900 text-base leading-snug">{{ $agency->name }}</h3>
                                    <p class="text-xs text-slate-400 font-bold mt-0.5 flex items-center gap-1">
                                        <span>👤</span> {{ $agency->commercial_name ?? 'صاحب الوكالة غير محدد' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-col items-end gap-1.5">
                                {{-- حالة الوكالة العامة --}}
                                @if ($agency->status == 'active')
                                    <span class="inline-flex items-center gap-1 text-emerald-700 text-[10px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/60 font-black">
                                        <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> نشطة
                                    </span>
                                @elseif($agency->status == 'pending')
                                    <span class="inline-flex items-center gap-1 text-orange-700 text-[10px] bg-orange-50 px-2.5 py-1 rounded-full border border-orange-200/60 font-black">
                                        <span class="w-1.5 h-1.5 bg-orange-500 rounded-full animate-pulse"></span> قيد الانضمام
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-rose-700 text-[10px] bg-rose-50 px-2.5 py-1 rounded-full border border-rose-200/60 font-black">
                                        🚫 محظورة
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- 🔔 تنبيه خاص: وجود طلب تحديث سجل تجاري قيد الانتظار --}}
                        @if ($agency->cr_status === 'pending')
                            <div class="mb-5 p-4 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 rounded-2xl space-y-3 shadow-inner">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-black text-amber-800 flex items-center gap-1.5">
                                        <span class="animate-bounce">📑</span> طلب تحديث السجل التجاري (جديد)
                                    </span>
                                    <span class="text-[10px] bg-amber-200/60 text-amber-900 font-bold px-2 py-0.5 rounded-md">
                                        بانتظار الاعتماد
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2 text-xs bg-white/70 p-3 rounded-xl border border-amber-100">
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">رقم السجل الجديد:</span>
                                        <span class="font-mono font-black text-slate-800">{{ $agency->pending_commercial_id }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">تاريخ الانتهاء الجديد:</span>
                                        <span class="font-mono font-black text-slate-800">{{ $agency->pending_cr_expiry_date }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-2 pt-1">
                                    @if ($agency->pending_cr_document_path)
                                        <a href="{{ Storage::url($agency->pending_cr_document_path) }}" target="_blank"
                                            class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-xl border border-indigo-100 transition-colors">
                                            <span>📄 معاينة وثيقة السجل</span>
                                            <span class="text-[10px]">↗</span>
                                        </a>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">لم يتم إرفاق ملف جديد</span>
                                    @endif

                                    <div class="flex items-center gap-2">
                                        <form action="{{ route('admin.agencies.approve-cr', $agency->id) }}" method="POST"
                                            onsubmit="return confirm('هل أنت متأكد من اعتماد بيانات السجل التجاري الجديدة؟')">
                                            @csrf
                                            <button type="submit"
                                                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition-all flex items-center gap-1">
                                                <span>اعتماد السجل</span>
                                                <span>✓</span>
                                            </button>
                                        </form>

                                        <form action="{{ route('admin.agencies.reject-cr', $agency->id) }}" method="POST"
                                            onsubmit="return confirm('هل تريد رفض طلب التحديث؟')">
                                            @csrf
                                            <button type="submit"
                                                class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-bold border border-rose-200/60 transition-all">
                                                رفض
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- تفاصيل السجل التجاري الحالي --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4 bg-slate-50 p-3.5 rounded-2xl text-xs border border-slate-100">
                            <div>
                                <span class="block text-[10px] font-bold text-slate-400">السجل التجاري الحالي</span>
                                <span class="font-mono font-bold text-slate-700">{{ $agency->commercial_id ?? 'غير مسجل' }}</span>
                            </div>

                            <div>
                                <span class="block text-[10px] font-bold text-slate-400">تاريخ انتهاء السجل</span>
                                @php
                                    $expiryRaw = $agency->cr_expiry_date ?? $agency->commercial_expiry ?? $agency->commercial_end_date;
                                @endphp
                                @if ($expiryRaw)
                                    @php
                                        $expiryDate = \Carbon\Carbon::parse($expiryRaw)->startOfDay();
                                        $diffDays = (int) \Carbon\Carbon::now()->startOfDay()->diffInDays($expiryDate, false);
                                    @endphp
                                    <span class="font-mono font-bold {{ $diffDays < 0 ? 'text-red-600' : ($diffDays <= 30 ? 'text-amber-600' : 'text-emerald-600') }}">
                                        {{ $expiryDate->format('Y-m-d') }}
                                    </span>
                                @else
                                    <span class="text-slate-400 font-bold">غير محدد</span>
                                @endif
                            </div>

                            <div class="col-span-2 sm:col-span-1">
                                <span class="block text-[10px] font-bold text-slate-400">الرحلات والرصيد</span>
                                <span class="font-bold text-slate-800">
                                    {{ $agency->trips_count }} رحلة | {{ number_format($agency->trips_sum_price ?? 0, 2) }} ر.س
                                </span>
                            </div>
                        </div>
                        {{-- ترخيص المزاولة --}}
@php
    $licInfo = $expiryInfo($agency->license_expiry_date);
    $licDoc  = $resolveStorage($agency->license_document_path);
@endphp
<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4 bg-indigo-50/50 p-3.5 rounded-2xl text-xs border border-indigo-100">
    <div>
        <span class="block text-[10px] font-bold text-slate-400">رقم ترخيص المزاولة</span>
        <span class="font-mono font-bold text-slate-700">{{ $agency->license_number ?? 'غير مسجل' }}</span>
    </div>
    <div>
        <span class="block text-[10px] font-bold text-slate-400">انتهاء الترخيص</span>
        @if ($licInfo)
            <span class="font-mono font-bold {{ $licInfo['class'] }}">{{ $fmtDate($agency->license_expiry_date) }}</span>
        @else
            <span class="text-slate-400 font-bold">غير محدد</span>
        @endif
    </div>
    <div class="col-span-2 sm:col-span-1">
        <span class="block text-[10px] font-bold text-slate-400">وثيقة الترخيص</span>
        @if ($licDoc)
            @if ($isPdf($licDoc))
                <a href="{{ $licDoc }}" target="_blank" class="font-bold text-indigo-600 hover:underline">📄 فتح (PDF)</a>
            @else
                <button type="button" @click="imagePreview = @js($licDoc)" class="font-bold text-indigo-600 hover:underline">🖼️ معاينة الصورة</button>
            @endif
        @else
            <span class="text-amber-600 font-bold">⚠️ غير مرفوعة</span>
        @endif
    </div>
</div>

                        {{-- البريد والايبان البنكي --}}
                        <div class="space-y-1.5 mb-5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400 font-bold">البريد:</span>
                                <span class="font-mono text-slate-700" dir="ltr">{{ $agency->email ?? 'غير محدد' }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-400 font-bold">IBAN:</span>
                                <span class="font-mono text-slate-700 select-all" dir="ltr">{{ $agency->ibanA ? strtoupper($agency->ibanA) : 'لا يوجد' }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- إجراءات التحكم السريعة للوكالة --}}
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 gap-2">
                        <div class="flex items-center gap-2">
                            @if ($agency->status === 'pending')
                                <form action="{{ route('admin.agencies.approve', $agency->id) }}" method="POST"
                                    onsubmit="return confirm('هل أنت متأكد من اعتماد الوكالة للانضمام؟')">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                                        اعتماد الحساب
                                    </button>
                                </form>
                            @endif

                            @if ($agency->cr_document_path && $agency->cr_status !== 'pending')
                                <a href="{{ Storage::url($agency->cr_document_path) }}" target="_blank"
                                    class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1">
                                    <span>📄 الوثيقة المعتمدة</span>
                                </a>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="{{ route('admin.agencies.block', $agency->id) }}" method="POST"
                                onsubmit="return confirm('هل تريد تغيير حالة حظر الوكالة؟')">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1"
                                    :class="'{{ $agency->status }}' === 'blocked' ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-red-50 hover:text-red-600'"
                                    title="{{ $agency->status === 'blocked' ? 'إلغاء الحظر' : 'حظر الحساب' }}">
                                    <span>{{ $agency->status === 'blocked' ? '🔓 إلغاء الحظر' : '🔒 حظر' }}</span>
                                    
                                </button>
                                <button type="button" @click="agencyModal = {{ $agency->id }}; editMode = false"
    class="px-3 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-xl text-xs font-bold transition-all">
    👁️ عرض
</button>
<button type="button" @click="agencyModal = {{ $agency->id }}; editMode = true"
    class="px-3 py-2 bg-slate-100 text-slate-700 hover:bg-slate-200 rounded-xl text-xs font-bold transition-all">
    ✏️ تعديل
</button>
                            </form>

                            <form action="{{ route('admin.agencies.destroy', $agency->id) }}" method="POST"
                                onsubmit="return confirm('⚠️ هل أنت متأكد من حذف هذه الوكالة نهائياً؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 bg-rose-50 text-rose-500 hover:bg-rose-600 hover:text-white rounded-xl text-xs transition-all" title="حذف نهائي">
                                    🗑️
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            @empty
                <div class="col-span-full bg-white rounded-3xl p-12 text-center text-slate-400 border border-slate-100">
                    <p class="text-3xl mb-2">📭</p>
                    <p class="text-xs font-bold">لا توجد أي وكالات مسجلة في النظام حالياً.</p>
                </div>
            @endforelse
        </div>

        {{-- ================= نوافذ بيانات الوكالات (عرض + تعديل) ================= --}}
@foreach ($agencies as $agency)
    @php
        $crDoc   = $resolveStorage($agency->cr_document_path);
        $licDoc  = $resolveStorage($agency->license_document_path);
        $crInfo  = $expiryInfo($agency->cr_expiry_date);
        $licInfo = $expiryInfo($agency->license_expiry_date);
        $mine    = (string) old('_agency_id') === (string) $agency->id; // لإرجاع القيم القديمة عند فشل التحقق
        $v = fn($name, $current) => $mine ? old($name, $current) : $current;
        $show = fn($x) => filled($x) ? $x : '—';
        $statusLabels = ['active' => 'نشطة', 'pending' => 'قيد الانضمام', 'blocked' => 'محظورة'];
    @endphp

    <div x-show="agencyModal === {{ $agency->id }}" x-cloak x-transition.opacity
        class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-sm"
        @click.self="agencyModal = null; editMode = false" role="dialog" aria-modal="true">
        <div class="bg-white w-full max-w-3xl max-h-[90vh] rounded-3xl shadow-2xl flex flex-col overflow-hidden border border-slate-100">

            {{-- الرأس --}}
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/80 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-2xl border border-indigo-100/60">🏢</div>
                    <div>
                        <h3 class="text-base font-black text-slate-900">{{ $agency->name }}</h3>
                        <p class="text-[11px] font-semibold text-slate-400" x-text="editMode ? 'وضع التعديل' : 'عرض بيانات الوكالة'"></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" x-show="!editMode" @click="editMode = true"
                        class="px-3 py-1.5 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition">✏️ تعديل</button>
                    <button type="button" x-show="editMode" @click="editMode = false"
                        class="px-3 py-1.5 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-200 transition">↩ رجوع للعرض</button>
                    <button type="button" @click="agencyModal = null; editMode = false"
                        class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100">✕</button>
                </div>
            </div>

            {{-- ============ وضع العرض ============ --}}
            <div x-show="!editMode" class="p-6 space-y-6 overflow-y-auto flex-1">
                <div>
                    <p class="text-xs font-black text-slate-500 mb-2">بيانات الوكالة</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        @foreach ([
                            'اسم الوكالة' => $agency->name,
                            'صاحب الوكالة / الاسم التجاري' => $agency->commercial_name,
                            'البريد الإلكتروني' => $agency->email,
                            'رقم الجوال' => $agency->phone,
                            'الآيبان (IBAN)' => $agency->ibanA,
                            'الحالة' => $statusLabels[$agency->status] ?? $agency->status,
                        ] as $label => $value)
                            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                <p class="text-[10px] font-bold text-slate-400 mb-0.5">{{ $label }}</p>
                                <p dir="auto" class="font-black text-slate-800 break-words">{{ $show($value) }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- السجل التجاري + الترخيص --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach ([
                        ['title' => 'السجل التجاري', 'num' => $agency->commercial_id, 'date' => $agency->cr_expiry_date, 'info' => $crInfo, 'doc' => $crDoc],
                        ['title' => 'ترخيص المزاولة', 'num' => $agency->license_number, 'date' => $agency->license_expiry_date, 'info' => $licInfo, 'doc' => $licDoc],
                    ] as $sec)
                        <div class="space-y-3">
                            <p class="text-xs font-black text-slate-500">{{ $sec['title'] }}</p>
                            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                <p class="text-[10px] font-bold text-slate-400 mb-0.5">الرقم</p>
                                <p class="font-mono font-black text-slate-800">{{ $show($sec['num']) }}</p>
                            </div>
                            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                <p class="text-[10px] font-bold text-slate-400 mb-0.5">تاريخ الانتهاء</p>
                                @if ($sec['info'])
                                    <p class="font-mono font-black {{ $sec['info']['class'] }}">
                                        {{ $fmtDate($sec['date']) }}
                                        <span class="text-[10px] font-bold">
                                            ({{ $sec['info']['days'] < 0 ? 'منتهي منذ ' . abs($sec['info']['days']) . ' يوم' : 'متبقي ' . $sec['info']['days'] . ' يوم' }})
                                        </span>
                                    </p>
                                @else
                                    <p class="font-black text-slate-400">—</p>
                                @endif
                            </div>
                            <div>
                                <p class="text-[10px] font-bold text-slate-400 mb-1">الوثيقة / الصورة</p>
                                @if ($sec['doc'])
                                    @if ($isPdf($sec['doc']))
                                        <a href="{{ $sec['doc'] }}" target="_blank" rel="noopener"
                                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition">📄 فتح الوثيقة (PDF)</a>
                                    @else
                                        <button type="button" @click="imagePreview = @js($sec['doc'])" class="group relative block w-full">
                                            <img src="{{ $sec['doc'] }}" alt="{{ $sec['title'] }}" class="w-full h-40 object-contain bg-slate-50 rounded-xl border border-slate-200">
                                            <span class="absolute inset-0 flex items-center justify-center bg-slate-900/0 group-hover:bg-slate-900/40 text-white text-xs font-bold opacity-0 group-hover:opacity-100 rounded-xl transition">🔍 تكبير</span>
                                        </button>
                                    @endif
                                @else
                                    <p class="text-xs font-bold text-amber-600 bg-amber-50 border border-amber-100 rounded-xl px-3 py-2 w-fit">⚠️ غير مرفوعة</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div>
                    <p class="text-xs font-black text-slate-500 mb-2">إعدادات العمولة</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                        @foreach ([
                            'عمولة المسافر' => $agency->commission_per_passenger,
                            'الحد الأدنى' => $agency->min_booking_commission,
                            'الحد الأعلى' => $agency->max_booking_commission,
                        ] as $label => $value)
                            <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                <p class="text-[10px] font-bold text-slate-400 mb-0.5">{{ $label }}</p>
                                <p class="font-black text-slate-800">{{ filled($value) ? $value . ' ر.س' : '—' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- ============ وضع التعديل ============ --}}
            <form x-show="editMode" x-cloak method="POST" enctype="multipart/form-data"
                action="{{ route('admin.agencies.update', $agency->id) }}" class="flex flex-col flex-1 min-h-0">
                @csrf
                @method('PUT')
                <input type="hidden" name="_agency_id" value="{{ $agency->id }}">

                <div class="p-6 space-y-6 overflow-y-auto flex-1">
                    @if ($mine && $errors->any())
                        <div class="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs font-bold space-y-1">
                            @foreach ($errors->all() as $err)<p>• {{ $err }}</p>@endforeach
                        </div>
                    @endif

                    <div>
                        <p class="text-xs font-black text-slate-500 mb-2">بيانات الوكالة</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="text-[10px] font-bold text-slate-400">اسم الوكالة
                                <input type="text" name="name" value="{{ $v('name', $agency->name) }}" required class="{{ $inp }} mt-1"></label>
                            <label class="text-[10px] font-bold text-slate-400">صاحب الوكالة / الاسم التجاري
                                <input type="text" name="commercial_name" value="{{ $v('commercial_name', $agency->commercial_name) }}" class="{{ $inp }} mt-1"></label>
                            <label class="text-[10px] font-bold text-slate-400">البريد الإلكتروني
                                <input type="email" name="email" dir="ltr" value="{{ $v('email', $agency->email) }}" required class="{{ $inp }} mt-1"></label>
                            <label class="text-[10px] font-bold text-slate-400">رقم الجوال
                                <input type="text" name="phone" dir="ltr" value="{{ $v('phone', $agency->phone) }}" class="{{ $inp }} mt-1"></label>
                            <label class="text-[10px] font-bold text-slate-400">الآيبان (IBAN)
                                <input type="text" name="ibanA" dir="ltr" value="{{ $v('ibanA', $agency->ibanA) }}" class="{{ $inp }} mt-1 font-mono"></label>
                            <label class="text-[10px] font-bold text-slate-400">الحالة
                                <select name="status" class="{{ $inp }} mt-1">
                                    @foreach ($statusLabels as $k => $l)
                                        <option value="{{ $k }}" @selected($v('status', $agency->status) === $k)>{{ $l }}</option>
                                    @endforeach
                                </select></label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-3">
                            <p class="text-xs font-black text-slate-500">السجل التجاري</p>
                            <label class="block text-[10px] font-bold text-slate-400">رقم السجل
                                <input type="text" name="commercial_id" value="{{ $v('commercial_id', $agency->commercial_id) }}" class="{{ $inp }} mt-1 font-mono"></label>
                            <label class="block text-[10px] font-bold text-slate-400">تاريخ الانتهاء
                                <input type="date" name="cr_expiry_date" value="{{ $v('cr_expiry_date', $fmtDate($agency->cr_expiry_date)) }}" class="{{ $inp }} mt-1"></label>
                            <label class="block text-[10px] font-bold text-slate-400">
                                وثيقة السجل (اتركه فارغاً للإبقاء على الحالية)
                                <input type="file" name="cr_document" accept="image/*,.pdf" class="{{ $inp }} mt-1"></label>
                            @if ($crDoc)<a href="{{ $crDoc }}" target="_blank" class="text-[11px] font-bold text-indigo-600 hover:underline">الوثيقة الحالية ↗</a>@endif
                        </div>

                        <div class="space-y-3">
                            <p class="text-xs font-black text-slate-500">ترخيص المزاولة</p>
                            <label class="block text-[10px] font-bold text-slate-400">رقم الترخيص
                                <input type="text" name="license_number" value="{{ $v('license_number', $agency->license_number) }}" class="{{ $inp }} mt-1 font-mono"></label>
                            <label class="block text-[10px] font-bold text-slate-400">تاريخ الانتهاء
                                <input type="date" name="license_expiry_date" value="{{ $v('license_expiry_date', $fmtDate($agency->license_expiry_date)) }}" class="{{ $inp }} mt-1"></label>
                            <label class="block text-[10px] font-bold text-slate-400">
                                صورة / ملف الترخيص (اتركه فارغاً للإبقاء على الحالي)
                                <input type="file" name="license_document" accept="image/*,.pdf" class="{{ $inp }} mt-1"></label>
                            @if ($licDoc)<a href="{{ $licDoc }}" target="_blank" class="text-[11px] font-bold text-indigo-600 hover:underline">الوثيقة الحالية ↗</a>@endif
                        </div>
                    </div>

                    <div>
                        <p class="text-xs font-black text-slate-500 mb-2">إعدادات العمولة (ر.س)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <label class="text-[10px] font-bold text-slate-400">عمولة المسافر
                                <input type="number" step="0.01" min="0" name="commission_per_passenger" value="{{ $v('commission_per_passenger', $agency->commission_per_passenger) }}" class="{{ $inp }} mt-1"></label>
                            <label class="text-[10px] font-bold text-slate-400">الحد الأدنى
                                <input type="number" step="0.01" min="0" name="min_booking_commission" value="{{ $v('min_booking_commission', $agency->min_booking_commission) }}" class="{{ $inp }} mt-1"></label>
                            <label class="text-[10px] font-bold text-slate-400">الحد الأعلى
                                <input type="number" step="0.01" min="0" name="max_booking_commission" value="{{ $v('max_booking_commission', $agency->max_booking_commission) }}" class="{{ $inp }} mt-1"></label>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 p-5 border-t border-slate-100 bg-slate-50/80 shrink-0">
                    <button type="button" @click="editMode = false"
                        class="px-5 py-2.5 bg-white text-slate-600 border border-slate-200 rounded-xl text-xs font-bold hover:bg-slate-100 transition">إلغاء</button>
                    <button type="submit"
                        class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-bold shadow-sm hover:bg-indigo-700 transition">💾 حفظ التعديلات</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

{{-- معاينة الصور --}}
<div x-show="imagePreview" x-cloak x-transition.opacity
    class="fixed inset-0 z-[70] bg-slate-950/85 flex items-center justify-center p-4" @click="imagePreview = null">
    <button type="button" @click="imagePreview = null"
        class="absolute top-5 left-5 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white text-xl font-bold transition">✕</button>
    <img :src="imagePreview" alt="معاينة" class="max-w-full max-h-full rounded-xl shadow-2xl object-contain" @click.stop>
</div>
        {{-- الترقيم السفلي --}}
        <div class="mt-6 p-4 bg-white rounded-2xl shadow-sm border border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs">
            @if ($agencies instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <p class="font-medium text-slate-400">
                    عرض {{ $agencies->firstItem() ?? 0 }}-{{ $agencies->lastItem() ?? 0 }} من أصل {{ $agencies->total() }} وكالة
                </p>
                <div>
                    {{ $agencies->links() }}
                </div>
            @else
                <p class="font-medium text-slate-400">
                    إجمالي الوكالات: {{ $agencies->count() }}
                </p>
            @endif
        </div>

    </div>

    <style>
        .animate-fade-in {
            animation: fadeIn 0.4s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        [x-cloak] { display: none !important; }
    </style>
@endsection