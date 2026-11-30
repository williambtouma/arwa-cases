<x-filament-panels::page>
    @include('filament.pages.reports.partials.date-range', ['ranges' => [
        'this_month' => 'This month',
        'last_month' => 'Last month',
        'last_3_months' => 'Last 3 months',
        'this_year' => 'This year',
    ]])

    @php($rows = $this->getRows())

    <x-filament::section>
        <x-slot name="heading">Lab performance</x-slot>
        <x-slot name="description">
            Based on job orders sent in the selected period. "On time" compares the ready & sent date with the due date.
            Revision % = revisions ÷ (fitted + revisions). "Open now" and "Overdue now" are current, regardless of period.
        </x-slot>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead>
                    <tr style="text-align:start; border-bottom:1px solid rgba(127,127,127,.3);">
                        @foreach (['Lab', 'Sent', 'Urgent', 'Delivered', 'On time', 'Avg days', 'Fitted', 'Revisions', 'Impression problems', 'Lab cost', 'Open now', 'Overdue now', ''] as $h)
                            <th style="padding:.6rem .5rem; text-align:start; font-weight:600; white-space:nowrap;">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        @php
                            $pctColor = fn ($pct, $goodHigh = true) => $pct === null ? 'gray' : ($goodHigh
                                ? ($pct >= 90 ? 'success' : ($pct >= 70 ? 'warning' : 'danger'))
                                : ($pct <= 5 ? 'success' : ($pct <= 15 ? 'warning' : 'danger')));
                        @endphp
                        <tr style="border-bottom:1px solid rgba(127,127,127,.15);">
                            <td style="padding:.6rem .5rem; white-space:nowrap;">
                                <div style="font-weight:600;">{{ $r['lab']->name }}</div>
                                <div style="font-size:.75rem; opacity:.6;">{{ $r['lab']->type?->getLabel() }}</div>
                            </td>
                            <td style="padding:.6rem .5rem;">{{ $r['sent'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['urgent'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['delivered'] }}</td>
                            <td style="padding:.6rem .5rem;">
                                @if ($r['on_time_pct'] !== null)
                                    <x-filament::badge :color="$pctColor($r['on_time_pct'])">{{ $r['on_time_pct'] }}%</x-filament::badge>
                                    <span style="font-size:.75rem; opacity:.6;">{{ $r['on_time'] }}/{{ $r['delivered'] }}</span>
                                @else
                                    <span style="opacity:.5;">-</span>
                                @endif
                            </td>
                            <td style="padding:.6rem .5rem;">{{ $r['avg_days'] ?? '-' }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['fitted'] }}</td>
                            <td style="padding:.6rem .5rem;">
                                {{ $r['revisions'] }}
                                @if ($r['revision_pct'] !== null)
                                    <x-filament::badge size="sm" :color="$pctColor($r['revision_pct'], false)">{{ $r['revision_pct'] }}%</x-filament::badge>
                                @endif
                            </td>
                            <td style="padding:.6rem .5rem;">
                                @if ($r['impression_problems'])
                                    <x-filament::badge color="danger">{{ $r['impression_problems'] }}</x-filament::badge>
                                @else
                                    0
                                @endif
                            </td>
                            <td style="padding:.6rem .5rem; white-space:nowrap;">{{ $r['cost'] ? 'AED ' . number_format($r['cost'], 0) : '-' }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['open_now'] }}</td>
                            <td style="padding:.6rem .5rem;">
                                @if ($r['overdue_now'])
                                    <x-filament::badge color="danger">{{ $r['overdue_now'] }}</x-filament::badge>
                                @else
                                    0
                                @endif
                            </td>
                            <td style="padding:.6rem .5rem; white-space:nowrap;">
                                <x-filament::link :href="\App\Filament\Pages\CaseBoard::getUrl(['lab' => $r['lab']->id])" size="sm">
                                    Open on board
                                </x-filament::link>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" style="padding:1.5rem; text-align:center; opacity:.6;">No job orders in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
