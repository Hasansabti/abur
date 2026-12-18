@props(['isFlight' => false, 'cols' => 5])

@php
    $cols = max((int) $cols, 1);
    $maxW = max(260, $cols * 58 + 64);
    $svgBase = 'color:var(--bus-line);display:block;width:100%;height:auto;position:relative;z-index:10;overflow:visible;';
    $winBg = 'repeating-linear-gradient(to bottom, transparent 0, transparent 38px, var(--bus-line) 38px, var(--bus-line) 41px)';
@endphp

<style>
    .bus-frame {
        --bus-bg: #ffffff;
        --bus-line: #334155;
        --bus-flight-border: #e2e8f0;
    }

    .dark .bus-frame,
    [data-theme="dark"] .bus-frame {
        --bus-bg: #0f172a;
        --bus-line: #94a3b8;
        --bus-flight-border: #334155;
    }

    .bus-fill {
        fill: var(--bus-bg);
    }

    .bus-svg,
    .bus-svg * {
        vector-effect: non-scaling-stroke;
    }
</style>

<div dir="ltr" class="bus-frame" style="position:relative; width:100%; max-width:{{ $maxW }}px; margin:0 auto;">

    @unless ($isFlight)
        {{-- المقدمة --}}
        <svg class="bus-svg" viewBox="0 0 221 150" style="{{ $svgBase }}" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <g>
                <path d="M2 150 V46 Q2 4 44 3 H177 Q219 4 219 46 V150" stroke-width="3" class="bus-fill" />
                <path d="M9 150 V48 Q9 12 46 11 H175 Q212 12 212 48 V150" stroke-width="2" />
                <path d="M2 70 H9 M2 100 H9 M2 130 H9 M212 112 H219 M212 132 H219" stroke-width="1.5" />
                <path d="M14 30 Q52 13 96 22 Q124 28 134 45 Q142 32 150 20" />
                <path d="M16 36 Q54 20 94 28" stroke-width="1.2" />
                <rect x="14" y="38" width="17" height="8" rx="2" stroke-width="1.5" />
                <path d="M17 50 H29 M17 53 H29 M17 56 H29" stroke-width="1.2" />
                <g transform="rotate(16 98 38)">
                    <rect x="86" y="32" width="24" height="9" rx="2" stroke-width="1.5" />
                    <path d="M90 35 H106 M90 38 H106" stroke-width="1" />
                </g>
                <g transform="rotate(-12 54 56)">
                    <ellipse cx="54" cy="56" rx="23" ry="17" stroke-width="2.5" />
                    <ellipse cx="54" cy="56" rx="15" ry="10.5" stroke-width="1.5" />
                    <circle cx="54" cy="56" r="4.5" stroke-width="1.5" />
                    <path d="M31 56 H49.5 M58.5 56 H77 M54 60.5 V73" stroke-width="1.8" />
                </g>
                <rect x="24" y="84" width="52" height="46" rx="11" stroke-width="2.5" />
                <rect x="31" y="91" width="34" height="26" rx="7" stroke-width="1.5" />
                <rect x="36" y="121" width="24" height="6" rx="3" stroke-width="1.5" />
                <rect x="79" y="92" width="10" height="26" rx="3" stroke-width="1.8" />
                <circle cx="92" cy="98" r="3" stroke-width="1.5" />
                <path d="M89 100 H91" stroke-width="1.5" />
                <rect x="146" y="46" width="36" height="42" rx="4" stroke-width="2" />
                <rect x="152" y="52" width="24" height="30" rx="3" stroke-width="1.5" />
                <path d="M126 93 H193 M126 97 H193" stroke-width="2" />
                <circle cx="187" cy="89" r="2.5" stroke-width="1.5" />
                <path d="M189 90 L204 98 H213" stroke-width="2" />
                <g transform="rotate(-8 218 92)">
                    <rect x="213" y="76" width="9" height="30" rx="2" class="bus-fill" stroke-width="2" />
                </g>
            </g>
        </svg>
    @endunless

    {{-- الجسم --}}
    <div style="position:relative; background:var(--bus-bg); {{ $isFlight ? 'border-radius:2rem; border:4px solid var(--bus-flight-border);' : '' }}">

        @unless ($isFlight)
            {{-- النوافذ --}}
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; left:0.9%; width:2.7%; background-image:{{ $winBg }};"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; right:0.9%; width:2.7%; background-image:{{ $winBg }};"></div>

            {{-- الجدار المزدوج --}}
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; left:0.9%; border-left:3px solid var(--bus-line);"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; left:3.6%; border-left:2px solid var(--bus-line);"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; right:0.9%; border-right:3px solid var(--bus-line);"></div>
            <div style="position:absolute; top:0; bottom:0; z-index:0; pointer-events:none; right:3.6%; border-right:2px solid var(--bus-line);"></div>

            {{-- الباب الخلفي --}}
            <svg class="bus-svg" viewBox="0 0 80 64"
                style="color:var(--bus-line); position:absolute; z-index:5; pointer-events:none; right:-4%; top:60%; width:34%; overflow:visible;"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                <g>
                    <rect x="2" y="0" width="52" height="46" rx="4" class="bus-fill" />
                    <rect x="8" y="6" width="30" height="34" rx="3" stroke-width="1.5" />
                    <path d="M42 8 V38" stroke-width="1.5" />
                    <path d="M2 52 H54 M2 56 H54" stroke-width="2" />
                    <circle cx="58" cy="50" r="2.5" stroke-width="1.5" />
                    <path d="M60 51 L68 56 H74" stroke-width="2" />
                    <g transform="rotate(-8 76 56)">
                        <rect x="72" y="44" width="7" height="24" rx="2" class="bus-fill" />
                    </g>
                </g>
            </svg>
        @endunless

        {{-- شبكة المقاعد (نفس مقاسات صفحة إنشاء الرحلة: ارتفاع 3rem / فراغ 1rem × .5rem / padding 8%) --}}
        <div
            style="position:relative; z-index:10; display:grid; gap:1rem .5rem; padding:.75rem 8% 1.25rem; grid-template-columns:repeat({{ $cols }}, minmax(0, 1fr));">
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
            </g>
        </svg>
    @endunless
</div>