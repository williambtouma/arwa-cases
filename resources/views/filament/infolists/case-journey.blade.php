@php
    /** @var \App\Models\DentalCase $case */
    $case = $getRecord();
    $logs = $case->stageLogs()->with(['user', 'branch'])->get();

    // شكل كل نوع حدث: [أيقونة، لون]
    $style = function (string $event): array {
        return match (true) {
            str_starts_with($event, 'alert.') => ['heroicon-o-bell-alert', '#dc2626'],
            $event === 'lab.impression_problem', $event === 'job_order.email_failed', $event === 'case.cancelled', $event === 'appointment.no_show' => ['heroicon-o-exclamation-triangle', '#dc2626'],
            $event === 'case.fitted' => ['heroicon-o-check-circle', '#16a34a'],
            $event === 'clinic.received', $event === 'transfer.received' => ['heroicon-o-check-badge', '#16a34a'],
            $event === 'lab.dispatched' => ['heroicon-o-truck', '#13968f'],
            str_starts_with($event, 'lab.') => ['heroicon-o-beaker', '#1f4e9c'],
            $event === 'case.revision_requested', $event === 'appointment.problem' => ['heroicon-o-arrow-path', '#d97706'],
            str_starts_with($event, 'appointment.') => ['heroicon-o-calendar-days', '#1f4e9c'],
            str_starts_with($event, 'transfer.') => ['heroicon-o-arrows-right-left', '#d97706'],
            in_array($event, ['case.assigned', 'case.reassigned'], true) => ['heroicon-o-user-circle', '#64748b'],
            str_starts_with($event, 'job_order.email') => ['heroicon-o-envelope', '#64748b'],
            default => ['heroicon-o-document-plus', '#13968f'],
        };
    };

    $dayLabel = function ($date): string {
        if ($date->isToday()) return 'Today';
        if ($date->isYesterday()) return 'Yesterday';
        return $date->format('l, d M Y');
    };

    $groups = $logs->groupBy(fn ($log) => $log->created_at->toDateString());
@endphp

@if ($logs->isEmpty())
    <div style="font-size:.875rem; opacity:.6;">No activity yet.</div>
@else
    <div>
        @foreach ($groups as $day => $dayLogs)
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; opacity:.55; margin: {{ $loop->first ? '0' : '1rem' }} 0 .6rem;">
                {{ $dayLabel($dayLogs->first()->created_at) }}
            </div>

            <ol style="list-style:none; margin:0; padding:0; position:relative;">
                @foreach ($dayLogs as $log)
                    @php
                        [$icon, $color] = $style($log->event);
                        $statusChanged = $log->from_status !== $log->to_status;
                        $isLast = $loop->last;
                    @endphp
                    <li style="position:relative; display:flex; gap:.75rem; padding-bottom: {{ $isLast ? '0' : '1rem' }};">
                        {{-- الخط العامودي --}}
                        @unless ($isLast)
                            <span style="position:absolute; inset-inline-start:15px; top:32px; bottom:0; width:2px; background:rgba(127,127,127,.22);"></span>
                        @endunless

                        {{-- النقطة مع الأيقونة --}}
                        <span style="flex:0 0 32px; width:32px; height:32px; border-radius:999px; display:flex; align-items:center; justify-content:center; background: {{ $color }}1f; border:2px solid {{ $color }}; position:relative; z-index:1;">
                            <x-filament::icon :icon="$icon" style="width:16px; height:16px; color: {{ $color }};" />
                        </span>

                        {{-- التفاصيل --}}
                        <div style="flex:1; min-width:0; padding-top:.15rem;">
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:.4rem;">
                                <span style="font-weight:600; font-size:.875rem;">{{ $log->event_label }}</span>
                                @if ($statusChanged && $log->to_status)
                                    <x-filament::badge size="sm" :color="$log->to_status->getColor()">{{ $log->to_status->getLabel() }}</x-filament::badge>
                                @endif
                            </div>

                            @if (filled($log->note))
                                <div style="font-size:.82rem; margin-top:.25rem; padding:.45rem .6rem; border-radius:.5rem; background:rgba(127,127,127,.08); line-height:1.5; word-wrap:break-word;">
                                    {{ $log->note }}
                                </div>
                            @endif

                            <div style="font-size:.74rem; opacity:.6; margin-top:.3rem;">
                                <strong style="font-weight:600;">{{ $log->user?->name ?? 'System' }}</strong>
                                · <span title="{{ $log->created_at->format('d/m/Y H:i:s') }}">{{ $log->created_at->format('H:i') }}</span>
                                ({{ $log->created_at->diffForHumans() }})
                                @if ($log->branch) · {{ $log->branch->name }} @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endforeach
    </div>
@endif
