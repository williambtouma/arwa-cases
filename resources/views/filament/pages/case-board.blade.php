<x-filament-panels::page>
    @assets
        <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
    @endassets

    @php
        $readOnly = $this->isReadOnly();
        $isLab = auth()->user()?->isLab();
        $columns = $this->getColumns();
    @endphp

    {{-- الفلاتر --}}
    <div style="display:flex; flex-wrap:wrap; gap:.75rem; align-items:center;">
        @unless ($isLab)
            <div style="min-width:180px;">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="branch">
                        <option value="">All branches</option>
                        @foreach ($this->getBranchOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div style="min-width:180px;">
                <x-filament::input.wrapper>
                    <x-filament::input.select wire:model.live="lab">
                        <option value="">All labs</option>
                        @foreach ($this->getLabOptions() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            @unless (auth()->user()?->isDoctor())
                <div style="min-width:180px;">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="doctor">
                            <option value="">All doctors</option>
                            @foreach ($this->getDoctorOptions() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
                <div style="min-width:180px;">
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="assignee">
                            <option value="">All responsible</option>
                            @foreach ($this->getAssigneeOptions() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>
            @endunless
        @endunless

        <label style="display:flex; align-items:center; gap:.5rem; font-size:.875rem;">
            <x-filament::input.checkbox wire:model.live="urgentOnly" />
            Urgent only
        </label>

        <div wire:loading style="font-size:.875rem; opacity:.6;">Updating…</div>

        @if ($readOnly)
            <x-filament::badge color="gray">View only</x-filament::badge>
        @else
            <span style="font-size:.8rem; opacity:.6;">Drag a card to the next stage. A form opens to confirm the step.</span>
        @endif
    </div>

    {{-- اللوحة --}}
    <div style="display:flex; gap:1rem; overflow-x:auto; padding-bottom:1rem; align-items:flex-start;">
        @foreach ($columns as $key => $column)
            <div
                wire:key="column-{{ $key }}"
                style="flex:0 0 270px; max-width:270px; border-radius:.75rem; padding:.6rem; background:rgba(127,127,127,.08);"
            >
                <div style="display:flex; align-items:center; justify-content:space-between; gap:.5rem; padding:.25rem .25rem .6rem;">
                    <span style="font-weight:600; font-size:.875rem;">{{ $column['label'] }}</span>
                    <x-filament::badge :color="$column['color']" size="sm">{{ $column['count'] }}</x-filament::badge>
                </div>

                <div
                    data-column="{{ $key }}"
                    x-data
                    x-init="
                        const el = $el;
                        const wire = $wire;
                        const boot = () => {
                            if (! window.Sortable) { return setTimeout(boot, 100); }
                            if (el._sortable) { return; }
                            el._sortable = Sortable.create(el, {
                                group: 'cases',
                                sort: false,
                                animation: 150,
                                disabled: @js($readOnly),
                                ghostClass: 'opacity-50',
                                onAdd(evt) {
                                    const item = evt.item;
                                    evt.from.insertBefore(item, evt.from.children[evt.oldIndex] || null);
                                    wire.attemptMove(Number(item.dataset.caseId), evt.to.dataset.column);
                                },
                            });
                        };
                        boot();
                    "
                    style="display:flex; flex-direction:column; gap:.5rem; min-height:140px;"
                >
                    @foreach ($column['cases'] as $case)
                        @php
                            $jo = $case->currentJobOrder;
                            $overdue = $jo?->isOverdue();
                            $issue = $case->followUpIssue();
                        @endphp
                        <div
                            wire:key="case-{{ $case->id }}-{{ $case->status->value }}"
                            data-case-id="{{ $case->id }}"
                            class="fi-section"
                            style="padding:.65rem .75rem; border-radius:.6rem; cursor:{{ $readOnly ? 'default' : 'grab' }}; {{ $jo?->is_urgent ? 'box-shadow: inset 4px 0 0 rgb(239 68 68);' : '' }}"
                        >
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:.4rem;">
                                <a href="{{ $this->caseUrl($case) }}" style="font-weight:700; font-size:.85rem; text-decoration:underline; text-underline-offset:2px;">
                                    {{ $case->case_number }}
                                </a>
                                @if ($jo?->is_urgent)
                                    <x-filament::badge color="danger" size="sm">Urgent</x-filament::badge>
                                @endif
                            </div>

                            <div style="font-size:.85rem; margin-top:.25rem;">
                                {{ $case->patient?->name }}
                                @if ($case->patient?->file_number)
                                    <span style="opacity:.6;">· {{ $case->patient->file_number }}</span>
                                @endif
                            </div>

                            @if ($jo)
                                <div style="font-size:.78rem; opacity:.75; margin-top:.2rem;">
                                    {{ $jo->lab?->name }}@if ($jo->order_number) · #{{ $jo->order_number }}@endif
                                </div>
                                @if (filled($jo->teeth))
                                    <div style="font-size:.75rem; opacity:.7; margin-top:.15rem;">
                                        Teeth: {{ collect($jo->teeth)->implode(', ') }}
                                    </div>
                                @endif
                            @endif

                            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:.3rem; margin-top:.45rem; font-size:.72rem;">
                                @if ($jo?->due_date)
                                    <span style="{{ $overdue ? 'color: rgb(220 38 38); font-weight:700;' : 'opacity:.7;' }}">
                                        Due {{ $jo->due_date->format('d/m') }}{{ $overdue ? ' · overdue' : '' }}
                                    </span>
                                @endif
                                <span style="opacity:.6;" title="{{ $case->status_changed_at?->format('d/m/Y H:i') }}">
                                    {{ $case->status_changed_at?->diffForHumans(short: true) }}
                                </span>
                            </div>

                            @if ($case->assignedTo)
                                <div style="font-size:.75rem; margin-top:.3rem;">
                                    <span style="opacity:.6;">Responsible:</span> <strong>{{ $case->assignedTo->name }}</strong>
                                </div>
                            @endif

                            @if ($issue)
                                <div style="font-size:.75rem; margin-top:.25rem; color: rgb(220 38 38); font-weight:700;">
                                    ⚠ {{ $issue }}
                                </div>
                            @endif

                            <div style="font-size:.72rem; opacity:.6; margin-top:.2rem;">
                                {{ $case->branch?->name }}@if ($case->doctor) · {{ $case->doctor->name }}@endif
                                @if ($key === 'needs_action')
                                    · {{ $case->status->getLabel() }}
                                @endif
                            </div>
                        </div>
                    @endforeach

                    @if ($column['count'] > count($column['cases']))
                        <div style="font-size:.75rem; opacity:.6; text-align:center; padding:.25rem;">
                            + {{ $column['count'] - count($column['cases']) }} more (use the Cases list)
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
