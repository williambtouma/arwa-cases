<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum LabType: string implements HasColor, HasLabel
{
    case Internal = 'internal';
    case External = 'external';

    public function getLabel(): string
    {
        return match ($this) {
            self::Internal => __('In-house lab'),
            self::External => __('External lab'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Internal => 'success',
            self::External => 'info',
        };
    }
}
