<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CaseStatus: string implements HasColor, HasLabel
{
    case AwaitingLab = 'awaiting_lab';
    case AtLab = 'at_lab';
    case InProgress = 'in_progress';
    case Dispatched = 'dispatched';
    case ImpressionProblem = 'impression_problem';
    case AwaitingAppointment = 'awaiting_appointment';
    case AppointmentScheduled = 'appointment_scheduled';
    case RevisionRequested = 'revision_requested';
    case InTransfer = 'in_transfer';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::AwaitingLab => __('Awaiting lab pickup'),
            self::AtLab => __('Impression received by lab'),
            self::InProgress => __('In progress at lab'),
            self::Dispatched => __('Ready - sent to clinic'),
            self::ImpressionProblem => __('Impression problem - new impression needed'),
            self::AwaitingAppointment => __('Received - awaiting appointment'),
            self::AppointmentScheduled => __('Appointment scheduled'),
            self::RevisionRequested => __('Revision requested - awaiting job order'),
            self::InTransfer => __('Branch transfer in progress'),
            self::Closed => __('Fitted - closed'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::AwaitingLab, self::Cancelled => 'gray',
            self::AtLab, self::InProgress, self::AppointmentScheduled => 'info',
            self::Dispatched => 'primary',
            self::AwaitingAppointment, self::InTransfer => 'warning',
            self::ImpressionProblem, self::RevisionRequested => 'danger',
            self::Closed => 'success',
        };
    }

    /** الحالة عند المخبر */
    public function isAtLab(): bool
    {
        return in_array($this, [self::AwaitingLab, self::AtLab, self::InProgress, self::Dispatched], true);
    }

    /** حالات استلمتها العيادة ولم يتم تركيبها بعد (قائمة المتابعة) */
    public static function pendingFollowUp(): array
    {
        return [self::AwaitingAppointment, self::AppointmentScheduled, self::InTransfer];
    }

    /** التحويل بين الفروع مسموح فقط بعد الاستلام من المخبر */
    public function canTransfer(): bool
    {
        return in_array($this, [self::AwaitingAppointment, self::AppointmentScheduled], true);
    }

    public function isOpen(): bool
    {
        return ! in_array($this, [self::Closed, self::Cancelled], true);
    }
}
