<?php

namespace App\Services;

use App\Enums\AppointmentAttendance;
use App\Enums\AppointmentConfirmation;
use App\Enums\AppointmentOutcome;
use App\Enums\CaseStatus;
use App\Enums\JobOrderStatus;
use App\Enums\JobOrderType;
use App\Enums\TransferStatus;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BranchTransfer;
use App\Models\DentalCase;
use App\Models\JobOrder;
use App\Models\User;
use App\Support\CaseNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * كل انتقالات مراحل الكيس بمكان واحد.
 * كل دالة: بتتأكد إنه الانتقال مسموح، بتعدّل الجوب أوردر/الموعد، وبتسجّل برحلة الكيس.
 */
class CaseWorkflow
{
    // ============ المخبر ============

    public static function labReceived(DentalCase $case, ?string $note = null): void
    {
        DB::transaction(function () use ($case, $note) {
            $jo = self::currentJobOrder($case, [JobOrderStatus::Sent]);

            $jo->update(['status' => JobOrderStatus::Received, 'received_by_lab_at' => now()]);
            $case->moveTo(CaseStatus::AtLab, 'lab.received', $note, $jo);
        });
    }

    public static function labUpdate(DentalCase $case, string $note): void
    {
        DB::transaction(function () use ($case, $note) {
            $jo = self::currentJobOrder($case, [JobOrderStatus::Received, JobOrderStatus::InProgress]);

            if ($jo->status !== JobOrderStatus::InProgress) {
                $jo->update(['status' => JobOrderStatus::InProgress]);
            }

            if ($case->status !== CaseStatus::InProgress) {
                $case->moveTo(CaseStatus::InProgress, 'lab.update', $note, $jo);
            } else {
                $case->logEvent('lab.update', $note, $jo);
            }
        });
    }

    public static function labDispatched(DentalCase $case, ?string $note = null): void
    {
        DB::transaction(function () use ($case, $note) {
            $jo = self::currentJobOrder($case, [JobOrderStatus::Received, JobOrderStatus::InProgress]);

            $jo->update(['status' => JobOrderStatus::Dispatched, 'dispatched_at' => now()]);
            $case->moveTo(CaseStatus::Dispatched, 'lab.dispatched', $note, $jo);
        });

        CaseNotifications::dispatched($case->fresh(['patient', 'currentJobOrder.lab']));
    }

    /** الجوب أوردر بيتسكّر كدليل، والعيادة لازم تبعت جوب أوردر جديد بطبعة جديدة */
    public static function labImpressionProblem(DentalCase $case, string $reason): void
    {
        DB::transaction(function () use ($case, $reason) {
            $jo = self::currentJobOrder($case, [JobOrderStatus::Sent, JobOrderStatus::Received, JobOrderStatus::InProgress]);

            $jo->update(['status' => JobOrderStatus::ImpressionProblem, 'problem_reason' => $reason]);
            $case->moveTo(CaseStatus::ImpressionProblem, 'lab.impression_problem', $reason, $jo);
        });

        CaseNotifications::impressionProblem($case->fresh(['patient', 'doctor']), $reason);
    }

    // ============ العيادة ============

    /**
     * الاستقبال استلم الشغل من المخبر، والموظف اللي استلم بيصير المسؤول عن الكيس للتركيب.
     * إذا الأدمن هو اللي استلم (عن حدا غايب)، لازم يختار موظف الاستقبال المسؤول.
     */
    public static function clinicReceived(DentalCase $case, ?string $note = null, ?int $assigneeId = null): void
    {
        $assignee = self::resolveAssignee($assigneeId);

        DB::transaction(function () use ($case, $note, $assignee) {
            $jo = self::currentJobOrder($case, [JobOrderStatus::Dispatched]);

            $jo->update([
                'status' => JobOrderStatus::ReceivedAtClinic,
                'received_at_clinic_at' => now(),
                'received_at_clinic_by' => auth()->id(),
            ]);
            $case->moveTo(CaseStatus::AwaitingAppointment, 'clinic.received', $note, $jo);

            self::assign($case, $assignee, 'case.assigned', 'Responsible: ' . $assignee->name);
        });
    }

    /**
     * الأدمن بيحوّل المسؤولية لموظف استقبال تاني (مثلاً إجازة)
     */
    public static function reassign(DentalCase $case, int $userId, string $reason): void
    {
        if (! $case->status->isOpen()) {
            throw new RuntimeException('Case is closed.');
        }

        $user = self::resolveAssignee($userId);
        $previous = $case->assignedTo?->name ?? 'nobody';

        DB::transaction(function () use ($case, $user, $previous, $reason) {
            self::assign($case, $user, 'case.reassigned', "From {$previous} to {$user->name}: {$reason}");
        });

        CaseNotifications::assigned($case, $user);
    }

    public static function bookAppointment(DentalCase $case, array $data): void
    {
        self::assertStatus($case, [CaseStatus::AwaitingAppointment, CaseStatus::AppointmentScheduled]);

        DB::transaction(function () use ($case, $data) {
            // إعادة الحجز: الموعد القديم اللي ما صار بيتسجّل إنه انلغى
            $case->appointments()
                ->where('attendance', AppointmentAttendance::Pending)
                ->get()
                ->each(fn (Appointment $old) => $old->update([
                    'confirmation' => AppointmentConfirmation::Problem,
                    'confirmation_note' => trim(($old->confirmation_note ? $old->confirmation_note . ' | ' : '') . 'Rescheduled'),
                ]));

            $scheduledAt = Carbon::parse($data['scheduled_at']);

            $case->appointments()->create([
                'job_order_id' => $case->currentJobOrder?->id,
                'branch_id' => $case->branch_id,
                'doctor_id' => $data['doctor_id'] ?? $case->doctor_id,
                'scheduled_at' => $scheduledAt,
                'confirmation' => AppointmentConfirmation::Pending,
                'attendance' => AppointmentAttendance::Pending,
                'outcome' => AppointmentOutcome::Pending,
            ]);

            $note = 'Appointment on ' . $scheduledAt->format('d/m/Y H:i')
                . (filled($data['note'] ?? null) ? ' - ' . $data['note'] : '');

            $case->moveTo(CaseStatus::AppointmentScheduled, 'appointment.booked', $note, $case->currentJobOrder);
        });
    }

    public static function confirmAppointment(DentalCase $case, string $confirmation, ?string $note = null): void
    {
        self::assertStatus($case, [CaseStatus::AppointmentScheduled]);

        DB::transaction(function () use ($case, $confirmation, $note) {
            $appointment = self::pendingAppointment($case);
            $value = AppointmentConfirmation::from($confirmation);

            $appointment->update(['confirmation' => $value, 'confirmation_note' => $note]);

            $event = $value === AppointmentConfirmation::Confirmed ? 'appointment.confirmed' : 'appointment.problem';
            $case->logEvent($event, $note, $case->currentJobOrder);
        });
    }

    /**
     * نتيجة الزيارة: لم يحضر / حضر وتم التركيب / حضر وطلب تعديل
     */
    public static function visitResult(DentalCase $case, string $attendance, ?string $outcome, ?string $note = null): void
    {
        self::assertStatus($case, [CaseStatus::AppointmentScheduled]);

        DB::transaction(function () use ($case, $attendance, $outcome, $note) {
            $appointment = self::pendingAppointment($case);
            $jo = $case->currentJobOrder;

            if (AppointmentAttendance::from($attendance) === AppointmentAttendance::NoShow) {
                $appointment->update(['attendance' => AppointmentAttendance::NoShow, 'outcome_note' => $note]);
                $case->moveTo(CaseStatus::AwaitingAppointment, 'appointment.no_show', $note, $jo);

                return;
            }

            $outcomeValue = AppointmentOutcome::from((string) $outcome);

            $appointment->update([
                'attendance' => AppointmentAttendance::Attended,
                'outcome' => $outcomeValue,
                'outcome_note' => $note,
            ]);

            if ($outcomeValue === AppointmentOutcome::Fitted) {
                $jo?->update(['status' => JobOrderStatus::Fitted, 'fitted_at' => now()]);
                $case->moveTo(CaseStatus::Closed, 'case.fitted', $note, $jo);

                return;
            }

            $jo?->update(['status' => JobOrderStatus::RevisionRequested]);
            $case->moveTo(CaseStatus::RevisionRequested, 'case.revision_requested', $note, $jo);
        });

        if ($attendance === 'attended' && $outcome) {
            CaseNotifications::visitOutcome($case->fresh(['patient', 'doctor']), $outcome);
        }
    }

    /**
     * جوب أوردر جديد بعد طلب تعديل أو مشكلة بالطبعة (مربوط بالسابق كدليل)
     */
    public static function newJobOrder(DentalCase $case, array $data): JobOrder
    {
        self::assertStatus($case, [CaseStatus::RevisionRequested, CaseStatus::ImpressionProblem]);

        $jo = DB::transaction(function () use ($case, $data) {
            $parent = $case->currentJobOrder;
            $type = $case->status === CaseStatus::ImpressionProblem ? JobOrderType::NewImpression : JobOrderType::Revision;

            $jo = $case->jobOrders()->create([
                ...$data,
                'parent_id' => $parent?->id,
                'type' => $type,
                'status' => JobOrderStatus::Sent,
                'branch_id' => $case->branch_id,
                'doctor_id' => $case->doctor_id,
            ]);

            $note = $type->getLabel() . ' job order' . ($jo->order_number ? " #{$jo->order_number}" : '')
                . ' sent to ' . $jo->lab->name;

            $case->unsetRelation('currentJobOrder');
            $case->moveTo(CaseStatus::AwaitingLab, 'job_order.created', $note, $jo);

            return $jo;
        });

        // إرسال الجوب أوردر للمخبر بالإيميل (PDF) + إشعار لحسابات المخبر
        JobOrderMailer::send($jo);
        CaseNotifications::jobOrderCreated($jo);

        return $jo;
    }

    // ============ التحويل بين الفروع (فقط بعد الاستلام من المخبر) ============

    public static function requestTransfer(DentalCase $case, int $toBranchId, ?string $party, string $reason): void
    {
        if (! $case->status->canTransfer()) {
            throw new RuntimeException('Transfer is only allowed after the clinic receives the work from the lab.');
        }

        if ($toBranchId === $case->branch_id) {
            throw new RuntimeException('The case is already in this branch.');
        }

        DB::transaction(function () use ($case, $toBranchId, $party, $reason) {
            $case->transfers()->create([
                'from_branch_id' => $case->branch_id,
                'to_branch_id' => $toBranchId,
                'requested_by_party' => $party,
                'reason' => $reason,
                'previous_status' => $case->status,
                'status' => TransferStatus::Pending,
            ]);

            $toName = Branch::find($toBranchId)?->name;
            $case->moveTo(CaseStatus::InTransfer, 'transfer.requested', "To {$toName}: {$reason}");
        });

        CaseNotifications::transferRequested($case->fresh(['patient']), $toBranchId, $reason);
    }

    public static function receiveTransfer(DentalCase $case, ?string $note = null, ?int $assigneeId = null): void
    {
        self::assertStatus($case, [CaseStatus::InTransfer]);

        $assignee = self::resolveAssignee($assigneeId);

        DB::transaction(function () use ($case, $note, $assignee) {
            $transfer = self::pendingTransfer($case);

            $transfer->update([
                'status' => TransferStatus::Received,
                'received_by' => auth()->id(),
                'received_at' => now(),
            ]);

            // الكيس صار تابع للفرع الجديد، وبيرجع لمرحلته قبل التحويل
            $case->branch_id = $transfer->to_branch_id;
            $case->unsetRelation('branch');

            $case->moveTo($transfer->previous_status, 'transfer.received', $note);

            // المسؤولية بتنتقل لموظف الاستقبال بالفرع الجديد
            self::assign($case, $assignee, 'case.reassigned', 'Responsible at ' . $case->branch?->name . ': ' . $assignee->name);
        });
    }

    public static function cancelTransfer(DentalCase $case, ?string $note = null): void
    {
        self::assertStatus($case, [CaseStatus::InTransfer]);

        DB::transaction(function () use ($case, $note) {
            $transfer = self::pendingTransfer($case);
            $transfer->update(['status' => TransferStatus::Cancelled]);

            $case->moveTo($transfer->previous_status, 'transfer.cancelled', $note);
        });
    }

    // ============ الإدارة ============

    public static function cancelCase(DentalCase $case, string $reason): void
    {
        if (! $case->status->isOpen()) {
            throw new RuntimeException('Case is already closed.');
        }

        DB::transaction(function () use ($case, $reason) {
            $jo = $case->currentJobOrder;

            if ($jo && ! $jo->status->isFinal()) {
                $jo->update(['status' => JobOrderStatus::Cancelled]);
            }

            $case->moveTo(CaseStatus::Cancelled, 'case.cancelled', $reason, $jo);
        });
    }

    // ============ مساعدات ============

    /**
     * المسؤول: موظف الاستقبال الحالي، أو الموظف اللي اختاره الأدمن
     */
    protected static function resolveAssignee(?int $assigneeId): User
    {
        $current = auth()->user();

        if ($assigneeId === null && $current?->isReception()) {
            return $current;
        }

        $user = $assigneeId ? User::query()->whereKey($assigneeId)->where('is_active', true)->first() : null;

        if (! $user || ! $user->isReception()) {
            throw new RuntimeException('Choose the reception employee who will be responsible for this case.');
        }

        return $user;
    }

    protected static function assign(DentalCase $case, User $user, string $event, string $note): void
    {
        $case->forceFill(['assigned_to' => $user->id, 'assigned_at' => now()])->save();
        $case->setRelation('assignedTo', $user);
        $case->logEvent($event, $note, $case->currentJobOrder);
    }

    protected static function currentJobOrder(DentalCase $case, array $allowedStatuses): JobOrder
    {
        $jo = $case->currentJobOrder()->first();

        if (! $jo || ! in_array($jo->status, $allowedStatuses, true)) {
            throw new RuntimeException('This action is not available for the current job order status.');
        }

        return $jo;
    }

    protected static function assertStatus(DentalCase $case, array $allowed): void
    {
        if (! in_array($case->status, $allowed, true)) {
            throw new RuntimeException('This action is not available at the current case stage.');
        }
    }

    protected static function pendingAppointment(DentalCase $case): Appointment
    {
        $appointment = $case->appointments()
            ->where('attendance', AppointmentAttendance::Pending)
            ->reorder('id', 'desc')
            ->first();

        if (! $appointment) {
            throw new RuntimeException('No pending appointment found. Book an appointment first.');
        }

        return $appointment;
    }

    protected static function pendingTransfer(DentalCase $case): BranchTransfer
    {
        $transfer = $case->transfers()->where('status', TransferStatus::Pending)->first();

        if (! $transfer) {
            throw new RuntimeException('No pending transfer found.');
        }

        return $transfer;
    }
}
