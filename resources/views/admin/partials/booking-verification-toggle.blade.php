@php $required = \App\Models\Admin\PlatformSetting::requiresVerification(); @endphp

<form method="POST" action="{{ route('admin.settings.booking_verification') }}"
    onsubmit="return confirm('{{ $required ? 'السماح لغير الموثقين بالحجز؟' : 'قصر الحجز على الموثقين فقط؟' }}')"
    class="overflow-hidden rounded-xl border border-slate-200 bg-white">
    @csrf
    <input type="hidden" name="require_verification" value="{{ $required ? 0 : 1 }}">

    <div class="flex items-center justify-between bg-slate-900 p-4 text-white">
        <div>
            <h3 class="text-sm font-black">شرط توثيق الهوية</h3>
            <p class="text-[11px] font-bold {{ $required ? 'text-emerald-400' : 'text-slate-400' }}">
                {{ $required ? 'مفعّل' : 'متوقف' }}
            </p>
        </div>

        <button type="submit" role="switch" aria-checked="{{ $required ? 'true' : 'false' }}"
            aria-label="شرط توثيق الهوية للحجز" dir="ltr"
            class="h-7 w-12 rounded-full p-1 transition {{ $required ? 'bg-emerald-500' : 'bg-slate-600' }}">
            <span class="block h-5 w-5 rounded-full bg-white transition {{ $required ? 'translate-x-5' : '' }}"></span>
        </button>
    </div>

    <p class="p-4 text-xs font-bold text-slate-600">
        {{ $required ? 'الحجز للمسافرين الموثقين فقط.' : 'المسافر غير الموثق يقدر يحجز.' }}
    </p>
</form>