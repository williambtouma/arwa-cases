<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentAttendance: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Attended = 'attended';
    case NoShow = 'no_show';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('Upcoming'),
            self::Attended => __('Attended'),
            self::NoShow => __('No-show'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Attended => 'success',
            self::NoShow => 'danger',
        };
    }
}
