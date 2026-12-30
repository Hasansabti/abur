@props([
    'isFlight' => false,
    'cols' => 5,
    'editable' => false,   // true = المالك يقدر يسحب الباب
    'doorTop' => 70,       // موضع الباب من أعلى الجسم (0 - 100)
    'doorSide' => 'right', // right أو left
    'driverRow' => true,   // true = أول صف مقاعد يكون بمحاذاة السائق
])

@php
    $cols = max((int) $cols, 1);
    $doorTop = min(max((float) ($doorTop ?? 70), 0), 100);
    $doorSide = $doorSide === 'left' ? 'left' : 'right';
    $maxW = max(260, $cols * 58 + 64);
    $svgBase = 'color:var(--bus-line);display:block;width:100%;height:auto;position:relative;z-index:10;overflow:visible;';
    $winBg = 'repeating-linear-gradient(to bottom, transparent 0, transparent 38px, var(--bus-line) 38px, var(--bus-line) 41px)';
@endphp

<style>
    .bus-frame {
        --bus-bg: #ffffff;
        --bus-line: #334155;
        --bus-glass: #e0f2fe;
        --bus-flight-border: #e2e8f0;
        --bus-door: #4f46e5;
    }

    .dark .bus-frame,
    [data-theme="dark"] .bus-frame {
        --bus-bg: #0f172a;
        --bus-line: #94a3b8;
        --bus-glass: #1e293b;
        --bus-flight-border: #334155;
    }

    .bus-door { position: absolute; z-index: 20; width: 40px; height: 8.5rem; color: var(--bus-door); pointer-events: none; }
    .bus-door svg { display: block; width: 100%; height: 100%; overflow: visible; }
    .bus-door.is-editable { pointer-events: auto; cursor: grab; touch-action: none; border-radius: 10px; outline: 2px dashed var(--bus-door); outline-offset: 3px; }
    .bus-door.is-editable:active { cursor: grabbing; }
    .bus-door.is-editable:focus-visible { outline-style: solid; }

    .bus-fill {
        fill: var(--bus-bg);
    }

    .bus-glass {
        fill: var(--bus-glass);
    }

    .bus-nostroke {
        stroke: none;
    }

    .bus-svg,
    .bus-svg * {
        vector-effect: non-scaling-stroke;
    }
    /* شكل أزرار المقاعد داخل الحافلة: ظهر دائري + مسند سفلي + مساند جانبية.
       الألوان تورث من الزر نفسه، فتبقى ألوان الحالات (فاضي / محجوز / مختار) كما هي */
    .bus-seats > button,
    .bus-seats > div > button:only-child {
        position: relative !important;
        overflow: visible !important;
        min-height: 3rem;
        border-style: solid !important;
        border-width: 2px !important;
        border-radius: 14px 14px 6px 6px !important;
    }

    .bus-seats > button::after,
    .bus-seats > div > button:only-child::after {
        content: "";
        position: absolute;
        left: -1px;
        right: -1px;
        bottom: -9px;
        height: 11px;
        border: 2px solid;
        border-color: inherit;
        background-color: inherit;
        border-radius: 4px 4px 10px 10px;
        pointer-events: none;
    }

    .bus-seats > button::before,
    .bus-seats > div > button:only-child::before {
        content: "";
        position: absolute;
        left: -7px;
        right: -7px;
        top: 35%;
        bottom: 2px;
        border-left: 4px solid #94a3b8;
        border-right: 4px solid #94a3b8;
        border-radius: 5px;
        pointer-events: none;
    }
</style>

<div dir="ltr" class="bus-frame" style="position:relative; width:100%; max-width:{{ $maxW }}px; margin:0 auto;">

    @unless ($isFlight)
        {{-- المقدمة: قمرة السائق + الزجاج الأمامي + الباب الأمامي --}}
        <svg class="bus-svg" viewBox="0 0 221 150" style="{{ $svgBase }}" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <g>
                {{-- المرايا الجانبية --}}
                <path d="M2 30 H-1 M219 30 H222" stroke-width="1.8" />
                <rect x="-9" y="22" width="8" height="20" rx="3" class="bus-fill" stroke-width="1.8" />
                <rect x="222" y="22" width="8" height="20" rx="3" class="bus-fill" stroke-width="1.8" />

                {{-- الهيكل --}}
                <path d="M2 150 V46 Q2 4 44 3 H177 Q219 4 219 46 V150" stroke-width="3" class="bus-fill" />
                <path d="M9 150 V48 Q9 12 46 11 H175 Q212 12 212 48 V150" stroke-width="2" />

                {{-- الزجاج الأمامي + المساحات --}}
                <path d="M14 36 Q20 17 52 14 H169 Q201 17 207 36 Q160 26 110.5 26 Q61 26 14 36 Z" class="bus-glass"
                    stroke-width="1.8" />
                <path d="M110.5 14 V26" stroke-width="1.5" />
                <path d="M66 25 L98 17 M155 25 L123 17" stroke-width="2" />
                <circle cx="66" cy="25" r="1.6" class="bus-fill" stroke-width="1.2" />
                <circle cx="155" cy="25" r="1.6" class="bus-fill" stroke-width="1.2" />

                {{-- طبلون القيادة --}}
                <path d="M14 40 Q61 30 110.5 30 Q160 30 207 40 V58 Q160 49 110.5 49 Q61 49 14 58 Z"
                    class="bus-fill" stroke-width="2" />
                <path d="M74 36 H94 M127 36 H147" stroke-width="1.2" />
                <rect x="36" y="37" width="30" height="10" rx="3" stroke-width="1.5" />
                <circle cx="46" cy="42" r="3.2" stroke-width="1.2" />
                <circle cx="56" cy="42" r="3.2" stroke-width="1.2" />
                <rect x="98" y="36" width="25" height="10" rx="2" stroke-width="1.5" />
                <path d="M102 41 H119" stroke-width="1.2" />
                <rect x="168" y="36" width="14" height="10" rx="2" stroke-width="1.5" />

                {{-- المقود --}}
                <path d="M46 49 L47 62 H53 L54 49" class="bus-fill" stroke-width="1.8" />
                <path d="M47 55 H34 M53 55 H63" stroke-width="2.2" />
                <circle cx="50" cy="70" r="20" class="bus-fill" stroke-width="4.5" />
                <circle cx="50" cy="70" r="15.5" stroke-width="1.2" />
                <path d="M35 66 Q42 66 44 68 V73 Q40 72 35 73 Z M65 66 Q58 66 56 68 V73 Q60 72 65 73 Z M46 76 H54 L53 85 H47 Z"
                    class="bus-glass" stroke-width="1.4" />
                <rect x="42" y="64" width="16" height="13" rx="6" class="bus-fill" stroke-width="2" />
                <circle cx="50" cy="70.5" r="2.6" stroke-width="1.2" />

                {{-- مقعد السائق --}}
                <g>
                        <rect x="25" y="100" width="6" height="28" rx="3" class="bus-fill" stroke-width="1.6" />
                        <rect x="69" y="100" width="6" height="28" rx="3" class="bus-fill" stroke-width="1.6" />
                        <rect x="32" y="93" width="36" height="28" rx="9" class="bus-fill" stroke-width="2.2" />
                        <path d="M40 96 V117 M60 96 V117" stroke-width="1" />
                        <rect x="30" y="119" width="40" height="14" rx="6" class="bus-glass" stroke-width="2.2" />
                        <path d="M38 122 V130 M62 122 V130" stroke-width="1" />
                        <rect x="41" y="130" width="18" height="8" rx="4" class="bus-fill" stroke-width="1.8" />
                    </g>

                {{-- ناقل الحركة وفرامل اليد --}}
                <rect x="79" y="78" width="10" height="38" rx="3" stroke-width="1.6" />
                <circle cx="84" cy="86" r="3" stroke-width="1.5" />
                <rect x="82" y="98" width="4" height="14" rx="2" stroke-width="1.3" />

                {{-- حاجز قمرة السائق --}}
                <path d="M9 142 H85 Q91 142 91 136 V80" stroke-width="1.8" />

                {{-- الباب الأمامي (على الجانب الأيمن، أمام مقعد المرافق) --}}
                <rect x="205" y="60" width="15.7" height="30" class="bus-fill bus-nostroke" />
                <path d="M205 60 H220 M205 90 H220" stroke-width="2.6" />
                <path d="M219 61 L232 70 M219 89 L232 80" stroke-width="2" />
                <rect x="192" y="63" width="20" height="24" rx="3" stroke-width="1.6" />
                <path d="M198 65 V85 M205 65 V85" stroke-width="1.2" />
            </g>
        </svg>
    @endunless

    {{-- الجسم --}}
    <div style="display:flow-root; position:relative; background:var(--bus-bg); {{ $isFlight ? 'border-radius:2rem; border:4px solid var(--bus-flight-border);' : '' }}">

        @unless ($isFlight)
            {{-- النوافذ --}}
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; left:0.9%; width:2.7%; background-image:{{ $winBg }};"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; right:0.9%; width:2.7%; background-image:{{ $winBg }};"></div>

            {{-- الجدار المزدوج --}}
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; left:0.9%; border-left:3px solid var(--bus-line);"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; left:3.6%; border-left:2px solid var(--bus-line);"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; right:0.9%; border-right:3px solid var(--bus-line);"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; right:3.6%; border-right:2px solid var(--bus-line);"></div>

            {{-- الباب الأوسط/الخلفي (قابل للتحريك) --}}
            <div class="bus-door {{ $editable ? 'is-editable' : '' }}"
                style="top:calc((100% - 8.5rem) * {{ $doorTop / 100 }}); {{ $doorSide }}:-16px; transform:scaleX({{ $doorSide === 'left' ? -1 : 1 }});"
                @if ($editable)
                    tabindex="0" role="button" aria-label="موضع الباب: اسحبه أو استخدم الأسهم"
                    x-data="{
                        top: @js($doorTop), side: @js($doorSide), dragging: false, grab: 0,
                        clamp(v) { return Math.round(Math.min(100, Math.max(0, v))); },
                        init() {
                            // تغيير الحقول المخفية برمجياً ما يطلق حدث input، فنطلقه بأنفسنا
                            const notify = () => this.$nextTick(() => this.$dispatch('input'));
                            this.$watch('top', notify);
                            this.$watch('side', notify);
                        },
                        start(e) {
                            this.dragging = true;
                            this.grab = e.clientY - this.$el.getBoundingClientRect().top;
                            this.$el.setPointerCapture(e.pointerId);
                        },
                        move(e) {
                            if (!this.dragging) return;
                            const body = this.$el.parentElement.getBoundingClientRect();
                            const room = body.height - this.$el.offsetHeight;
                            if (room > 0) this.top = this.clamp((e.clientY - body.top - this.grab) / room * 100);
                            this.side = e.clientX < body.left + body.width / 2 ? 'left' : 'right';
                        }
                    }"
                    :style="`top:calc((100% - 8.5rem) * ${top / 100}); ${side}:-16px; transform:scaleX(${side === 'left' ? -1 : 1});`"
                    @pointerdown.prevent="start($event)" @pointermove="move($event)"
                    @pointerup="dragging = false" @pointercancel="dragging = false"
                    @keydown.up.prevent="top = clamp(top - 2)" @keydown.down.prevent="top = clamp(top + 2)"
                    @keydown.left.prevent="side = 'left'" @keydown.right.prevent="side = 'right'"
                @endif>
                <svg viewBox="0 0 40 136" preserveAspectRatio="none" fill="none" stroke="currentColor"
                    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    {{-- الفتحة --}}
                    <rect x="6" y="3" width="26" height="130" rx="6" class="bus-fill" stroke-width="2.5" />
                    {{-- درفتا الباب بزجاج --}}
                    <rect x="11" y="9" width="16" height="57" rx="4" class="bus-glass" stroke-width="1.6" />
                    <rect x="11" y="70" width="16" height="57" rx="4" class="bus-glass" stroke-width="1.6" />
                    <path d="M15 17 L22 11 M15 78 L22 72" stroke-width="1.2" opacity=".6" />
                    {{-- المقابض --}}
                    <path d="M23 52 V62 M23 74 V84" stroke-width="2.5" />
                    {{-- عتبة خارجية --}}
                    <path d="M32 14 H37 V122 H32" stroke-width="2" />
                </svg>
                @if ($editable)
                    <input type="hidden" name="door_top" value="{{ $doorTop }}" :value="top">
                    <input type="hidden" name="door_side" value="{{ $doorSide }}" :value="side">
                @endif
            </div>
        @endunless

        {{-- شبكة المقاعد (نفس مقاسات صفحة إنشاء الرحلة: ارتفاع 3rem / فراغ 1rem × .5rem / padding 8%) --}}
        <div class="bus-seats"
            style="position:relative; z-index:10; display:grid; gap:1rem .5rem; padding:.75rem 8% 1.25rem; grid-auto-rows:minmax(3rem, auto); grid-template-columns:repeat({{ $cols }}, minmax(0, 1fr)); {{ !$isFlight && $driverRow ? 'margin-top:calc(-15.84% - 2.25rem);' : '' }}">
            {{ $slot }}
        </div>
    </div>

    @unless ($isFlight)
        {{-- المؤخرة --}}
        <svg class="bus-svg" viewBox="0 0 221 40" style="{{ $svgBase }}" fill="none" stroke="currentColor"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <g>
                <path d="M2 0 V20 Q2 37 30 37 H191 Q219 37 219 20 V0" stroke-width="3" class="bus-fill" />
                <path d="M9 0 V18 Q9 30 34 30 H187 Q212 30 212 18 V0" stroke-width="2" />
                <path d="M2 12 H9 M212 12 H219" stroke-width="1.5" />
                <rect x="88" y="14" width="45" height="9" rx="2" stroke-width="1.5" />
                <path d="M94 18.5 H127" stroke-width="1.2" />
                <rect x="16" y="20" width="14" height="5" rx="2.5" stroke-width="1.5" />
                <rect x="191" y="20" width="14" height="5" rx="2.5" stroke-width="1.5" />
            </g>
        </svg>
    @endunless
</div>