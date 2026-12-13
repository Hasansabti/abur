{{-- نافذتا الفاتورة الإضافية واستلام المبلغ (تُستدعى داخل حلقة الحجوزات) --}}

<template x-teleport="body">
    <div x-show="modal === 'extra'" x-transition.opacity.duration.200ms style="display:none" class="ab-overlay"
        dir="rtl" @click.self="close()">
        <template x-if="mounted.extra">
            <div class="modal-pop ab-modal w-full max-w-md text-right max-h-[90vh] overflow-y-auto">
                <div class="ab-modal-head mb-3">
                    <h3>فاتورة إضافية — BK-{{ $booking->id }}</h3>
                    <button type="button" @click="close()" class="ab-x">✕</button>
                </div>
                <p class="text-xs text-slate-500 mb-3">{{ $booking->customer_name }}</p>

                {{-- طلبات الدفع الإضافية --}}
                @foreach ($booking->extraCharges as $charge)
                    <div class="mb-2 p-2.5 rounded-xl border border-slate-200 text-xs flex justify-between items-center gap-2">
                        <div>
                            <strong>{{ number_format($charge->amount, 2) }} ر.س</strong> — {{ $charge->description }}
                            <span
                                class="mr-1 px-1.5 py-0.5 rounded text-[10px] font-black
                                {{ $charge->status === 'paid' ? 'bg-emerald-100 text-emerald-800'
                    : ($charge->status === 'pending' ? 'bg-amber-100 text-amber-800'
                    : (in_array($charge->status, ['refunded']) ? 'bg-indigo-100 text-indigo-800'
                    : ($charge->status === 'refund_failed' ? 'bg-red-100 text-red-700' : 'bg-slate-200 text-slate-600'))) }}">
                                {{ ['paid' => 'مدفوع', 'pending' => 'بانتظار الدفع', 'cancelled' => 'ملغى', 'refunded' => 'مسترد', 'refund_failed' => 'فشل الاسترداد'][$charge->status] ?? $charge->status }}
                            </span>
                        </div>
                        @if ($charge->status === 'pending')
                            <form method="POST" action="{{ route('agency.extra_charge.cancel', $charge->id) }}">
                                @csrf
                                <button class="text-[10px] font-bold text-red-600">إلغاء</button>
                            </form>
                        @endif
                    </div>
                @endforeach

                {{-- يظهر دائماً (حتى لو في طلبات دفع سابقة) إلا للحجوزات الملغية أو طلبات الإلغاء --}}
                @if (!in_array($booking->status, ['cancelled', 'requestC']))
                    <form method="POST" action="{{ route('agency.bookings.extra_charge.store', $booking->id) }}"
                        class="mt-3 p-3 bg-indigo-50/60 border border-indigo-200 rounded-xl space-y-2">
                        @csrf
                        <h4 class="text-xs font-black text-indigo-900">💳 إنشاء فاتورة إضافية وإرسال رابط دفع</h4>
                        <input type="number" name="amount" step="0.01" min="1" required placeholder="المبلغ (ر.س)"
                            class="w-full border rounded-lg px-3 py-2 text-xs font-bold">
                        <input type="text" name="description" maxlength="255" required
                            placeholder="السبب: مثال: سرير إضافي في الغرفة الثلاثية"
                            class="w-full border rounded-lg px-3 py-2 text-xs font-bold">
                        <button class="w-full bg-indigo-600 text-white rounded-lg py-2 text-xs font-black">إرسال رابط الدفع
                            للمسافر</button>
                    </form>
                @else
                    <p class="text-xs text-slate-400 text-center mt-3">لا يمكن إنشاء فاتورة لحجز ملغي أو عليه طلب إلغاء.</p>
                @endif
            </div>
        </template>
    </div>
</template>

<template x-teleport="body">
    <div x-show="modal === 'receive'" x-transition.opacity.duration.200ms style="display:none" class="ab-overlay"
        dir="rtl" @click.self="close()">
        <template x-if="mounted.receive">
            <div class="modal-pop ab-modal w-full max-w-md text-right max-h-[90vh] overflow-y-auto">
                <div class="ab-modal-head mb-3">
                    <h3>استلام مبلغ — BK-{{ $booking->id }}</h3>
                    <button type="button" @click="close()" class="ab-x">✕</button>
                </div>
                <p class="text-xs text-slate-500 mb-3">{{ $booking->customer_name }}</p>

                {{-- 💵 استلام كاش + سندات القبض --}}
                @foreach ($booking->cashReceipts as $cr)
                    <div class="mb-2 p-2.5 rounded-xl border border-emerald-200 bg-emerald-50/60 text-xs flex justify-between items-center gap-2">
                        <div>
                            <strong>{{ number_format($cr->amount, 2) }} ر.س</strong> نقداً
                            <span class="text-[10px] text-slate-500">— {{ $cr->receipt_no }} — {{ $cr->received_at?->format('Y-m-d') }}</span>
                        </div>
                        <a href="{{ route('agency.bookings.cash.print', $cr->id) }}" target="_blank"
                            class="text-[10px] font-black text-emerald-700 underline">🖨️ سند القبض</a>
                    </div>
                @endforeach

                @if (!in_array($booking->status, ['cancelled', 'requestC']))
                    @php $pendingExtras = $booking->extraCharges->where('status', 'pending'); @endphp
                    <form method="POST" action="{{ route('agency.bookings.cash.store', $booking->id) }}"
                        onsubmit="return confirm('تأكيد استلام المبلغ كاش وإصدار سند قبض؟');"
                        class="mt-3 p-3 bg-emerald-50/60 border border-emerald-200 rounded-xl space-y-2" x-data="{ chargeId: '' }">
                        @csrf
                        <h4 class="text-xs font-black text-emerald-900">💵 استلام مبلغ كاش من العميل</h4>

                        @if ($pendingExtras->count())
                            <select name="extra_charge_id" x-model="chargeId" class="w-full border rounded-lg px-3 py-2 text-xs font-bold">
                                <option value="">دفعة على الحجز (مبلغ حر)</option>
                                @foreach ($pendingExtras as $pc)
                                    <option value="{{ $pc->id }}">سداد فاتورة إضافية: {{ number_format($pc->amount, 2) }} ر.س — {{ \Illuminate\Support\Str::limit($pc->description, 30) }}</option>
                                @endforeach
                            </select>
                        @endif

                        <input type="number" name="amount" step="0.01" min="0.01" placeholder="المبلغ المستلم (ر.س)"
                            x-show="!chargeId" :required="!chargeId" class="w-full border rounded-lg px-3 py-2 text-xs font-bold">
                        <input type="text" name="note" maxlength="255" placeholder="ملاحظة (اختياري)"
                            class="w-full border rounded-lg px-3 py-2 text-xs font-bold">
                        <button class="w-full bg-emerald-600 text-white rounded-lg py-2 text-xs font-black">تسجيل الاستلام وإصدار السند</button>
                    </form>
                @else
                    <p class="text-xs text-slate-400 text-center mt-3">لا يمكن استلام مبلغ لحجز ملغي أو عليه طلب إلغاء.</p>
                @endif
            </div>
        </template>
    </div>
</template>