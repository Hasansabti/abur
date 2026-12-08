@php
    $s = $seatMap[(string) $n] ?? null;
    $bg     = !$s ? '#fff'     : ($s['locked'] ? '#fef3c7' : '#dbeafe');
    $border = !$s ? '#cbd5e1'  : ($s['locked'] ? '#d97706' : '#2563eb');
    $label  = !$s ? '' : ($s['locked'] ? 'مقفل' : \Illuminate\Support\Str::limit($s['name'], 14, '..'));
@endphp
<div style="width:68px; min-height:46px; border:1.5px solid {{ $border }}; background:{{ $bg }}; border-radius:8px; text-align:center; padding:3px 2px; box-sizing:border-box;">
    <div style="font-size:11px; font-weight:900; color:#1e293b;">{{ $n }}</div>
    <div dir="rtl" style="font-size:7.5px; font-weight:800; color:#334155; line-height:1.2;">{{ $label }}</div>
</div>