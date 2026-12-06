<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-data="{
            state: $wire.$entangle(@js($getStatePath())),
            upper: @js(\App\Support\Teeth::UPPER),
            lower: @js(\App\Support\Teeth::LOWER),
            list() { return (Array.isArray(this.state) ? this.state : []).map(String) },
            has(n) { return this.list().includes(String(n)) },
            toggle(n) {
                n = String(n);
                const s = this.list();
                this.state = s.includes(n) ? s.filter(x => x !== n) : [...s, n];
            },
            setGroup(group, on) {
                const s = new Set(this.list());
                group.forEach(n => on ? s.add(String(n)) : s.delete(String(n)));
                this.state = [...s];
            },
            allIn(group) { return group.every(n => this.has(n)) },
            sorted() { return this.list().map(Number).sort((a, b) => a - b).map(n => '#' + n).join(', ') },
        }"
        style="display:flex; flex-direction:column; align-items:center; gap:.75rem;"
    >
        <svg viewBox="{{ \App\Support\Teeth::VIEWBOX }}" style="width:100%; max-width:420px; display:block; user-select:none;" role="group" aria-label="Tooth chart">
            {{-- خطوط الفصل --}}
            <line x1="20" y1="230" x2="400" y2="230" stroke="#cbd5e1" stroke-dasharray="4 4" />
            <line x1="210" y1="195" x2="210" y2="265" stroke="#cbd5e1" stroke-dasharray="4 4" />
            <text x="210" y="160" font-size="13" text-anchor="middle" fill="#94a3b8">Upper</text>
            <text x="210" y="310" font-size="13" text-anchor="middle" fill="#94a3b8">Lower</text>
            <text x="22" y="223" font-size="11" fill="#94a3b8">R</text>
            <text x="398" y="223" font-size="11" text-anchor="end" fill="#94a3b8">L</text>

            @foreach (\App\Support\Teeth::LAYOUT as $n => [$x, $y, $angle, $w, $d])
                <g
                    role="button"
                    tabindex="0"
                    aria-label="Tooth {{ $n }}"
                    x-on:click="toggle({{ $n }})"
                    x-on:keydown.enter.prevent="toggle({{ $n }})"
                    x-on:keydown.space.prevent="toggle({{ $n }})"
                    style="cursor:pointer; outline:none;"
                >
                    <rect
                        x="{{ $x - $w / 2 }}" y="{{ $y - $d / 2 }}"
                        width="{{ $w }}" height="{{ $d }}"
                        rx="{{ $w >= 28 ? 9 : 6 }}"
                        transform="rotate({{ $angle }} {{ $x }} {{ $y }})"
                        stroke-width="1.6"
                        x-bind:fill="has({{ $n }}) ? '#13968f' : '#ffffff'"
                        x-bind:stroke="has({{ $n }}) ? '#0b5f5a' : '#94a3b8'"
                        style="transition: fill .12s ease;"
                    />
                    <text
                        x="{{ $x }}" y="{{ $y + 4 }}"
                        font-size="11" font-weight="700" text-anchor="middle"
                        x-bind:fill="has({{ $n }}) ? '#ffffff' : '#334155'"
                        style="pointer-events:none;"
                    >{{ $n }}</text>
                </g>
            @endforeach
        </svg>

        <div style="display:flex; flex-wrap:wrap; gap:.4rem; justify-content:center;">
            <x-filament::button size="xs" color="gray" x-on:click="setGroup(upper, ! allIn(upper))">Upper arch</x-filament::button>
            <x-filament::button size="xs" color="gray" x-on:click="setGroup(lower, ! allIn(lower))">Lower arch</x-filament::button>
            <x-filament::button size="xs" color="danger" outlined x-on:click="state = []">Clear</x-filament::button>
        </div>

        <div style="font-size:.85rem; text-align:center;">
            <span style="opacity:.6;">Selected:</span>
            <strong x-text="sorted() || 'none'"></strong>
        </div>
    </div>
</x-dynamic-component>
