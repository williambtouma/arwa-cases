<?php

namespace App\Filament\Resources\DentalCases\Schemas;

use App\Models\DentalCase;
use App\Models\JobOrder;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DentalCaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        // العمود الأيسر: بيانات الكيس والجوب أوردرات والمواعيد
                        Group::make([
                            static::caseSection(),
                            static::jobOrdersSection(),
                            static::appointmentsSection(),
                            static::transfersSection(),
                        ])->columnSpan(['default' => 1, 'lg' => 2]),

                        // العمود الأيمن: رحلة الكيس
                        Group::make([
                            static::journeySection(),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    protected static function caseSection(): Section
    {
        return Section::make('Case')
            ->columns(['default' => 2, 'md' => 4])
            ->schema([
                TextEntry::make('status')->badge()->columnSpan(2),
                TextEntry::make('status_changed_at')
                    ->label('In this stage since')
                    ->since()
                    ->tooltip(fn (DentalCase $record) => $record->status_changed_at?->format('d/m/Y H:i'))
                    ->columnSpan(2),
                TextEntry::make('assignedTo.name')
                    ->label('Responsible (reception)')
                    ->icon('heroicon-o-user-circle')
                    ->weight('bold')
                    ->placeholder('Assigned when received from lab')
                    ->columnSpan(2),
                TextEntry::make('assigned_at')
                    ->label('Responsible since')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('-')
                    ->columnSpan(2),
                TextEntry::make('follow_up_issue')
                    ->label('Follow-up alert')
                    ->state(fn (DentalCase $record) => $record->followUpIssue())
                    ->color('danger')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->weight('bold')
                    ->visible(fn (DentalCase $record) => $record->followUpIssue() !== null)
                    ->columnSpanFull(),
                TextEntry::make('patient.name')->label('Patient'),
                TextEntry::make('patient.file_number')->label('File #')->placeholder('-'),
                TextEntry::make('patient.phone')->label('Mobile')->placeholder('-')
                    ->visible(fn () => ! (auth()->user()?->isLab() ?? false)),
                TextEntry::make('doctor.name')->label('Doctor')->placeholder('-'),
                TextEntry::make('branch.name')->label('Branch'),
                TextEntry::make('openedBy.name')->label('Opened by')->placeholder('-'),
                TextEntry::make('created_at')->label('Opened at')->dateTime('d/m/Y H:i'),
                TextEntry::make('closed_at')->label('Closed at')->dateTime('d/m/Y H:i')
                    ->visible(fn (DentalCase $record) => filled($record->closed_at)),
                TextEntry::make('notes')->placeholder('-')->columnSpanFull(),
            ]);
    }

    protected static function jobOrdersSection(): Section
    {
        return Section::make('Job orders')
            ->description('Newest last. Revisions and new impressions are linked to the previous job order.')
            ->schema([
                RepeatableEntry::make('jobOrders')
                    ->hiddenLabel()
                    // المخبر بيشوف بس الجوب أوردرات تبعه
                    ->state(fn (DentalCase $record) => auth()->user()?->isLab()
                        ? $record->jobOrders->where('lab_id', auth()->user()->lab_id)->values()
                        : $record->jobOrders)
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        TextEntry::make('type')->badge(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('lab.name')->label('Lab'),
                        TextEntry::make('order_number')->label('Order No.')->placeholder('-'),
                        TextEntry::make('sent_at')->label('Date in')->date('d/m/Y'),
                        TextEntry::make('due_date')->label('Due')->date('d/m/Y')
                            ->color(fn (JobOrder $record) => $record->isOverdue() ? 'danger' : null),
                        TextEntry::make('shade')->placeholder('-'),
                        IconEntry::make('is_urgent')->label('Urgent')->boolean(),
                        ViewEntry::make('teeth')
                            ->label('Teeth')
                            ->view('filament.infolists.tooth-chart')
                            ->columnSpanFull(),
                        TextEntry::make('work_description')
                            ->label('Work description')
                            ->columnSpanFull(),
                        TextEntry::make('options')
                            ->label('Options')
                            ->state(fn (JobOrder $record) => array_values(array_filter([
                                $record->call_before_start ? 'Call before start' : null,
                                $record->try_in ? 'Try in' . ($record->try_in_details ? ': ' . $record->try_in_details : '') : null,
                                $record->patient_photo_sent ? 'Patient photo sent' : null,
                            ])))
                            ->badge()
                            ->color('info')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('problem_reason')
                            ->label('Impression problem')
                            ->color('danger')
                            ->visible(fn (JobOrder $record) => filled($record->problem_reason))
                            ->columnSpanFull(),
                        TextEntry::make('received_by_lab_at')->label('Lab received')->dateTime('d/m/Y H:i')->placeholder('-'),
                        TextEntry::make('dispatched_at')->label('Ready & sent')->dateTime('d/m/Y H:i')->placeholder('-'),
                        TextEntry::make('received_at_clinic_at')->label('Clinic received')->dateTime('d/m/Y H:i')->placeholder('-'),
                        TextEntry::make('fitted_at')->label('Fitted')->dateTime('d/m/Y H:i')->placeholder('-'),
                        TextEntry::make('emailed_at')
                            ->label('Emailed to lab')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Not emailed'),
                        TextEntry::make('emailed_to')
                            ->label('Lab email')
                            ->placeholder('-'),
                        TextEntry::make('pdf')
                            ->label('Job order')
                            ->state('Open PDF')
                            ->icon('heroicon-o-printer')
                            ->color('primary')
                            ->url(fn (JobOrder $record) => route('job-orders.pdf', $record), shouldOpenInNewTab: true),
                        TextEntry::make('cost')->label('Lab cost')->money('AED')->placeholder('-')
                            ->visible(fn () => auth()->user()?->isAdmin() ?? false),
                        ImageEntry::make('attachments')
                            ->label('Job order sheet & images')
                            ->disk('public')
                            ->imageHeight(110)
                            ->square()
                            ->visible(fn (JobOrder $record) => filled($record->attachments))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    protected static function appointmentsSection(): Section
    {
        return Section::make('Appointments')
            ->visible(fn (DentalCase $record) => $record->appointments()->exists())
            ->schema([
                RepeatableEntry::make('appointments')
                    ->hiddenLabel()
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        TextEntry::make('scheduled_at')->label('Date & time')->dateTime('d/m/Y H:i'),
                        TextEntry::make('confirmation')->badge(),
                        TextEntry::make('attendance')->badge(),
                        TextEntry::make('outcome')->badge(),
                        TextEntry::make('confirmation_note')->label('Confirmation note')->placeholder('-')->columnSpan(2),
                        TextEntry::make('outcome_note')->label('Outcome note')->placeholder('-')->columnSpan(2),
                    ]),
            ]);
    }

    protected static function transfersSection(): Section
    {
        return Section::make('Branch transfers')
            ->visible(fn (DentalCase $record) => $record->transfers()->exists())
            ->schema([
                RepeatableEntry::make('transfers')
                    ->hiddenLabel()
                    ->columns(['default' => 2, 'md' => 4])
                    ->schema([
                        TextEntry::make('fromBranch.name')->label('From'),
                        TextEntry::make('toBranch.name')->label('To'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('requested_by_party')->label('Requested by')->formatStateUsing(fn ($state) => ucfirst((string) $state))->placeholder('-'),
                        TextEntry::make('reason')->columnSpanFull(),
                        TextEntry::make('requester.name')->label('Sent by'),
                        TextEntry::make('created_at')->label('Sent at')->dateTime('d/m/Y H:i'),
                        TextEntry::make('receiver.name')->label('Received by')->placeholder('-'),
                        TextEntry::make('received_at')->label('Received at')->dateTime('d/m/Y H:i')->placeholder('-'),
                    ]),
            ]);
    }

    protected static function journeySection(): Section
    {
        return Section::make('Case journey')
            ->description('Every stage change: who, when, and notes')
            ->icon('heroicon-o-clock')
            ->schema([
                RepeatableEntry::make('stageLogs')
                    ->hiddenLabel()
                    ->schema([
                        TextEntry::make('to_status')
                            ->hiddenLabel()
                            ->badge(),
                        TextEntry::make('event_label')
                            ->hiddenLabel()
                            ->weight('bold'),
                        TextEntry::make('note')
                            ->hiddenLabel()
                            ->visible(fn ($state) => filled($state)),
                        TextEntry::make('meta')
                            ->hiddenLabel()
                            ->state(fn ($record) => trim(($record->user?->name ?? 'System') . ' · ' . $record->created_at?->format('d/m/Y H:i') . ($record->branch ? ' · ' . $record->branch->name : '')))
                            ->color('gray')
                            ->size('sm'),
                    ]),
            ]);
    }
}
