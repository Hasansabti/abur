@extends('layouts.admin')

@section('content')
    <style>[x-cloak] { display: none !important; }</style>

    <div class="mx-auto max-w-6xl px-3 py-4 sm:px-4 sm:py-6" x-data="{
            user: null, open: false, zoom: false, rotate: 0, imgReady: false,
            confirmReject: false, sending: '', loading: false, ctrl: null,
            filter: @js((string) request('filter')),

            rows() { return [...this.$refs.results.querySelectorAll('[data-user]')] },
            index() { return this.rows().findIndex(el => JSON.parse(el.dataset.user).id === this.user?.id) },
            show(data) {
                if (this.sending) return;
                if (this.user?.image !== data.image) this.imgReady = false;
                this.user = data; this.rotate = 0; this.confirmReject = false; this.open = true;
                this.$nextTick(() => this.$refs.close.focus());
            },
            go(step) {
                const row = this.rows()[this.index() + step];
                if (row) this.show(JSON.parse(row.dataset.user));
            },
            close() { if (!this.sending) { this.open = false; this.zoom = false } },
            esc() {
                if (this.zoom) this.zoom = false;
                else if (this.confirmReject) this.confirmReject = false;
                else this.close();
            },

            async load(page = 1) {
                const params = new URLSearchParams(new FormData(this.$refs.search));
                params.set('filter', this.filter);
                if (page > 1) params.set('page', page);
                const url = location.pathname + '?' + params;

                this.ctrl?.abort();
                const ctrl = this.ctrl = new AbortController();
                this.loading = true;
                try {
                    const res = await fetch(url, { signal: ctrl.signal });
                    if (!res.ok) throw new Error(res.status);
                    const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                    this.$refs.results.innerHTML = doc.querySelector('[x-ref=results]').innerHTML;
                    this.$refs.count.textContent = doc.querySelector('[x-ref=count]').textContent;
                    history.replaceState(null, '', url);
                    this.loading = false;
                } catch (e) {
                    if (e.name !== 'AbortError') location.href = url;
                }
            },
            paginate(e) {
                const link = e.target.closest('[data-pages] a');
                if (!link) return;
                e.preventDefault();
                this.load(Number(new URL(link.href).searchParams.get('page') || 1));
            }
        }"
        x-effect="document.body.classList.toggle('overflow-hidden', open)"
        @pageshow.window="sending = ''"
        @keydown.escape.window="open && esc()"
        @keydown.arrow-left.window="open && go(1)"
        @keydown.arrow-right.window="open && go(-1)">

        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-black text-slate-900">توثيق الهويات</h1>
                <p class="text-xs text-slate-500">راجع صور الهوية واعتمدها أو ارفضها.</p>
            </div>
            <span class="rounded-full bg-blue-50 px-4 py-1.5 text-sm font-bold text-blue-700">طلبات معلقة: <span x-ref="count">{{ $users->total() }}</span></span>
        </header>

        @if (session('success'))
            <div role="status" x-data="{ on: true }" x-init="setTimeout(() => on = false, 4000)" x-show="on" x-transition.duration.300ms
                class="mb-4 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <form method="GET" x-ref="search" @submit.prevent="load()" class="flex flex-col gap-2 border-b border-slate-100 p-3 sm:flex-row">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="الاسم، رقم الهوية، الجوال أو البريد"
                    @input.debounce.400ms="load()"
                    class="h-11 w-full min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 text-base text-slate-900 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 sm:text-sm">
                <input type="hidden" name="filter" :value="filter" value="{{ request('filter') }}">
                <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100 p-1">
                    @foreach (['' => 'الكل', 'with_photo' => 'مع صورة', 'without_photo' => 'بدون صورة'] as $value => $text)
                        <button type="button" @click="filter = '{{ $value }}'; load()" :aria-pressed="filter === '{{ $value }}'"
                            :class="filter === '{{ $value }}' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                            class="h-9 whitespace-nowrap rounded-lg px-3 text-xs font-bold transition">{{ $text }}</button>
                    @endforeach
                </div>
            </form>

            <div class="h-0.5" :class="loading && 'animate-pulse bg-blue-500'"></div>

            <div x-ref="results" @click="paginate($event)" :class="loading && 'pointer-events-none opacity-50'" class="transition-opacity">
                <ul class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        <li data-user="{{ json_encode([
                                'id' => $u->id,
                                'name' => $u->name ?? $u->user_name,
                                'national_id' => $u->national_id,
                                'phone' => $u->phone,
                                'email' => $u->email,
                                'image' => $u->id_image ? route('admin.user_id_image', $u->id) : '',
                            ]) }}"
                            @click="show(JSON.parse($el.dataset.user))"
                            class="flex cursor-pointer flex-wrap items-center gap-3 px-4 py-3 transition hover:bg-blue-50/50">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 font-black text-blue-700">{{ mb_substr($u->name ?? $u->user_name, 0, 1) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-900">{{ $u->name ?? $u->user_name }}</p>
                                <p class="text-xs text-slate-500">{{ $u->national_id ?? 'لا يوجد رقم هوية' }}</p>
                            </div>
                            <span class="hidden text-xs text-slate-400 sm:block">{{ $u->created_at?->format('Y/m/d') }}</span>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $u->id_image ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                {{ $u->id_image ? 'مع صورة' : 'بدون صورة' }}
                            </span>
                            <button type="button" class="h-9 rounded-lg border border-blue-200 px-4 text-xs font-bold text-blue-600 transition hover:bg-blue-600 hover:text-white active:scale-95">مراجعة</button>
                        </li>
                    @empty
                        <li class="px-4 py-14 text-center text-sm font-bold text-slate-500">لا توجد طلبات توثيق مطابقة.</li>
                    @endforelse
                </ul>
                @if ($users->hasPages())
                    <div data-pages class="border-t border-slate-100 p-3">{{ $users->links() }}</div>
                @endif
            </div>
        </div>

        {{-- نافذة المراجعة --}}
        <div x-show="open" x-cloak x-transition.opacity.duration.200ms
            class="fixed inset-0 z-[999] flex items-end justify-center bg-slate-900/70 backdrop-blur-sm sm:items-center sm:p-4" @click.self="close()">
            <div role="dialog" aria-modal="true" class="grid max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-t-2xl bg-white sm:rounded-2xl md:grid-cols-[1.4fr_1fr]">
                <div class="relative flex min-h-64 items-center justify-center overflow-hidden bg-slate-100 p-3">
                    <span x-show="user?.image && !imgReady" class="absolute h-8 w-8 animate-spin rounded-full border-4 border-blue-200 border-t-blue-600"></span>
                    <img x-show="user?.image && imgReady" :src="user?.image || null" alt="صورة الهوية"
                        x-on:load="imgReady = true" x-on:error="imgReady = true" @click="zoom = true"
                        :style="`transform: rotate(${rotate}deg) scale(${rotate % 180 ? 0.65 : 1})`"
                        class="max-h-[50vh] w-full cursor-zoom-in rounded-xl object-contain transition-transform duration-300">
                    <p x-show="!user?.image" class="text-sm font-bold text-slate-400">لا توجد صورة هوية</p>
                    <button type="button" x-show="user?.image" @click="rotate += 90"
                        class="absolute bottom-3 left-3 rounded-lg bg-white/90 px-3 py-1.5 text-xs font-bold text-slate-700 shadow">تدوير ↻</button>
                </div>

                <div class="flex flex-col gap-3 p-5">
                    <h2 class="text-lg font-black text-slate-900" x-text="user?.name"></h2>
                    <dl class="space-y-2 text-sm">
                        <div><dt class="text-xs text-slate-400">رقم الهوية / الإقامة</dt><dd class="font-bold text-slate-900" x-text="user?.national_id || '—'"></dd></div>
                        <div><dt class="text-xs text-slate-400">الجوال</dt><dd class="font-bold text-slate-900" x-text="user?.phone || '—'"></dd></div>
                        <div><dt class="text-xs text-slate-400">البريد</dt><dd class="break-all font-bold text-slate-900" x-text="user?.email || '—'"></dd></div>
                    </dl>

                    <div class="mt-auto space-y-2 pt-3">
                        <div x-show="!confirmReject" class="grid grid-cols-2 gap-2">
                            <form :action="'/admin/users/verify/' + user?.id" method="POST" @submit="sending ? $event.preventDefault() : sending = 'verify'">
                                @csrf
                                <button type="submit" :disabled="sending !== ''" class="h-11 w-full rounded-xl bg-blue-600 text-sm font-bold text-white transition hover:bg-blue-700 active:scale-95 disabled:opacity-60"
                                    x-text="sending === 'verify' ? 'جاري الاعتماد...' : 'اعتماد'">اعتماد</button>
                            </form>
                            <button type="button" @click="confirmReject = true" :disabled="sending !== ''" class="h-11 rounded-xl border border-rose-200 text-sm font-bold text-rose-600 transition hover:bg-rose-50 active:scale-95">رفض</button>
                        </div>

                        <div x-show="confirmReject" x-cloak x-transition class="rounded-xl bg-rose-50 p-3">
                            <p class="mb-2 text-sm font-bold text-rose-800">متأكد من رفض توثيق هذه الهوية؟</p>
                            <div class="grid grid-cols-2 gap-2">
                                <form :action="'/admin/users/reject/' + user?.id" method="POST" @submit="sending ? $event.preventDefault() : sending = 'reject'">
                                    @csrf
                                    <button type="submit" :disabled="sending !== ''" class="h-10 w-full rounded-lg bg-rose-600 text-sm font-bold text-white disabled:opacity-60"
                                        x-text="sending === 'reject' ? 'جاري الرفض...' : 'نعم، ارفض'">نعم، ارفض</button>
                                </form>
                                <button type="button" @click="confirmReject = false" :disabled="sending !== ''" class="h-10 rounded-lg bg-white text-sm font-bold text-slate-600">تراجع</button>
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="go(-1)" :disabled="!open || index() <= 0" class="h-10 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 disabled:opacity-40">السابق</button>
                            <button type="button" x-ref="close" @click="close()" class="h-10 rounded-xl text-xs font-bold text-slate-500 hover:bg-slate-100">إغلاق</button>
                            <button type="button" @click="go(1)" :disabled="!open || index() >= rows().length - 1" class="h-10 rounded-xl bg-slate-100 text-xs font-bold text-slate-700 disabled:opacity-40">التالي</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div x-show="zoom" x-cloak x-transition.opacity class="fixed inset-0 z-[1000] flex cursor-zoom-out items-center justify-center bg-black/95 p-4" @click="zoom = false">
            <img :src="user?.image || null" alt="صورة الهوية" :style="`transform: rotate(${rotate}deg)`"
                :class="rotate % 180 ? 'max-h-[90vw] max-w-[90vh]' : 'max-h-full max-w-full'" class="object-contain">
        </div>
    </div>

    {{-- يحمّل Alpine فقط إذا ما كان محمّلاً من الـ layout --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.Alpine) return;
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js';
            document.head.appendChild(s);
        });
    </script>
@endsection