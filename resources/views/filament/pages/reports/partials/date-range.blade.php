<div style="display:flex; flex-wrap:wrap; gap:.75rem; align-items:center;">
    <div style="display:flex; align-items:center; gap:.5rem;">
        <span style="font-size:.85rem; opacity:.7;">From</span>
        <x-filament::input.wrapper>
            <x-filament::input type="date" wire:model.live="from" />
        </x-filament::input.wrapper>
    </div>
    <div style="display:flex; align-items:center; gap:.5rem;">
        <span style="font-size:.85rem; opacity:.7;">To</span>
        <x-filament::input.wrapper>
            <x-filament::input type="date" wire:model.live="to" />
        </x-filament::input.wrapper>
    </div>
    @foreach ($ranges as $key => $label)
        <x-filament::button size="sm" color="gray" wire:click="setRange('{{ $key }}')">{{ $label }}</x-filament::button>
    @endforeach
    <div wire:loading style="font-size:.85rem; opacity:.6;">Calculating…</div>
</div>
