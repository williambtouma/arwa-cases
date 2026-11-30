<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum JobOrderStatus: string implements HasColor, HasLabel
{
    case Sent = 'sent';
    case Received = 'received';
    case InProgress = 'in_progress';
    case Dispatched = 'dispatched';
    case ImpressionProblem = 'impression_problem';
    case ReceivedAtClinic = 'received_at_clinic';
    case Fitted = 'fitted';
    case RevisionRequested = 'revision_requested';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Sent => __('Awaiting lab pickup'),
            self::Received => __('Impression received by lab'),
            self::InProgress => __('In progress'),
            self::Dispatched => __('Ready - sent to clinic'),
            self::ImpressionProblem => __('Impression problem'),
            self::ReceivedAtClinic => __('Received at clinic'),
            self::Fitted => __('Fitted'),
            self::RevisionRequested => __('Revision requested'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Sent, self::Cancelled => 'gray',
            self::Received, self::InProgress => 'info',
            self::Dispatched => 'primary',
            self::ReceivedAtClinic => 'warning',
            self::ImpressionProblem, self::RevisionRequested => 'danger',
            self::Fitted => 'success',
        };
    }

    /** الجوب أوردر لسا مسؤولية المخبر */
    public function isLabResponsibility(): bool
    {
        return in_array($this, [self::Sent, self::Received, self::InProgress], true);
    }

    /** حالات منتهية لا يمكن تعديلها (تبقى كدليل) */
    public function isFinal(): bool
    {
        return in_array($this, [self::ImpressionProblem, self::Fitted, self::RevisionRequested, self::Cancelled], true);
    }
}
