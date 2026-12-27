@extends('layouts.client')

@section('title', 'تسجيل دخول المسافر | عُبور Abur')
@section('minimal_nav', '1')

@section('content')
    @php
        $field = 'h-11 w-full rounded-xl border border-slate-200 bg-slate-50 pr-10 text-sm text-slate-900 placeholder:text-right placeholder-slate-400 outline-none transition focus:border-indigo-500 focus:bg-white focus:ring-4 focus:ring-indigo-500/15';
        $icon = 'pointer-events-none absolute right-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400 transition group-focus-within:text-indigo-600';
        $primary = 'flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-indigo-600 text-sm font-bold text-white shadow-lg shadow-indigo-600/25 transition hover:-translate-y-0.5 hover:bg-indigo-700 active:translate-y-0 focus:outline-none focus:ring-4 focus:ring-indigo-500/30 disabled:opacity-70';
    @endphp

    <style>
        body { font-family: 'Tajawal', sans-serif; }
        .route-dot { offset-path: path('M180 60 C140 60 140 15 100 15 S60 60 20 60'); offset-rotate: 0deg; transition: offset-distance .6s ease; }
        .shake { animation: shake .4s ease; }
        @keyframes shake { 25% { transform: translateX(6px); } 75% { transform: translateX(-6px); } }
        @media (prefers-reduced-motion: reduce) { .route-dot { transition: none; } .shake { animation: none; } }
    </style>

    <section class="bg-gradient-to-b from-indigo-50 to-slate-50 px-4 py-4 sm:py-6">
        <div x-data="{
                forgot: {{ old('national_id') !== null ? 'true' : 'false' }},
                email: @js(old('email', '')),
                password: '', show: false, caps: false, loading: false
             }"
             x-on:pageshow.window="loading = false"
             x-on:keydown.escape.window="forgot = false"
             class="mx-auto w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-xl shadow-indigo-950/10">

            {{-- رأس البطاقة: خط الرحلة يتقدم مع تعبئة الحقول --}}
            <header class="bg-indigo-950 px-6 pb-3 pt-4 text-center text-white">
                <svg class="mx-auto h-[75px] w-[200px] text-indigo-400" viewBox="0 0 200 75" fill="none" aria-hidden="true">
                    <path d="M180 60 C140 60 140 15 100 15 S60 60 20 60" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 7"/>
                    <circle cx="180" cy="60" r="5" fill="currentColor"/>
                    <circle cx="20" cy="60" r="6" stroke="#fff" stroke-width="2"/>
                    <circle class="route-dot" r="7" fill="#fff" style="offset-distance:0%"
                        :style="{ offsetDistance: ((email.includes('@') ? 50 : 0) + (password.length >= 6 ? 50 : 0)) + '%' }"/>
                </svg>
                <div class="flex items-center justify-center gap-2">
                    <img src="{{ asset('images/DF.jpeg') }}" alt="" class="h-8 w-8 rounded-lg object-cover">
                    <h1 class="text-lg font-black">منصة عُـبـور</h1>
                </div>
                <p class="mt-1 text-xs text-indigo-200" x-text="forgot ? 'استعادة كلمة المرور' : 'تسجيل دخول المسافر'">تسجيل دخول المسافر</p>
            </header>

            <div class="p-5">
                @if (session('status'))
                    <div role="status" class="mb-3 rounded-xl bg-emerald-50 px-3 py-2 text-center text-xs font-bold text-emerald-800">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="shake mb-3 rounded-xl bg-rose-50 px-3 py-2 text-center text-xs font-bold text-rose-800">{{ $errors->has('email') ? $errors->first('email') : $errors->first() }}</div>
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
                                    class="absolute inset-y-1.5 left-1.5 w-12 rounded-lg text-xs font-bold text-indigo-600 hover:bg-indigo-50">إظهار</button>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-amber-600"><span x-show="caps" style="display:none">زر Caps Lock مفعّل</span></span>
                                <button type="button" @click="forgot = true" class="font-bold text-indigo-600 hover:underline">نسيت كلمة المرور؟</button>
                            </div>

                            <button type="submit" class="{{ $primary }}" :disabled="loading">
                                <span x-show="loading" style="display:none" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                                <span x-text="loading ? 'جارٍ الدخول…' : 'تسجيل الدخول'">تسجيل الدخول</span>
                            </button>
                        </form>

                        <a href="{{ route('client.auth.google') }}"
                            class="mt-3 flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-200 text-sm font-bold text-slate-700 transition hover:-translate-y-0.5 hover:bg-slate-50">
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
                    <a href="{{ route('client.auth.register') }}" class="font-bold text-indigo-600 hover:underline">سجل الآن</a>
                </p>
            </div>
        </div>
    </section>
@endsection