<?php

namespace App\Filament\Resources\DentalCases\Pages;

use App\Filament\Resources\DentalCases\Actions\CaseActions;
use App\Filament\Resources\DentalCases\DentalCaseResource;
use Filament\Resources\Pages\ViewRecord;

class ViewDentalCase extends ViewRecord
{
    protected static string $resource = DentalCaseResource::class;

    public function getTitle(): string
    {
        return 'Case ' . $this->getRecord()->case_number;
    }

    public function getSubheading(): ?string
    {
        $case = $this->getRecord();

        return $case->patient?->display_name . ' · ' . $case->branch?->name;
    }

    /** أزرار نقل المراحل حسب الدور والمرحلة */
    protected function getHeaderActions(): array
    {
        return CaseActions::all();
    }
}
