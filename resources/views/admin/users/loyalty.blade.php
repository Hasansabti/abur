<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إعدادات نظام النقاط</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-4">
    <form method="POST" action="{{ route('admin.loyalty.update') }}" class="w-full max-w-sm space-y-4 rounded-2xl bg-white p-6 shadow-lg">
        @csrf
        <h1 class="text-xl font-black text-slate-900">نظام النقاط</h1>

        @if (session('success'))
            <p class="rounded-xl bg-emerald-50 p-3 text-sm font-bold text-emerald-700">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-xl bg-rose-50 p-3 text-sm font-bold text-rose-700">{{ $errors->first() }}</p>
        @endif

        <label class="flex items-center justify-between rounded-xl border border-slate-200 p-3 text-sm font-bold">
            تفعيل نظام النقاط
            <input type="checkbox" name="enabled" value="1" class="h-5 w-5 accent-blue-600" @checked(old('enabled', $settings->enabled))>
        </label>

        @foreach ([
            'points_per_100' => ['نقاط تُمنح لكل 100 ريال', '0.01'],
            'sar_per_point' => ['قيمة النقطة بالريال', '0.01'],
            'max_redeem_percent' => ['أقصى خصم من الحجز %', '1'],
        ] as $name => [$label, $step])
            <label class="block text-sm font-bold text-slate-700">{{ $label }}
                <input type="number" name="{{ $name }}" step="{{ $step }}" min="0" required value="{{ old($name, $settings->$name) }}"
                    class="mt-1 h-11 w-full rounded-xl border border-slate-200 px-3">
            </label>
        @endforeach

        <button class="h-11 w-full rounded-xl bg-blue-600 text-sm font-bold text-white hover:bg-blue-700">حفظ</button>
    </form>
</body>
</html>