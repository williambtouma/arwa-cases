<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserType: string implements HasColor, HasLabel
{
    case Admin = 'admin';
    case Reception = 'reception';
    case Nurse = 'nurse';
    case Doctor = 'doctor';
    case Lab = 'lab';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => __('Admin'),
            self::Reception => __('Reception'),
            self::Nurse => __('Nurse'),
            self::Doctor => __('Doctor'),
            self::Lab => __('Lab'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Reception => 'info',
            self::Nurse => 'primary',
            self::Doctor => 'success',
            self::Lab => 'warning',
        };
    }
}
