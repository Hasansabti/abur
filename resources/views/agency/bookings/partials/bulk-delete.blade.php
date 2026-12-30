{{-- زر وحذف جماعي لحجوزات رحلة: @include('agency.bookings.partials.bulk-delete') --}}
<div dir="rtl" x-data="{
    open: false, loading: false, tripId: '', trips: [], bookings: [], selected: [],
    get selectable() { return this.bookings.filter(b => !b.protected).map(b => b.id); },
    get allSelected() { return this.selectable.length > 0 && this.selected.length === this.selectable.length; },
    async request(url, options = {}) {
        const res = await fetch(url, { ...options, headers: {
            'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}'
        } });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(data.message || 'حدث خطأ، حاول مرة أخرى.');
        return data;
    },
    async show() {
        this.open = true; this.tripId = ''; this.bookings = []; this.selected = [];
        try { this.trips = (await this.request('{{ route('agency.bookings.bulk.list') }}')).trips;
              const current = @js((string) request('trip_id', ''));
              if (this.trips.some(t => String(t.id) === current)) {
                  this.tripId = current;
                  await this.loadBookings();
              } }
        catch (e) { alert(e.message); }
    },
    async loadBookings() {
        this.bookings = []; this.selected = [];
        const id = this.tripId;
        if (!id) return;
        this.loading = true;
        try {
            const data = await this.request('{{ route('agency.bookings.bulk.list') }}?trip_id=' + id);
            if (id === this.tripId) this.bookings = data.bookings;
        } catch (e) { alert(e.message); }
        this.loading = false;
    },
    async destroySelected() {
        if (!confirm('سيتم حذف ' + this.selected.length + ' حجز ولا يمكن التراجع. متأكد؟')) return;
        this.loading = true;
        try {
            const data = await this.request('{{ route('agency.bookings.bulk.destroy') }}', {
                method: 'DELETE',
                body: JSON.stringify({ trip_id: this.tripId, booking_ids: this.selected })
            });
            alert(data.message);
            location.reload();
        } catch (e) { alert(e.message); this.loading = false; }
    }
}">
    <button type="button" @click="show()"
        class="ab-btn" style="color:#e11d48; border-color:#fecdd3;">
        🗑️ حذف حجوزات رحلة
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity @keydown.escape.window="open = false" dir="rtl"
            class="fixed inset-0 z-[2000] flex items-center justify-center p-4 bg-slate-950/60">
            <div @click.outside="open = false"
                class="bg-white w-full max-w-xl max-h-[90vh] flex flex-col rounded-3xl p-6 gap-4 text-right">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-black text-slate-900">حذف حجوزات رحلة</h2>
                    <button type="button" @click="open = false" class="text-slate-400 text-xl">✕</button>
                </div>

                <select x-model="tripId" @change="loadBookings()" :disabled="loading"
                    class="w-full border border-slate-200 rounded-xl p-3 text-sm font-bold">
                    <option value="">اختر الرحلة</option>
                    <template x-for="t in trips" :key="t.id">
                        <option :value="t.id" :selected="String(t.id) === String(tripId)" x-text="t.label"></option>
                    </template>
                </select>

                <p x-show="loading" class="text-center text-xs font-bold text-slate-400">جاري التحميل...</p>
                <p x-show="!loading && tripId && !bookings.length" class="text-center text-xs font-bold text-slate-400">لا توجد حجوزات لهذه الرحلة</p>

                <label x-show="selectable.length" class="flex items-center gap-2 text-sm font-black cursor-pointer">
                    <input type="checkbox" :checked="allSelected"
                        @change="selected = $event.target.checked ? selectable : []">
                    تحديد الكل (<span x-text="selectable.length"></span>)
                </label>

                <div class="overflow-y-auto space-y-2 min-h-0">
                    <template x-for="b in bookings" :key="b.id">
                        <label class="flex items-center gap-3 border border-slate-200 rounded-xl p-3 text-xs font-bold"
                            :class="b.protected ? 'opacity-50' : 'cursor-pointer hover:bg-slate-50'">
                            <input type="checkbox" :disabled="b.protected" :checked="selected.includes(b.id)"
                                @change="selected = $event.target.checked ? [...selected, b.id] : selected.filter(i => i !== b.id)">
                            <div class="flex-1">
                                <div class="text-slate-900" x-text="'#' + b.id + ' - ' + b.name"></div>
                                <div class="text-slate-400" x-text="b.seats + ' مقعد | ' + (b.phone || '')"></div>
                                <div x-show="b.protected" class="text-rose-600">مدفوع من العميل: استخدم إلغاء الحجز</div>
                            </div>
                            <div class="text-left">
                                <div x-text="b.total.toFixed(2) + ' ر.س'"></div>
                                <div x-show="b.paid > 0" class="text-amber-600" x-text="'مدفوع ' + b.paid.toFixed(2)"></div>
                            </div>
                        </label>
                    </template>
                </div>

                <button type="button" @click="destroySelected()" :disabled="!selected.length || loading"
                    class="w-full py-3 bg-rose-600 text-white rounded-xl text-sm font-black disabled:opacity-40"
                    x-text="'حذف المحدد (' + selected.length + ')'"></button>
            </div>
        </div>
    </template>
</div>