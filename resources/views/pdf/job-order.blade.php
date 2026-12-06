@php
    $selected = \App\Support\Teeth::normalize($jo->teeth);
    $teal = '#13968f';
    $navy = '#0d2a4a';
    $check = fn ($on) => $on ? '&#9745;' : '&#9744;';
    $images = collect($jo->attachments ?? [])
        ->filter(fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->exists($p))
        ->take(4);
@endphp
<html>
<head>
    <style>
        body { font-family: dejavusans; font-size: 10pt; color: #1e293b; }
        .label { color: #64748b; font-size: 8pt; text-transform: uppercase; }
        .value { font-size: 11pt; font-weight: bold; color: {{ $navy }}; }
        table { border-collapse: collapse; }
        .box { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .section-title { background: {{ $navy }}; color: #fff; font-weight: bold; padding: 5px 8px; font-size: 10pt; }
        .tooth { border: 1px solid #94a3b8; text-align: center; font-weight: bold; font-size: 9pt; padding: 5px 0; width: 6.25%; }
        .tooth-on { background: {{ $teal }}; color: #fff; border-color: #0b5f5a; }
    </style>
</head>
<body>

{{-- الترويسة --}}
<table width="100%">
    <tr>
        <td width="55%" style="vertical-align: middle;">
            <img src="{{ public_path('images/logo.png') }}" style="height: 48px;">
        </td>
        <td width="45%" style="text-align: right; vertical-align: middle;">
            <div style="font-size: 16pt; font-weight: bold; color: {{ $navy }};">LAB JOB ORDER</div>
            @if ($jo->type?->value !== 'new')
                <div style="font-size: 10pt; font-weight: bold; color: #b45309;">{{ strtoupper($jo->type->getLabel()) }}@if ($jo->parent?->order_number) · previous #{{ $jo->parent->order_number }}@endif</div>
            @endif
            @if ($jo->is_urgent)
                <div style="margin-top: 4px;"><span style="background: #dc2626; color: #fff; font-weight: bold; padding: 3px 10px;">&nbsp;URGENT&nbsp;</span></div>
            @endif
        </td>
    </tr>
</table>

<div style="height: 8px;"></div>

{{-- المخبر والطلب --}}
<table width="100%">
    <tr>
        <td class="box" width="34%"><div class="label">Lab</div><div class="value">{{ $jo->lab?->name }}</div></td>
        <td class="box" width="22%"><div class="label">Order No.</div><div class="value">{{ $jo->order_number ?: '-' }}</div></td>
        <td class="box" width="22%"><div class="label">Date in</div><div class="value">{{ $jo->sent_at?->format('d/m/Y') }}</div></td>
        <td class="box" width="22%"><div class="label">Finished (due)</div><div class="value" style="color: #b91c1c;">{{ $jo->due_date?->format('d/m/Y') ?: '-' }}</div></td>
    </tr>
</table>

<div style="height: 6px;"></div>

{{-- المريض والعيادة --}}
<table width="100%">
    <tr>
        <td class="box" width="34%"><div class="label">Patient</div><div class="value">{{ $case->patient?->name }}</div></td>
        <td class="box" width="22%"><div class="label">File No.</div><div class="value">{{ $case->patient?->file_number ?: '-' }}</div></td>
        <td class="box" width="22%"><div class="label">Dentist</div><div class="value">{{ $jo->doctor?->name ?? $case->doctor?->name ?? '-' }}</div></td>
        <td class="box" width="22%"><div class="label">Case No.</div><div class="value">{{ $case->case_number }}</div></td>
    </tr>
    <tr>
        <td class="box" colspan="2"><div class="label">Clinic</div><div class="value">Arwa Dental Clinic · {{ $jo->branch?->name }}</div></td>
        <td class="box" colspan="2"><div class="label">Clinic phone</div><div class="value">{{ $jo->branch?->phone ?: '-' }}</div></td>
    </tr>
</table>

<div style="height: 10px;"></div>

{{-- مخطط الأسنان --}}
<div class="section-title">Teeth (FDI) — selected: {{ \App\Support\Teeth::format($selected) }}</div>
<table width="100%" style="margin-top: 6px;">
    <tr>
        <td colspan="8" style="font-size: 8pt; color: #64748b; padding-bottom: 2px;">Upper right</td>
        <td colspan="8" style="font-size: 8pt; color: #64748b; padding-bottom: 2px; text-align: right;">Upper left</td>
    </tr>
    <tr>
        @foreach (\App\Support\Teeth::UPPER as $i => $t)
            <td class="tooth {{ in_array((string) $t, $selected, true) ? 'tooth-on' : '' }}" style="{{ $i === 8 ? 'border-left: 3px solid ' . $navy . ';' : '' }}">{{ $t }}</td>
        @endforeach
    </tr>
    <tr>
        @foreach (\App\Support\Teeth::LOWER as $i => $t)
            <td class="tooth {{ in_array((string) $t, $selected, true) ? 'tooth-on' : '' }}" style="border-top: 3px solid {{ $navy }}; {{ $i === 8 ? 'border-left: 3px solid ' . $navy . ';' : '' }}">{{ $t }}</td>
        @endforeach
    </tr>
    <tr>
        <td colspan="8" style="font-size: 8pt; color: #64748b; padding-top: 2px;">Lower right</td>
        <td colspan="8" style="font-size: 8pt; color: #64748b; padding-top: 2px; text-align: right;">Lower left</td>
    </tr>
</table>

<div style="height: 10px;"></div>

{{-- تفاصيل العمل --}}
<div class="section-title">Work description</div>
<div class="box" style="min-height: 70px; font-size: 11pt;">{!! nl2br(e($jo->work_description)) !!}</div>

<div style="height: 6px;"></div>

<table width="100%">
    <tr>
        <td class="box" width="25%"><div class="label">Shade</div><div class="value">{{ $jo->shade ?: '-' }}</div></td>
        <td class="box" width="25%"><div class="label">Urgent</div><div class="value" style="{{ $jo->is_urgent ? 'color:#dc2626;' : '' }}">{{ $jo->is_urgent ? 'YES' : 'No' }}</div></td>
        <td class="box" width="50%" style="font-size: 10pt;">
            {!! $check($jo->call_before_start) !!} Call me before you start<br>
            {!! $check($jo->try_in) !!} Try in{{ $jo->try_in && $jo->try_in_details ? ': ' . $jo->try_in_details : '' }}<br>
            {!! $check($jo->patient_photo_sent) !!} Patient photo sent
        </td>
    </tr>
</table>

@if ($images->isNotEmpty())
    <div style="height: 10px;"></div>
    <div class="section-title">Attached images</div>
    <table width="100%" style="margin-top: 6px;">
        <tr>
            @foreach ($images as $path)
                <td width="25%" style="padding: 3px; text-align: center; vertical-align: top;">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->path($path) }}" style="max-height: 150px; max-width: 160px; border: 1px solid #cbd5e1;">
                </td>
            @endforeach
        </tr>
    </table>
@endif

<div style="height: 14px;"></div>

<table width="100%">
    <tr>
        <td style="font-size: 8pt; color: #64748b;">
            Created by {{ $jo->creator?->name ?? '-' }} on {{ $jo->created_at?->format('d/m/Y H:i') }}.
            Please confirm receipt and update the status on {{ parse_url(config('app.url'), PHP_URL_HOST) }}
        </td>
    </tr>
</table>

</body>
</html>
