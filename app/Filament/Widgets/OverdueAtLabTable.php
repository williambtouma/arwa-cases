<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DentalCases\DentalCaseResource;
use App\Models\JobOrder;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * جوب أوردرات تجاوزت تاريخ التسليم ولسا عند المخبر
 */
class OverdueAtLabTable extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Overdue at lab';

    public function table(Table $table): Table
    {
        return $table
            ->query(function () {
                $user = auth()->user();

                return JobOrder::query()
                    ->overdue()
                    ->with(['dentalCase.patient', 'lab'])
                    ->when($user?->isLab(), fn (Builder $q) => $q->where('lab_id', $user->lab_id))
                    ->when($user?->isDoctor(), fn (Builder $q) => $q->whereHas('dentalCase', fn (Builder $c) => $c->where('doctor_id', $user->id)))
                    ->orderBy('due_date');
            })
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Nothing overdue')
            ->recordUrl(fn (JobOrder $record) => DentalCaseResource::getUrl('view', ['record' => $record->dental_case_id]))
            ->columns([
                TextColumn::make('dentalCase.case_number')->label('Case #')->weight('bold'),
                TextColumn::make('dentalCase.patient.name')->label('Patient'),
                TextColumn::make('lab.name')->label('Lab'),
                TextColumn::make('order_number')->label('Order No.')->placeholder('-'),
                TextColumn::make('status')->badge(),
                TextColumn::make('due_date')->label('Due')->date('d/m/Y')->color('danger'),
                TextColumn::make('days_late')
                    ->label('Days late')
                    ->state(fn (JobOrder $record) => (int) $record->due_date->diffInDays(today()))
                    ->badge()
                    ->color('danger'),
                IconColumn::make('is_urgent')->label('Urgent')->boolean()
                    ->trueIcon('heroicon-o-bolt')->trueColor('danger')->falseIcon(null),
            ]);
    }
}
