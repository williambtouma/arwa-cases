<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum JobOrderType: string implements HasColor, HasLabel
{
    case New = 'new';
    case Revision = 'revision';
    case NewImpression = 'new_impression';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Revision => __('Revision'),
            self::NewImpression => __('New impression'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'primary',
            self::Revision => 'warning',
            self::NewImpression => 'danger',
        };
    }
}
