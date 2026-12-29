@extends('layouts.agency')

@section('content')
@php
    $statusMap = [
        'pending_quote'    => ['بانتظار التسعير', 'bg-amber-100 text-amber-700'],
        'quoted'           => ['بانتظار موافقة المسافر', 'bg-sky-100 text-sky-700'],
        'awaiting_payment' => ['بانتظار الدفع', 'bg-orange-100 text-orange-700'],
        'payment_review'   => ['إيصال قيد المراجعة', 'bg-purple-100 text-purple-700'],
        'completed'        => ['مكتمل', 'bg-emerald-100 text-emerald-700'],
        'rejected'         => ['مرفوض', 'bg-red-100 text-red-700'],
        'expired'          => ['انتهت مهلة العرض', 'bg-gray-100 text-gray-600'],
        'declined'         => ['ألغاه المسافر', 'bg-gray-100 text-gray-600'],
        'expired'          => ['منتهي', 'bg-gray-100 text-gray-600'],
    ];
@endphp

<div class="space-y-6 text-right" dir="rtl">
    <div>
        <h1 class="text-3xl font-black text-gray-800 tracking-tighter">طلبات التعديل</h1>
        <p class="text-gray-500 font-medium">راجع طلبات المسافرين، سعّرها أو ارفضها.</p>
    </div>

    @if (session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold rounded-xl p-3">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold rounded-xl p-3">{{ $errors->first() }}</div>
    @endif

    <div class="space-y-4">
        @forelse ($reqs as $r)
            @php
                [$label, $cls] = $statusMap[$r->status] ?? [$r->status, 'bg-gray-100 text-gray-600'];
                $newTripId = $r->requested_changes['trip_id'] ?? null;
                $newTrip   = $newTripId ? \App\Models\Agency\Trip::find($newTripId) : null;
                $oldTrip   = $r->booking?->trip;
            @endphp

            <div class="bg-white rounded-3xl border border-gray-100 shadow-sm p-5 space-y-4" x-data="{ quoting: false }">
                <div class="flex flex-wrap justify-between items-start gap-3">
                    <div>
                        <p class="font-black text-gray-800">حجز BK-{{ $r->booking_id }}
                            <span class="text-xs font-bold text-gray-400">— {{ $r->booking?->customer_name ?? $r->user?->name }}</span>
                        </p>
                        <p class="text-[11px] text-gray-400 font-bold">{{ $r->created_at?->format('Y-m-d H:i') }}</p>
                    </div>
                    <span class="px-3 py-1.5 rounded-lg text-[10px] font-black {{ $cls }}">{{ $label }}</span>
                </div>

                {{-- التعديل المطلوب --}}
                <div class="grid sm:grid-cols-2 gap-3 text-xs font-bold">
                    @if ($newTrip)
                        <div class="bg-gray-50 rounded-xl p-3">
                            <p class="text-gray-400 mb-1">الموعد الحالي</p>
                            <p class="text-gray-800">{{ $oldTrip?->departure_at ? \Carbon\Carbon::parse($oldTrip->departure_at)->format('Y-m-d h:i A') : '-' }}</p>
                        </div>
                        <div class="bg-sky-50 border border-sky-100 rounded-xl p-3">
                            <p class="text-sky-500 mb-1">الموعد المطلوب</p>
                            <p class="text-sky-900">{{ \Carbon\Carbon::parse($newTrip->departure_at)->format('Y-m-d h:i A') }}
                                <span class="text-[10px] text-sky-600">({{ $newTrip->available_seats }} مقعد متاح)</span></p>
                        </div>
                    @endif
                    @if ($r->traveler_note)
                        <div class="sm:col-span-2 bg-amber-50 border border-amber-100 rounded-xl p-3">
                            <p class="text-amber-600 mb-1">ملاحظة المسافر</p>
                            <p class="text-slate-800 leading-relaxed">{{ $r->traveler_note }}</p>
                        </div>
                    @endif
                </div>

                {{-- الأسعار --}}
                <div class="flex flex-wrap gap-4 text-xs font-bold">
                    <span class="text-gray-500">الإجمالي الحالي: <b class="text-gray-800">{{ number_format((float) $r->old_total, 2) }}</b> ر.س</span>
                    @if ($r->new_total !== null)
                        <span class="text-gray-500">الإجمالي الجديد: <b class="text-gray-800">{{ number_format((float) $r->new_total, 2) }}</b> ر.س</span>
                        <span class="{{ $r->price_difference > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                            الفرق: {{ number_format((float) $r->price_difference, 2) }} ر.س
                        </span>
                    @endif
                </div>

                @if ($r->agency_note)
                    <p class="text-[11px] text-gray-500 font-bold">ملاحظتك: {{ $r->agency_note }}</p>
                @endif
                @if ($r->reject_reason)
                    <p class="text-[11px] text-rose-600 font-bold">سبب الرفض: {{ $r->reject_reason }}</p>
                @endif

                {{-- إيصال التحويل --}}
                @if ($r->bank_receipt)
                    <a href="{{ asset('storage/' . $r->bank_receipt) }}" target="_blank" class="block max-w-xs">
                        <img src="{{ asset('storage/' . $r->bank_receipt) }}" class="rounded-xl border max-h-48 object-contain" alt="إيصال">
                    </a>
                @endif

                {{-- الإجراءات --}}
                <div class="flex flex-wrap gap-2 pt-2 border-t border-gray-50">
                    @if (in_array($r->status, ['pending_quote', 'quoted']))
                        <button type="button" @click="quoting = !quoting"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-black">
                            {{ $r->status === 'quoted' ? 'إعادة التسعير' : '💰 تسعير الطلب' }}
                        </button>

                        <form method="POST" action="{{ route('agency.modifications.reject', $r->id) }}"
                              class="flex gap-2 items-center" x-data="{ open: false }">
                            @csrf
                            <button type="button" x-show="!open" @click="open = true"
                                class="px-4 py-2 bg-red-50 hover:bg-red-600 hover:text-white text-red-600 rounded-xl text-xs font-black transition">رفض</button>
                            <template x-if="open">
                                <div class="flex gap-2 items-center">
                                    <input type="text" name="reason" required maxlength="1000" placeholder="سبب الرفض"
                                        class="bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                                    <button class="px-4 py-2 bg-red-600 text-white rounded-xl text-xs font-black">تأكيد الرفض</button>
                                </div>
                            </template>
                        </form>
                    @endif

                    @if ($r->status === 'payment_review')
                        <form method="POST" action="{{ route('agency.modifications.confirm', $r->id) }}"
                              onsubmit="return confirm('تأكيد استلام المبلغ وتنفيذ التعديل وإصدار التذكرة؟');">
                            @csrf
                            <button class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-black">✅ تأكيد استلام الدفع</button>
                        </form>
                    @endif
                </div>

                {{-- نموذج التسعير --}}
                <form x-show="quoting" x-cloak x-transition method="POST"
                      action="{{ route('agency.modifications.quote', $r->id) }}"
                      class="bg-blue-50/50 border border-blue-100 rounded-2xl p-4 grid sm:grid-cols-3 gap-3">
                    @csrf
                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">الإجمالي الجديد (ر.س)</label>
                        <input type="number" step="0.01" min="0" name="new_total" required
                            value="{{ $r->new_total ?? $r->old_total }}"
                            class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-black text-gray-500 mb-1">صلاحية العرض (ساعة)</label>
                        <input type="number" min="1" max="168" name="valid_hours" value="48"
                            class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-[11px] font-black text-gray-500 mb-1">ملاحظة للمسافر (اختياري)</label>
                        <textarea name="agency_note" rows="2" maxlength="1000"
                            class="w-full bg-white border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold outline-none"></textarea>
                    </div>
                    <div class="sm:col-span-3 flex justify-end">
                        <button class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-black">إرسال التسعير للمسافر</button>
                    </div>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-3xl border border-gray-100 p-10 text-center text-sm font-bold text-gray-400">
                لا توجد طلبات تعديل حالياً.
            </div>
        @endforelse
    </div>

    {{ $reqs->links() }}
</div>
@endsection