@php
    $urgent = $notifications->where('action_required', true)->count();
    $lv = [
        'danger'  => ['border-rose-400 bg-rose-50/50',   'bg-rose-100'],
        'warning' => ['border-amber-400 bg-amber-50/50', 'bg-amber-100'],
        'success' => ['border-emerald-400',              'bg-emerald-100'],
        'info'    => ['border-sky-300',                  'bg-sky-100'],
    ];
@endphp

<section class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden"
    x-data="{ nOpen: window.innerWidth >= 1024 || {{ $urgent ? 'true' : 'false' }} }">

    <button type="button" @click="nOpen = !nOpen"
        class="w-full px-4 py-3.5 flex items-center justify-between gap-2 text-right">
        <span class="flex items-center gap-2">
            <span>🔔</span>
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
                <div class="w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-sm {{ $lv[$nt['level']][1] ?? 'bg-slate-100' }}">
                    {{ $nt['icon'] }}
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="text-xs font-black text-slate-900 leading-snug">{{ $nt['title'] }}</h4>
                        <time class="text-[10px] font-semibold text-slate-400 whitespace-nowrap">
                            {{ $nt['at']->locale('ar')->diffForHumans(null, true, true) }}
                        </time>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-600 mt-0.5 leading-relaxed">{{ $nt['body'] }}</p>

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
                                        <button class="{{ $btn }}">{{ $a['label'] }}</button>
                                    </form>
                                @elseif ($m === 'upload')
                                    <form method="POST" action="{{ $a['url'] }}" enctype="multipart/form-data">
                                        @csrf
                                        <label class="{{ $btn }} cursor-pointer inline-block">
                                            {{ $a['label'] }}
                                            <input type="file" name="{{ $a['field'] }}" accept="image/*" class="hidden"
                                                onchange="this.form.submit()">
                                        </label>
                                    </form>
                                @elseif ($m === 'alpine')
                                    <button type="button" @click="{{ $a['click'] }}" class="{{ $btn }}">{{ $a['label'] }}</button>
                                @else
                                    <a href="{{ $a['url'] }}" class="{{ $btn }}">{{ $a['label'] }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="py-8 text-center text-[11px] font-bold text-slate-400">✨ ما عندك إشعارات حالياً</div>
        @endforelse
    </div>
</section>