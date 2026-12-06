<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\DentalCases\DentalCaseResource;
use App\Models\DentalCase;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * قائمة المتابعة اليومية للاستقبال: كيسات استلمتها العيادة ولسا ما تركّبت
 */
class FollowUpCasesTable extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Follow-up: received from lab, not fitted yet (oldest first)';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && ! $user->isLab();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => DentalCaseResource::getEloquentQuery()
                ->pendingFollowUp()
                ->with(['patient', 'branch', 'latestAppointment', 'assignedTo', 'pendingAppointment'])
                ->orderBy('status_changed_at'))
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('No cases waiting for follow-up')
            ->recordUrl(fn (DentalCase $record) => DentalCaseResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('case_number')->label('Case #')->weight('bold'),
                TextColumn::make('patient.name')->label('Patient')
                    ->description(fn (DentalCase $record) => $record->patient?->file_number),
                TextColumn::make('patient.phone')->label('Mobile')->copyable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('latestAppointment.scheduled_at')->label('Appointment')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Not booked'),
                TextColumn::make('latestAppointment.confirmation')->label('Confirmation')->badge()->placeholder('-'),
                TextColumn::make('assignedTo.name')->label('Responsible')->placeholder('-')->weight('bold'),
                TextColumn::make('follow_up_issue')
                    ->label('Alert')
                    ->state(fn (DentalCase $record) => $record->followUpIssue())
                    ->color('danger')
                    ->placeholder('-'),
                TextColumn::make('branch.name')->label('Branch'),
                TextColumn::make('status_changed_at')->label('Waiting')->since()
                    ->color(fn (DentalCase $record) => $record->status_changed_at?->lt(now()->subDays(7)) ? 'danger' : null),
            ]);
    }
}
