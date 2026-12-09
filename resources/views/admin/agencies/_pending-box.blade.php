{{-- يستقبل: $title, $agencyId, $approveRoute, $rejectRoute, $rows (label=>value), $docUrl --}}
<div class="p-3.5 bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 rounded-2xl space-y-3">
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-black text-amber-800">📑 {{ $title }}</span>
        <span class="text-[10px] bg-amber-200/60 text-amber-900 font-bold px-2 py-0.5 rounded-md">بانتظار الاعتماد</span>
    </div>

    <div class="grid grid-cols-2 gap-2 text-xs bg-white/70 p-2.5 rounded-xl border border-amber-100">
        @foreach ($rows as $label => [$old, $new])
            <div class="col-span-2 sm:col-span-1">
                <span class="block text-[10px] text-slate-400 font-bold">{{ $label }}</span>
                @if ((string) $old !== (string) $new)
                    <span class="block text-[11px] text-slate-400 line-through" dir="auto">{{ $old ?: '—' }}</span>
                    <span class="font-black text-emerald-700" dir="auto">{{ $new ?: '—' }}</span>
                @else
                    <span class="font-black text-slate-800" dir="auto">{{ $new ?: '—' }}</span>
                @endif
            </div>
        @endforeach
    </div>

    <div class="flex items-center justify-between gap-2 flex-wrap">
        @if ($docUrl)
            <a href="{{ $docUrl }}" target="_blank" rel="noopener"
                class="text-xs font-bold text-indigo-600 bg-indigo-50 px-3 py-1.5 rounded-xl border border-indigo-100">📄 معاينة الوثيقة الجديدة ↗</a>
        @else
            <span class="text-[10px] text-slate-400 italic">لم يتم إرفاق ملف جديد</span>
        @endif

        <div class="flex items-center gap-2" x-data="{ rejecting: false }">
            <form action="{{ $approveRoute }}" method="POST" onsubmit="return confirm('اعتماد هذا التعديل؟')">
                @csrf
                <button class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-extrabold">اعتماد ✓</button>
            </form>

            <button type="button" @click="rejecting = !rejecting"
                class="px-3 py-1.5 bg-rose-50 text-rose-600 rounded-xl text-xs font-bold border border-rose-200/60">رفض</button>

            <form x-show="rejecting" x-cloak action="{{ $rejectRoute }}" method="POST" class="flex items-center gap-1.5 w-full mt-2">
                @csrf
                <input type="text" name="reason" placeholder="سبب الرفض (يظهر للوكالة)"
                    class="flex-1 bg-white border border-rose-200 rounded-lg px-2 py-1.5 text-xs font-bold outline-none">
                <button class="px-3 py-1.5 bg-rose-600 text-white rounded-lg text-xs font-bold">تأكيد الرفض</button>
            </form>
        </div>
    </div>
</div>
