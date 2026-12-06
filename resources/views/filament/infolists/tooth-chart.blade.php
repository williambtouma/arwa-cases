@php
    $selected = \App\Support\Teeth::normalize($getState());
@endphp

<div style="display:flex; flex-direction:column; align-items:center; gap:.4rem;">
    <svg viewBox="{{ \App\Support\Teeth::VIEWBOX }}" style="width:100%; max-width:300px; display:block;" role="img" aria-label="Selected teeth: {{ implode(', ', $selected) ?: 'none' }}">
        <line x1="20" y1="230" x2="400" y2="230" stroke="#cbd5e1" stroke-dasharray="4 4" />
        <line x1="210" y1="195" x2="210" y2="265" stroke="#cbd5e1" stroke-dasharray="4 4" />
        <text x="22" y="223" font-size="11" fill="#94a3b8">R</text>
        <text x="398" y="223" font-size="11" text-anchor="end" fill="#94a3b8">L</text>

        @foreach (\App\Support\Teeth::LAYOUT as $n => [$x, $y, $angle, $w, $d])
            @php $on = in_array((string) $n, $selected, true); @endphp
            <rect
                x="{{ $x - $w / 2 }}" y="{{ $y - $d / 2 }}"
                width="{{ $w }}" height="{{ $d }}"
                rx="{{ $w >= 28 ? 9 : 6 }}"
                transform="rotate({{ $angle }} {{ $x }} {{ $y }})"
                stroke-width="1.6"
                fill="{{ $on ? '#13968f' : '#ffffff' }}"
                stroke="{{ $on ? '#0b5f5a' : '#cbd5e1' }}"
            />
            <text x="{{ $x }}" y="{{ $y + 4 }}" font-size="11" font-weight="700" text-anchor="middle" fill="{{ $on ? '#ffffff' : '#94a3b8' }}">{{ $n }}</text>
        @endforeach
    </svg>
    <div style="font-size:.8rem;">{{ \App\Support\Teeth::format($selected) }}</div>
</div>
