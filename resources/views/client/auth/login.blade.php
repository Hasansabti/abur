@extends('layouts.client')

@section('title', 'تسجيل دخول المسافر | عُبور Abur')
@section('minimal_nav', '1')

@section('content')
    @php
        $field = 'w-full h-12 rounded-xl border border-slate-300 bg-white text-base text-slate-900 placeholder-slate-400 outline-none transition focus:border-indigo-600 focus:ring-4 focus:ring-indigo-600/15';
    @endphp

    <style>
        body { font-family: 'Tajawal', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>

    <section class="bg-slate-50 px-4 py-6 sm:py-10 lg:py-14">
        <div class="mx-auto w-full max-w-md lg:max-w-4xl lg:grid lg:grid-cols-[2fr_3fr] overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">

            {{-- لوحة الهوية: تظهر على الشاشات الكبيرة --}}
            <aside class="hidden lg:flex flex-col justify-between bg-indigo-950 p-10 text-white">
                <p class="text-xl font-black">منصة عُـبـور</p>

                {{-- خط الرحلة --}}
                <svg class="my-8 w-full text-indigo-300" viewBox="0 0 240 120" fill="none" aria-hidden="true">
                    <path d="M220 100C170 100 180 20 120 20S70 100 20 70" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-dasharray="2 8"/>
                    <circle cx="220" cy="100" r="7" fill="currentColor"/>
                    <circle cx="20" cy="70" r="7" stroke="#fff" stroke-width="3"/>
                </svg>

                <div>
                    <h2 class="text-3xl font-black leading-snug">رحلتك القادمة تبدأ من هنا</h2>
                    <p class="mt-3 text-base leading-relaxed text-indigo-200">تابع رحلاتك وأدر حجوزاتك من مكان واحد.</p>
                </div>
            </aside>

            <div class="p-5 sm:p-8 lg:p-10">
                <header class="mb-6 text-center lg:text-right">
                    <img src="{{ asset('images/DF.jpeg') }}" alt="شعار عُبور"
                        class="mx-auto lg:mx-0 mb-3 h-14 w-14 rounded-2xl object-cover ring-1 ring-slate-200">
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900">تسجيل دخول المسافر</h1>
                    <p class="mt-1 text-sm text-slate-500">ادخل لإدارة رحلاتك وحجوزاتك</p>
                </header>

                {{-- رسائل التنبيه والخطأ --}}
                @if (session('status'))
                    <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-bold text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-bold text-rose-800">
                        {{ $errors->has('email') ? $errors->first('email') : $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('client.auth.authenticate') }}" method="post" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-bold text-slate-700">البريد الإلكتروني</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required
                            autocomplete="email" dir="ltr" placeholder="name@example.com"
                            class="{{ $field }} px-4 text-right">
                    </div>

                    <div x-data="{ show: false }">
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="password" class="text-sm font-bold text-slate-700">كلمة المرور</label>
                            <button type="button" onclick="openForgotModal()"
                                class="py-1 text-sm font-bold text-indigo-600 hover:text-indigo-800">نسيت كلمة المرور؟</button>
                        </div>
                        <div class="relative">
                            <input id="password" :type="show ? 'text' : 'password'" type="password" name="password" required
                                autocomplete="current-password" dir="ltr"
                                class="{{ $field }} pl-20 pr-4 text-right">
                            <button type="button" @click="show = !show" :aria-pressed="show.toString()"
                                class="absolute inset-y-1.5 left-1.5 min-w-[3.75rem] rounded-lg bg-slate-100 text-xs font-bold text-indigo-700 hover:bg-slate-200">
                                <span x-text="show ? 'إخفاء' : 'إظهار'">إظهار</span>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                        class="h-12 w-full rounded-xl bg-indigo-600 text-base font-bold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-600/30">
                        تسجيل الدخول
                    </button>
                </form>

                <div class="my-4 flex items-center gap-3">
                    <span class="h-px flex-1 bg-slate-200"></span>
                    <span class="text-xs font-bold text-slate-400">أو</span>
                    <span class="h-px flex-1 bg-slate-200"></span>
                </div>

                <a href="{{ route('client.auth.google') }}"
                    class="flex h-12 w-full items-center justify-center gap-3 rounded-xl border border-slate-300 bg-white text-sm font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-4 focus:ring-slate-200">
                    <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                    المتابعة عبر قوقل
                </a>

                <p class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-500">
                    ليس لديك حساب؟
                    <a href="{{ route('client.auth.register') }}" class="mr-1 font-bold text-indigo-600 hover:text-indigo-800">سجل الآن</a>
                </p>
            </div>
        </div>
    </section>

    {{-- نافذة استعادة كلمة المرور: خارج البطاقة لتغطي الشاشة كاملة --}}
    <div id="forgotPasswordModal" role="dialog" aria-modal="true" aria-labelledby="forgotTitle"
        class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-slate-950/50 sm:p-4"
        onclick="if (event.target === this) closeForgotModal()">
        <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl sm:rounded-3xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                <h3 id="forgotTitle" class="text-lg font-bold text-slate-900">استعادة كلمة المرور</h3>
                <button type="button" onclick="closeForgotModal()" aria-label="إغلاق"
                    class="h-10 w-10 rounded-xl text-2xl leading-none text-slate-500 hover:bg-slate-100">&times;</button>
            </div>

            <form id="passengerForgotForm" action="{{ route('passenger.password.email') }}" method="POST" class="space-y-4 p-5">
                @csrf
                <div>
                    <label for="national_id" class="mb-1.5 block text-sm font-bold text-slate-700">رقم الهوية</label>
                    <input id="national_id" type="text" name="national_id" required maxlength="10" pattern="[0-9]{10}"
                        inputmode="numeric" dir="ltr" placeholder="1XXXXXXXXX"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                        class="{{ $field }} px-4 text-right">
                </div>
                <div>
                    <label for="forgot_email" class="mb-1.5 block text-sm font-bold text-slate-700">البريد الإلكتروني</label>
                    <input id="forgot_email" type="email" name="email" required autocomplete="email" dir="ltr"
                        placeholder="example@mail.com" class="{{ $field }} px-4 text-right">
                </div>
                <button type="submit" class="h-12 w-full rounded-xl bg-indigo-600 text-sm font-bold text-white hover:bg-indigo-700">
                    إرسال رابط الاستعادة
                </button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openForgotModal() {
        document.getElementById('forgotPasswordModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        document.getElementById('national_id').focus();
    }

    function closeForgotModal() {
        document.getElementById('forgotPasswordModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeForgotModal();
    });
</script>
@endpush