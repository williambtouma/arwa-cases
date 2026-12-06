<?php

namespace App\Filament\Resources\DentalCases\Actions;

use App\Enums\AppointmentConfirmation;
use App\Enums\CaseStatus;
use App\Enums\JobOrderStatus;
use App\Enums\UserType;
use App\Filament\Forms\JobOrderFields;
use App\Models\Branch;
use App\Models\DentalCase;
use App\Models\User;
use App\Services\CaseWorkflow;
use App\Services\JobOrderMailer;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use RuntimeException;

/**
 * أزرار نقل المراحل بصفحة الكيس. كل زر بيبيّن بس للدور الصح وبالمرحلة الصح.
 */
class CaseActions
{
    public static function all(): array
    {
        return [
            // المخبر
            static::labReceived(),
            static::labUpdate(),
            static::labDispatched(),
            static::labImpressionProblem(),

            // العيادة
            static::clinicReceived(),
            static::bookAppointment(),
            static::confirmAppointment(),
            static::visitResult(),
            static::newJobOrder(),
            static::receiveTransfer(),

            static::printJobOrder(),

            ActionGroup::make([
                static::emailJobOrder(),
                static::reassign(),
                static::requestTransfer(),
                static::cancelTransfer(),
                static::cancelCase(),
            ])
                ->label('More')
                ->icon('heroicon-m-ellipsis-vertical')
                ->button()
                ->color('gray'),
        ];
    }

    // ================= المخبر =================

    protected static function labReceived(): Action
    {
        return Action::make('labReceived')
            ->label('Impression received')
            ->icon('heroicon-o-inbox-arrow-down')
            ->color('info')
            ->visible(fn (DentalCase $record) => static::isLabFor($record) && static::joStatusIn($record, [JobOrderStatus::Sent]))
            ->modalDescription('Confirm that the lab received the impression from the clinic.')
            ->schema([static::note()])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::labReceived($record, $data['note'] ?? null), 'Impression marked as received'));
    }

    protected static function labUpdate(): Action
    {
        return Action::make('labUpdate')
            ->label('Add update')
            ->icon('heroicon-o-pencil-square')
            ->color('gray')
            ->visible(fn (DentalCase $record) => static::isLabFor($record) && static::joStatusIn($record, [JobOrderStatus::Received, JobOrderStatus::InProgress]))
            ->schema([static::note(required: true, label: 'Update / notes')])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::labUpdate($record, $data['note']), 'Update saved'));
    }

    protected static function labDispatched(): Action
    {
        return Action::make('labDispatched')
            ->label('Ready & sent')
            ->icon('heroicon-o-truck')
            ->color('success')
            ->visible(fn (DentalCase $record) => static::isLabFor($record) && static::joStatusIn($record, [JobOrderStatus::Received, JobOrderStatus::InProgress]))
            ->modalDescription('The work is ready and sent with the delivery. The lab stays responsible until the clinic confirms receipt.')
            ->schema([static::note()])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::labDispatched($record, $data['note'] ?? null), 'Marked as ready & sent'));
    }

    protected static function labImpressionProblem(): Action
    {
        return Action::make('labImpressionProblem')
            ->label('Impression problem')
            ->icon('heroicon-o-exclamation-triangle')
            ->color('danger')
            ->visible(fn (DentalCase $record) => static::isLabFor($record) && static::joStatusIn($record, [JobOrderStatus::Sent, JobOrderStatus::Received, JobOrderStatus::InProgress]))
            ->modalDescription('This job order will be closed as evidence. The clinic must send a new job order with a new impression.')
            ->schema([static::note(required: true, label: 'What is wrong with the impression?')])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::labImpressionProblem($record, $data['note']), 'Impression problem reported'));
    }

    // ================= العيادة =================

    protected static function clinicReceived(): Action
    {
        return Action::make('clinicReceived')
            ->label('Received from lab')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (DentalCase $record) => static::isReception() && static::joStatusIn($record, [JobOrderStatus::Dispatched]))
            ->modalDescription(fn () => auth()->user()?->isAdmin()
                ? 'Confirm the clinic received the work, and choose the reception employee responsible until fitting.'
                : 'Confirm the clinic received the finished work. You will be responsible for this case until fitting.')
            ->schema(fn (DentalCase $record) => [static::assigneeSelect($record->branch_id), static::note()])
            ->action(static::run(
                fn (DentalCase $record, array $data) => CaseWorkflow::clinicReceived($record, $data['note'] ?? null, isset($data['assignee_id']) ? (int) $data['assignee_id'] : null),
                'Received - now book an appointment'
            ));
    }

    protected static function bookAppointment(): Action
    {
        return Action::make('bookAppointment')
            ->label(fn (DentalCase $record) => $record->status === CaseStatus::AppointmentScheduled ? 'Reschedule' : 'Book appointment')
            ->icon('heroicon-o-calendar-days')
            ->color('primary')
            ->visible(fn (DentalCase $record) => static::isReception() && in_array($record->status, [CaseStatus::AwaitingAppointment, CaseStatus::AppointmentScheduled], true))
            ->fillForm(fn (DentalCase $record) => ['doctor_id' => $record->doctor_id])
            ->schema([
                DateTimePicker::make('scheduled_at')
                    ->label('Date & time')
                    ->native(false)
                    ->seconds(false)
                    ->minutesStep(15)
                    ->displayFormat('d/m/Y H:i')
                    ->required(),
                Select::make('doctor_id')
                    ->label('Doctor')
                    ->options(fn () => User::query()->where('type', UserType::Doctor)->where('is_active', true)->pluck('name', 'id'))
                    ->required(),
                static::note(),
            ])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::bookAppointment($record, $data), 'Appointment booked'));
    }

    protected static function confirmAppointment(): Action
    {
        return Action::make('confirmAppointment')
            ->label('Confirm appointment')
            ->icon('heroicon-o-phone')
            ->color('info')
            ->visible(fn (DentalCase $record) => static::isReception() && $record->status === CaseStatus::AppointmentScheduled)
            ->schema([
                ToggleButtons::make('confirmation')
                    ->label('Result of the confirmation call')
                    ->options([
                        AppointmentConfirmation::Confirmed->value => 'Confirmed',
                        AppointmentConfirmation::Problem->value => 'Problem',
                    ])
                    ->colors([
                        AppointmentConfirmation::Confirmed->value => 'success',
                        AppointmentConfirmation::Problem->value => 'danger',
                    ])
                    ->inline()
                    ->live()
                    ->required(),
                Textarea::make('note')
                    ->label('Notes')
                    ->rows(2)
                    ->required(fn (Get $get) => $get('confirmation') === AppointmentConfirmation::Problem->value),
            ])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::confirmAppointment($record, $data['confirmation'], $data['note'] ?? null), 'Confirmation saved'));
    }

    protected static function visitResult(): Action
    {
        return Action::make('visitResult')
            ->label('Visit result')
            ->icon('heroicon-o-clipboard-document-check')
            ->color('success')
            ->visible(fn (DentalCase $record) => static::isReception() && $record->status === CaseStatus::AppointmentScheduled)
            ->schema([
                ToggleButtons::make('attendance')
                    ->label('Did the patient attend?')
                    ->options(['attended' => 'Attended', 'no_show' => 'No-show'])
                    ->colors(['attended' => 'success', 'no_show' => 'danger'])
                    ->inline()
                    ->live()
                    ->required(),
                ToggleButtons::make('outcome')
                    ->label('Result')
                    ->options(['fitted' => 'Fitted (close case)', 'revision_requested' => 'Doctor requested a revision'])
                    ->colors(['fitted' => 'success', 'revision_requested' => 'warning'])
                    ->inline()
                    ->live()
                    ->visible(fn (Get $get) => $get('attendance') === 'attended')
                    ->required(fn (Get $get) => $get('attendance') === 'attended'),
                Textarea::make('note')
                    ->label(fn (Get $get) => $get('outcome') === 'revision_requested' ? 'What needs to be revised?' : 'Notes')
                    ->rows(3)
                    ->required(fn (Get $get) => $get('outcome') === 'revision_requested'),
            ])
            ->action(static::run(
                fn (DentalCase $record, array $data) => CaseWorkflow::visitResult($record, $data['attendance'], $data['outcome'] ?? null, $data['note'] ?? null),
                'Visit result saved'
            ));
    }

    protected static function newJobOrder(): Action
    {
        return Action::make('newJobOrder')
            ->label(fn (DentalCase $record) => $record->status === CaseStatus::ImpressionProblem ? 'New job order (new impression)' : 'New job order (revision)')
            ->icon('heroicon-o-document-plus')
            ->color('warning')
            ->visible(fn (DentalCase $record) => static::canCreateJobOrders() && in_array($record->status, [CaseStatus::RevisionRequested, CaseStatus::ImpressionProblem], true))
            ->modalWidth(Width::SixExtraLarge)
            ->modalDescription('By default it goes to the same lab. You can choose another lab.')
            ->fillForm(function (DentalCase $record) {
                $previous = $record->currentJobOrder;

                return [
                    'lab_id' => $previous?->lab_id,
                    'sent_at' => today(),
                    'teeth' => $previous?->teeth ?? [],
                    'shade' => $previous?->shade,
                ];
            })
            ->schema(JobOrderFields::make())
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::newJobOrder($record, $data), 'New job order sent'));
    }

    // ================= التحويل بين الفروع =================

    protected static function requestTransfer(): Action
    {
        return Action::make('requestTransfer')
            ->label('Transfer to another branch')
            ->icon('heroicon-o-arrows-right-left')
            ->visible(fn (DentalCase $record) => static::isReception() && $record->status->canTransfer())
            ->modalDescription('The receiving branch must confirm receipt before the case continues.')
            ->schema([
                Select::make('to_branch_id')
                    ->label('To branch')
                    ->options(fn (DentalCase $record) => Branch::query()->active()->whereKeyNot($record->branch_id)->pluck('name', 'id'))
                    ->required(),
                ToggleButtons::make('requested_by_party')
                    ->label('Requested by')
                    ->options(['patient' => 'Patient', 'doctor' => 'Doctor'])
                    ->inline()
                    ->required(),
                static::note(required: true, label: 'Reason for transfer', name: 'reason'),
            ])
            ->action(static::run(
                fn (DentalCase $record, array $data) => CaseWorkflow::requestTransfer($record, (int) $data['to_branch_id'], $data['requested_by_party'], $data['reason']),
                'Transfer sent - waiting for the other branch to confirm'
            ));
    }

    protected static function receiveTransfer(): Action
    {
        return Action::make('receiveTransfer')
            ->label('Confirm transfer receipt')
            ->icon('heroicon-o-building-office-2')
            ->color('success')
            ->visible(function (DentalCase $record) {
                if ($record->status !== CaseStatus::InTransfer || ! static::isReception()) {
                    return false;
                }

                $user = auth()->user();
                $toBranchId = $record->pendingTransfer?->to_branch_id;

                return $user->isAdmin() || $user->worksAtBranch($toBranchId);
            })
            ->modalDescription(fn (DentalCase $record) => 'Confirm that ' . ($record->pendingTransfer?->toBranch?->name ?? 'the branch') . ' received this case.')
            ->schema(fn (DentalCase $record) => [static::assigneeSelect($record->pendingTransfer?->to_branch_id), static::note()])
            ->action(static::run(
                fn (DentalCase $record, array $data) => CaseWorkflow::receiveTransfer($record, $data['note'] ?? null, isset($data['assignee_id']) ? (int) $data['assignee_id'] : null),
                'Transfer received - you are now responsible'
            ));
    }

    protected static function cancelTransfer(): Action
    {
        return Action::make('cancelTransfer')
            ->label('Cancel transfer')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(function (DentalCase $record) {
                if ($record->status !== CaseStatus::InTransfer) {
                    return false;
                }

                $user = auth()->user();

                return $user->isAdmin() || $record->pendingTransfer?->requested_by === $user->id;
            })
            ->schema([static::note()])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::cancelTransfer($record, $data['note'] ?? null), 'Transfer cancelled'));
    }

    // ================= الجوب أوردر: طباعة وإيميل =================

    protected static function printJobOrder(): Action
    {
        return Action::make('printJobOrder')
            ->label('Job order PDF')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->visible(fn (DentalCase $record) => $record->currentJobOrder !== null)
            ->url(fn (DentalCase $record) => route('job-orders.pdf', $record->currentJobOrder), shouldOpenInNewTab: true);
    }

    protected static function emailJobOrder(): Action
    {
        return Action::make('emailJobOrder')
            ->label(fn (DentalCase $record) => $record->currentJobOrder?->emailed_at ? 'Resend job order to lab' : 'Email job order to lab')
            ->icon('heroicon-o-envelope')
            ->visible(fn (DentalCase $record) => static::canCreateJobOrders()
                && $record->currentJobOrder !== null
                && $record->currentJobOrder->status->isLabResponsibility())
            ->requiresConfirmation()
            ->modalDescription(function (DentalCase $record) {
                $jo = $record->currentJobOrder;
                $email = $jo?->lab?->email;

                if (! $email) {
                    return 'This lab has no email. Add it from Settings → Labs first.';
                }

                return 'Send the job order PDF and images to ' . $email . '.'
                    . ($jo->emailed_at ? ' Last sent ' . $jo->emailed_at->format('d/m/Y H:i') . '.' : '');
            })
            ->action(function (DentalCase $record) {
                $sent = JobOrderMailer::send($record->currentJobOrder, automatic: false);

                $sent
                    ? Notification::make()->success()->title('Job order emailed to the lab')->send()
                    : Notification::make()->danger()->title('Email was not sent')->body('Check the case journey for the reason.')->send();

                $record->refresh();
            });
    }

    // ================= الإدارة =================

    protected static function reassign(): Action
    {
        return Action::make('reassign')
            ->label('Change responsible employee')
            ->icon('heroicon-o-user-circle')
            ->visible(fn (DentalCase $record) => (auth()->user()?->isAdmin() ?? false)
                && $record->status->isOpen()
                && ($record->assigned_to !== null || in_array($record->status, CaseStatus::pendingFollowUp(), true)))
            ->modalDescription(fn (DentalCase $record) => 'Currently: ' . ($record->assignedTo?->name ?? 'nobody'))
            ->schema(fn (DentalCase $record) => [
                static::assigneeSelect($record->branch_id, forAdminOnly: false),
                static::note(required: true, label: 'Reason', name: 'reason'),
            ])
            ->action(static::run(
                fn (DentalCase $record, array $data) => CaseWorkflow::reassign($record, (int) $data['assignee_id'], $data['reason']),
                'Responsible employee changed'
            ));
    }

    protected static function cancelCase(): Action
    {
        return Action::make('cancelCase')
            ->label('Cancel case')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn (DentalCase $record) => (auth()->user()?->isAdmin() ?? false) && $record->status->isOpen())
            ->modalDescription('The case will be closed as cancelled. Its history stays saved.')
            ->schema([static::note(required: true, label: 'Reason for cancellation')])
            ->action(static::run(fn (DentalCase $record, array $data) => CaseWorkflow::cancelCase($record, $data['note']), 'Case cancelled'));
    }

    // ================= مساعدات =================

    /** حساب المخبر صاحب الجوب أوردر الحالي (أو الأدمن) */
    public static function isLabFor(DentalCase $record): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isLab() && $record->currentJobOrder?->lab_id === $user->lab_id;
    }

    /** متابعة الكيس (استلام، مواعيد، تركيب، تحويل): الاستقبال والأدمن فقط */
    public static function isReception(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isReception() || $user->isAdmin());
    }

    /** فتح كيس وجوب أوردر جديد: الاستقبال والتمريض والأدمن */
    public static function canCreateJobOrders(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->isReception() || $user->isClinicStaff() || $user->isAdmin());
    }

    /** للتوافق مع الكود القديم */
    public static function isClinic(): bool
    {
        return static::isReception();
    }

    /**
     * اختيار موظف الاستقبال المسؤول. بيبيّن للأدمن بس (الاستقبال بيصير هو المسؤول تلقائياً).
     * الأولوية لموظفين الفرع، وإذا ما في حدا بالفرع بيبيّن كل الاستقبال.
     */
    public static function assigneeSelect(?int $branchId, bool $forAdminOnly = true): Select
    {
        return Select::make('assignee_id')
            ->label('Responsible reception employee')
            ->options(function () use ($branchId) {
                $query = User::query()->where('type', UserType::Reception)->where('is_active', true)->orderBy('name');
                $atBranch = (clone $query)->whereHas('branches', fn ($q) => $q->whereKey($branchId))->pluck('name', 'id');

                return $atBranch->isNotEmpty() ? $atBranch : $query->pluck('name', 'id');
            })
            ->searchable()
            ->required()
            ->visible(fn () => ! $forAdminOnly || (auth()->user()?->isAdmin() ?? false));
    }

    protected static function joStatusIn(DentalCase $record, array $statuses): bool
    {
        return in_array($record->currentJobOrder?->status, $statuses, true);
    }

    protected static function note(bool $required = false, string $label = 'Notes', string $name = 'note'): Textarea
    {
        return Textarea::make($name)
            ->label($label)
            ->rows(3)
            ->required($required);
    }

    /**
     * تنفيذ الانتقال + إشعار + تحديث الصفحة
     */
    protected static function run(Closure $callback, string $successMessage): Closure
    {
        return function (DentalCase $record, array $data) use ($callback, $successMessage) {
            try {
                $callback($record, $data);
            } catch (RuntimeException $e) {
                Notification::make()->danger()->title('Not allowed')->body($e->getMessage())->send();

                return;
            }

            $record->refresh();

            Notification::make()->success()->title($successMessage)->send();
        };
    }
}
