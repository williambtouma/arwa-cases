<x-filament-panels::page>
    @include('filament.pages.reports.partials.date-range', ['ranges' => [
        'today' => 'Today',
        'this_week' => 'This week',
        'this_month' => 'This month',
        'last_month' => 'Last month',
    ]])

    @php
        $rows = $this->getRows();
    @endphp

    <x-filament::section>
        <x-slot name="heading">Who did what</x-slot>
        <x-slot name="description">Every stage change recorded in the case journeys during the selected period.</x-slot>

        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-size:.875rem;">
                <thead>
                    <tr style="border-bottom:1px solid rgba(127,127,127,.3);">
                        @foreach (['User', 'Total actions', 'Cases touched', 'Opened', 'Lab steps', 'Received from lab', 'Appointments', 'Fitted', 'Revisions / new JO', 'Transfers', 'Last activity'] as $h)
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
                                    {{ $r['user']->type?->getLabel() }}@if ($r['user']->lab) · {{ $r['user']->lab->name }}@endif
                                </div>
                            </td>
                            <td style="padding:.6rem .5rem;"><x-filament::badge>{{ $r['total'] }}</x-filament::badge></td>
                            <td style="padding:.6rem .5rem;">{{ $r['cases'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['opened'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['lab'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['received'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['appointments'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['fitted'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['revisions'] }}</td>
                            <td style="padding:.6rem .5rem;">{{ $r['transfers'] }}</td>
                            <td style="padding:.6rem .5rem; white-space:nowrap; opacity:.75;">{{ $r['last']?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" style="padding:1.5rem; text-align:center; opacity:.6;">No activity in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
