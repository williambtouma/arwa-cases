<x-filament-panels::page>
    @include('filament.pages.reports.partials.date-range', ['ranges' => [
        'this_week' => 'This week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_3_months' => 'Last 3 months',
    ]])

    @php
        $rows = $this->getRows();
    @endphp

    <x-filament::section>
        <x-slot name="heading">Reception employees and their cases</x-slot>
        <x-slot name="description">
            The reception employee who receives a case from the lab is responsible for it until fitting.
            "Open" and "Late now" are current. "Fitted", "Avg days" and "Alerts" are for the selected period.
            Alerts are sent automatically when a follow-up deadline is passed.
        </x-slot>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead>
                    <tr style="border-bottom:1px solid rgba(127,127,127,.3);">
                        @foreach (['Employee', 'Open cases', 'Late now', 'Fitted', 'Avg days to fit', 'Alerts', 'Alert details', ''] as $h)
                            <th style="padding:.6rem .5rem; text-align:start; font-weight:600; white-space:nowrap;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr style="border-bottom:1px solid rgba(127,127,127,.15);">
                            <td style="padding:.6rem .5rem; white-space:nowrap;">
                                <div style="font-weight:600;">{{ $r['user']->name }}</div>
                                <div style="font-size:.75rem; opacity:.6;">
                                    {{ $r['user']->branches->pluck('name')->implode(', ') ?: '-' }}
                                    @unless ($r['user']->is_active) · inactive @endunless
                                </div>
                            </td>
                            <td style="padding:.6rem .5rem;"><x-filament::badge color="info">{{ $r['open'] }}</x-filament::badge></td>
                            <td style="padding:.6rem .5rem;">
                                @if ($r['late_now'])
                                    <x-filament::badge color="danger">{{ $r['late_now'] }}</x-filament::badge>
                                @else
                                    <x-filament::badge color="success">0</x-filament::badge>
                                @endif
                            </td>
                            <td style="padding:.6rem .5rem;">{{ $r['fitted'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['avg_days'] ?? '-' }}</td>
                            <td style="padding:.6rem .5rem;">
                                @if ($r['alerts'])
                                    <x-filament::badge color="warning">{{ $r['alerts'] }}</x-filament::badge>
                                @else
                                    0
                                @endif
                            </td>
                            <td style="padding:.6rem .5rem; font-size:.78rem;">
                                @forelse ($r['alerts_by_type'] as $type => $count)
                                    <div>{{ $this->alertLabel($type) }}: <strong>{{ $count }}</strong></div>
                                @empty
                                    <span style="opacity:.5;">-</span>
                                @endforelse
                            </td>
                            <td style="padding:.6rem .5rem; white-space:nowrap;">
                                <x-filament::link :href="\App\Filament\Pages\CaseBoard::getUrl(['assignee' => $r['user']->id])" size="sm">
                                    Open on board
                                </x-filament::link>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding:1.5rem; text-align:center; opacity:.6;">No reception employees yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
