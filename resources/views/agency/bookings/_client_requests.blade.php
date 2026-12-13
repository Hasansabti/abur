@php
    $typeNames = ['single' => 'فردية', 'double' => 'ثنائية', 'triple' => 'ثلاثية', 'quad' => 'رباعية'];
@endphp

@if (!empty($booking->room_bed_types))
    <div class="mb-3">
        <h4 class="text-xs font-black text-slate-700 mb-1">🛌 أسرّة الغرف المطلوبة</h4>
        <ul class="text-xs space-y-1">
            @foreach ($booking->room_bed_types as $uid => $bed)
                @php [$type, $num] = array_pad(explode('_', $uid), 2, ''); @endphp
                <li class="bg-slate-50 border border-slate-200 rounded-lg px-2 py-1">
                    غرفة {{ $typeNames[$type] ?? $type }} #{{ $num }}:
                    <strong>{{ config("bed_types.$type.$bed", $bed) }}</strong>
                </li>
            @endforeach
        </ul>
    </div>
@endif

@if ($booking->agency_note)
    <div
        class="mb-3 p-3 rounded-xl border {{ $booking->agency_note_status === 'pending' ? 'bg-amber-50 border-amber-300' : 'bg-slate-50 border-slate-200' }}">
        <div class="flex justify-between items-center mb-1">
            <h4 class="text-xs font-black">📝 ملاحظة العميل</h4>
            @if ($booking->agency_note_status === 'pending')
                <span class="text-[10px] font-black bg-amber-200 text-amber-900 px-2 py-0.5 rounded-md">بانتظار
                    المراجعة</span>
            @elseif ($booking->agency_note_status === 'answered')
                <span class="text-[10px] font-black bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-md">تم
                    الرد</span>
            @endif
        </div>
        <p class="text-xs font-bold text-slate-700 whitespace-pre-line">{{ $booking->agency_note }}</p>

        @if ($booking->agency_note_status === 'pending')
            <form method="POST" action="{{ route('agency.bookings.note_handled', $booking->id) }}" class="mt-2">
                @csrf
                <button class="text-[10px] font-bold text-slate-500 underline">إغلاق الملاحظة (لا تحتاج مبلغاً
                    إضافياً)</button>
            </form>
        @endif
    </div>
@endif