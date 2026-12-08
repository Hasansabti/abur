@php
    $urgent = $notifications->where('action_required', true)->count();
    $lv = [
        'danger'  => ['border-rose-400 bg-rose-50/60',     'bg-rose-100'],
        'warning' => ['border-amber-400 bg-amber-50/60',   'bg-amber-100'],
        'success' => ['border-emerald-400',                'bg-emerald-100'],
        'info'    => ['border-sky-400',                    'bg-sky-100'],
    ];
@endphp

<section class="mb-6 bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden"
    x-data="{ nOpen: true, nFilter: 'all' }">

    <div class="px-5 py-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 cursor-pointer"
        @click="nOpen = !nOpen">
        <div class="flex items-center gap-2">
            <span class="text-lg">🔔</span>
            <h2 class="text-sm font-black text-slate-900">الإشعارات</h2>
            @if ($urgent)
                <span class="text-[10px] font-black bg-rose-100 text-rose-700 px-2.5 py-1 rounded-full animate-pulse">
                    {{ $urgent }} تحتاج إجراء
                </span>
            @endif
        </div>
        <div class="flex gap-1.5" @click.stop>
            <button type="button" @click="nFilter = 'all'"
                :class="nFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'"
                class="px-3 py-1.5 rounded-full text-[11px] font-bold transition">الكل ({{ $notifications->count() }})</button>
            <button type="button" @click="nFilter = 'todo'"
                :class="nFilter === 'todo' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600'"
                class="px-3 py-1.5 rounded-full text-[11px] font-bold transition">تحتاج إجراء</button>
        </div>
    </div>

    <div x-show="nOpen" x-transition class="max-h-[420px] overflow-y-auto divide-y divide-slate-100">
        @forelse ($notifications as $nt)
            <article class="flex gap-3 p-4 border-r-4 {{ $lv[$nt['level']][0] ?? '' }}"
                x-show="nFilter === 'all' || {{ $nt['action_required'] ? 'true' : 'false' }}">

                <div class="w-10 h-10 shrink-0 rounded-xl flex items-center justify-center text-lg {{ $lv[$nt['level']][1] ?? 'bg-slate-100' }}">
                    {{ $nt['icon'] }}
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-baseline justify-between gap-2">
                        <h4 class="text-[13px] font-black text-slate-900">{{ $nt['title'] }}</h4>
                        <time class="text-[10px] font-semibold text-slate-400 whitespace-nowrap">
                            {{ $nt['at']->locale('ar')->diffForHumans() }}
                        </time>
                    </div>
                    <p class="text-xs font-semibold text-slate-600 mt-1 leading-relaxed">{{ $nt['body'] }}</p>

                    @if (!empty($nt['actions']))
                        <div class="flex flex-wrap gap-2 mt-3">
                            @foreach ($nt['actions'] as $a)
                                @php
                                    $btn = 'px-4 py-2 rounded-xl text-xs font-black transition active:scale-95 ' .
                                        (($a['style'] ?? 'ghost') === 'primary'
                                            ? 'bg-sky-600 hover:bg-sky-700 text-white shadow-sm shadow-sky-600/20'
                                            : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-200');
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
            <div class="py-10 text-center text-xs font-bold text-slate-400">✨ ما عندك إشعارات حالياً</div>
        @endforelse
    </div>
</section>