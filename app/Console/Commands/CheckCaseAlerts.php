<?php

namespace App\Console\Commands;

use App\Enums\AppointmentAttendance;
use App\Enums\AppointmentConfirmation;
use App\Enums\CaseStatus;
use App\Enums\UserType;
use App\Models\Appointment;
use App\Models\CaseAlert;
use App\Models\DentalCase;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;

/**
 * بيفحص الكيسات اللي تجاوزت مدد المتابعة، وبيبعت تنبيه للمسؤول عن الكيس وللأدمن.
 * كل تنبيه بينبعت مرة وحدة بس، وبينسجّل برحلة الكيس.
 * بيشتغل كل ساعة (routes/console.php + Cron على Hostinger).
 */
class CheckCaseAlerts extends Command
{
    protected $signature = 'cases:check-alerts';

    protected $description = 'Send alerts for cases that passed the follow-up deadlines';

    protected int $sent = 0;

    public function handle(): int
    {
        $c = config('cases.alerts');

        $this->checkAwaitingAppointment($c);
        $this->checkUnconfirmedAppointments($c);
        $this->checkMissingVisitResults($c);

        $this->info("Alerts sent: {$this->sent}");

        return self::SUCCESS;
    }

    /** مستلمة من المخبر (أو المريض ما حضر) وما انحجز موعد */
    protected function checkAwaitingAppointment(array $c): void
    {
        DentalCase::query()
            ->where('status', CaseStatus::AwaitingAppointment)
            ->with(['assignedTo', 'patient'])
            ->get()
            ->each(function (DentalCase $case) use ($c) {
                $lastEvent = $case->stageLogs()
                    ->whereIn('event', ['clinic.received', 'appointment.no_show', 'transfer.received'])
                    ->value('event');

                $isNoShow = $lastEvent === 'appointment.no_show';
                $days = $isNoShow ? $c['rebook_after_no_show_days'] : $c['book_appointment_within_days'];

                if (! $case->status_changed_at || $case->status_changed_at->gt(now()->subDays($days))) {
                    return;
                }

                $waiting = $case->status_changed_at->diffForHumans(null, true);

                $this->sendAlert(
                    $case,
                    $isNoShow ? 'no_rebook' : 'no_appointment',
                    (string) $case->status_changed_at->timestamp,
                    $isNoShow ? 'Patient not rebooked after no-show' : 'No appointment booked',
                    $isNoShow
                        ? "{$case->case_number} · {$case->patient?->name}: no new appointment {$waiting} after the no-show."
                        : "{$case->case_number} · {$case->patient?->name}: received from lab {$waiting} ago, no appointment yet.",
                );
            });
    }

    /** موعد قريب وما تأكد */
    protected function checkUnconfirmedAppointments(array $c): void
    {
        Appointment::query()
            ->where('attendance', AppointmentAttendance::Pending)
            ->where('confirmation', '!=', AppointmentConfirmation::Confirmed)
            ->whereBetween('scheduled_at', [now(), now()->addHours($c['confirm_before_hours'])])
            ->whereHas('dentalCase', fn ($q) => $q->where('status', CaseStatus::AppointmentScheduled))
            ->with(['dentalCase.assignedTo', 'dentalCase.patient'])
            ->get()
            ->each(function (Appointment $appointment) {
                $case = $appointment->dentalCase;

                $this->sendAlert(
                    $case,
                    'unconfirmed',
                    (string) $appointment->id,
                    'Appointment not confirmed',
                    "{$case->case_number} · {$case->patient?->name}: appointment on {$appointment->scheduled_at->format('d/m H:i')} is not confirmed yet.",
                );
            });
    }

    /** وقت الموعد مرق وما انسجّلت نتيجة الزيارة */
    protected function checkMissingVisitResults(array $c): void
    {
        Appointment::query()
            ->where('attendance', AppointmentAttendance::Pending)
            ->where('scheduled_at', '<=', now()->subHours($c['visit_result_after_hours']))
            ->whereHas('dentalCase', fn ($q) => $q->where('status', CaseStatus::AppointmentScheduled))
            ->with(['dentalCase.assignedTo', 'dentalCase.patient'])
            ->get()
            ->each(function (Appointment $appointment) {
                $case = $appointment->dentalCase;

                $this->sendAlert(
                    $case,
                    'no_visit_result',
                    (string) $appointment->id,
                    'Visit result not recorded',
                    "{$case->case_number} · {$case->patient?->name}: appointment was on {$appointment->scheduled_at->format('d/m H:i')}. Record attended / no-show / fitted.",
                );
            });
    }

    protected function sendAlert(DentalCase $case, string $type, string $reference, string $title, string $body): void
    {
        $alert = CaseAlert::query()->firstOrCreate(
            ['dental_case_id' => $case->id, 'type' => $type, 'reference' => $reference],
            ['assignee_id' => $case->assigned_to],
        );

        // انبعت من قبل
        if (! $alert->wasRecentlyCreated) {
            return;
        }

        $recipients = User::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('type', UserType::Admin)->when($case->assigned_to, fn ($w) => $w->orWhere('id', $case->assigned_to)))
            ->get();

        $url = route('filament.admin.resources.cases.view', ['record' => $case]);

        Notification::make()
            ->title($title)
            ->body($body)
            ->warning()
            ->icon('heroicon-o-exclamation-triangle')
            ->actions([
                Action::make('open')
                    ->label('Open case')
                    ->url($url)
                    ->markAsRead(),
            ])
            ->sendToDatabase($recipients);

        // بينسجّل برحلة الكيس كدليل إنه المسؤول انبلّغ
        $case->stageLogs()->create([
            'from_status' => $case->status->value,
            'to_status' => $case->status->value,
            'event' => 'alert.' . $type,
            'note' => $body . ' Sent to: ' . ($case->assignedTo?->name ?? 'no responsible') . ' + admin.',
            'branch_id' => $case->branch_id,
            'user_id' => null,
        ]);

        $this->sent++;
    }
}
