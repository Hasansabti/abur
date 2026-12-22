@php
    $urgent = $notifications->where('action_required', true)->count();
    $ntIcons = [
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21h4"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'alert' => '<path d="M10.3 4 2 18a2 2 0 0 0 1.7 3h16.6a2 2 0 0 0 1.7-3L13.7 4a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'id' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.5-1.5 5.5-1.5 6 0M15 10h3M15 14h3"/>',
        'ticket' => '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/>',
        'wallet' => '<path d="M20 8V6a2 2 0 0 0-2-2H5a2 2 0 0 0 0 4h15v12H5a2 2 0 0 1-2-2V6"/><path d="M16 14h.01"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9z"/>',
        'bus' => '<rect x="4" y="3" width="16" height="15" rx="3"/><path d="M4 11h16M8 18v3M16 18v3"/>',
        'plane' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 4a4 4 0 0 1 0 8M22 21a7 7 0 0 0-4-6.3"/>',
        'edit' => '<path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    ];
    // تحويل الإيموجي القادم مع الإشعار إلى أيقونة
    $ntMap = [
        '🔔' => 'bell', '✅' => 'check', '❌' => 'x', '⚠' => 'alert', '⏳' => 'clock',
        '🆔' => 'id', '🪪' => 'id', '🎫' => 'ticket', '🎟' => 'ticket', '💰' => 'wallet',
        '💳' => 'wallet', '⭐' => 'star', '🚌' => 'bus', '✈' => 'plane', '👥' => 'users',
        '👨‍👩‍👧‍👦' => 'users', '✏' => 'edit', '📝' => 'edit',
    ];
    $ntByLevel = ['danger' => 'alert', 'warning' => 'alert', 'success' => 'check', 'info' => 'bell'];
    $ntSvg = fn($name) => '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ntIcons[$name] . '</svg>';
    // إزالة أي إيموجي داخل النصوص
    $ntClean = fn($text) => trim(preg_replace('/[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', '', (string) $text));
    $lv = [
        'danger'  => ['border-rose-400 bg-rose-50/50',   'bg-rose-100 text-rose-600'],
        'warning' => ['border-amber-400 bg-amber-50/50', 'bg-amber-100 text-amber-600'],
        'success' => ['border-emerald-400',              'bg-emerald-100 text-emerald-600'],
        'info'    => ['border-sky-300',                  'bg-sky-100 text-sky-600'],
    ];
@endphp

<section class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden"
    x-data="{ nOpen: window.innerWidth >= 1024 || {{ $urgent ? 'true' : 'false' }} }">

    <button type="button" @click="nOpen = !nOpen"
        class="w-full px-4 py-3.5 flex items-center justify-between gap-2 text-right">
        <span class="flex items-center gap-2">
            <span class="text-slate-700">{!! $ntSvg('bell') !!}</span>
            <span class="text-sm font-black text-slate-900">الإشعارات</span>
            @if ($notifications->count())
                <span class="min-w-[20px] h-5 px-1.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-black flex items-center justify-center">
                    {{ $notifications->count() }}
                </span>
            @endif
            @if ($urgent)
                <span class="text-[10px] font-black bg-rose-100 text-rose-700 px-2 py-0.5 rounded-full animate-pulse">
                    {{ $urgent }} مطلوب
                </span>
            @endif
        </span>
        <svg class="w-4 h-4 text-slate-400 transition-transform" :class="nOpen ? 'rotate-180' : ''"
            fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <div x-show="nOpen" x-transition x-cloak
        class="border-t border-slate-100 max-h-[340px] overflow-y-auto divide-y divide-slate-100">

        @forelse ($notifications as $nt)
            <article class="flex gap-2.5 p-3 border-r-[3px] {{ $lv[$nt['level']][0] ?? '' }}">
                <div class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-sm {{ $lv[$nt['level']][1] ?? 'bg-slate-100 text-slate-600' }}">
                    {!! $ntSvg($ntMap[str_replace("\u{FE0F}", '', trim($nt['icon'] ?? ''))] ?? ($ntByLevel[$nt['level']] ?? 'bell')) !!}
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="text-xs font-black text-slate-900 leading-snug">{{ $ntClean($nt['title']) }}</h4>
                        <time class="text-[10px] font-semibold text-slate-400 whitespace-nowrap">
                            {{ $nt['at']->locale('ar')->diffForHumans(null, true, true) }}
                        </time>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-600 mt-0.5 leading-relaxed">{{ $ntClean($nt['body']) }}</p>

                    @if (!empty($nt['actions']))
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach ($nt['actions'] as $a)
                                @php
                                    $btn = 'px-3 py-1.5 rounded-lg text-[11px] font-black transition active:scale-95 ' .
                                        (($a['style'] ?? 'ghost') === 'primary'
                                            ? 'bg-sky-600 hover:bg-sky-700 text-white'
                                            : 'bg-white hover:bg-slate-100 text-slate-600 border border-slate-200');
                                    $m = $a['method'] ?? 'get';
                                @endphp

                                @if ($m === 'post')
                                    <form method="POST" action="{{ $a['url'] }}"
                                        @if (!empty($a['confirm'])) onsubmit="return confirm('{{ $a['confirm'] }}')" @endif>
                                        @csrf
                                        <button class="{{ $btn }}">{{ $ntClean($a['label']) }}</button>
                                    </form>
                                @elseif ($m === 'upload')
                                    <form method="POST" action="{{ $a['url'] }}" enctype="multipart/form-data">
                                        @csrf
                                        <label class="{{ $btn }} cursor-pointer inline-block">
                                            {{ $ntClean($a['label']) }}
                                            <input type="file" name="{{ $a['field'] }}" accept="image/*" class="hidden"
                                                onchange="this.form.submit()">
                                        </label>
                                    </form>
                                @elseif ($m === 'alpine')
                                    <button type="button" @click="{{ $a['click'] }}" class="{{ $btn }}">{{ $ntClean($a['label']) }}</button>
                                @else
                                    <a href="{{ $a['url'] }}" class="{{ $btn }}">{{ $ntClean($a['label']) }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="py-8 text-center text-[11px] font-bold text-slate-400">ما عندك إشعارات حالياً</div>
        @endforelse
    </div>
</section>