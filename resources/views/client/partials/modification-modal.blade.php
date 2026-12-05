{{-- يعتمد على متغيرات الصفحة الأم: openEditModal و editBookingId --}}
<div x-data="modificationForm()" x-init="$watch('openEditModal', v => v && open(editBookingId))"
    x-show="openEditModal" x-cloak x-transition
    class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm">

    <div @click.away="openEditModal = false" @keydown.escape.window="openEditModal = false"
        class="bg-white w-full max-w-lg rounded-3xl p-6 sm:p-8 shadow-2xl relative border border-slate-100 max-h-[90vh] overflow-y-auto text-right"
        dir="rtl">

        <button type="button" @click="openEditModal = false"
            class="absolute top-6 left-6 text-slate-400 hover:text-slate-600 transition-colors">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>

        <div class="text-center mb-6">
            <div class="w-12 h-12 bg-amber-50 text-amber-500 text-xl flex items-center justify-center rounded-2xl mx-auto mb-2 border border-amber-100">✏️</div>
            <h2 class="text-lg font-black text-slate-900">طلب تعديل الحجز</h2>
            <p x-show="editBookingId" class="text-amber-700 text-xs font-bold mt-1 bg-amber-50 inline-block px-3 py-0.5 rounded-full"
                x-text="'رقم الحجز: #' + editBookingId"></p>
        </div>

        {{-- تحميل --}}
        <div x-show="loading" class="py-10 text-center text-xs font-bold text-slate-400">جاري تحميل خيارات التعديل...</div>

        {{-- تم الإرسال --}}
        <div x-show="sent" x-cloak class="text-center py-4 space-y-4">
            <div class="text-4xl">✅</div>
            <p class="text-sm font-black text-slate-800" x-text="message"></p>
            <button type="button" @click="openEditModal = false; location.reload()"
                class="px-8 py-3 bg-slate-900 hover:bg-sky-600 text-white rounded-xl font-black text-xs transition-all">حسناً</button>
        </div>

        {{-- يوجد طلب مفتوح --}}
        {{-- يوجد طلب مفتوح --}}
<div x-show="!loading && !sent && openRequest" x-cloak class="py-2 space-y-4">

    <div class="text-center">
        <div class="text-4xl mb-2" x-text="openRequest?.status === 'pending_quote' ? '⏳' : (openRequest?.status === 'quoted' ? '💰' : '🧾')"></div>
        <p class="text-sm font-black text-slate-800" x-text="openRequest?.label"></p>
    </div>

    {{-- تفاصيل العرض --}}
    <template x-if="openRequest?.new_total">
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-2 text-xs font-bold">
            <div class="flex justify-between"><span class="text-slate-500">الإجمالي الحالي</span><span x-text="openRequest.old_total + ' ر.س'"></span></div>
            <div class="flex justify-between"><span class="text-slate-500">الإجمالي الجديد</span><span x-text="openRequest.new_total + ' ر.س'"></span></div>
            <div class="flex justify-between pt-2 border-t border-slate-200">
                <span class="text-slate-700" x-text="openRequest.difference > 0 ? 'المطلوب دفعه' : (openRequest.difference < 0 ? 'الفرق لصالحك' : 'بدون فرق')"></span>
                <span class="font-black" :class="openRequest.difference > 0 ? 'text-rose-600' : 'text-emerald-600'"
                      x-text="openRequest.difference_fmt + ' ر.س'"></span>
            </div>
            <p x-show="openRequest.agency_note" class="text-[11px] text-slate-600 bg-amber-50 border border-amber-100 rounded-xl p-2" x-text="'ملاحظة الوكالة: ' + openRequest.agency_note"></p>
            <p x-show="openRequest.expires_at" class="text-[10px] text-slate-400" x-text="'ينتهي العرض: ' + openRequest.expires_at"></p>
        </div>
    </template>

    {{-- موافقة / رفض --}}
    <div x-show="openRequest?.status === 'quoted'" class="flex gap-2">
        <form method="POST" :action="'/client/modifications/' + openRequest?.id + '/accept'" class="w-2/3">
            @csrf
            <button class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-black text-xs">✅ موافق على السعر</button>
        </form>
        <form method="POST" :action="'/client/modifications/' + openRequest?.id + '/decline'" class="w-1/3"
              onsubmit="return confirm('إلغاء طلب التعديل؟');">
            @csrf
            <button class="w-full py-3 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-600 rounded-xl font-black text-xs transition">رفض</button>
        </form>
    </div>

    {{-- رفع إيصال التحويل --}}
    <form x-show="openRequest?.status === 'awaiting_payment'" method="POST" enctype="multipart/form-data"
          :action="'/client/modifications/' + openRequest?.id + '/receipt'" class="space-y-3">
        @csrf
        <label class="block text-xs font-bold text-slate-700">حوّل المبلغ المطلوب ثم ارفع صورة الإيصال</label>
        <input type="file" name="receipt" accept="image/*" required
               class="w-full text-xs bg-slate-50 border border-slate-200 rounded-xl p-2">
        <button class="w-full py-3 bg-slate-900 hover:bg-sky-600 text-white rounded-xl font-black text-xs">رفع الإيصال</button>
    </form>

    <button type="button" @click="openEditModal = false"
        class="w-full py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs">إغلاق</button>
</div>

        {{-- النموذج --}}
        <form x-show="!loading && !sent && !openRequest" x-cloak @submit.prevent="submit(editBookingId)" class="space-y-5">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-2">ماذا تريد تعديله؟</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" @click="trips.length && (kind = 'date')" :disabled="!trips.length"
                        :class="kind === 'date' ? 'bg-sky-600 text-white border-sky-600 shadow-md shadow-sky-600/20' : 'bg-slate-50 text-slate-600 border-slate-200'"
                        class="py-3 px-2 rounded-xl border text-xs font-black transition-all disabled:opacity-40 disabled:cursor-not-allowed">
                        📅 نقل لموعد آخر
                    </button>
                    <button type="button" @click="kind = 'other'"
                        :class="kind === 'other' ? 'bg-sky-600 text-white border-sky-600 shadow-md shadow-sky-600/20' : 'bg-slate-50 text-slate-600 border-slate-200'"
                        class="py-3 px-2 rounded-xl border text-xs font-black transition-all">
                        ✏️ تعديل آخر
                    </button>
                </div>
                <p x-show="!trips.length" class="text-[11px] font-bold text-slate-400 mt-2">لا توجد مواعيد أخرى متاحة لهذه الرحلة حالياً.</p>
            </div>

            {{-- اختيار الموعد --}}
            <div x-show="kind === 'date'" x-transition>
                <label class="block text-xs font-bold text-slate-700 mb-2">اختر الموعد الجديد</label>
                <div class="space-y-2 max-h-52 overflow-y-auto pr-1">
                    <template x-for="t in trips" :key="t.id">
                        <label class="flex items-center justify-between gap-3 p-3 rounded-xl border cursor-pointer transition-all"
                            :class="tripId == t.id ? 'bg-sky-50 border-sky-400' : 'bg-slate-50 border-slate-200 hover:border-sky-300'">
                            <div class="flex items-center gap-3">
                                <input type="radio" name="trip_id" :value="t.id" x-model="tripId" class="text-sky-600 focus:ring-sky-500">
                                <div>
                                    <p class="text-xs font-black text-slate-800" x-text="t.date"></p>
                                    <p class="text-[11px] font-bold text-slate-500" dir="ltr" x-text="t.time"></p>
                                </div>
                            </div>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-100 px-2 py-0.5 rounded-md"
                                x-text="t.seats + ' مقعد متاح'"></span>
                        </label>
                    </template>
                </div>
            </div>

            {{-- الملاحظة --}}
            <div>
                <div class="flex justify-between items-center mb-1.5">
                    <label class="block text-xs font-bold text-slate-700"
                        x-text="kind === 'date' ? 'ملاحظات إضافية (اختياري)' : 'وصف التعديل المطلوب'"></label>
                    <span class="text-[10px] font-bold text-slate-400" x-text="(500 - note.length) + ' حرف متبقي'"></span>
                </div>
                <textarea x-model="note" rows="4" maxlength="500"
                    :placeholder="kind === 'date' ? 'أي تفاصيل تريد إبلاغ الوكالة بها...' : 'مثال: أبي أضيف غرفة ثنائية، أو وجبات غداء لشخصين...'"
                    class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-xs font-medium focus:bg-white focus:border-amber-500 outline-none transition-all resize-none text-right"></textarea>
            </div>

            <div class="text-[11px] font-bold text-sky-800 bg-sky-50 border border-sky-100 rounded-xl p-3 leading-relaxed">
                ℹ️ ستراجع الوكالة طلبك وترسل لك السعر الجديد. لن يُطبَّق أي تعديل قبل موافقتك وسداد أي فرق في السعر.
            </div>

            <p x-show="error" x-text="error" class="text-xs font-bold text-rose-600 bg-rose-50 border border-rose-100 rounded-xl p-3"></p>

            <div class="flex items-center gap-3">
                <button type="button" @click="openEditModal = false"
                    class="w-1/3 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold text-xs transition-all">إلغاء</button>
                <button type="submit" :disabled="!canSubmit"
                    class="w-2/3 py-3 bg-slate-900 hover:bg-amber-600 text-white rounded-xl font-black text-xs shadow-md transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                    <span x-text="submitting ? 'جاري الإرسال...' : 'إرسال طلب التعديل ✨'"></span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function modificationForm() {
        const optionsUrl = (id) => @js(route('client.modifications.options', ['booking' => '__ID__'])).replace('__ID__', id);
        const storeUrl = (id) => @js(route('client.modifications.store', ['booking' => '__ID__'])).replace('__ID__', id);

        return {
            loading: false,
            submitting: false,
            sent: false,
            message: '',
            error: '',
            kind: 'date',
            tripId: '',
            note: '',
            trips: [],
            openRequest: null,

            get canSubmit() {
                if (this.submitting || this.loading) return false;
                return this.kind === 'date' ? !!this.tripId : this.note.trim().length >= 5;
            },

            async open(id) {
                Object.assign(this, { sent: false, message: '', error: '', tripId: '', note: '', trips: [], openRequest: null });
                this.loading = true;
                try {
                    const r = await fetch(optionsUrl(id), { headers: { Accept: 'application/json' } });
                    if (!r.ok) throw new Error();
                    const d = await r.json();
                    this.trips = d.trips || [];
                    this.openRequest = d.open_request;
                    this.kind = this.trips.length ? 'date' : 'other';
                } catch (e) {
                    this.error = 'تعذر تحميل خيارات التعديل، أغلق النافذة وحاول مرة أخرى.';
                } finally {
                    this.loading = false;
                }
            },

            async submit(id) {
                if (!this.canSubmit) return;
                this.submitting = true;
                this.error = '';

                const body = { note: this.note.trim() };
                if (this.kind === 'date') body.trip_id = this.tripId;

                try {
                    const r = await fetch(storeUrl(id), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(body)
                    });
                    const d = await r.json().catch(() => ({}));

                    if (r.ok) {
                        this.message = d.message || 'تم إرسال طلب التعديل.';
                        this.sent = true;
                    } else {
                        this.error = Object.values(d.errors || {})[0]?.[0] || d.message || 'حدث خطأ أثناء الإرسال.';
                    }
                } catch (e) {
                    this.error = 'حدث خطأ في الاتصال بالسيرفر.';
                } finally {
                    this.submitting = false;
                }
            }
        };
    }
</script>