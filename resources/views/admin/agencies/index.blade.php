@extends('layouts.admin')

@section('content')
    @php
        // ===== مساعدات العرض =====
        $fmtDate = fn($d) => blank($d) ? null : \Carbon\Carbon::parse($d)->format('Y-m-d');

        $resolveStorage = function ($path) {
            if (!$path) {
                return null;
            }
            if (str_starts_with($path, 'http')) {
                return $path;
            }

            $orig = ltrim($path, '/');
            $clean = preg_replace('#^(public/|storage/)#', '', $orig);

            // 1) داخل storage/app/public (عبر الرابط الرمزي)
            if (\Illuminate\Support\Facades\Storage::disk('public')->exists($clean)) {
                return asset('storage/' . $clean);
            }
            // 2) داخل مجلد public مباشرة
            if (file_exists(public_path($orig))) {
                return asset($orig);
            }
            // احتياطي
            return asset('storage/' . $clean);
        };

        $isPdf = fn($p) => $p && strtolower(pathinfo(parse_url($p, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION)) === 'pdf';

        // حالة تاريخ الانتهاء: نص + ألوان
        $expiryInfo = function ($d) {
            if (blank($d)) {
                return null;
            }
            $days = (int) now()
                ->startOfDay()
                ->diffInDays(\Carbon\Carbon::parse($d)->startOfDay(), false);
            if ($days < 0) {
                return [
                    'days' => $days,
                    'text' => 'منتهي منذ ' . abs($days) . ' يوم',
                    'class' => 'text-red-600',
                    'badge' => 'bg-rose-50 text-rose-700 border-rose-100',
                ];
            }
            if ($days <= 30) {
                return [
                    'days' => $days,
                    'text' => 'ينتهي خلال ' . $days . ' يوم',
                    'class' => 'text-amber-600',
                    'badge' => 'bg-amber-50 text-amber-700 border-amber-100',
                ];
            }
            return [
                'days' => $days,
                'text' => 'ساري (' . $days . ' يوم)',
                'class' => 'text-emerald-600',
                'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            ];
        };

        // مستندات الوكالة (السجل التجاري + ترخيص المزاولة) من مصدر واحد
        $docsFor = fn($a) => [
            [
                'label' => 'السجل التجاري',
                'icon' => '📜',
                'num' => $a->commercial_id,
                'date' => $a->cr_expiry_date ?? ($a->commercial_expiry ?? ($a->commercial_end_date ?? null)),
                'url' => $resolveStorage($a->cr_document_path),
            ],
            [
                'label' => 'ترخيص المزاولة',
                'icon' => '🪪',
                'num' => $a->license_number,
                'date' => $a->license_expiry_date,
                'url' => $resolveStorage($a->license_document_path),
            ],
        ];

        // شعار الوكالة مع بديل إيموجي إذا فشل التحميل (يُستخدم في البطاقة والنافذة)
        $logoHtml = function ($agency) use ($resolveStorage) {
            $url = $resolveStorage($agency->iconA);
            $box = 'w-12 h-12 bg-slate-100 rounded-2xl flex items-center justify-center text-xl shrink-0';
            if (!$url) {
                return '<div class="' . $box . '">🏢</div>';
            }
            return '<img src="' . e($url) . '" alt="' . e($agency->name) . '" '
                . 'class="w-12 h-12 rounded-2xl object-cover border border-slate-200 shrink-0" '
                . 'onerror="this.replaceWith(Object.assign(document.createElement(\'div\'),{className:\'' . $box . '\',textContent:\'🏢\'}))">';
        };

        $statusLabels = ['active' => 'نشطة', 'pending' => 'قيد الانضمام', 'blocked' => 'محظورة'];

        // العدّاد يأتي من الكنترولر (إجمالي كل الصفحات)، مع احتياط للصفحة الحالية
        $crPendingCount = $crPendingCount ?? $agencies->where('cr_status', 'pending')->count();

        $inp =
            'w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none';
        $openId = (int) old('_agency_id');
    @endphp

    <div class="container mx-auto px-4 py-6 animate-fade-in" x-data="{
        view: 'all',
        search: '',
        agencyModal: {{ $openId ?: 'null' }},
        editMode: {{ $openId ? 'true' : 'false' }},
        imagePreview: null,
        matches(el) {
            const byView = this.view === 'all' ||
                (this.view === 'cr_pending' && el.dataset.cr === 'pending') ||
                this.view === el.dataset.status;
            return byView && el.dataset.search.includes(this.search.trim().toLowerCase());
        }
    }"
        x-effect="document.body.style.overflow = (agencyModal || imagePreview) ? 'hidden' : ''"
        @keydown.escape.window="if (imagePreview) { imagePreview = null } else { agencyModal = null; editMode = false }">

        {{-- ================= رأس الصفحة ================= --}}
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2">
                    إدارة شركاء النجاح
                    <span class="text-xs bg-indigo-600 text-white px-2.5 py-0.5 rounded-full font-bold">الوكالات</span>
                </h1>
                <p class="text-xs text-slate-500 mt-1">مراقبة أداء الوكالات، اعتماد التحديثات، وإدارة التراخيص بمرونة.</p>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 bg-white p-1.5 rounded-2xl shadow-sm border border-slate-100">
                <button @click="view = 'all'"
                    :class="view === 'all' ? 'bg-slate-900 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all">الكل</button>

                <button @click="view = 'cr_pending'"
                    :class="view === 'cr_pending' ? 'bg-amber-500 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                    <span>طلبات السجل المعلقة</span>
                    @if ($crPendingCount > 0)
                        <span
                            class="bg-white text-amber-600 px-1.5 rounded-full text-[10px] font-black">{{ $crPendingCount }}</span>
                    @endif
                </button>

                <button @click="view = 'pending'"
                    :class="view === 'pending' ? 'bg-orange-500 text-white shadow' : 'text-slate-500 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all">طلبات الانضمام</button>
            </div>
        </div>

        {{-- ================= التنبيهات ================= --}}
        @if (session('success'))
            <div
                class="mb-4 p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs font-bold flex items-center gap-2 shadow-sm">
                <span>✨</span> {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div
                class="mb-4 p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl text-xs font-bold flex items-center gap-2 shadow-sm">
                <span>⚠️</span> {{ session('error') }}
            </div>
        @endif

        {{-- ================= كروت الإحصائيات ================= --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div
                    class="w-10 h-10 bg-green-50 text-green-600 rounded-xl flex items-center justify-center text-lg shrink-0">
                    ✅</div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 tracking-wider">وكالات موثقة ونشطة</p>
                    <h4 class="text-xl font-black text-slate-800">{{ $activeCount }}</h4>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div
                    class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-lg shrink-0">
                    📜</div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 tracking-wider">تحديثات سجل بانتظار الاعتماد</p>
                    <h4 class="text-xl font-black text-slate-800">{{ $crPendingCount }}</h4>
                </div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-sm flex items-center gap-4">
                <div
                    class="w-10 h-10 bg-orange-50 text-orange-600 rounded-xl flex items-center justify-center text-lg shrink-0">
                    ⏳</div>
                <div>
                    <p class="text-[10px] font-bold text-slate-400 tracking-wider">بانتظار انضمام الحساب</p>
                    <h4 class="text-xl font-black text-slate-800">{{ $pendingCount }}</h4>
                </div>
            </div>
            <div class="bg-indigo-600 p-4 rounded-2xl shadow-lg shadow-indigo-100 flex items-center gap-4 text-white">
                <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center text-lg shrink-0">📈</div>
                <div class="overflow-hidden">
                    <p class="text-[10px] font-bold text-indigo-200 tracking-wider">الأكثر نشاطاً بالرحلات</p>
                    <h4 class="text-sm font-black truncate">{{ $topAgencyName }}</h4>
                </div>
            </div>
        </div>

        {{-- ================= البحث ================= --}}
        <div class="bg-white p-2.5 rounded-2xl shadow-sm border border-slate-100 mb-6">
            <div class="relative">
                <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">🔍</span>
                <input type="text" x-model="search"
                    placeholder="ابحث باسم الوكالة، صاحب الوكالة، البريد، رقم السجل التجاري أو رقم الترخيص..."
                    class="w-full bg-slate-50 border-none rounded-xl pr-10 pl-4 py-2.5 text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
            </div>
        </div>

        {{-- ================= بطاقات الوكالات ================= --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @forelse ($agencies as $agency)
                @php
                    $docs = $docsFor($agency);
                    $searchText = mb_strtolower(
                        implode(
                            ' ',
                            array_filter([
                                $agency->name,
                                $agency->commercial_name,
                                $agency->email,
                                $agency->commercial_id,
                                $agency->pending_commercial_id,
                                $agency->license_number,
                            ]),
                        ),
                    );
                @endphp

                <div data-status="{{ $agency->status }}" data-cr="{{ $agency->cr_status }}"
                    data-search="{{ $searchText }}" x-show="matches($el)"
                    class="bg-white rounded-3xl border border-slate-100 shadow-sm hover:shadow-md transition-all flex flex-col overflow-hidden">

                    <div class="p-5 space-y-4 flex-1">

                        {{-- الرأس --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                {!! $logoHtml($agency) !!}
                                <div class="min-w-0">
                                    <h3 class="font-black text-slate-900 text-base leading-snug truncate">
                                        {{ $agency->name }}</h3>
                                    <p class="text-xs text-slate-400 font-bold mt-0.5 truncate">
                                        👤 {{ $agency->commercial_name ?? 'صاحب الوكالة غير محدد' }}
                                    </p>
                                </div>
                            </div>

                            @if ($agency->status === 'active')
                                <span
                                    class="shrink-0 inline-flex items-center gap-1 text-emerald-700 text-[10px] bg-emerald-50 px-2.5 py-1 rounded-full border border-emerald-200/60 font-black">
                                    <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span> نشطة
                                </span>
                            @elseif ($agency->status === 'pending')
                                <span
                                    class="shrink-0 inline-flex items-center gap-1 text-orange-700 text-[10px] bg-orange-50 px-2.5 py-1 rounded-full border border-orange-200/60 font-black">
                                    <span class="w-1.5 h-1.5 bg-orange-500 rounded-full animate-pulse"></span> قيد الانضمام
                                </span>
                            @else
                                <span
                                    class="shrink-0 text-rose-700 text-[10px] bg-rose-50 px-2.5 py-1 rounded-full border border-rose-200/60 font-black">🚫
                                    محظورة</span>
                            @endif
                        </div>

                        {{-- طلب تحديث سجل معلق --}}
                        @if ($agency->cr_status === 'pending')
                            @php $pendingCrDoc = $resolveStorage($agency->pending_cr_document_path); @endphp
                            <div
                                class="p-3.5 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 rounded-2xl space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-black text-amber-800">📑 طلب تحديث السجل التجاري</span>
                                    <span
                                        class="text-[10px] bg-amber-200/60 text-amber-900 font-bold px-2 py-0.5 rounded-md">بانتظار
                                        الاعتماد</span>
                                </div>

                                <div
                                    class="grid grid-cols-2 gap-2 text-xs bg-white/70 p-2.5 rounded-xl border border-amber-100">
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">الرقم الجديد</span>
                                        <span
                                            class="font-mono font-black text-slate-800">{{ $agency->pending_commercial_id ?? '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] text-slate-400 font-bold">الانتهاء الجديد</span>
                                        <span
                                            class="font-mono font-black text-slate-800">{{ $fmtDate($agency->pending_cr_expiry_date) ?? '—' }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    @if ($pendingCrDoc)
                                        <a href="{{ $pendingCrDoc }}" target="_blank" rel="noopener"
                                            class="text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-xl border border-indigo-100 transition-colors">
                                            📄 معاينة الوثيقة ↗
                                        </a>
                                    @else
                                        <span class="text-[10px] text-slate-400 italic">لم يتم إرفاق ملف جديد</span>
                                    @endif

                                    <div class="flex items-center gap-2">
                                        <form action="{{ route('admin.agencies.approve-cr', $agency->id) }}" method="POST"
                                            onsubmit="return confirm('هل أنت متأكد من اعتماد بيانات السجل التجاري الجديدة؟')">
                                            @csrf
                                            <button type="submit"
                                                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold shadow-sm transition-all">
                                                اعتماد ✓
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.agencies.reject-cr', $agency->id) }}" method="POST"
                                            onsubmit="return confirm('هل تريد رفض طلب التحديث؟')">
                                            @csrf
                                            <button type="submit"
                                                class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-bold border border-rose-200/60 transition-all">
                                                رفض
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- السجل التجاري + ترخيص المزاولة --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach ($docs as $doc)
                                @php $info = $expiryInfo($doc['date']); @endphp
                                <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-black text-slate-600">{{ $doc['icon'] }}
                                            {{ $doc['label'] }}</span>

                                        @if ($doc['url'])
                                            @if ($isPdf($doc['url']))
                                                <a href="{{ $doc['url'] }}" target="_blank" rel="noopener"
                                                    class="text-[11px] font-bold text-indigo-600 hover:underline">📄 PDF</a>
                                            @else
                                                <button type="button" @click="imagePreview = @js($doc['url'])"
                                                    class="text-[11px] font-bold text-indigo-600 hover:underline">🖼️
                                                    صورة</button>
                                            @endif
                                        @else
                                            <span class="text-[10px] font-bold text-amber-600">⚠️ بدون وثيقة</span>
                                        @endif
                                    </div>

                                    <p class="font-mono text-xs font-bold text-slate-700" dir="ltr">
                                        {{ $doc['num'] ?? 'غير مسجل' }}</p>

                                    @if ($info)
                                        <div class="flex items-center justify-between gap-2 text-[10px]">
                                            <span
                                                class="font-mono font-bold {{ $info['class'] }}">{{ $fmtDate($doc['date']) }}</span>
                                            <span
                                                class="font-bold px-2 py-0.5 rounded-full border {{ $info['badge'] }}">{{ $info['text'] }}</span>
                                        </div>
                                    @else
                                        <p class="text-[10px] font-bold text-slate-400">تاريخ الانتهاء غير محدد</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        {{-- بيانات التواصل والحساب --}}
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] font-bold text-slate-500">
                            <span dir="ltr" class="font-mono text-slate-600">✉️
                                {{ $agency->email ?? 'غير محدد' }}</span>
                            <span dir="ltr" class="font-mono text-slate-600 select-all">🏦
                                {{ $agency->ibanA ? strtoupper($agency->ibanA) : 'لا يوجد IBAN' }}</span>
                            <span>🚌 {{ $agency->trips_count }} رحلة ·
                                {{ number_format($agency->trips_sum_price ?? 0, 2) }} ر.س</span>
                        </div>
                    </div>

                    {{-- ================= شريط الإجراءات ================= --}}
                    <div
                        class="px-5 py-3 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="agencyModal = {{ $agency->id }}; editMode = false"
                                class="px-3.5 py-2 bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 rounded-xl text-xs font-bold transition-all">
                                👁️ عرض
                            </button>
                            <button type="button" @click="agencyModal = {{ $agency->id }}; editMode = true"
                                class="px-3.5 py-2 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-xl text-xs font-bold transition-all">
                                ✏️ تعديل
                            </button>

                            @if ($agency->status === 'pending')
                                <form action="{{ route('admin.agencies.approve', $agency->id) }}" method="POST"
                                    onsubmit="return confirm('هل أنت متأكد من اعتماد الوكالة للانضمام؟')">
                                    @csrf
                                    <button type="submit"
                                        class="px-3.5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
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
                                    class="px-3 py-2 rounded-xl text-xs font-bold transition-all {{ $agency->status === 'blocked' ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-red-50 hover:text-red-600' }}">
                                    {{ $agency->status === 'blocked' ? '🔓 إلغاء الحظر' : '🔒 حظر' }}
                                </button>
                            </form>

                            <form action="{{ route('admin.agencies.destroy', $agency->id) }}" method="POST"
                                onsubmit="return confirm('⚠️ هل أنت متأكد من حذف هذه الوكالة نهائياً؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="حذف نهائي"
                                    class="p-2 bg-rose-50 text-rose-500 hover:bg-rose-600 hover:text-white rounded-xl text-xs transition-all">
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

        {{-- ================= الترقيم ================= --}}
        <div
            class="mt-6 p-4 bg-white rounded-2xl shadow-sm border border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-3 text-xs">
            @if ($agencies instanceof \Illuminate\Pagination\LengthAwarePaginator)
                <p class="font-medium text-slate-400">
                    عرض {{ $agencies->firstItem() ?? 0 }}-{{ $agencies->lastItem() ?? 0 }} من أصل
                    {{ $agencies->total() }} وكالة
                </p>
                <div>{{ $agencies->links() }}</div>
            @else
                <p class="font-medium text-slate-400">إجمالي الوكالات: {{ $agencies->count() }}</p>
            @endif
        </div>

        {{-- ================= نوافذ الوكالات (عرض + تعديل) ================= --}}
        @foreach ($agencies as $agency)
            @php
                $docs = $docsFor($agency);
                $mine = $openId === (int) $agency->id; // لإرجاع القيم المدخلة عند فشل التحقق
                $v = fn($name, $current) => $mine ? old($name, $current) : $current;
                $show = fn($x) => filled($x) ? $x : '—';
            @endphp

            <div x-show="agencyModal === {{ $agency->id }}" x-cloak x-transition.opacity
                class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-slate-950/50 backdrop-blur-sm"
                @click.self="agencyModal = null; editMode = false" role="dialog" aria-modal="true">
                <div
                    class="bg-white w-full max-w-3xl max-h-[90vh] rounded-3xl shadow-2xl flex flex-col overflow-hidden border border-slate-100">

                    {{-- الرأس --}}
                    <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50/80 shrink-0">
                        <div class="flex items-center gap-3">
                            {!! $logoHtml($agency) !!}
                            <div>
                                <h3 class="text-base font-black text-slate-900">{{ $agency->name }}</h3>
                                <p class="text-[11px] font-semibold text-slate-400"
                                    x-text="editMode ? 'وضع التعديل' : 'عرض بيانات الوكالة'"></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" x-show="!editMode" @click="editMode = true"
                                class="px-3 py-1.5 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700 transition">✏️
                                تعديل</button>
                            <button type="button" x-show="editMode" @click="editMode = false"
                                class="px-3 py-1.5 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold hover:bg-slate-200 transition">↩
                                رجوع للعرض</button>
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
                                        <p dir="auto" class="font-black text-slate-800 break-words">
                                            {{ $show($value) }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach ($docs as $doc)
                                @php $info = $expiryInfo($doc['date']); @endphp
                                <div class="space-y-3">
                                    <p class="text-xs font-black text-slate-500">{{ $doc['icon'] }} {{ $doc['label'] }}
                                    </p>

                                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                        <p class="text-[10px] font-bold text-slate-400 mb-0.5">الرقم</p>
                                        <p class="font-mono font-black text-slate-800" dir="ltr">
                                            {{ $show($doc['num']) }}</p>
                                    </div>

                                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                                        <p class="text-[10px] font-bold text-slate-400 mb-0.5">تاريخ الانتهاء</p>
                                        @if ($info)
                                            <p class="font-mono font-black {{ $info['class'] }}">
                                                {{ $fmtDate($doc['date']) }}
                                                <span class="text-[10px] font-bold">({{ $info['text'] }})</span>
                                            </p>
                                        @else
                                            <p class="font-black text-slate-400">—</p>
                                        @endif
                                    </div>

                                    <div>
                                        <p class="text-[10px] font-bold text-slate-400 mb-1">الوثيقة / الصورة</p>
                                        @if ($doc['url'])
                                            @if ($isPdf($doc['url']))
                                                <a href="{{ $doc['url'] }}" target="_blank" rel="noopener"
                                                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 rounded-xl text-xs font-bold text-slate-700 transition">📄
                                                    فتح الوثيقة (PDF)</a>
                                            @else
                                                <button type="button"
                                                    @click="imagePreview = @js($doc['url'])"
                                                    class="group relative block w-full">
                                                    <img src="{{ $doc['url'] }}" alt="{{ $doc['label'] }}"
                                                        class="w-full h-40 object-contain bg-slate-50 rounded-xl border border-slate-200">
                                                    <span
                                                        class="absolute inset-0 flex items-center justify-center bg-slate-900/0 group-hover:bg-slate-900/40 text-white text-xs font-bold opacity-0 group-hover:opacity-100 rounded-xl transition">🔍
                                                        تكبير</span>
                                                </button>
                                            @endif
                                        @else
                                            <p
                                                class="text-xs font-bold text-amber-600 bg-amber-50 border border-amber-100 rounded-xl px-3 py-2 w-fit">
                                                ⚠️ غير مرفوعة</p>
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
                                        <p class="font-black text-slate-800">{{ filled($value) ? $value . ' ر.س' : '—' }}
                                        </p>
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
                                <div
                                    class="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-xs font-bold space-y-1">
                                    @foreach ($errors->all() as $err)
                                        <p>• {{ $err }}</p>
                                    @endforeach
                                </div>
                            @endif

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-2">بيانات الوكالة</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="text-[10px] font-bold text-slate-400">اسم الوكالة
                                        <input type="text" name="name" value="{{ $v('name', $agency->name) }}"
                                            required class="{{ $inp }} mt-1"></label>
                                    <label class="text-[10px] font-bold text-slate-400">صاحب الوكالة / الاسم التجاري
                                        <input type="text" name="commercial_name"
                                            value="{{ $v('commercial_name', $agency->commercial_name) }}"
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="text-[10px] font-bold text-slate-400">البريد الإلكتروني
                                        <input type="email" name="email" dir="ltr"
                                            value="{{ $v('email', $agency->email) }}" required
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="text-[10px] font-bold text-slate-400">رقم الجوال
                                        <input type="text" name="phone" dir="ltr"
                                            value="{{ $v('phone', $agency->phone) }}"
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="text-[10px] font-bold text-slate-400">الآيبان (IBAN)
                                        <input type="text" name="ibanA" dir="ltr"
                                            value="{{ $v('ibanA', $agency->ibanA) }}"
                                            class="{{ $inp }} mt-1 font-mono"></label>
                                    <label class="text-[10px] font-bold text-slate-400">الحالة
                                        <select name="status" class="{{ $inp }} mt-1">
                                            @foreach ($statusLabels as $k => $l)
                                                <option value="{{ $k }}" @selected($v('status', $agency->status) === $k)>
                                                    {{ $l }}</option>
                                            @endforeach
                                        </select></label>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-3">
                                    <p class="text-xs font-black text-slate-500">📜 السجل التجاري</p>
                                    <label class="block text-[10px] font-bold text-slate-400">رقم السجل
                                        <input type="text" name="commercial_id"
                                            value="{{ $v('commercial_id', $agency->commercial_id) }}"
                                            class="{{ $inp }} mt-1 font-mono"></label>
                                    <label class="block text-[10px] font-bold text-slate-400">تاريخ الانتهاء
                                        <input type="date" name="cr_expiry_date"
                                            value="{{ $v('cr_expiry_date', $fmtDate($agency->cr_expiry_date)) }}"
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="block text-[10px] font-bold text-slate-400">وثيقة السجل (اتركه فارغاً
                                        للإبقاء على الحالية)
                                        <input type="file" name="cr_document" accept="image/*,.pdf"
                                            class="{{ $inp }} mt-1"></label>
                                    @if ($docs[0]['url'])
                                        <a href="{{ $docs[0]['url'] }}" target="_blank"
                                            class="text-[11px] font-bold text-indigo-600 hover:underline">الوثيقة الحالية
                                            ↗</a>
                                    @endif
                                </div>

                                <div class="space-y-3">
                                    <p class="text-xs font-black text-slate-500">🪪 ترخيص المزاولة</p>
                                    <label class="block text-[10px] font-bold text-slate-400">رقم الترخيص
                                        <input type="text" name="license_number"
                                            value="{{ $v('license_number', $agency->license_number) }}"
                                            class="{{ $inp }} mt-1 font-mono"></label>
                                    <label class="block text-[10px] font-bold text-slate-400">تاريخ الانتهاء
                                        <input type="date" name="license_expiry_date"
                                            value="{{ $v('license_expiry_date', $fmtDate($agency->license_expiry_date)) }}"
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="block text-[10px] font-bold text-slate-400">صورة / ملف الترخيص (اتركه
                                        فارغاً للإبقاء على الحالي)
                                        <input type="file" name="license_document" accept="image/*,.pdf"
                                            class="{{ $inp }} mt-1"></label>
                                    @if ($docs[1]['url'])
                                        <a href="{{ $docs[1]['url'] }}" target="_blank"
                                            class="text-[11px] font-bold text-indigo-600 hover:underline">الوثيقة الحالية
                                            ↗</a>
                                    @endif
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-black text-slate-500 mb-2">إعدادات العمولة (ر.س)</p>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <label class="text-[10px] font-bold text-slate-400">عمولة المسافر
                                        <input type="number" step="0.01" min="0"
                                            name="commission_per_passenger"
                                            value="{{ $v('commission_per_passenger', $agency->commission_per_passenger) }}"
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="text-[10px] font-bold text-slate-400">الحد الأدنى
                                        <input type="number" step="0.01" min="0"
                                            name="min_booking_commission"
                                            value="{{ $v('min_booking_commission', $agency->min_booking_commission) }}"
                                            class="{{ $inp }} mt-1"></label>
                                    <label class="text-[10px] font-bold text-slate-400">الحد الأعلى
                                        <input type="number" step="0.01" min="0"
                                            name="max_booking_commission"
                                            value="{{ $v('max_booking_commission', $agency->max_booking_commission) }}"
                                            class="{{ $inp }} mt-1"></label>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center justify-between gap-3 p-5 border-t border-slate-100 bg-slate-50/80 shrink-0">
                            <button type="button" @click="editMode = false"
                                class="px-5 py-2.5 bg-white text-slate-600 border border-slate-200 rounded-xl text-xs font-bold hover:bg-slate-100 transition">إلغاء</button>
                            <button type="submit"
                                class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-bold shadow-sm hover:bg-indigo-700 transition">💾
                                حفظ التعديلات</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        {{-- ================= معاينة الصور بحجم كامل ================= --}}
        <div x-show="imagePreview" x-cloak x-transition.opacity
            class="fixed inset-0 z-[70] bg-slate-950/85 flex items-center justify-center p-4"
            @click="imagePreview = null">
            <button type="button" @click="imagePreview = null"
                class="absolute top-5 left-5 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white text-xl font-bold transition">✕</button>
            <img :src="imagePreview" alt="معاينة" class="max-w-full max-h-full rounded-xl shadow-2xl object-contain"
                @click.stop>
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