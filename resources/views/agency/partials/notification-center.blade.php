@php
    $lv = [
        'danger'  => ['bg-rose-50 border-rose-100',       'text-rose-700',    'bg-rose-500',    'عاجل'],
        'warning' => ['bg-amber-50 border-amber-100',     'text-amber-700',   'bg-amber-500',   'تنبيه'],
        'info'    => ['bg-indigo-50 border-indigo-100',   'text-indigo-700',  'bg-indigo-500',  'معلومة'],
        'success' => ['bg-emerald-50 border-emerald-100', 'text-emerald-700', 'bg-emerald-500', 'جيد'],
    ];
    $counts     = collect($alerts)->countBy('level');
    $actionable = ($counts['danger'] ?? 0) + ($counts['warning'] ?? 0);
    $badgeColor = ($counts['danger'] ?? 0) > 0 ? 'bg-rose-500' : 'bg-amber-500';
@endphp

<div class="relative" x-data="{ open: false, tab: 'alerts', level: 'all' }"
     @click.outside="open = false" @keydown.escape.window="open = false">

    {{-- زر الجرس --}}
    <button type="button" @click="open = !open"
            :class="open ? 'bg-slate-200' : 'bg-slate-100 hover:bg-slate-200'"
            class="btn relative text-slate-700 border border-slate-200 shadow-none !px-4">
        <span class="text-base">🔔</span>
        <span>التنبيهات</span>
        @if ($actionable > 0)
            <span class="min-w-[18px] h-[18px] px-1 rounded-full {{ $badgeColor }} text-white text-[10px] font-black flex items-center justify-center">{{ $actionable }}</span>
        @endif
    </button>

    {{-- القائمة المنسدلة --}}
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
         class="fixed inset-x-4 top-24 sm:absolute sm:inset-x-auto sm:top-full sm:left-0 sm:mt-2 sm:w-[22rem] z-50 bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden">

        {{-- تبويبات صغيرة --}}
        <div class="flex items-center gap-1 p-2 border-b border-slate-100 bg-slate-50/70 text-[11px] font-black">
            <button type="button" @click="tab = 'alerts'"
                    :class="tab === 'alerts' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'"
                    class="px-3 py-1.5 rounded-lg transition-all">تحتاج إجراء ({{ count($alerts) }})</button>
            <button type="button" @click="tab = 'activity'"
                    :class="tab === 'activity' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500'"
                    class="px-3 py-1.5 rounded-lg transition-all">آخر النشاطات</button>
        </div>

        <div class="max-h-80 overflow-y-auto soft-scroll">

            {{-- ═════ التنبيهات ═════ --}}
            <div x-show="tab === 'alerts'" class="p-2.5 space-y-1.5">
                @if (count($alerts))
                    <div class="flex flex-wrap gap-1.5 pb-1">
                        <button type="button" @click="level = 'all'"
                                :class="level === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'"
                                class="pill !border-0 cursor-pointer">الكل</button>
                        @foreach ($lv as $key => [$bg, $text, $dot, $label])
                            @if (($counts[$key] ?? 0) > 0)
                                <button type="button" @click="level = '{{ $key }}'"
                                        :class="level === '{{ $key }}' ? 'ring-2 ring-slate-900/20' : ''"
                                        class="pill cursor-pointer {{ $bg }} {{ $text }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $dot }}"></span>{{ $label }} {{ $counts[$key] }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    @foreach ($alerts as $a)
                        @php
                            [$bg, $text, $dot] = $lv[$a['level']];
                            $rowClass = "flex items-center gap-2.5 px-3 py-2.5 rounded-xl border w-full text-right transition-colors hover:brightness-95 {$bg}";
                        @endphp

                        <div x-show="level === 'all' || level === '{{ $a['level'] }}'">
                            @if ($a['url'])
                                <a href="{{ $a['url'] }}" class="{{ $rowClass }}">
                            @elseif ($a['action'])
                                <button type="button" @click="open = false; {{ $a['action'] }}" class="{{ $rowClass }}">
                            @else
                                <div class="{{ $rowClass }}">
                            @endif

                                <span class="text-base shrink-0">{{ $a['icon'] }}</span>
                                <span class="flex-1 min-w-0">
                                    <span class="flex items-center gap-1.5">
                                        <span class="text-xs font-black {{ $text }} truncate">{{ $a['title'] }}</span>
                                        @if ($a['count'] > 0)
                                            <span class="text-[10px] font-black px-1.5 rounded bg-white/70 {{ $text }}">{{ $a['count'] }}</span>
                                        @endif
                                    </span>
                                    <span class="block text-[10px] font-bold text-slate-500 line-clamp-1">{{ $a['text'] }}</span>
                                </span>
                                @if ($a['url'] || $a['action'])
                                    <span class="text-slate-400 text-xs shrink-0">‹</span>
                                @endif

                            @if ($a['url'])
                                </a>
                            @elseif ($a['action'])
                                </button>
                            @else
                                </div>
                            @endif
                        </div>
                    @endforeach
                @else
                    <div class="py-8 text-center">
                        <p class="text-3xl mb-1">✅</p>
                        <p class="text-xs font-black text-slate-500">ما في شي يحتاج إجراء</p>
                    </div>
                @endif
            </div>

            {{-- ═════ آخر النشاطات ═════ --}}
            <div x-show="tab === 'activity'" x-cloak class="p-3 space-y-3">
                @forelse ($recentActivity->take(6) as $log)
                    <div class="border-r-2 border-slate-200 pr-3">
                        <p class="text-[11px] font-bold text-slate-700 leading-relaxed line-clamp-2">{{ $log->description }}</p>
                        <p class="text-[10px] font-bold text-slate-400 mt-0.5">{{ $log->operator_name }} • {{ $log->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs font-black text-slate-400">لا توجد نشاطات بعد</p>
                @endforelse
            </div>
        </div>
    </div>