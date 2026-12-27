@extends('layouts.client')

@section('title', 'تسجيل دخول المسافر | عُبور Abur')
@section('minimal_nav', '1')

@section('content')
    @php
        $field = 'h-11 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 pr-10 text-sm text-slate-900 dark:text-slate-100 placeholder:text-right placeholder-slate-400 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15';
        $icon = 'pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400 transition group-focus-within:text-blue-600';
        $primary = 'flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 text-sm font-bold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-blue-500/30 disabled:opacity-70';
    @endphp

    <style>
        /* صفحة الدخول فقط: بدون الفوتر، والمحتوى يملأ المساحة تحت الهيدر */
        body > footer { display: none; }
        main { display: flex; flex-direction: column; }
    </style>

    <section class="flex flex-1 flex-col items-center justify-center px-4 py-4">
        <div x-data="{
                forgot: {{ old('national_id') !== null ? 'true' : 'false' }},
                email: @js(old('email', '')),
                password: '', show: false, caps: false, loading: false
             }"
             x-on:pageshow.window="loading = false"
             x-on:keydown.escape.window="forgot = false"
             class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl shadow-slate-900/5">

            {{-- شريط تقدم يمتلئ مع تعبئة الحقول --}}
            <div class="h-1 bg-slate-100 dark:bg-slate-800">
                <div class="h-full bg-blue-600 transition-all duration-500" style="width:0%"
                    :style="{ width: ((email.includes('@') ? 50 : 0) + (password.length >= 6 ? 50 : 0)) + '%' }"></div>
            </div>

            <header class="px-5 pt-5 text-center">
                <img src="{{ asset('images/DF.jpeg') }}" alt="شعار عُبور" class="mx-auto h-12 w-12 rounded-xl object-cover">
                <h1 class="mt-2 text-xl font-black text-slate-900 dark:text-slate-100"
                    x-text="forgot ? 'استعادة كلمة المرور' : 'تسجيل دخول المسافر'">تسجيل دخول المسافر</h1>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">رحلاتك وحجوزاتك في مكان واحد</p>
            </header>

            <div class="p-5">
                @if (session('status'))
                    <div role="status" class="mb-3 rounded-xl bg-emerald-50 px-3 py-2 text-center text-xs font-bold text-emerald-800">{{ session('status') }}</div>
                @endif

                {{-- اللوحتان فوق بعض حتى لا يتغير ارتفاع البطاقة --}}
                <div class="grid">
                    <div class="[grid-area:1/1] min-w-0 transition duration-300"
                        :class="forgot ? 'invisible opacity-0 translate-x-6' : ''">
                        <form action="{{ route('client.auth.authenticate') }}" method="post" class="space-y-3" @submit="loading = true">
                            @csrf
                            <div class="group relative">
                                <input type="email" name="email" x-model="email" value="{{ old('email') }}" required autocomplete="email"
                                    dir="ltr" placeholder="البريد الإلكتروني" aria-label="البريد الإلكتروني" class="{{ $field }} pl-3 text-right">
                                <svg class="{{ $icon }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/></svg>
                            </div>

                            <div class="group relative">
                                <input type="password" :type="show ? 'text' : 'password'" name="password" x-model="password" required
                                    autocomplete="current-password" dir="ltr" placeholder="كلمة المرور" aria-label="كلمة المرور"
                                    @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                                    class="{{ $field }} pl-16 text-right">
                                <svg class="{{ $icon }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="10" rx="3"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
                                <button type="button" @click="show = !show" x-text="show ? 'إخفاء' : 'إظهار'"
                                    class="absolute inset-y-1.5 left-1.5 w-12 rounded-lg text-xs font-bold text-blue-600 hover:bg-blue-50">إظهار</button>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-amber-600"><span x-show="caps" style="display:none">زر Caps Lock مفعّل</span></span>
                                <button type="button" @click="forgot = true" class="font-bold text-blue-600 hover:underline">نسيت كلمة المرور؟</button>
                            </div>

                            <button type="submit" class="{{ $primary }}" :disabled="loading">
                                <span x-show="loading" style="display:none" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                <span x-text="loading ? 'جارٍ الدخول…' : 'تسجيل الدخول'">تسجيل الدخول</span>
                            </button>
                        </form>

                        <a href="{{ route('client.auth.google') }}"
                            class="mt-3 flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200 transition hover:bg-slate-50 dark:hover:bg-slate-800 active:scale-[0.98]">
                            <svg class="h-4 w-4" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                            المتابعة عبر قوقل
                        </a>
                    </div>

                    <div class="[grid-area:1/1] min-w-0 self-center transition duration-300"
                        :class="forgot ? '' : 'invisible opacity-0 -translate-x-6'">
                        <form id="passengerForgotForm" action="{{ route('passenger.password.email') }}" method="POST" class="space-y-3">
                            @csrf
                            <input type="text" name="national_id" value="{{ old('national_id') }}" required maxlength="10" pattern="[0-9]{10}"
                                inputmode="numeric" dir="ltr" placeholder="رقم الهوية" aria-label="رقم الهوية"
                                oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="{{ $field }} !pr-3 pl-3 text-right">
                            <input type="email" name="email" x-model="email" required dir="ltr" placeholder="البريد الإلكتروني"
                                aria-label="البريد الإلكتروني" class="{{ $field }} !pr-3 pl-3 text-right">
                            <button type="submit" class="{{ $primary }}">إرسال رابط الاستعادة</button>
                            <button type="button" @click="forgot = false" class="h-11 w-full rounded-xl text-sm font-bold text-slate-500 hover:bg-slate-50">رجوع لتسجيل الدخول</button>
                        </form>
                    </div>
                </div>

                <p class="mt-4 text-center text-xs text-slate-500">
                    ليس لديك حساب؟
                    <a href="{{ route('client.auth.register') }}" class="font-bold text-blue-600 hover:underline">سجل الآن</a>
                </p>
            </div>
        </div>

        <p class="mt-3 text-center text-xs text-slate-400">
            <a href="{{ route('agency.login') }}" class="hover:text-blue-600">دخول الوكالة</a>
            <span class="mx-2">|</span>
            <a href="{{ route('abur.policies') }}" class="hover:text-blue-600">الخصوصية والشروط</a>
        </p>
    </section>
@endsection