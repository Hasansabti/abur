@extends('layouts.admin')

@section('content')
    @php
        $field = 'h-11 rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm text-slate-900 outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15';
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-6" x-data="{ user: null, zoom: false }"
        @keydown.escape.window="zoom ? zoom = false : user = null">

        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-black text-slate-900">توثيق الهويات</h1>
                <p class="text-xs text-slate-500">راجع صور الهوية واعتمدها أو ارفضها.</p>
            </div>
            <span class="rounded-full bg-blue-50 px-4 py-1.5 text-sm font-bold text-blue-700">طلبات معلقة: {{ $users->total() }}</span>
        </header>

        @if (session('success'))
            <div role="status" class="mb-4 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-800">{{ session('success') }}</div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">
            <form method="GET" class="flex flex-col gap-2 border-b border-slate-100 p-3 sm:flex-row">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="الاسم، رقم الهوية، الجوال أو البريد"
                    class="{{ $field }} w-full flex-1">
                <select name="filter" class="{{ $field }}">
                    <option value="">كل الطلبات</option>
                    <option value="with_photo" @selected(request('filter') === 'with_photo')>مع صورة</option>
                    <option value="without_photo" @selected(request('filter') === 'without_photo')>بدون صورة</option>
                </select>
                <button type="submit" class="h-11 rounded-xl bg-blue-600 px-6 text-sm font-bold text-white hover:bg-blue-700">بحث</button>
            </form>

            <ul class="divide-y divide-slate-100">
                @forelse ($users as $u)
                    <li class="flex flex-wrap items-center gap-3 px-4 py-3 hover:bg-slate-50">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 font-black text-blue-700">{{ mb_substr($u->name ?? $u->user_name, 0, 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $u->name ?? $u->user_name }}</p>
                            <p class="text-xs text-slate-500">{{ $u->national_id ?? 'لا يوجد رقم هوية' }}</p>
                        </div>
                        <span class="hidden text-xs text-slate-400 sm:block">{{ $u->created_at?->format('Y/m/d') }}</span>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $u->id_image ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                            {{ $u->id_image ? 'مع صورة' : 'بدون صورة' }}
                        </span>
                        <button type="button" class="h-9 rounded-lg border border-blue-200 px-4 text-xs font-bold text-blue-600 hover:bg-blue-600 hover:text-white"
                            @click="user = @js([
                                'id' => $u->id,
                                'name' => $u->name ?? $u->user_name,
                                'national_id' => $u->national_id,
                                'phone' => $u->phone,
                                'email' => $u->email,
                                'image' => $u->id_image ? route('admin.user_id_image', $u->id) : '',
                            ])">مراجعة</button>
                    </li>
                @empty
                    <li class="px-4 py-14 text-center text-sm font-bold text-slate-500">لا توجد طلبات توثيق مطابقة.</li>
                @endforelse
            </ul>
        </div>

        <div class="mt-4">{{ $users->links() }}</div>

        {{-- نافذة المراجعة: الصورة بجانب البيانات --}}
        <template x-if="user">
            <div class="fixed inset-0 z-[999] flex items-center justify-center bg-slate-900/70 p-4 backdrop-blur-sm" @click.self="user = null">
                <div role="dialog" aria-modal="true" class="grid max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white md:grid-cols-[1.4fr_1fr]">
                    <div class="flex min-h-64 items-center justify-center bg-slate-100 p-3">
                        <template x-if="user.image">
                            <img :src="user.image" alt="صورة الهوية" @click="zoom = true" class="max-h-[60vh] w-full cursor-zoom-in rounded-xl object-contain">
                        </template>
                        <p x-show="!user.image" class="text-sm font-bold text-slate-400">لا توجد صورة هوية</p>
                    </div>

                    <div class="flex flex-col gap-3 p-5">
                        <h2 class="text-lg font-black text-slate-900" x-text="user.name"></h2>
                        <dl class="space-y-2 text-sm">
                            <div><dt class="text-xs text-slate-400">رقم الهوية / الإقامة</dt><dd class="font-bold text-slate-900" x-text="user.national_id || '—'"></dd></div>
                            <div><dt class="text-xs text-slate-400">الجوال</dt><dd class="font-bold text-slate-900" x-text="user.phone || '—'"></dd></div>
                            <div><dt class="text-xs text-slate-400">البريد</dt><dd class="break-all font-bold text-slate-900" x-text="user.email"></dd></div>
                        </dl>

                        <div class="mt-auto grid grid-cols-2 gap-2 pt-3">
                            <form :action="'/admin/users/verify/' + user.id" method="POST">
                                @csrf
                                <button type="submit" class="h-11 w-full rounded-xl bg-blue-600 text-sm font-bold text-white hover:bg-blue-700">اعتماد</button>
                            </form>
                            <form :action="'/admin/users/reject/' + user.id" method="POST" onsubmit="return confirm('هل أنت متأكد من رفض توثيق هذه الهوية؟')">
                                @csrf
                                <button type="submit" class="h-11 w-full rounded-xl border border-rose-200 text-sm font-bold text-rose-600 hover:bg-rose-50">رفض</button>
                            </form>
                            <button type="button" @click="user = null" class="col-span-2 h-10 rounded-xl text-sm font-bold text-slate-500 hover:bg-slate-100">إغلاق</button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <template x-if="zoom && user">
            <div class="fixed inset-0 z-[1000] flex cursor-zoom-out items-center justify-center bg-black/95 p-4" @click="zoom = false">
                <img :src="user.image" alt="صورة الهوية" class="max-h-full max-w-full object-contain">
            </div>
        </template>
    </div>

    @if (!View::hasSection('scripts'))
        <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @endif
@endsection