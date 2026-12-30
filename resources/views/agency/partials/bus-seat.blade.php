@php
    $s = $seatMap[(string) $n] ?? null;
    // [خلفية المقعد، الحدود، الظهر والمساند]
    [$bg, $border, $soft] = !$s
        ? ['#ffffff', '#94a3b8', '#e2e8f0']                 // فاضي
        : ($s['locked']
            ? ['#fffbeb', '#d97706', '#fde68a']             // مقفل
            : ['#eff6ff', '#2563eb', '#bfdbfe']);           // محجوز
    $label = !$s ? '' : ($s['locked'] ? 'مقفل' : \Illuminate\Support\Str::limit($s['name'], 10, '..'));
@endphp
<div title="{{ $s && !$s['locked'] ? $s['name'] : '' }}" style="position:relative; width:100%; max-width:56px; height:52px; margin:0 auto;">
    {{-- المساند الجانبية --}}
    <div style="position:absolute; left:0; top:12px; bottom:9px; width:6px; border-radius:4px; background:{{ $soft }}; border:1.5px solid {{ $border }}; box-sizing:border-box;"></div>
    <div style="position:absolute; right:0; top:12px; bottom:9px; width:6px; border-radius:4px; background:{{ $soft }}; border:1.5px solid {{ $border }}; box-sizing:border-box;"></div>
    {{-- قاعدة المقعد --}}
    <div style="position:absolute; left:4px; right:4px; top:0; bottom:9px; border-radius:12px 12px 7px 7px; background:{{ $bg }}; border:2px solid {{ $border }}; box-sizing:border-box; display:flex; flex-direction:column; align-items:center; justify-content:center; overflow:hidden;">
        <div style="font-size:13px; font-weight:900; color:#1e293b; line-height:1.1;">{{ $n }}</div>
        @if ($label)
            <div dir="rtl" style="max-width:100%; white-space:nowrap; overflow:hidden; font-size:7.5px; font-weight:800; color:#334155; line-height:1.3;">{{ $label }}</div>
        @endif
    </div>
    {{-- ظهر المقعد --}}
    <div style="position:absolute; left:3px; right:3px; bottom:0; height:12px; border-radius:5px 5px 9px 9px; background:{{ $soft }}; border:2px solid {{ $border }}; box-sizing:border-box;"></div>
</div>