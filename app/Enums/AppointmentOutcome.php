<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentOutcome: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Fitted = 'fitted';
    case RevisionRequested = 'revision_requested';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('Pending outcome'),
            self::Fitted => __('Fitted'),
            self::RevisionRequested => __('Revision requested by doctor'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Fitted => 'success',
            self::RevisionRequested => 'warning',
        };
    }
}
