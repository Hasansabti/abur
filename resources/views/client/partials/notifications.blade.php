@php
    // إزالة أي إيموجي داخل النصوص
    $ntClean = fn($text) => trim(preg_replace('/[\x{1F000}-\x{1FAFF}\x{2300}-\x{23FF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]/u', '', (string) $text));
    $dots = ['danger' => 'bg-rose-500', 'warning' => 'bg-amber-500', 'success' => 'bg-emerald-500', 'info' => 'bg-blue-500'];
@endphp

<section x-data="{
    // روابط نفس الصفحة: نقفل النافذة ونفتح المطلوب
    go(e, isCompanion) {
        const url = new URL(e.currentTarget.href, location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname) return;
        const target = url.hash ? document.getElementById(url.hash.slice(1)) : null;
        if (!target && !isCompanion) return;
        e.preventDefault();
        this.showNotifications = false;
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'center' });
        else this.showCompanions = true;
    }
}">
    <header class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-900">الإشعارات</h3>
        <span class="text-xs text-slate-400">{{ $notifications->count() }}</span>
    </header>

    <div class="divide-y divide-slate-100">
        @forelse ($notifications as $nt)
            @php $isCompanion = str_contains(($nt['title'] ?? '') . ($nt['body'] ?? ''), 'مرافق'); @endphp
            <article class="flex gap-3 px-4 py-3 transition-colors hover:bg-slate-50">
                <span class="mt-1.5 w-2 h-2 shrink-0 rounded-full {{ $dots[$nt['level']] ?? 'bg-slate-300' }}"></span>

                <div class="flex-1 min-w-0" x-data="{ more: false }">
                    <h4 class="text-sm font-bold text-slate-900 leading-snug">{{ $ntClean($nt['title']) }}</h4>
                    <p @click="more = !more" :class="more ? '' : 'line-clamp-2'"
                        class="mt-1 text-xs text-slate-500 leading-relaxed cursor-pointer line-clamp-2">{{ $ntClean($nt['body']) }}</p>

                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
                        <time class="text-[11px] text-slate-400">{{ $nt['at']->locale('ar')->diffForHumans() }}</time>

                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($nt['actions'] ?? [] as $a)
                                @php
                                    $btn = 'inline-block px-3 py-1.5 rounded-lg text-xs font-bold cursor-pointer transition active:scale-95 ' .
                                        (($a['style'] ?? 'ghost') === 'primary'
                                            ? 'bg-blue-600 hover:bg-blue-700 text-white'
                                            : 'text-slate-600 hover:bg-slate-100');
                                    $m = $a['method'] ?? 'get';
                                @endphp

                                @php
                                    // أي زر يخص المرافقين يفتح نافذتهم مباشرة
                                    $openCompanions = !in_array($m, ['post', 'upload'], true) && (
                                        str_contains($a['label'] ?? '', 'مرافق') ||
                                        str_contains(strtolower(($a['url'] ?? '') . ($a['click'] ?? '')), 'companion')
                                    );
                                @endphp

                                @if ($openCompanions)
                                    <button type="button" @click="showNotifications = false; showCompanions = true"
                                        class="{{ $btn }}">{{ $ntClean($a['label']) }}</button>
                                @elseif ($m === 'post')
                                    <form method="POST" action="{{ $a['url'] }}"
                                        @if (!empty($a['confirm'])) onsubmit="return confirm(@js($a['confirm']))" @endif>
                                        @csrf
                                        <button class="{{ $btn }}">{{ $ntClean($a['label']) }}</button>
                                    </form>
                                @elseif ($m === 'upload')
                                    <form method="POST" action="{{ $a['url'] }}" enctype="multipart/form-data">
                                        @csrf
                                        <label class="{{ $btn }}">
                                            {{ $ntClean($a['label']) }}
                                            <input type="file" name="{{ $a['field'] }}" accept="image/*" class="hidden"
                                                onchange="this.form.submit()">
                                        </label>
                                    </form>
                                @elseif ($m === 'alpine')
                                    <button type="button" @click="{{ $a['click'] }}; showNotifications = false"
                                        class="{{ $btn }}">{{ $ntClean($a['label']) }}</button>
                                @else
                                    <a href="{{ $a['url'] }}" @click="go($event, {{ $isCompanion ? 'true' : 'false' }})"
                                        class="{{ $btn }}">{{ $ntClean($a['label']) }}</a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <p class="py-8 text-center text-xs text-slate-400">ما عندك إشعارات حالياً</p>
        @endforelse
    </div>
</section>