{{-- Simple SVG bar chart. $data = [['label' => ..., 'value' => ...], ...]; $format = callable for value labels; $gold = bool --}}
@php
    $w = 560; $h = 220; $pad = 28; $base = $h - 28;
    $max = max(1, collect($data)->max('value'));
    $n = max(1, count($data));
    $slot = ($w - $pad * 2) / $n;
    $bw = min(44, $slot * 0.55);
    $fmt = $format ?? fn ($v) => number_format($v);
@endphp
<svg class="chart" viewBox="0 0 {{ $w }} {{ $h }}" role="img" aria-label="{{ $label }}">
    @foreach([0, .5, 1] as $g)
        <line class="grid-line" x1="{{ $pad }}" x2="{{ $w - $pad }}" y1="{{ $base - ($base - 24) * $g }}" y2="{{ $base - ($base - 24) * $g }}"/>
    @endforeach
    @foreach($data as $i => $d)
        @php
            $bh = $d['value'] > 0 ? max(3, ($base - 24) * $d['value'] / $max) : 0;
            $x = $pad + $slot * $i + ($slot - $bw) / 2;
        @endphp
        <g>
            <title>{{ $d['label'] }}: {{ $fmt($d['value']) }}</title>
            <rect @class(['bar', 'gold' => ! empty($gold)]) x="{{ $x }}" y="{{ $base - $bh }}" width="{{ $bw }}" height="{{ $bh }}" rx="4"/>
            @if($d['value'] > 0)<text class="val" x="{{ $x + $bw / 2 }}" y="{{ $base - $bh - 7 }}" text-anchor="middle">{{ $fmt($d['value']) }}</text>@endif
            <text x="{{ $x + $bw / 2 }}" y="{{ $h - 8 }}" text-anchor="middle">{{ $d['label'] }}</text>
        </g>
    @endforeach
</svg>
