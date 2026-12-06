<?php

namespace App\Filament\Resources\DentalCases\Tables;

use App\Enums\CaseStatus;
use App\Enums\UserType;
use App\Models\DentalCase;
use App\Models\Lab;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DentalCasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'patient', 'doctor', 'branch', 'assignedTo', 'pendingAppointment', 'currentJobOrder.lab',
            ]))
            ->columns([
                TextColumn::make('case_number')
                    ->label('Case #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->copyable(),
                TextColumn::make('patient.name')
                    ->label('Patient')
                    ->searchable()
                    ->description(fn (DentalCase $record) => $record->patient?->file_number ? 'File ' . $record->patient->file_number : null),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('currentJobOrder.lab.name')
                    ->label('Lab')
                    ->description(fn (DentalCase $record) => $record->currentJobOrder?->order_number ? 'Order ' . $record->currentJobOrder->order_number : null),
                TextColumn::make('currentJobOrder.due_date')
                    ->label('Due')
                    ->date('d/m/Y')
                    ->color(fn (DentalCase $record) => $record->currentJobOrder?->isOverdue() ? 'danger' : null)
                    ->icon(fn (DentalCase $record) => $record->currentJobOrder?->isOverdue() ? 'heroicon-m-exclamation-triangle' : null),
                IconColumn::make('currentJobOrder.is_urgent')
                    ->label('Urgent')
                    ->boolean()
                    ->trueIcon('heroicon-o-bolt')
                    ->trueColor('danger')
                    ->falseIcon(null),
                TextColumn::make('assignedTo.name')
                    ->label('Responsible')
                    ->placeholder('-')
                    ->description(fn (DentalCase $record) => $record->followUpIssue())
                    ->color(fn (DentalCase $record) => $record->followUpIssue() ? 'danger' : null),
                TextColumn::make('doctor.name')
                    ->label('Doctor')
                    ->toggleable(),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->toggleable(),
                TextColumn::make('status_changed_at')
                    ->label('In this stage')
                    ->since()
                    ->sortable()
                    ->tooltip(fn (DentalCase $record) => $record->status_changed_at?->format('d/m/Y H:i')),
                TextColumn::make('created_at')
                    ->label('Opened')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(CaseStatus::class)
                    ->multiple(),
                SelectFilter::make('branch')
                    ->relationship('branch', 'name'),
                SelectFilter::make('lab')
                    ->label('Lab')
                    ->options(fn () => Lab::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('jobOrders', fn (Builder $q) => $q->where('lab_id', $data['value']))
                        : $query)
                    ->visible(fn () => ! (auth()->user()?->isLab() ?? false)),
                SelectFilter::make('doctor')
                    ->relationship('doctor', 'name', fn (Builder $query) => $query->where('type', UserType::Doctor)),
                Filter::make('overdue')
                    ->label('Overdue at lab')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereHas('jobOrders', fn (Builder $q) => $q->overdue())),
                SelectFilter::make('assigned_to')
                    ->label('Responsible')
                    ->relationship('assignedTo', 'name', fn (Builder $query) => $query->where('type', UserType::Reception)),
                Filter::make('needs_attention')
                    ->label('Late follow-up only')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->needsAttention()),
                Filter::make('urgent')
                    ->label('Urgent only')
                    ->toggle()
                    ->query(fn (Builder $query) => $query->whereHas('currentJobOrder', fn (Builder $q) => $q->where('is_urgent', true))),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
