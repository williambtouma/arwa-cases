<?php

namespace App\Filament\Forms\Components;

use App\Support\Teeth;
use Filament\Forms\Components\Field;

/**
 * مخطط أسنان تفاعلي: بتكبس على السن بيتلون وبينضاف للاختيار
 */
class ToothChart extends Field
{
    protected string $view = 'filament.forms.components.tooth-chart';

    protected function setUp(): void
    {
        parent::setUp();

        $this->default([]);

        $this->afterStateHydrated(function (ToothChart $component, $state): void {
            $component->state(Teeth::normalize($state));
        });

        $this->dehydrateStateUsing(fn ($state) => Teeth::normalize($state));
    }
}
