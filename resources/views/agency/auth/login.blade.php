<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'تسجيل دخول الوكالة - منصة عبور')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/DF.jpeg') }}">
    <meta name="description" content="@yield('meta_description', 'منصة عبور هي البوابة الرائدة لإدارة حجز الرحلات والوكالات، سجل الآن لتتمكن من إدارة وتتبع رحلاتك وحجوزاتك بكل سهولة وأمان.')">
    <script>
        if (localStorage.getItem('theme') === 'dark') document.documentElement.classList.add('dark');
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' }</script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap" rel="stylesheet">
    <style>body { font-family: 'Tajawal', sans-serif; }</style>
</head>

<body class="flex min-h-[100dvh] items-center justify-center bg-slate-100 p-4 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    @php
        $field = 'h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-right text-base text-slate-900 outline-none transition placeholder:text-right placeholder:text-sm placeholder:text-slate-400 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100';
        $primary = 'flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 text-sm font-bold text-white transition hover:bg-blue-700 active:scale-[0.98] focus:outline-none focus:ring-4 focus:ring-blue-500/30 disabled:opacity-70';
    @endphp

    <main x-data="{ forgot: false, email: @js(old('email', '')), password: '', show: false, loading: false,
                    get filled() { return Math.min(this.email.length, 10) + Math.min(this.password.length, 10) } }"
        x-on:pageshow.window="loading = false" x-on:keydown.escape.window="forgot = false"
        class="w-full max-w-sm overflow-hidden rounded-3xl bg-white shadow-2xl shadow-slate-900/10 dark:bg-slate-900 md:grid md:max-w-3xl md:grid-cols-2">

        {{-- لوحة الوكالات --}}
        <aside class="hidden flex-col justify-between gap-6 bg-slate-900 p-8 text-white dark:bg-slate-950 md:flex">
            <div>
                <h2 class="text-2xl font-black">بوابة الوكالات</h2>
                <p class="mt-1 text-sm text-slate-400">رحلاتك تنتظرك، وكل مقعد في مكانه.</p>
            </div>

            {{-- مقاعد الحافلة: تمتلئ مع الكتابة --}}
            <div class="mx-auto w-44 rounded-t-[2.5rem] rounded-b-2xl border-2 border-slate-700 p-4" aria-hidden="true">
                <div class="mx-auto mb-4 h-1.5 w-16 rounded-full bg-slate-700"></div>
                <div class="grid grid-cols-[1fr_1fr_.6fr_1fr_1fr] gap-1.5" dir="ltr">
                    <template x-for="n in 25" :key="n">
                        <span class="h-6 rounded-md transition-colors duration-300"
                            :class="(n - 1) % 5 === 2 ? 'invisible' : (n - Math.floor((n + 2) / 5) <= filled ? 'bg-blue-500' : 'bg-slate-700')"></span>
                    </template>
                </div>
            </div>

            <ul class="flex flex-wrap gap-2 text-xs font-bold text-slate-300">
                <li class="rounded-lg bg-white/5 px-3 py-1.5">إدارة الرحلات</li>
                <li class="rounded-lg bg-white/5 px-3 py-1.5">توزيع الغرف</li>
                <li class="rounded-lg bg-white/5 px-3 py-1.5">طلبات التعديل</li>
            </ul>
        </aside>

        <div class="flex flex-col p-6 sm:p-8">
            <div class="mb-5 flex items-center justify-between">
                <img src="{{ asset('images/DF.jpeg') }}" alt="شعار عُبور" class="h-11 w-11 rounded-xl object-cover">
                <button type="button" onclick="goBack()"
                    class="h-9 rounded-xl bg-slate-100 px-4 text-xs font-bold text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300">رجوع</button>
            </div>

            <h1 class="text-xl font-black" x-text="forgot ? 'استعادة كلمة مرور الوكالة' : 'تسجيل دخول الوكالة'">تسجيل دخول الوكالة</h1>
            <p class="mb-5 mt-1 text-xs text-slate-500 dark:text-slate-400"
                x-text="forgot ? 'نرسل رابط الاستعادة إلى بريد الوكالة' : 'ادخل إلى لوحة تحكم وكالتك'">ادخل إلى لوحة تحكم وكالتك</p>

            @if (session('status'))
                <div role="status" class="mb-3 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-3 rounded-xl bg-rose-50 px-3 py-2 text-xs font-bold text-rose-800 dark:bg-rose-500/15 dark:text-rose-300">{{ $errors->has('email') ? $errors->first('email') : $errors->first() }}</div>
            @endif

            <div class="grid">
                <form action="{{ route('agency.authenticate') }}" method="post" @submit="loading = true"
                    class="min-w-0 space-y-3 transition duration-300 [grid-area:1/1]"
                    :class="forgot ? 'invisible opacity-0 translate-x-6' : ''">
                    @csrf
                    <input type="email" name="email" x-model="email" value="{{ old('email') }}" required autocomplete="email"
                        dir="ltr" placeholder="البريد الإلكتروني للوكالة" aria-label="البريد الإلكتروني للوكالة" class="{{ $field }}">
                    <div class="relative">
                        <input type="password" :type="show ? 'text' : 'password'" name="password" x-model="password" required
                            autocomplete="current-password" dir="ltr" placeholder="كلمة المرور" aria-label="كلمة المرور" class="{{ $field }} !pl-16">
                        <button type="button" @click="show = !show" x-text="show ? 'إخفاء' : 'إظهار'"
                            class="absolute inset-y-1.5 left-1.5 w-12 rounded-lg text-xs font-bold text-blue-600 hover:bg-blue-500/10">إظهار</button>
                    </div>
                    <div class="text-left">
                        <button type="button" @click="forgot = true" class="text-xs font-bold text-blue-600 hover:underline">نسيت كلمة المرور؟</button>
                    </div>
                    <button type="submit" class="{{ $primary }}" :disabled="loading">
                        <span x-show="loading" style="display:none" class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                        <span x-text="loading ? 'جارٍ الدخول…' : 'دخول لوحة التحكم'">دخول لوحة التحكم</span>
                    </button>
                </form>

                <form action="{{ route('agency.password.email') }}" method="POST"
                    class="invisible min-w-0 space-y-3 opacity-0 transition duration-300 [grid-area:1/1]"
                    :class="forgot ? '!visible !opacity-100' : '-translate-x-6'">
                    @csrf
                    <input type="email" name="email" x-model="email" required dir="ltr" placeholder="البريد الإلكتروني للوكالة"
                        aria-label="البريد الإلكتروني للوكالة" class="{{ $field }}">
                    <button type="submit" class="{{ $primary }}">إرسال رابط الاستعادة</button>
                    <button type="button" @click="forgot = false"
                        class="h-11 w-full rounded-xl text-sm font-bold text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">رجوع لتسجيل الدخول</button>
                </form>
            </div>

            <p class="mt-5 border-t border-slate-100 pt-4 text-center text-xs text-slate-500 dark:border-slate-800">
                ليس لديك حساب وكالة؟
                <a href="{{ route('agency.auth.register') }}" class="font-bold text-blue-600 hover:underline">سجل وكالتك الآن</a>
            </p>
        </div>
    </main>

    <script>
        function goBack() {
            if (document.referrer && window.history.length > 1) {
                window.history.back();
            } else {
                window.location.href = "{{ url('/') }}";
            }
        }
    </script>
</body>

</html>