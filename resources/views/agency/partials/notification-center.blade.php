@php
    $lv = [
        'danger'  => ['bg-rose-50 border-rose-100',       'text-rose-700',    'bg-rose-500',    'عاجل'],
        'warning' => ['bg-amber-50 border-amber-100',     'text-amber-700',   'bg-amber-500',   'تنبيه'],
        'info'    => ['bg-indigo-50 border-indigo-100',   'text-indigo-700',  'bg-indigo-500',  'معلومة'],
        'success' => ['bg-emerald-50 border-emerald-100', 'text-emerald-700', 'bg-emerald-500', 'جيد'],
    ];
    $counts     = collect($alerts)->countBy('level');
    $actionable = ($counts['danger'] ?? 0) + ($counts['warning'] ?? 0);
@endphp

<section class="card overflow-hidden" x-data="{ tab: 'alerts', level: 'all' }">

    <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-slate-900 text-white flex items-center justify-center text-xl relative">
                🔔
                @if ($actionable > 0)
                    <span class="absolute -top-1 -left-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center">{{ $actionable }}</span>
                @endif
            </div>
            <div>
                <h2 class="text-base font-black text-slate-800">مركز التنبيهات والإجراءات</h2>
                <p class="text-[11px] font-bold text-slate-400">
                    {{ $actionable ? "عندك {$actionable} أمر يحتاج متابعة" : 'كل شي تمام، ما في شي يحتاج إجراء' }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-1.5 bg-slate-100 p-1.5 rounded-2xl text-xs font-black">
            @foreach ([['alerts', 'تحتاج إجراء', $actionable], ['activity', 'آخر النشاطات', 0]] as [$k, $label, $badge])
                <button type="button" @click="tab = '{{ $k }}'"
                        :class="tab === '{{ $k }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                        class="px-3.5 py-2 rounded-xl transition-all flex items-center gap-1.5">
                    <span>{{ $label }}</span>
                    @if ($badge > 0)
                        <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-rose-500 text-white">{{ $badge }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    <div class="max-h-[440px] overflow-y-auto soft-scroll">

        <div x-show="tab === 'alerts'" class="p-5 sm:p-6 space-y-3">
            @if (count($alerts))
                <div class="flex flex-wrap gap-2 mb-1">
                    <button type="button" @click="level = 'all'"
                            :class="level === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'"
                            class="pill !border-0 cursor-pointer">الكل ({{ count($alerts) }})</button>
                    @foreach ($lv as $key => [$bg, $text, $dot, $label])
                        @if (($counts[$key] ?? 0) > 0)
                            <button type="button" @click="level = '{{ $key }}'"
                                    :class="level === '{{ $key }}' ? 'ring-2 ring-slate-900/20' : ''"
                                    class="pill cursor-pointer {{ $bg }} {{ $text }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>{{ $label }} ({{ $counts[$key] }})
                            </button>
                        @endif
                    @endforeach
                </div>

                @foreach ($alerts as $a)
                    @php [$bg, $text, $dot] = $lv[$a['level']]; @endphp
                    <div x-show="level === 'all' || level === '{{ $a['level'] }}'"
                         class="flex items-start gap-3 p-4 rounded-2xl border {{ $bg }}">
                        <span class="text-xl shrink-0 mt-0.5">{{ $a['icon'] }}</span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="text-sm font-black {{ $text }}">{{ $a['title'] }}</p>
                                @if ($a['count'] > 0)
                                    <span class="text-[10px] font-black px-2 py-0.5 rounded-md bg-white/70 {{ $text }}">{{ $a['count'] }}</span>
                                @endif
                            </div>
                            <p class="text-[11px] font-bold text-slate-600 mt-0.5 leading-relaxed">{{ $a['text'] }}</p>
                        </div>

                        @if ($a['url'])
                            <a href="{{ $a['url'] }}" class="btn !py-2 !px-3 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-none shrink-0">{{ $a['cta'] ?? 'فتح' }}</a>
                        @elseif ($a['action'])
                            <button type="button" @click="{{ $a['action'] }}" class="btn !py-2 !px-3 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-none shrink-0">{{ $a['cta'] ?? 'فتح' }}</button>
                        @endif
                    </div>
                @endforeach
            @else
                <div class="py-12 text-center">
                    <p class="text-4xl mb-2">✅</p>
                    <p class="text-sm font-black text-slate-500">ما في شي يحتاج إجراء حالياً</p>
                </div>
            @endif
        </div>

        <div x-show="tab === 'activity'" x-cloak class="p-5 sm:p-6">
            <ol class="relative border-r-2 border-slate-100 pr-5 space-y-5">
                @forelse ($recentActivity as $log)
                    <li class="relative">
                        <span class="absolute -right-[27px] top-1 w-3 h-3 rounded-full bg-slate-300 border-2 border-white"></span>
                        <p class="text-xs font-bold text-slate-700 leading-relaxed">{{ $log->description }}</p>
                        <p class="text-[10px] font-bold text-slate-400 mt-1">{{ $log->operator_name }} • {{ $log->created_at->diffForHumans() }}</p>
                    </li>
                @empty
                    <li class="py-10 text-center text-sm font-black text-slate-400 list-none">لا توجد نشاطات بعد</li>
                @endforelse
            </ol>
        </div>
    </div>
</section>