@php
    /** @var \App\Models\DentalCase $case */
    $case = $getRecord();
    $status = $case->status;

    $steps = ['Job order sent', 'Lab received', 'In progress', 'Ready & sent', 'Received at clinic', 'Appointment', 'Fitted'];

    // المرحلة الحالية على الشريط
    $current = match ($status) {
        \App\Enums\CaseStatus::AwaitingLab => 0,
        \App\Enums\CaseStatus::AtLab, \App\Enums\CaseStatus::ImpressionProblem => 1,
        \App\Enums\CaseStatus::InProgress => 2,
        \App\Enums\CaseStatus::Dispatched => 3,
        \App\Enums\CaseStatus::AwaitingAppointment, \App\Enums\CaseStatus::InTransfer => 4,
        \App\Enums\CaseStatus::AppointmentScheduled, \App\Enums\CaseStatus::RevisionRequested => 5,
        \App\Enums\CaseStatus::Closed => 6,
        default => -1,
    };

    $problem = in_array($status, [\App\Enums\CaseStatus::ImpressionProblem, \App\Enums\CaseStatus::RevisionRequested], true);
    $cancelled = $status === \App\Enums\CaseStatus::Cancelled;
    $teal = '#13968f';
    $red = '#dc2626';
    $revisions = $case->jobOrders()->where('type', '!=', 'new')->count();
@endphp

<div>
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:.5rem; margin-bottom:1rem;">
        <div style="display:flex; align-items:center; gap:.5rem; flex-wrap:wrap;">
            <x-filament::badge :color="$status->getColor()">{{ $status->getLabel() }}</x-filament::badge>
            @if ($revisions)
                <x-filament::badge color="warning">{{ $revisions }} {{ $revisions === 1 ? 'revision' : 'revisions' }}</x-filament::badge>
            @endif
            @if ($case->currentJobOrder?->is_urgent && $status->isOpen())
                <x-filament::badge color="danger" icon="heroicon-m-bolt">Urgent</x-filament::badge>
            @endif
        </div>
        <div style="font-size:.8rem; opacity:.65;">
            In this stage {{ $case->status_changed_at?->diffForHumans(null, true) }}
        </div>
    </div>

    @if ($cancelled)
        <div style="padding:.75rem; border-radius:.6rem; background:rgba(220,38,38,.08); color:{{ $red }}; font-weight:600; font-size:.875rem;">
            This case was cancelled. Its full history is kept below.
        </div>
    @else
        <div style="overflow-x:auto; padding-bottom:.25rem;">
            <div style="display:flex; align-items:flex-start; min-width:620px;">
                @foreach ($steps as $i => $label)
                    @php
                        $done = $i < $current || ($i === $current && $status === \App\Enums\CaseStatus::Closed);
                        $isCurrent = $i === $current && $status !== \App\Enums\CaseStatus::Closed;
                        $color = $isCurrent && $problem ? $red : $teal;
                    @endphp
                    <div style="flex:1; display:flex; flex-direction:column; align-items:center; position:relative; text-align:center;">
                        {{-- الخط بين المراحل --}}
                        @unless ($loop->first)
                            <span style="position:absolute; top:14px; inset-inline-end:50%; width:100%; height:3px; background: {{ $i <= $current ? $teal : 'rgba(127,127,127,.25)' }};"></span>
                        @endunless

                        {{-- الدائرة --}}
                        <span style="position:relative; z-index:1; width:30px; height:30px; border-radius:999px; display:flex; align-items:center; justify-content:center; font-size:.8rem; font-weight:700;
                            {{ $done ? "background:{$teal}; color:#fff;" : ($isCurrent ? "background:#fff; color:{$color}; border:3px solid {$color}; box-shadow:0 0 0 4px {$color}22;" : 'background:rgba(127,127,127,.15); color:rgba(127,127,127,.9);') }}">
                            @if ($done)
                                &#10003;
                            @elseif ($isCurrent && $problem)
                                !
                            @else
                                {{ $i + 1 }}
                            @endif
                        </span>

                        <span style="margin-top:.4rem; font-size:.72rem; line-height:1.25; padding:0 .2rem; {{ $isCurrent ? "font-weight:700; color:{$color};" : ($done ? 'font-weight:600;' : 'opacity:.55;') }}">
                            {{ $label }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($problem)
            <div style="margin-top:.75rem; padding:.6rem .75rem; border-radius:.6rem; background:rgba(220,38,38,.08); color:{{ $red }}; font-size:.85rem; font-weight:600;">
                {{ $status === \App\Enums\CaseStatus::ImpressionProblem ? 'The lab reported an impression problem. Send a new job order with a new impression.' : 'The doctor requested a revision. Send a revision job order.' }}
            </div>
        @elseif ($status === \App\Enums\CaseStatus::InTransfer)
            <div style="margin-top:.75rem; padding:.6rem .75rem; border-radius:.6rem; background:rgba(217,119,6,.1); color:#b45309; font-size:.85rem; font-weight:600;">
                Waiting for {{ $case->pendingTransfer?->toBranch?->name ?? 'the other branch' }} to confirm receipt of this case.
            </div>
        @endif
    @endif
</div>
