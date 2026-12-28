@extends('layouts.client')

@section('title', 'إنشاء حساب مسافر | عُبور Abur')
{{-- يُفعّل النافبار المبسّط: الشعار + اللغة + المظهر + زر الدخول فقط، بدون روابط التنقل --}}
@section('minimal_nav', '1')

@section('content')
    @php
        $field = 'h-11 w-full rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm text-slate-900 dark:text-slate-100 placeholder-slate-400 outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-500/15';
        $label = 'mb-1 block text-xs font-bold text-slate-600 dark:text-slate-300';
        $digits = "this.value = this.value.replace(/[٠-٩]/g, d => d.charCodeAt(0) - 1632).replace(/[۰-۹]/g, d => d.charCodeAt(0) - 1776).replace(/[^0-9]/g, '')";
    @endphp

    <style>
        body > footer { display: none; }
        [x-cloak] { display: none !important; }
    </style>

    <section class="px-4 py-5">
        <div class="mx-auto w-full max-w-5xl overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xl shadow-slate-900/5">
            <div class="h-1 bg-blue-600"></div>

            <header class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800 px-5 py-4">
                <img src="{{ asset('images/DF.jpeg') }}" alt="شعار عُبور" class="h-12 w-12 rounded-xl object-cover">
                <div>
                    <h1 class="text-xl font-black text-slate-900 dark:text-slate-100">إنشاء حساب مسافر</h1>
                    <p class="text-xs text-slate-500 dark:text-slate-400">رحلاتك وحجوزاتك في مكان واحد</p>
                </div>
                <a href="{{ route('client.auth.login') }}" class="ms-auto text-xs font-bold text-blue-600 hover:underline">لديك حساب؟ سجل دخولك</a>
            </header>

            @if ($errors->any())
                <ul role="alert" class="mx-5 mt-4 list-inside list-disc rounded-xl bg-rose-50 px-4 py-3 text-xs font-bold text-rose-800">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form action="{{ route('client.auth.register') }}" method="POST" enctype="multipart/form-data"
                class="grid grid-cols-1 lg:grid-cols-[18rem_1fr]"
                x-data="registerForm(@js([
                    'name' => old('name'),
                    'national_id' => old('national_id'),
                    'city' => old('city'),
                    'gender' => old('gender'),
                    'birthType' => old('birth_type', 'gregorian'),
                    'gDay' => old('gregorian_day'),
                    'gMonth' => old('gregorian_month'),
                    'gYear' => old('gregorian_year'),
                    'hDay' => old('hijri_day'),
                    'hMonth' => old('hijri_month'),
                    'hYear' => old('hijri_year'),
                ]))"
                @submit="validateBeforeSubmit($event)">
                @csrf

                <aside class="space-y-5 border-b lg:border-b-0 lg:border-l border-slate-100 dark:border-slate-800 bg-slate-50/60 dark:bg-slate-800/30 p-5">
                    <div x-data="{ avatarPreview: null }" class="flex flex-col items-center gap-2">
                        <label class="flex h-24 w-24 cursor-pointer items-center justify-center overflow-hidden rounded-full border-2 border-dashed border-slate-300 bg-white dark:bg-slate-800 text-xs font-bold text-blue-600 hover:border-blue-500">
                            <img x-show="avatarPreview" x-cloak :src="avatarPreview" alt="" class="h-full w-full object-cover">
                            <span x-show="!avatarPreview">أضف صورة</span>
                            <input type="file" name="avatar" accept="image/jpeg,image/png" class="sr-only"
                                @change="const f = $el.files[0]; if (f) { const r = new FileReader(); r.onload = e => avatarPreview = e.target.result; r.readAsDataURL(f); }">
                        </label>
                        <span class="text-xs text-slate-500">الصورة الشخصية (اختياري)</span>
                    </div>

                    <div>
                        <h2 class="text-sm font-bold text-slate-800 dark:text-slate-100">صورة الهوية</h2>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">نعبئ بياناتك منها تلقائياً ونحفظها لتوثيق حسابك. راجع البيانات قبل الإرسال.</p>
                        <label class="mt-3 flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border-2 border-dashed border-blue-200 bg-white dark:bg-slate-800 p-2 text-xs font-bold text-blue-600 hover:border-blue-500">
                            <template x-if="idImagePreview">
                                <img :src="idImagePreview" alt="" class="max-h-32 w-full rounded-lg object-contain">
                            </template>
                            <span x-text="idImagePreview ? 'تغيير الصورة' : 'اختر الصورة أو صوّرها'">اختر الصورة أو صوّرها</span>
                            <input type="file" name="id_image" accept="image/jpeg,image/png" class="sr-only" @change="processIDCard($event)">
                        </label>
                        <div x-show="isScanning" x-cloak class="mt-3 flex items-center gap-2 text-xs text-indigo-600 font-bold">
                        <svg class="animate-spin w-4 h-4 text-indigo-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                            </path>
                        </svg>
                        جاري تحليل واستخراج البيانات... (قد يستغرق بضع ثوانٍ)
                    </div>
                    <div x-show="scanSuccess" x-cloak class="mt-3 text-xs text-emerald-600 font-bold flex items-center gap-1.5">
                        <span>✅</span> تمت قراءة البيانات، يرجى مراجعتها قبل الإرسال.
                    </div>
                    <template x-for="w in scanWarnings" :key="w">
                        <div class="mt-2 text-xs text-amber-600 font-bold flex items-start gap-1.5">
                            <span>⚠️</span><span x-text="w"></span>
                        </div>
                    </template>
                    <div x-show="scanError" x-cloak class="mt-3 text-xs text-rose-500 font-bold flex items-center gap-1.5"
                        x-text="scanError"></div>
                    </div>
                </aside>

                <div class="grid content-start grid-cols-1 gap-4 p-5 md:grid-cols-2">
                    <div>
                        <label class="{{ $label }}">الاسم الكامل</label>
                        <input type="text" name="name" x-model="name" required placeholder="الاسم الثلاثي كما في الهوية"
                            :class="ocrFilled.name ? 'ring-2 ring-emerald-200' : ''" class="{{ $field }} px-3">
                    </div>
                    <div>
                        <label class="{{ $label }}">البريد الإلكتروني</label>
                        <input type="email" name="email" value="{{ old('email') }}" required dir="ltr" placeholder="mail@example.com" class="{{ $field }} px-3 text-right">
                    </div>
                    <div>
                        <label class="{{ $label }}">رقم الهوية / الإقامة</label>
                        <input type="text" name="national_id" x-model="national_id" required minlength="10" maxlength="10" pattern="\d{10}" inputmode="numeric" dir="ltr" placeholder="1XXXXXXXXX"
                            oninput="{{ $digits }}" :class="ocrFilled.national_id ? 'ring-2 ring-emerald-200' : ''" class="{{ $field }} px-3 text-right">
                    </div>
                    <div>
                        <label class="{{ $label }}">رقم الجوال</label>
                        <div class="flex gap-2" dir="ltr">
                            <select name="country_code" class="{{ $field }} !w-24 px-2">
                                <option value="+966" @selected(old('country_code') == '+966')>+966</option>
                                <option value="+971" @selected(old('country_code') == '+971')>+971</option>
                            </select>
                            <input type="text" name="phone" value="{{ old('phone') }}" required minlength="9" maxlength="10" pattern="\d{9,10}" inputmode="numeric" placeholder="05XXXXXXXX"
                                oninput="{{ $digits }}" class="{{ $field }} px-3">
                        </div>
                    </div>

                    <div class="md:col-span-2" :class="ocrFilled.birth ? 'rounded-xl ring-2 ring-emerald-200' : ''">
                        <div class="mb-1 flex items-center justify-between">
                            <span class="{{ $label }}">تاريخ الميلاد</span>
                            <div class="flex rounded-lg bg-slate-100 dark:bg-slate-800 p-0.5">
                                <button type="button" @click="birthType = 'gregorian'" :class="birthType === 'gregorian' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500'" class="rounded-md px-4 py-1 text-xs font-bold">ميلادي</button>
                                <button type="button" @click="birthType = 'hijri'" :class="birthType === 'hijri' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500'" class="rounded-md px-4 py-1 text-xs font-bold">هجري</button>
                            </div>
                        </div>
                        <input type="hidden" name="birth_type" :value="birthType">
                    <input type="hidden" name="birth_date" :value="birthDate">

                    <!-- التاريخ الميلادي -->
                    <div x-show="birthType === 'gregorian'" x-transition class="grid grid-cols-3 gap-3">
                        <select name="gregorian_day" x-model="gDay"
                            class="{{ $field }} px-2">
                            <option value="">اليوم</option>
                            @for ($i = 1; $i <= 31; $i++)
                                <option value="{{ $i }}">{{ sprintf('%02d', $i) }}</option>
                            @endfor
                        </select>
                        <select name="gregorian_month" x-model="gMonth"
                            class="{{ $field }} px-2">
                            <option value="">الشهر</option>
                            @foreach ([1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل', 5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس', 9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر'] as $num => $monthName)
                                <option value="{{ $num }}">{{ sprintf('%02d', $num) }} - {{ $monthName }}</option>
                            @endforeach
                        </select>
                        <select name="gregorian_year" x-model="gYear"
                            class="{{ $field }} px-2">
                            <option value="">السنة</option>
                            @for ($i = date('Y'); $i >= 1930; $i--)
                                <option value="{{ $i }}">{{ $i }} م</option>
                            @endfor
                        </select>
                    </div>

                    <!-- التاريخ الهجري -->
                    <div x-show="birthType === 'hijri'" x-transition class="grid grid-cols-3 gap-3">
                        <select name="hijri_day" x-model="hDay"
                            class="{{ $field }} px-2">
                            <option value="">اليوم</option>
                            @for ($i = 1; $i <= 30; $i++)
                                <option value="{{ $i }}">{{ sprintf('%02d', $i) }}</option>
                            @endfor
                        </select>
                        <select name="hijri_month" x-model="hMonth"
                            class="{{ $field }} px-2">
                            <option value="">الشهر</option>
                            @foreach ([1 => 'محرم', 2 => 'صفر', 3 => 'ربيع الأول', 4 => 'ربيع الثاني', 5 => 'جمادى الأولى', 6 => 'جمادى الآخرة', 7 => 'رجب', 8 => 'شعبان', 9 => 'رمضان', 10 => 'شوال', 11 => 'ذو القعدة', 12 => 'ذو الحجة'] as $num => $monthName)
                                <option value="{{ $num }}">{{ $num }} - {{ $monthName }}</option>
                            @endforeach
                        </select>
                        <select name="hijri_year" x-model="hYear"
                            class="{{ $field }} px-2">
                            <option value="">السنة</option>
                            @for ($i = 1450; $i >= 1350; $i--)
                                <option value="{{ $i }}">{{ $i }} هـ</option>
                            @endfor
                        </select>
                    </div>
                    </div>

                    <div>
                        @php
                        $saudiCities = [
                            'الرياض', 'جدة', 'مكة المكرمة', 'المدينة المنورة', 'الدمام', 'الخبر', 'الظهران',
                            'الهفوف', 'الطائف', 'تبوك', 'أبها', 'خميس مشيط', 'جازان', 'نجران', 'حائل',
                            'بريدة', 'عنيزة', 'سكاكا', 'عرعر', 'ينبع', 'الجبيل', 'القطيف', 'بيشة', 'الباحة',
                            'القريات', 'رابغ', 'الخرج', 'الدوادمي', 'المجمعة',
                        ];
                    @endphp
                    <div x-data="{ open: false, search: '', cities: @js($saudiCities) }" @click.outside="open = false" class="relative">
                            <span class="{{ $label }}">المدينة الحالية</span>
                            <input type="hidden" name="city" :value="city">
                            <button type="button" @click="open = !open" :class="ocrFilled.city ? 'ring-2 ring-emerald-200' : ''" class="{{ $field }} px-3 text-right">
                                <span x-text="city || 'اختر المدينة'" :class="city ? 'font-bold' : 'text-slate-400'"></span>
                            </button>
                            <div x-show="open" x-cloak class="absolute z-50 mt-2 max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-2 shadow-xl">
                                <input type="text" x-model="search" placeholder="ابحث عن مدينة" class="{{ $field }} mb-1 px-3">
                                <template x-for="c in cities.filter(i => i.includes(search))" :key="c">
                                    <button type="button" @click="city = c; open = false; search = ''" x-text="c"
                                        :class="city === c ? 'bg-blue-50 text-blue-600' : 'text-slate-600 dark:text-slate-300'"
                                        class="w-full rounded-lg px-3 py-2 text-right text-xs font-bold hover:bg-slate-50 dark:hover:bg-slate-800"></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div>
                        <span class="{{ $label }}">الجنس</span>
                        <div class="grid grid-cols-2 gap-2" :class="ocrFilled.gender ? 'rounded-xl ring-2 ring-emerald-200' : ''">
                            @foreach (['male' => 'ذكر', 'female' => 'أنثى'] as $value => $text)
                                <label class="flex h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-200 dark:border-slate-700 text-sm font-bold text-slate-700 dark:text-slate-200"
                                    :class="gender === '{{ $value }}' ? 'border-blue-500 bg-blue-50 dark:bg-blue-950' : ''">
                                    <input type="radio" name="gender" value="{{ $value }}" x-model="gender" required class="text-blue-600">{{ $text }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div x-data="{ show: false }" class="grid gap-4 md:col-span-2 md:grid-cols-2">
                        @foreach (['password' => 'كلمة المرور', 'password_confirmation' => 'تأكيد كلمة المرور'] as $name => $text)
                            <div>
                                <label class="{{ $label }}">{{ $text }}</label>
                                <input type="password" :type="show ? 'text' : 'password'" name="{{ $name }}" required minlength="8" maxlength="8" pattern="\d{8}" inputmode="numeric" autocomplete="new-password" dir="ltr" placeholder="8 أرقام"
                                    oninput="this.value = this.value.replace(/[^0-9]/g, '')" class="{{ $field }} px-3 text-right">
                            </div>
                        @endforeach
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-500 md:col-span-2">
                            <input type="checkbox" x-model="show" class="rounded text-blue-600"> إظهار كلمة المرور
                        </label>
                    </div>

                    <div x-show="formError" x-cloak x-text="formError" class="rounded-xl bg-rose-50 px-3 py-2 text-center text-sm font-bold text-rose-800 md:col-span-2"></div>

                    <button type="submit" :disabled="isScanning" class="h-12 rounded-xl bg-blue-600 text-sm font-bold text-white shadow-md shadow-blue-600/20 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-500/30 disabled:cursor-wait disabled:opacity-60 md:col-span-2">
                        إنشاء الحساب
                    </button>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    {{-- ==================== منطق الفورم + قراءة الهوية ==================== --}}
    @verbatim
    <script>
        /* ---------- أدوات مساعدة ---------- */
        function toLatinDigits(s) {
            return (s || '')
                .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
                .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
        }

        function normAr(s) {
            return (s || '')
                .replace(/[\u064B-\u065F\u0670\u0640]/g, '')
                .replace(/[أإآٱ]/g, 'ا')
                .replace(/ى/g, 'ي')
                .replace(/ة/g, 'ه');
        }

        // خوارزمية التحقق من رقم الهوية / الإقامة السعودية
        function isValidSaudiId(id) {
            if (!/^[12]\d{9}$/.test(id)) return false;
            let sum = 0;
            for (let i = 0; i < 10; i++) {
                let n = parseInt(id[i], 10);
                if (i % 2 === 0) {
                    n *= 2;
                    if (n > 9) n -= 9;
                }
                sum += n;
            }
            return sum % 10 === 0;
        }

        function gregToHijri(y, m, d) {
            try {
                const dt = new Date(y, m - 1, d, 12);
                const parts = new Intl.DateTimeFormat('en-US-u-ca-islamic-umalqura-nu-latn', {
                    year: 'numeric', month: 'numeric', day: 'numeric'
                }).formatToParts(dt);
                const out = {};
                parts.forEach(p => {
                    if (p.type === 'year') out.y = parseInt(p.value, 10);
                    if (p.type === 'month') out.m = parseInt(p.value, 10);
                    if (p.type === 'day') out.d = parseInt(p.value, 10);
                });
                return (out.y && out.m && out.d) ? out : null;
            } catch (e) {
                return null;
            }
        }

        function isRealGregorian(y, m, d) {
            const dt = new Date(y, m - 1, d);
            return dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d;
        }

        /* ---------- تجهيز الصورة: تكبير/تصغير + تدرج رمادي + تمديد التباين (بدون تحويل أبيض/أسود قاسٍ) ---------- */
        async function prepareCanvas(file) {
            const url = URL.createObjectURL(file);
            const img = await new Promise((resolve, reject) => {
                const i = new Image();
                i.onload = () => resolve(i);
                i.onerror = reject;
                i.src = url;
            });
            URL.revokeObjectURL(url);

            const scale = Math.min(2.5, Math.max(0.5, 1800 / img.width));
            const w = Math.round(img.width * scale);
            const h = Math.round(img.height * scale);

            const canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0, w, h);

            const imgData = ctx.getImageData(0, 0, w, h);
            const px = imgData.data;
            const total = w * h;
            const gray = new Uint8ClampedArray(total);
            const hist = new Uint32Array(256);

            for (let i = 0, p = 0; i < px.length; i += 4, p++) {
                const g = Math.round(0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2]);
                gray[p] = g;
                hist[g]++;
            }

            let lo = 0, hi = 255, acc = 0;
            for (let v = 0; v < 256; v++) { acc += hist[v]; if (acc > total * 0.02) { lo = v; break; } }
            acc = 0;
            for (let v = 255; v >= 0; v--) { acc += hist[v]; if (acc > total * 0.02) { hi = v; break; } }
            if (hi - lo < 30) { lo = 0; hi = 255; }

            for (let i = 0, p = 0; i < px.length; i += 4, p++) {
                const v = Math.max(0, Math.min(255, (gray[p] - lo) * 255 / (hi - lo)));
                px[i] = px[i + 1] = px[i + 2] = v;
            }
            ctx.putImageData(imgData, 0, 0);
            return canvas;
        }

        /* ---------- قص جزء من الصورة وتكبيره ---------- */
        function cropCanvas(src, box, pad, scale) {
            const x0 = Math.max(0, Math.floor(box.x0 - pad));
            const y0 = Math.max(0, Math.floor(box.y0 - pad));
            const x1 = Math.min(src.width, Math.ceil(box.x1 + pad));
            const y1 = Math.min(src.height, Math.ceil(box.y1 + pad));
            const c = document.createElement('canvas');
            c.width = Math.max(1, Math.round((x1 - x0) * scale));
            c.height = Math.max(1, Math.round((y1 - y0) * scale));
            c.getContext('2d').drawImage(src, x0, y0, x1 - x0, y1 - y0, 0, 0, c.width, c.height);
            return c;
        }

        // الكلمات التي تقع يسار عنوان حقل (مثل "الاسم") في نفس الصف
        function wordsNextToLabel(words, labelRe) {
            const label = words.find(w => labelRe.test(normAr(w.text).replace(/[:：\s]/g, '')));
            if (!label) return null;
            const lh = label.bbox.y1 - label.bbox.y0;
            const cy = (label.bbox.y0 + label.bbox.y1) / 2;
            const row = words.filter(w => w !== label &&
                Math.abs((w.bbox.y0 + w.bbox.y1) / 2 - cy) <= lh * 0.8 &&
                w.bbox.x1 <= label.bbox.x0 + lh);
            return row.length ? { label, row } : null;
        }

        /* ---------- تشغيل OCR: أرقام (إنجليزي) + عربي + إعادة قراءة سطر الاسم بعد قصّه ---------- */
        async function runOcr(canvas) {
            const out = { ara: '', num: '', nameCrop: '' };

            let wNum = null;
            try {
                wNum = await Tesseract.createWorker('eng');
                await wNum.setParameters({
                    tessedit_char_whitelist: '0123456789/-.: ',
                    tessedit_pageseg_mode: '11'
                });
                out.num = (await wNum.recognize(canvas)).data.text || '';
            } finally {
                if (wNum) await wNum.terminate();
            }

            let wAra = null;
            try {
                wAra = await Tesseract.createWorker('ara');
                await wAra.setParameters({
                    tessedit_pageseg_mode: '11',
                    preserve_interword_spaces: '1'
                });
                const res = await wAra.recognize(canvas);
                out.ara = res.data.text || '';

                // إعادة قراءة سطر الاسم وحده كسطر واحد (أدق بكثير)
                try {
                    const hit = wordsNextToLabel(res.data.words || [], /^الاسم/);
                    if (hit) {
                        const box = {
                            x0: Math.min(...hit.row.map(w => w.bbox.x0)),
                            y0: Math.min(...hit.row.map(w => w.bbox.y0)),
                            x1: Math.max(...hit.row.map(w => w.bbox.x1)),
                            y1: Math.max(...hit.row.map(w => w.bbox.y1))
                        };
                        await wAra.setParameters({ tessedit_pageseg_mode: '7' });
                        const crop = cropCanvas(canvas, box, 14, 2);
                        out.nameCrop = (await wAra.recognize(crop)).data.text || '';
                    }
                } catch (e) { console.warn('Name crop failed', e); }
            } finally {
                if (wAra) await wAra.terminate();
            }

            return out;
        }

        /* ---------- استخراج رقم الهوية: فقط الأرقام التي تجتاز التحقق ---------- */
        function extractNationalId(texts) {
            const counts = new Map();
            texts.forEach(t => {
                toLatinDigits(t).split('\n').forEach(line => {
                    const compact = line.replace(/\s+/g, '');
                    const re = /(?:^|\D)([12]\d{9})(?!\d)/g;
                    let m;
                    while ((m = re.exec(compact)) !== null) {
                        if (isValidSaudiId(m[1])) counts.set(m[1], (counts.get(m[1]) || 0) + 1);
                    }
                });
            });
            let best = '', bestCount = 0;
            counts.forEach((c, id) => { if (c > bestCount) { best = id; bestCount = c; } });
            return best;
        }

        /* ---------- استخراج تاريخ الميلاد (هجري + ميلادي) مع مطابقة التقويمين ---------- */
        function extractBirthDates(texts) {
            const nowY = new Date().getFullYear();
            const nowH = (gregToHijri(nowY, new Date().getMonth() + 1, new Date().getDate()) || { y: 1447 }).y;
            const seen = new Set();
            const hList = [], gList = [];
            const re = /(\d{1,4})\s*[\/\-\.]\s*(\d{1,2})\s*[\/\-\.]\s*(\d{1,4})/g;

            texts.forEach(t => {
                const text = toLatinDigits(t);
                let m;
                re.lastIndex = 0;
                while ((m = re.exec(text)) !== null) {
                    let y, mo, d;
                    if (m[1].length === 4) { y = +m[1]; mo = +m[2]; d = +m[3]; }
                    else if (m[3].length === 4) { y = +m[3]; mo = +m[2]; d = +m[1]; }
                    else continue;

                    if (mo < 1 || mo > 12 || d < 1 || d > 31) continue;
                    const key = y + '-' + mo + '-' + d;
                    if (seen.has(key)) continue;
                    seen.add(key);

                    if (y >= 1350 && y <= nowH && d <= 30) hList.push({ y, m: mo, d });
                    else if (y >= 1930 && y <= nowY && isRealGregorian(y, mo, d)) gList.push({ y, m: mo, d });
                }
            });

            const cmp = (a, b) => (a.y * 10000 + a.m * 100 + a.d) - (b.y * 10000 + b.m * 100 + b.d);
            hList.sort(cmp);
            gList.sort(cmp);

            // 1) أفضل نتيجة: تاريخ ميلادي وهجري متطابقان
            for (const g of gList) {
                const conv = gregToHijri(g.y, g.m, g.d);
                if (!conv) continue;
                const hit = hList.find(h => h.y === conv.y && h.m === conv.m && Math.abs(h.d - conv.d) <= 1);
                if (hit) return { g, h: hit, confirmed: true };
            }
            // 2) ميلادي فقط (نحوّله للهجري)
            if (gList.length) {
                const g = gList[0];
                return { g, h: gregToHijri(g.y, g.m, g.d), confirmed: false };
            }
            // 3) هجري فقط
            if (hList.length) return { g: null, h: hList[0], confirmed: false };
            return null;
        }

        /* ---------- فصل الكلمات الملتصقة (مثل: عليالسبتي -> علي السبتي) ---------- */
        const COMMON_NAMES = ['علي', 'محمد', 'احمد', 'أحمد', 'سعد', 'سعود', 'ناصر', 'فهد', 'خالد', 'سالم', 'صالح',
            'عمر', 'يوسف', 'ابراهيم', 'إبراهيم', 'سلطان', 'فيصل', 'ماجد', 'مبارك', 'سليمان', 'حمد', 'حسن', 'حسين',
            'عثمان', 'بدر', 'تركي', 'نايف', 'مشعل', 'منصور', 'عادل', 'ياسر', 'زيد', 'راشد', 'دخيل', 'مطلق', 'عوض',
            'ضيف', 'هادي', 'جابر', 'سعيد', 'مسفر', 'ظافر', 'غازي', 'نواف', 'بندر', 'رشيد', 'سامي', 'طلال', 'عبدالله',
            'عبدالرحمن', 'عبدالعزيز', 'عبدالمجيد', 'عبدالهادي', 'عبدالكريم', 'عبدالرحيم'];

        function splitMergedWords(words) {
            const out = [];
            for (const w of words) {
                let done = false;
                for (const nm of COMMON_NAMES) {
                    if (w.length >= nm.length + 5 && w.startsWith(nm + 'ال')) {
                        out.push(nm, w.slice(nm.length));
                        done = true;
                        break;
                    }
                }
                if (!done) out.push(w);
            }
            return out;
        }

        /* ---------- فصل الكلمات الملتصقة (مثل: عليالسبتي -> علي السبتي) ---------- */
        const KNOWN_NAMES = new Set(['علي', 'محمد', 'احمد', 'خالد', 'سعد', 'سعود', 'فهد', 'ناصر', 'سلمان', 'سلطان',
            'ماجد', 'فيصل', 'عمر', 'عثمان', 'يوسف', 'ابراهيم', 'اسماعيل', 'صالح', 'سالم', 'حمد', 'حمود', 'مشعل',
            'بدر', 'تركي', 'نايف', 'نواف', 'متعب', 'مبارك', 'منصور', 'راشد', 'زياد', 'طلال', 'بندر', 'وليد',
            'هادي', 'حسن', 'حسين', 'ياسر', 'سامي', 'سعيد', 'جمال', 'كمال', 'جلال', 'هلال', 'عبدالله', 'عبدالرحمن',
            'عبدالعزيز', 'عبدالهادي', 'عبدالرحيم', 'عبدالكريم', 'عبدالمجيد', 'عبداللطيف', 'عبدالملك', 'عبدالمحسن']);

        function splitMergedWords(words) {
            const out = [];
            for (const w of words) {
                const n = normAr(w);
                let done = false;
                for (let idx = 2; idx <= n.length - 5; idx++) {
                    if (n.substr(idx, 2) !== 'ال') continue;
                    const prefix = n.slice(0, idx);
                    const rest = n.slice(idx + 2);
                    if (rest.length < 3 || /^(عبد|ابو|ام)$/.test(prefix) || /^(دين|له)$/.test(rest)) continue;
                    if (KNOWN_NAMES.has(prefix) || prefix.endsWith('ي')) {
                        out.push(w.slice(0, idx), w.slice(idx));
                        done = true;
                        break;
                    }
                }
                if (!done) out.push(w);
            }
            return out;
        }

        /* ---------- استخراج الاسم ---------- */
        const NAME_IGNORE = ['وزاره', 'الداخليه', 'المملكه', 'العربيه', 'السعوديه', 'الهويه', 'الوطنيه', 'تاريخ',
            'الاصدار', 'الانتهاء', 'مكان', 'الميلاد', 'الاسم', 'الجنس', 'الديانه', 'رقم', 'بطاقه', 'مقيم',
            'اقامه', 'صوره', 'سعودي', 'ذكر', 'انثي', 'الجنسيه', 'هجري', 'ميلادي', 'اسلام', 'مسلم',
            'رخصه', 'الاقامه'];

        function cleanNameCandidate(raw) {
            const ar = (raw || '').replace(/[^\u0600-\u06FF\s]/g, ' ').replace(/[\u064B-\u065F\u0670\u0640]/g, '');
            return ar.split(/\s+/).filter(w => w.length >= 2 && !NAME_IGNORE.includes(normAr(w)));
        }

        function extractName(ocr) {
            const candidates = [];

            // أ) سطر الاسم بعد قصّه وإعادة قراءته (الأدق)
            if (ocr.nameCrop) {
                const w = cleanNameCandidate(ocr.nameCrop.replace(/\n/g, ' '));
                if (w.length >= 2 && w.length <= 7) candidates.push({ words: w, score: 3 });
            }

            const lines = (ocr.ara || '').split('\n').map(l => l.trim()).filter(Boolean);

            // ب) ما بعد كلمة "الاسم" أو السطر التالي
            for (let i = 0; i < lines.length; i++) {
                if (/الاسم/.test(normAr(lines[i]))) {
                    const after = lines[i].replace(/.*(الاسم|الإسم)\s*[:：]?/, '');
                    let w = cleanNameCandidate(after);
                    if (w.length < 2 && lines[i + 1]) w = cleanNameCandidate(lines[i + 1]);
                    if (w.length >= 2 && w.length <= 7) candidates.push({ words: w, score: 2 });
                    break;
                }
            }

            // ج) احتياطي: سطر عربي نظيف من 3 إلى 5 كلمات
            for (const line of lines) {
                const arabicChars = (line.match(/[\u0600-\u06FF]/g) || []).length;
                if (arabicChars < line.replace(/\s/g, '').length * 0.8) continue;
                const raw = line.split(/\s+/).filter(w => w.length >= 2);
                if (raw.some(w => NAME_IGNORE.includes(normAr(w)))) continue;
                if (raw.length >= 3 && raw.length <= 5) candidates.push({ words: raw, score: 1 });
            }

            if (!candidates.length) return '';
            // نفضّل المصدر الأدق، ما لم يكن أقصر بكلمتين أو أكثر من غيره
            const maxLen = Math.max(...candidates.map(c => c.words.length));
            const good = candidates.filter(c => c.words.length >= maxLen - 1);
            good.sort((x, y) => y.score - x.score || y.words.length - x.words.length);
            return splitMergedWords(good[0].words).join(' ');
        }

        /* ---------- استخراج الجنس ---------- */
        function extractGender(araText) {
            const tokens = normAr(araText).split(/[\s:：\-\|]+/).filter(Boolean);
            if (tokens.some(t => t === 'انثي' || t === 'انثى' || t === 'أنثى')) return 'female';
            if (tokens.some(t => t === 'ذكر' || t === 'ذكرر')) return 'male';
            return '';
        }

        /* ---------- استخراج المدينة من سطر "مكان الميلاد" فقط ---------- */
        const CITY_KEYWORDS = [
            ['الرياض', ['رياض']], ['جدة', ['جده']], ['مكة المكرمة', ['مكه', 'مكرمه']],
            ['المدينة المنورة', ['مدينه', 'منوره']], ['الدمام', ['دمام']], ['الخبر', ['خبر']],
            ['الظهران', ['ظهران']], ['الهفوف', ['هفوف', 'احساء']], ['الطائف', ['طائف', 'طايف']],
            ['تبوك', ['تبوك']], ['أبها', ['ابها']], ['خميس مشيط', ['خميس', 'مشيط']],
            ['جازان', ['جازان', 'جيزان']], ['نجران', ['نجران']], ['حائل', ['حائل', 'حايل']],
            ['بريدة', ['بريده', 'قصيم']], ['عنيزة', ['عنيزه']], ['سكاكا', ['سكاكا', 'جوف']],
            ['عرعر', ['عرعر']], ['ينبع', ['ينبع']], ['الجبيل', ['جبيل']], ['القطيف', ['قطيف']],
            ['بيشة', ['بيشه']], ['الباحة', ['باحه']], ['القريات', ['قريات']], ['رابغ', ['رابغ']],
            ['الخرج', ['خرج']], ['الدوادمي', ['دوادمي']], ['المجمعة', ['مجمعه']]
        ];

        function extractCity(araText) {
            const lines = (araText || '').split('\n').map(l => l.trim()).filter(Boolean);
            for (let i = 0; i < lines.length; i++) {
                const n = normAr(lines[i]);
                if (/الميلاد/.test(n) && /مكان/.test(n)) {
                    const chunk = normAr(lines[i] + ' ' + (lines[i + 1] || ''));
                    const tokens = chunk.split(/[^\u0600-\u06FF]+/).filter(Boolean).map(t => t.replace(/^ال/, ''));
                    for (const [city, kws] of CITY_KEYWORDS) {
                        if (kws.some(k => tokens.includes(k))) return city;
                    }
                }
            }
            return '';
        }

        /* ---------- مكوّن Alpine ---------- */
        function registerForm(init) {
            return {
                name: init.name || '',
                national_id: init.national_id || '',
                city: init.city || '',
                gender: init.gender || '',
                birthType: init.birthType || 'gregorian',
                gDay: init.gDay || '',
                gMonth: init.gMonth || '',
                gYear: init.gYear || '',
                hDay: init.hDay || '',
                hMonth: init.hMonth || '',
                hYear: init.hYear || '',

                idImagePreview: null,
                isScanning: false,
                scanSuccess: false,
                scanError: '',
                scanWarnings: [],
                ocrFilled: { name: false, national_id: false, birth: false, gender: false, city: false },
                formError: '',

                get birthDate() {
                    if (this.birthType === 'gregorian' && this.gYear && this.gMonth && this.gDay) {
                        return `${this.gYear}-${String(this.gMonth).padStart(2, '0')}-${String(this.gDay).padStart(2, '0')}`;
                    }
                    return '';
                },

                get birthComplete() {
                    if (this.birthType === 'gregorian') return !!(this.gYear && this.gMonth && this.gDay);
                    return !!(this.hYear && this.hMonth && this.hDay);
                },

                validateBeforeSubmit(e) {
                    this.formError = '';
                    if (this.isScanning) {
                        e.preventDefault();
                        this.formError = 'يرجى الانتظار حتى انتهاء قراءة الهوية.';
                    } else if (!this.city) {
                        e.preventDefault();
                        this.formError = 'يرجى اختيار المدينة الحالية.';
                    } else if (!this.birthComplete) {
                        e.preventDefault();
                        this.formError = 'يرجى إكمال تاريخ الميلاد (اليوم والشهر والسنة).';
                    }
                },

                async processIDCard(event) {
                    const input = event.target;
                    const file = input.files && input.files[0];

                    this.scanSuccess = false;
                    this.scanError = '';
                    this.scanWarnings = [];
                    this.ocrFilled = { name: false, national_id: false, birth: false, gender: false, city: false };

                    if (!file) { this.idImagePreview = null; return; }

                    if (!/^image\/(jpeg|png)$/.test(file.type)) {
                        this.scanError = 'صيغة الصورة غير مدعومة، يرجى استخدام JPG أو PNG.';
                        input.value = '';
                        this.idImagePreview = null;
                        return;
                    }
                    if (file.size > 4 * 1024 * 1024) {
                        this.scanError = 'حجم الصورة كبير، الحد الأقصى 4 ميجابايت.';
                        input.value = '';
                        this.idImagePreview = null;
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (e) => { this.idImagePreview = e.target.result; };
                    reader.readAsDataURL(file);

                    this.isScanning = true;

                    try {
                        const canvas = await prepareCanvas(file);
                        const ocr = await runOcr(canvas);
                        const texts = [ocr.num, ocr.ara];

                        let filled = 0;

                        // 1) رقم الهوية (يُقبل فقط إذا اجتاز التحقق)
                        const id = extractNationalId(texts);
                        if (id) {
                            this.national_id = id;
                            this.ocrFilled.national_id = true;
                            filled++;
                        } else {
                            this.scanWarnings.push('لم نستطع قراءة رقم الهوية بدقة، يرجى إدخاله يدوياً.');
                        }

                        // 2) تاريخ الميلاد
                        const birth = extractBirthDates(texts);
                        if (birth) {
                            if (birth.g) {
                                this.gYear = String(birth.g.y);
                                this.gMonth = String(birth.g.m);
                                this.gDay = String(birth.g.d);
                            }
                            if (birth.h) {
                                this.hYear = String(birth.h.y);
                                this.hMonth = String(birth.h.m);
                                this.hDay = String(birth.h.d);
                            }
                            if (!birth.g && birth.h) this.birthType = 'hijri';
                            this.ocrFilled.birth = true;
                            filled++;
                            if (!birth.confirmed) {
                                this.scanWarnings.push('تاريخ الميلاد لم يُؤكَّد من التقويمين، يرجى مراجعته.');
                            }
                        } else {
                            this.scanWarnings.push('لم نستطع قراءة تاريخ الميلاد، يرجى اختياره يدوياً.');
                        }

                        // 3) الاسم
                        const fullName = extractName(ocr);
                        if (fullName) {
                            this.name = fullName;
                            this.ocrFilled.name = true;
                            filled++;
                            this.scanWarnings.push('تأكد من الاسم الكامل وأنه مطابق للهوية تماماً.');
                        } else {
                            this.scanWarnings.push('لم نستطع قراءة الاسم، يرجى كتابته يدوياً.');
                        }

                        // 4) الجنس
                        const gender = extractGender(ocr.ara);
                        if (gender) {
                            this.gender = gender;
                            this.ocrFilled.gender = true;
                            filled++;
                        } else {
                            this.scanWarnings.push('لم نستطع قراءة الجنس، يرجى اختياره يدوياً.');
                        }

                        // 5) المدينة (من مكان الميلاد فقط، وقد تختلف عن المدينة الحالية)
                        const cityFound = extractCity(ocr.ara);
                        if (cityFound) {
                            this.city = cityFound;
                            this.ocrFilled.city = true;
                            filled++;
                            this.scanWarnings.push('المدينة أُخذت من مكان الميلاد في الهوية، عدّلها إن كانت مدينتك الحالية مختلفة.');
                        }

                        if (filled === 0) {
                            this.scanError = 'لم نتمكن من التعرف على البيانات، جرّب صورة أوضح أو عبّئ البيانات يدوياً (الصورة ستُرفع مع طلبك).';
                        } else {
                            this.scanSuccess = true;
                        }
                    } catch (err) {
                        console.error('OCR Error:', err);
                        this.scanError = 'تعذرت قراءة الصورة تلقائياً، عبّئ البيانات يدوياً (الصورة ستُرفع مع طلبك).';
                    } finally {
                        this.isScanning = false;
                    }
                }
            };
        }
    </script>
    @endverbatim
@endpush