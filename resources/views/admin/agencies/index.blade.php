@extends('layouts.admin')

@section('content')
    @php
        // ===== دوال مساعدة للعرض =====
        $val = fn($v) => filled($v) ? $v : '—';

        $fmtDate = fn($d) => blank($d) ? null : \Carbon\Carbon::parse($d)->format('Y-m-d');

        $fileUrl = function ($p) {
            if (!$p) {
                return null;
            }
            if (str_starts_with($p, 'http')) {
                return $p;
            }
            return Storage::url($p);
        };

        $isPdf = fn($p) => $p && strtolower(pathinfo(parse_url($p, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'pdf';

        // معلومات انتهاء أي وثيقة (سجل تجاري / ترخيص مزاولة)
        $expiryInfo = function ($date) {
            if (blank($date)) {
                return null;
            }
            $d = \Carbon\Carbon::parse($date)->startOfDay();
            $days = (int) now()->startOfDay()->diffInDays($d, false);

            return [
                'date' => $d->format('Y-m-d'),
                'days' => $days,
                'text' => $days < 0 ? 'text-red-600' : ($days <= 30 ? 'text-amber-600' : 'text-emerald-600'),
                'box' => $days < 0
                    ? 'bg-rose-50 border-rose-100 text-rose-700'
                    : ($days <= 30
                        ? 'bg-amber-50 border-amber-100 text-amber-700'
                        : 'bg-emerald-50 border-emerald-100 text-emerald-700'),
                'label' => $days < 0
                    ? '⛔ منتهي منذ ' . abs($days) . ' يوم'
                    : ($days <= 30
                        ? '⏳ ينتهي خلال ' . $days . ' يوم'
                        : '✅ ساري (' . $days . ' يوم متبقٍ)'),
            ];
        };

        // صندوق معلومات صغير (الاسم + القيمة)
        $field = function ($label, $value) use ($val) {
            return '<div class="bg-slate-50 rounded-xl p-3 border border-slate-100">' .
                '<p class="text-[10px] font-bold text-slate-400 mb-0.5">' . e($label) . '</p>' .
                '<p dir="auto" class="text-sm font-black text-slate-800 break-words">' . e($val($value)) . '</p>' .
                '</div>';
        };

        // عرض وثيقة (صورة قابلة للتكبير أو رابط PDF)
        $docBlock = function ($title, $path) use ($isPdf) {
            $html = '<div><p class="text-[10px] font-bold text-slate-400 mb-1">' . e($title) . '</p>';
            if (!$path) {
                $html .= '<p class="text-xs font-bold text-amber-600 bg-amber-50 border border-amber-100 rounded-xl px-3 py-2 w-fit">⚠️ لم يتم رفع الوثيقة</p>';
            } elseif ($isPdf($path)) {
                $html .= '<a href="' . e($path) . '" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition">📄 فتح الوثيقة (PDF)</a>';
            } else {
                $html .= '<button type="button" @click="imagePreview = \'' . e($path) . '\'" class="group relative block w-full sm:w-72">' .
                    '<img src="' . e($path) . '" alt="' . e($title) . '" class="w-full h-44 object-contain bg-slate-50 rounded-xl border border-slate-200">' .
                    '<span class="absolute inset-0 flex items-center justify-center bg-slate-900/0 group-hover:bg-slate-900/40 text-white text-xs font-bold opacity-0 group-hover:opacity-100 rounded-xl transition">🔍 تكبير الصورة</span>' .
                    '</button>';
            }
            return $html . '</div>';
        };

        $inputCls = 'w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800 outline-none focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition';
        $fileCls = 'w-full bg-slate-50 border border-slate-200 rounded-xl py-2 px-3 text-xs font-bold text-slate-500 cursor-pointer outline-none file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-black file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100';

        // لإعادة فتح النافذة بوضع التعديل عند فشل التحقق
        $reopenId = old('_agency_id') ? (int) old('_agency_id') : null;
    @endphp

    <div class="container mx-auto px-4 py-6 animate-fade-in"
        x-data="{
            view: 'all',
            search: '',
            modal: @js($reopenId),
            editing: @js((bool) $reopenId),
            imagePreview: null,
            show(el) {
                const d = el.dataset;
                const q = this.search.toLowerCase().trim();
                const okView = this.view === 'all' ||
                    (this.view === 'cr_pending' && d.cr === 'pending') ||
                    this.view === d.status;
                return okView && d.search.includes(q);
            }
        }"
        x-effect="document.body.style.overflow = (modal || imagePreview) ? 'hidden' : ''"
        @keydown.escape.window="if (imagePreview) { imagePreview = null } else { modal = null; editing = false }">

        {{-- رأس الصفحة --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    إدارة شركاء النجاح
                    <span class="text-xs bg-indigo-600 text-white px-2.5 py-0.5 rounded-full font-bold">الوكالات</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1">مراقبة أداء الوكالات، اعتماد التحديثات، وإدارة التراخيص بمرونة.</p>
            </div>

            {{-- أزرار الفلترة السريعة --}}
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
                    @php $crPendingCount = $agencies->where('cr_status', 'pending')->count(); @endphp
                    @if ($crPendingCount > 0)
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

        @if ($errors->any())
            <div class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold shadow-sm">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>⚠️ {{ $error }}</li>
                    @endforeach
                </ul>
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
                <input type="text" x-model="search"
                    placeholder="ابحث باسم الوكالة، صاحب الوكالة، البريد، رقم السجل التجاري، أو رقم ترخيص المزاولة..."
                    class="w-full bg-slate-50 border-none rounded-xl pr-10 pl-4 py-2.5 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
            </div>
        </div>

        {{-- بطاقات الوكالات --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @forelse($agencies as $agency)
                @php
                    $crInfo = $expiryInfo($agency->cr_expiry_date);
                    $licInfo = $expiryInfo($agency->license_expiry_date);
                    $licDoc = $fileUrl($agency->license_document_path);
                    $searchBlob = mb_strtolower(implode(' ', array_filter([
                        $agency->name, $agency->commercial_name, $agency->email,
                        $agency->commercial_id, $agency->pending_commercial_id, $agency->license_number,
                    ])));
                @endphp

                <div x-show="show($el)" data-status="{{ $agency->status }}" data-cr="{{ $agency->cr_status }}"
                    data-search="{{ $searchBlob }}"
                    class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm hover:shadow-md transition-all flex flex-col justify-between relative overflow-hidden">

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

                        {{-- طلب تحديث سجل تجاري معلق --}}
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
                                                <span>اعتماد السجل</span><span>✓</span>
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

                        {{-- السجل التجاري الحالي --}}
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-3 bg-slate-50 p-3.5 rounded-2xl text-xs border border-slate-100">
                            <div>
                                <span class="block text-[10px] font-bold text-slate-400">السجل التجاري الحالي</span>
                                <span class="font-mono font-bold text-slate-700">{{ $agency->commercial_id ?? 'غير مسجل' }}</span>
                            </div>

                            <div>
                                <span class="block text-[10px] font-bold text-slate-400">تاريخ انتهاء السجل</span>
                                @if ($crInfo)
                                    <span class="font-mono font-bold {{ $crInfo['text'] }}">{{ $crInfo['date'] }}</span>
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
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-4 bg-indigo-50/40 p-3.5 rounded-2xl text-xs border border-indigo-100/70">
                            <div>
                                <span class="block text-[10px] font-bold text-slate-400">رقم ترخيص المزاولة</span>
                                <span class="font-mono font-bold text-slate-700">{{ $agency->license_number ?? 'غير مسجل' }}</span>
                            </div>

                            <div>
                                <span class="block text-[10px] font-bold text-slate-400">تاريخ انتهاء الترخيص</span>
                                @if ($licInfo)
                                    <span class="font-mono font-bold {{ $licInfo['text'] }}">{{ $licInfo['date'] }}</span>
                                @else
                                    <span class="text-slate-400 font-bold">غير محدد</span>
                                @endif
                            </div>

                            <div class="col-span-2 sm:col-span-1">
                                <span class="block text-[10px] font-bold text-slate-400">وثيقة الترخيص</span>
                                @if ($licDoc)
                                    <a href="{{ $licDoc }}" target="_blank" rel="noopener"
                                        class="font-bold text-indigo-600 hover:text-indigo-800">📄 معاينة ↗</a>
                                @else
                                    <span class="text-amber-600 font-bold">⚠️ غير مرفوعة</span>
                                @endif
                            </div>
                        </div>

                        {{-- البريد والآيبان --}}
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

                    {{-- إجراءات التحكم --}}
                    <div class="flex items-center justify-between pt-4 border-t border-slate-100 gap-2 flex-wrap">
                        <div class="flex items-center gap-2 flex-wrap">
                            <button type="button" @click="modal = {{ $agency->id }}; editing = false"
                                class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                                🔍 عرض البيانات
                            </button>

                            <button type="button" @click="modal = {{ $agency->id }}; editing = true"
                                class="px-3.5 py-2 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-100 rounded-xl text-xs font-bold transition-all">
                                ✏️ تعديل
                            </button>

                            @if ($agency->status === 'pending')
                                <form action="{{ route('admin.agencies.approve', $agency->id) }}" method="POST"
                                    onsubmit="return confirm('هل أنت متأكد من اعتماد الوكالة للانضمام؟')">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                                        اعتماد الحساب
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="{{ route('admin.agencies.block', $agency->id) }}" method="POST"
                                onsubmit="return confirm('هل تريد تغيير حالة حظر الوكالة؟')">
                                @csrf
                                <button type="submit"
                                    class="px-3 py-2 rounded-xl text-xs font-bold transition-all flex items-center gap-1 {{ $agency->status === 'blocked' ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-red-50 hover:text-red-600' }}"
                                    title="{{ $agency->status === 'blocked' ? 'إلغاء الحظر' : 'حظر الحساب' }}">
                                    <span>{{ $agency->status === 'blocked' ? '🔓 إلغاء الحظر' : '🔒 حظر' }}</span>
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

        {{-- الترقيم السفلي --}}
        <div class="mt-6 p-4 bg-white rounded-2xl shadow-sm border border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs">
            @if ($agencies instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <p class="font-medium text-slate-400">
                    عرض {{ $agencies->firstItem() ?? 0 }}-{{ $agencies->lastItem() ?? 0 }} من أصل {{ $agencies->total() }} وكالة
                </p>
                <div>{{ $agencies->links() }}</div>
            @else
                <p class="font-medium text-slate-400">إجمالي الوكالات: {{ $agencies->count() }}</p>
            @endif
        </div>


        {{-- ==================== نوافذ عرض / تعديل بيانات الوكالات ==================== --}}
        @foreach ($agencies as $agency)
            @php
                $crInfo = $expiryInfo($agency->cr_expiry_date);
                $licInfo = $expiryInfo($agency->license_expiry_date);
                $crDoc = $fileUrl($agency->cr_document_path);
                $licDoc = $fileUrl($agency->license_document_path);

                $isReopen = $reopenId === $agency->id;
                $ov = fn($key, $default) => $isReopen ? old($key, $default) : $default;

                $statusLabel = match ($agency->status) {
                    'active' => ['نشطة', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                    'pending' => ['قيد الانضمام', 'bg-orange-50 text-orange-700 border-orange-200'],
                    default => ['محظورة', 'bg-rose-50 text-rose-700 border-rose-200'],
                };

                $checks = [
                    'رقم السجل التجاري' => filled($agency->commercial_id),
                    'وثيقة السجل التجاري' => (bool) $crDoc,
                    'سجل تجاري ساري' => $crInfo && $crInfo['days'] >= 0,
                    'رقم ترخيص المزاولة' => filled($agency->license_number),
                    'وثيقة ترخيص المزاولة' => (bool) $licDoc,
                    'ترخيص مزاولة ساري' => $licInfo && $licInfo['days'] >= 0,
                    'رقم الآيبان' => filled($agency->ibanA),
                ];
            @endphp

            <div x-show="modal === {{ $agency->id }}" x-cloak x-transition.opacity
                class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-sm"
                @click.self="modal = null; editing = false" role="dialog" aria-modal="true">
                <div class="bg-white w-full max-w-3xl max-h-[90vh] rounded-3xl shadow-2xl flex flex-col overflow-hidden border border-slate-100">

                    {{-- الرأس --}}
                    <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/80 shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-2xl border border-indigo-100/60">🏢</div>
                            <div>
                                <h3 class="text-base font-black text-slate-900">{{ $agency->name }}</h3>
                                <p class="text-[11px] font-semibold text-slate-400">
                                    <span x-text="editing ? 'وضع التعديل' : 'عرض البيانات'"></span>
                                    • انضمت {{ $agency->created_at->format('Y-m-d') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="hidden sm:inline-flex text-[10px] font-black px-2.5 py-1 rounded-full border {{ $statusLabel[1] }}">{{ $statusLabel[0] }}</span>
                            <button type="button" @click="modal = null; editing = false"
                                class="text-slate-400 hover:text-slate-600 transition p-1.5 rounded-lg hover:bg-slate-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- ============ وضع العرض ============ --}}
                    <div x-show="!editing" class="flex flex-col flex-1 min-h-0">
                        <div class="p-6 space-y-6 overflow-y-auto flex-1">

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-2">فحص سريع للبيانات</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($checks as $label => $ok)
                                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full border {{ $ok ? 'bg-emerald-50 text-emerald-700 border-emerald-100' : 'bg-amber-50 text-amber-700 border-amber-100' }}">
                                            {{ $ok ? '✅' : '⚠️' }} {{ $label }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-2">بيانات الوكالة</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    {!! $field('اسم الوكالة', $agency->name) !!}
                                    {!! $field('اسم صاحب الوكالة', $agency->commercial_name) !!}
                                    {!! $field('البريد الإلكتروني', $agency->email) !!}
                                    {!! $field('رقم الجوال', $agency->phone) !!}
                                    {!! $field('رقم الآيبان (IBAN)', $agency->ibanA) !!}
                                    {!! $field('عدد الرحلات المسجلة', $agency->trips_count) !!}
                                </div>
                            </div>

                            {{-- السجل التجاري --}}
                            <div>
                                <p class="text-xs font-black text-slate-500 mb-2">السجل التجاري</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    {!! $field('رقم السجل التجاري', $agency->commercial_id) !!}
                                    {!! $field('تاريخ انتهاء السجل', $crInfo['date'] ?? null) !!}
                                    <div class="rounded-xl p-3 border flex items-center {{ $crInfo ? $crInfo['box'] : 'bg-slate-50 border-slate-100 text-slate-500' }}">
                                        <p class="text-sm font-black">{{ $crInfo ? $crInfo['label'] : 'تاريخ الانتهاء غير محدد' }}</p>
                                    </div>
                                </div>
                                <div class="mt-3">{!! $docBlock('وثيقة السجل التجاري', $crDoc) !!}</div>
                            </div>

                            {{-- ترخيص المزاولة --}}
                            <div>
                                <p class="text-xs font-black text-slate-500 mb-2">ترخيص المزاولة</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    {!! $field('رقم ترخيص المزاولة', $agency->license_number) !!}
                                    {!! $field('تاريخ انتهاء الترخيص', $licInfo['date'] ?? null) !!}
                                    <div class="rounded-xl p-3 border flex items-center {{ $licInfo ? $licInfo['box'] : 'bg-slate-50 border-slate-100 text-slate-500' }}">
                                        <p class="text-sm font-black">{{ $licInfo ? $licInfo['label'] : 'تاريخ الانتهاء غير محدد' }}</p>
                                    </div>
                                </div>
                                <div class="mt-3">{!! $docBlock('وثيقة ترخيص المزاولة', $licDoc) !!}</div>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 p-5 border-t border-slate-100 bg-slate-50/80 shrink-0">
                            <button type="button" @click="modal = null; editing = false"
                                class="px-5 py-2.5 bg-white text-slate-600 border border-slate-200 rounded-xl text-xs font-bold hover:bg-slate-100 transition">
                                إغلاق
                            </button>
                            <button type="button" @click="editing = true"
                                class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-bold shadow-sm hover:bg-indigo-700 transition-all">
                                ✏️ تعديل البيانات
                            </button>
                        </div>
                    </div>

                    {{-- ============ وضع التعديل ============ --}}
                    <form x-show="editing" x-cloak method="POST" action="{{ route('admin.agencies.update', $agency->id) }}"
                        enctype="multipart/form-data" class="flex flex-col flex-1 min-h-0">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_agency_id" value="{{ $agency->id }}">

                        <div class="p-6 space-y-6 overflow-y-auto flex-1">

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-3">بيانات الوكالة</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">اسم الوكالة</label>
                                        <input type="text" name="name" required value="{{ $ov('name', $agency->name) }}" class="{{ $inputCls }}">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">اسم صاحب الوكالة</label>
                                        <input type="text" name="commercial_name" value="{{ $ov('commercial_name', $agency->commercial_name) }}" class="{{ $inputCls }}">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">البريد الإلكتروني</label>
                                        <input type="email" name="email" required dir="ltr" value="{{ $ov('email', $agency->email) }}" class="{{ $inputCls }} text-left">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">رقم الجوال</label>
                                        <input type="text" name="phone" dir="ltr" value="{{ $ov('phone', $agency->phone) }}" class="{{ $inputCls }} text-left">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">رقم الآيبان (IBAN)</label>
                                        <input type="text" name="ibanA" dir="ltr" value="{{ $ov('ibanA', $agency->ibanA) }}" class="{{ $inputCls }} text-left">
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-3">السجل التجاري</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">رقم السجل التجاري</label>
                                        <input type="text" name="commercial_id" required value="{{ $ov('commercial_id', $agency->commercial_id) }}" class="{{ $inputCls }}">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">تاريخ انتهاء السجل</label>
                                        <input type="date" name="cr_expiry_date" value="{{ $ov('cr_expiry_date', $fmtDate($agency->cr_expiry_date)) }}" class="{{ $inputCls }}">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">استبدال وثيقة السجل (اختياري)</label>
                                        <input type="file" name="cr_document" accept="image/*,application/pdf" class="{{ $fileCls }}">
                                        @if ($crDoc)
                                            <p class="text-[10px] text-slate-400 mt-1">الوثيقة الحالية محفوظة، ورفع ملف جديد يستبدلها.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <hr class="border-slate-100">

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-3">ترخيص المزاولة</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">رقم ترخيص المزاولة</label>
                                        <input type="text" name="license_number" value="{{ $ov('license_number', $agency->license_number) }}" class="{{ $inputCls }}">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">تاريخ انتهاء الترخيص</label>
                                        <input type="date" name="license_expiry_date" value="{{ $ov('license_expiry_date', $fmtDate($agency->license_expiry_date)) }}" class="{{ $inputCls }}">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">استبدال وثيقة الترخيص (اختياري)</label>
                                        <input type="file" name="license_document" accept="image/*,application/pdf" class="{{ $fileCls }}">
                                        @if ($licDoc)
                                            <p class="text-[10px] text-slate-400 mt-1">الوثيقة الحالية محفوظة، ورفع ملف جديد يستبدلها.</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 p-5 border-t border-slate-100 bg-slate-50/80 shrink-0">
                            <button type="button" @click="editing = false"
                                class="px-5 py-2.5 bg-white text-slate-600 border border-slate-200 rounded-xl text-xs font-bold hover:bg-slate-100 transition">
                                إلغاء والرجوع للعرض
                            </button>
                            <button type="submit"
                                class="px-6 py-2.5 bg-green-600 text-white rounded-xl text-xs font-bold shadow-sm hover:bg-green-700 transition-all">
                                💾 حفظ التعديلات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        {{-- معاينة الصور بحجم كامل --}}
        <div x-show="imagePreview" x-cloak x-transition.opacity
            class="fixed inset-0 z-[70] bg-slate-950/85 flex items-center justify-center p-4" @click="imagePreview = null">
            <button type="button" @click="imagePreview = null"
                class="absolute top-5 left-5 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white text-xl font-bold transition">✕</button>
            <img :src="imagePreview" alt="معاينة" class="max-w-full max-h-full rounded-xl shadow-2xl object-contain" @click.stop>
        </div>
    </div>

    <style>
        [x-cloak] {
            display: none !important;
        }

        .animate-fade-in {
            animation: fadeIn 0.4s ease-out;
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