<?php

namespace App\Filament\Pages;

use App\Enums\CaseStatus;
use App\Enums\UserType;
use App\Filament\Forms\JobOrderFields;
use App\Filament\Resources\DentalCases\Actions\CaseActions;
use App\Filament\Resources\DentalCases\DentalCaseResource;
use App\Models\Branch;
use App\Models\DentalCase;
use App\Models\Lab;
use App\Models\User;
use App\Services\CaseWorkflow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use RuntimeException;
use UnitEnum;

/**
 * لوحة الكيسات: كل مرحلة عمود، وكل كيس كارت. السحب والإفلات بيفتح نفس فورم المرحلة.
 */
class CaseBoard extends Page
{
    protected string $view = 'filament.pages.case-board';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static string|UnitEnum|null $navigationGroup = 'Cases';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Board';

    protected static ?string $title = 'Case board';

    protected Width|string|null $maxContentWidth = Width::Full;

    /** الحد الأقصى للكروت بكل عمود */
    protected const PER_COLUMN = 60;

    // فلاتر (محفوظة بالرابط، مثلاً ?lab=2 من تقرير المخابر)
    #[Url]
    public ?string $branch = null;

    #[Url]
    public ?string $lab = null;

    #[Url]
    public ?string $doctor = null;

    #[Url]
    public ?string $assignee = null;

    #[Url]
    public bool $urgentOnly = false;

    /** أعمدة اللوحة: المفتاح => [العنوان، الحالات، اللون] */
    public const COLUMNS = [
        'awaiting_lab' => ['Awaiting lab pickup', [CaseStatus::AwaitingLab], 'gray'],
        'at_lab' => ['Impression received', [CaseStatus::AtLab], 'info'],
        'in_progress' => ['In progress at lab', [CaseStatus::InProgress], 'info'],
        'dispatched' => ['Ready & sent', [CaseStatus::Dispatched], 'primary'],
        'awaiting_appointment' => ['Received - book appointment', [CaseStatus::AwaitingAppointment], 'warning'],
        'appointment_scheduled' => ['Appointment scheduled', [CaseStatus::AppointmentScheduled], 'info'],
        'in_transfer' => ['Branch transfer', [CaseStatus::InTransfer], 'warning'],
        'needs_action' => ['Needs action', [CaseStatus::ImpressionProblem, CaseStatus::RevisionRequested], 'danger'],
        'closed' => ['Fitted (last 7 days)', [CaseStatus::Closed], 'success'],
    ];

    /** أسماء الانتقالات (عنوان نافذة التأكيد) */
    protected const TRANSITIONS = [
        'labReceived' => 'Lab received the impression',
        'labUpdate' => 'Lab update',
        'labDispatched' => 'Ready & sent with delivery',
        'labImpressionProblem' => 'Report an impression problem',
        'clinicReceived' => 'Clinic received the work',
        'bookAppointment' => 'Book appointment',
        'noShow' => 'Patient did not attend',
        'revision' => 'Doctor requested a revision',
        'fitted' => 'Fitted - close case',
        'newJobOrder' => 'Send new job order',
    ];

    protected const LAB_TRANSITIONS = ['labReceived', 'labUpdate', 'labDispatched', 'labImpressionProblem'];

    // ================= البيانات =================

    /** الطبيب اطلاع فقط: ما بيقدر يسحب */
    public function isReadOnly(): bool
    {
        return auth()->user()?->isDoctor() ?? true;
    }

    public function getColumns(): array
    {
        $columns = [];

        foreach (self::COLUMNS as $key => [$label, $statuses, $color]) {
            $query = $this->baseQuery()->whereIn('status', $statuses);

            if ($key === 'closed') {
                $query->where('closed_at', '>=', now()->subDays(7))->orderByDesc('closed_at');
            } else {
                // الأقدم بالمرحلة فوق (الأكتر حاجة للمتابعة)
                $query->orderBy('status_changed_at');
            }

            $columns[$key] = [
                'label' => $label,
                'color' => $color,
                'count' => (clone $query)->count(),
                'cases' => $query->limit(self::PER_COLUMN)->get(),
            ];
        }

        return $columns;
    }

    protected function baseQuery(): Builder
    {
        return DentalCaseResource::getEloquentQuery()
            ->with(['patient', 'branch', 'doctor', 'assignedTo', 'pendingAppointment', 'currentJobOrder.lab'])
            ->when($this->branch, fn (Builder $q) => $q->where('branch_id', $this->branch))
            ->when($this->doctor, fn (Builder $q) => $q->where('doctor_id', $this->doctor))
            ->when($this->assignee, fn (Builder $q) => $q->where('assigned_to', $this->assignee))
            ->when($this->lab, fn (Builder $q) => $q->whereHas('currentJobOrder', fn (Builder $j) => $j->where('lab_id', $this->lab)))
            ->when($this->urgentOnly, fn (Builder $q) => $q->whereHas('currentJobOrder', fn (Builder $j) => $j->where('is_urgent', true)));
    }

    public function getBranchOptions(): array
    {
        return Branch::query()->active()->orderBy('name')->pluck('name', 'id')->all();
    }

    public function getLabOptions(): array
    {
        return Lab::query()->active()->orderBy('name')->pluck('name', 'id')->all();
    }

    public function getDoctorOptions(): array
    {
        return User::query()->where('type', UserType::Doctor)->orderBy('name')->pluck('name', 'id')->all();
    }

    public function getAssigneeOptions(): array
    {
        return User::query()->where('type', UserType::Reception)->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    public function caseUrl(DentalCase $case): string
    {
        return DentalCaseResource::getUrl('view', ['record' => $case]);
    }

    // ================= السحب والإفلات =================

    /**
     * بيتنادى من المتصفح لما ينفلت الكارت بعمود جديد
     */
    public function attemptMove(int $caseId, string $to): void
    {
        if ($this->isReadOnly()) {
            return;
        }

        $case = DentalCaseResource::getEloquentQuery()->find($caseId);

        if (! $case) {
            return;
        }

        $transition = $this->resolveTransition($case, $to);

        if ($transition === null) {
            Notification::make()
                ->warning()
                ->title('This move is not allowed')
                ->body('From "' . $case->status->getLabel() . '" to "' . (self::COLUMNS[$to][0] ?? $to) . '".')
                ->send();

            return;
        }

        if (! $this->canPerform($case, $transition)) {
            Notification::make()
                ->warning()
                ->title('You don\'t have permission for this step')
                ->body(match (true) {
                    in_array($transition, self::LAB_TRANSITIONS, true) => 'Only the lab handling this job order can do it.',
                    $transition === 'newJobOrder' => 'Only reception, nurses or admin can send a job order.',
                    default => 'Only reception can follow up this case.',
                })
                ->send();

            return;
        }

        $this->mountAction('moveCase', ['case' => $case->id, 'transition' => $transition]);
    }

    /**
     * أي انتقال بيصير لما ننقل كيس من مرحلته الحالية لهالعمود
     */
    protected function resolveTransition(DentalCase $case, string $to): ?string
    {
        $from = $case->status;
        $labStages = [CaseStatus::AwaitingLab, CaseStatus::AtLab, CaseStatus::InProgress];

        return match (true) {
            $to === 'at_lab' && $from === CaseStatus::AwaitingLab => 'labReceived',
            $to === 'in_progress' && in_array($from, [CaseStatus::AtLab, CaseStatus::InProgress], true) => 'labUpdate',
            $to === 'dispatched' && in_array($from, [CaseStatus::AtLab, CaseStatus::InProgress], true) => 'labDispatched',
            $to === 'needs_action' && in_array($from, $labStages, true) => 'labImpressionProblem',
            $to === 'awaiting_appointment' && $from === CaseStatus::Dispatched => 'clinicReceived',
            $to === 'awaiting_appointment' && $from === CaseStatus::AppointmentScheduled => 'noShow',
            $to === 'appointment_scheduled' && $from === CaseStatus::AwaitingAppointment => 'bookAppointment',
            $to === 'needs_action' && $from === CaseStatus::AppointmentScheduled => 'revision',
            $to === 'closed' && $from === CaseStatus::AppointmentScheduled => 'fitted',
            $to === 'awaiting_lab' && in_array($from, [CaseStatus::ImpressionProblem, CaseStatus::RevisionRequested], true) => 'newJobOrder',
            default => null,
        };
    }

    protected function canPerform(DentalCase $case, string $transition): bool
    {
        if (in_array($transition, self::LAB_TRANSITIONS, true)) {
            return CaseActions::isLabFor($case);
        }

        // النيرس بتعمل جوب أوردر بس، وباقي المتابعة للاستقبال
        return $transition === 'newJobOrder'
            ? CaseActions::canCreateJobOrders()
            : CaseActions::isReception();
    }

    public function moveCaseAction(): Action
    {
        return Action::make('moveCase')
            ->modalHeading(fn (array $arguments) => self::TRANSITIONS[$arguments['transition'] ?? ''] ?? 'Move case')
            ->modalDescription(function (array $arguments) {
                $case = DentalCase::find($arguments['case'] ?? null);

                return $case ? $case->case_number . ' · ' . $case->patient?->display_name : null;
            })
            ->modalWidth(fn (array $arguments) => ($arguments['transition'] ?? null) === 'newJobOrder' ? Width::SixExtraLarge : Width::Large)
            ->modalSubmitActionLabel('Confirm')
            ->fillForm(function (array $arguments) {
                $case = DentalCase::with('currentJobOrder')->find($arguments['case'] ?? null);

                return match ($arguments['transition'] ?? null) {
                    'bookAppointment' => ['doctor_id' => $case?->doctor_id],
                    'newJobOrder' => [
                        'lab_id' => $case?->currentJobOrder?->lab_id,
                        'sent_at' => today(),
                        'teeth' => $case?->currentJobOrder?->teeth ?? [],
                        'shade' => $case?->currentJobOrder?->shade,
                    ],
                    default => [],
                };
            })
            ->schema(fn (array $arguments) => $this->transitionSchema($arguments['transition'] ?? null, DentalCase::find($arguments['case'] ?? null)))
            ->action(function (array $arguments, array $data) {
                $case = DentalCaseResource::getEloquentQuery()->find($arguments['case'] ?? null);
                $transition = $arguments['transition'] ?? null;

                // نتأكد مرة تانية (ممكن حدا تاني غيّر الكيس بنفس الوقت)
                if (! $case || $this->resolveTransition($case, $this->columnFor($transition)) !== $transition || ! $this->canPerform($case, $transition)) {
                    Notification::make()->danger()->title('The case changed, please try again')->send();

                    return;
                }

                try {
                    match ($transition) {
                        'labReceived' => CaseWorkflow::labReceived($case, $data['note'] ?? null),
                        'labUpdate' => CaseWorkflow::labUpdate($case, $data['note']),
                        'labDispatched' => CaseWorkflow::labDispatched($case, $data['note'] ?? null),
                        'labImpressionProblem' => CaseWorkflow::labImpressionProblem($case, $data['note']),
                        'clinicReceived' => CaseWorkflow::clinicReceived($case, $data['note'] ?? null, isset($data['assignee_id']) ? (int) $data['assignee_id'] : null),
                        'bookAppointment' => CaseWorkflow::bookAppointment($case, $data),
                        'noShow' => CaseWorkflow::visitResult($case, 'no_show', null, $data['note'] ?? null),
                        'revision' => CaseWorkflow::visitResult($case, 'attended', 'revision_requested', $data['note']),
                        'fitted' => CaseWorkflow::visitResult($case, 'attended', 'fitted', $data['note'] ?? null),
                        'newJobOrder' => CaseWorkflow::newJobOrder($case, $data),
                    };
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title('Not allowed')->body($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title($case->case_number . ': ' . self::TRANSITIONS[$transition])->send();
            });
    }

    /** العمود الهدف لكل انتقال (للتحقق النهائي) */
    protected function columnFor(?string $transition): string
    {
        return match ($transition) {
            'labReceived' => 'at_lab',
            'labUpdate' => 'in_progress',
            'labDispatched' => 'dispatched',
            'labImpressionProblem', 'revision' => 'needs_action',
            'clinicReceived', 'noShow' => 'awaiting_appointment',
            'bookAppointment' => 'appointment_scheduled',
            'fitted' => 'closed',
            'newJobOrder' => 'awaiting_lab',
            default => '',
        };
    }

    protected function transitionSchema(?string $transition, ?DentalCase $case = null): array
    {
        $note = fn (bool $required = false, string $label = 'Notes') => Textarea::make('note')
            ->label($label)
            ->rows(3)
            ->required($required);

        return match ($transition) {
            'labUpdate' => [$note(true, 'Update / notes')],
            'labImpressionProblem' => [$note(true, 'What is wrong with the impression?')],
            'revision' => [$note(true, 'What needs to be revised?')],
            'bookAppointment' => [
                DateTimePicker::make('scheduled_at')
                    ->label('Date & time')
                    ->native(false)
                    ->seconds(false)
                    ->minutesStep(15)
                    ->displayFormat('d/m/Y H:i')
                    ->required(),
                Select::make('doctor_id')
                    ->label('Doctor')
                    ->options(fn () => $this->getDoctorOptions())
                    ->required(),
                $note(),
            ],
            'newJobOrder' => JobOrderFields::make(),
            'clinicReceived' => [CaseActions::assigneeSelect($case?->branch_id), $note()],
            default => [$note()],
        };
    }
}
