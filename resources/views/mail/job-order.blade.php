<!DOCTYPE html>
<html>
<body style="margin:0; padding:24px; background:#f1f5f9; font-family: Arial, Helvetica, sans-serif; color:#1e293b;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px; margin:auto; background:#ffffff; border-radius:10px; overflow:hidden;">
        <tr>
            <td style="background:#0d2a4a; padding:18px 24px;">
                <img src="{{ asset('images/logo-white.png') }}" alt="Arwa Dental Clinic" style="height:40px;">
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px; font-size:15px;">Dear {{ $jo->lab?->name }} team,</p>
                <p style="margin:0 0 16px; font-size:14px; line-height:1.6;">
                    Please find attached a
                    @if ($jo->is_urgent)<strong style="color:#dc2626;">URGENT</strong>@endif
                    {{ $jo->type?->value === 'new' ? 'new' : strtolower($jo->type->getLabel()) }} job order from
                    <strong>Arwa Dental Clinic · {{ $jo->branch?->name }}</strong>.
                </p>

                <table width="100%" cellpadding="6" cellspacing="0" style="font-size:13px; border:1px solid #e2e8f0; border-radius:6px;">
                    <tr><td style="color:#64748b; width:40%;">Case No.</td><td><strong>{{ $case->case_number }}</strong></td></tr>
                    <tr><td style="color:#64748b;">Order No.</td><td><strong>{{ $jo->order_number ?: '-' }}</strong></td></tr>
                    <tr><td style="color:#64748b;">Patient</td><td><strong>{{ $case->patient?->name }}</strong>@if ($case->patient?->file_number) ({{ $case->patient->file_number }})@endif</td></tr>
                    <tr><td style="color:#64748b;">Dentist</td><td>{{ $jo->doctor?->name ?? $case->doctor?->name ?? '-' }}</td></tr>
                    <tr><td style="color:#64748b;">Teeth</td><td>{{ \App\Support\Teeth::format($jo->teeth) }}</td></tr>
                    <tr><td style="color:#64748b;">Shade</td><td>{{ $jo->shade ?: '-' }}</td></tr>
                    <tr><td style="color:#64748b;">Due date</td><td><strong style="color:#b91c1c;">{{ $jo->due_date?->format('d/m/Y') ?: '-' }}</strong></td></tr>
                    <tr><td style="color:#64748b; vertical-align:top;">Work</td><td>{!! nl2br(e($jo->work_description)) !!}</td></tr>
                </table>

                <p style="margin:18px 0 0; font-size:13px; line-height:1.6;">
                    Please log in to confirm you received the impression and keep the status updated:
                    <br>
                    <a href="{{ url('/admin') }}" style="color:#13968f; font-weight:bold;">{{ parse_url(config('app.url'), PHP_URL_HOST) }}</a>
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 24px; background:#f8fafc; font-size:11px; color:#94a3b8;">
                This is an automatic message from Arwa Dental Clinic. Please do not reply to this email.
            </td>
        </tr>
    </table>
</body>
</html>
