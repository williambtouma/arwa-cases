<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentConfirmation: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Problem = 'problem';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => __('Pending confirmation'),
            self::Confirmed => __('Confirmed'),
            self::Problem => __('Confirmation issue'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Confirmed => 'success',
            self::Problem => 'danger',
        };
    }
}
