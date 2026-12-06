<?php

namespace App\Models;

use App\Enums\AppointmentAttendance;
use App\Enums\AppointmentConfirmation;
use App\Enums\CaseStatus;
use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

/**
 * الكيس (اسم الموديل DentalCase لأن كلمة Case محجوزة بـ PHP)
 */
class DentalCase extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'case_number', 'patient_id', 'doctor_id', 'assigned_to', 'assigned_at', 'branch_id', 'status', 'notes',
        'opened_by', 'status_changed_at', 'closed_at', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CaseStatus::class,
            'status_changed_at' => 'datetime',
            'assigned_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DentalCase $case) {
            $case->case_number ??= static::nextCaseNumber();
            $case->opened_by ??= auth()->id();
            $case->status ??= CaseStatus::AwaitingLab;
            $case->status_changed_at ??= now();
        });
    }

    /** رقم كيس تلقائي: C-26-00001 */
    public static function nextCaseNumber(): string
    {
        $prefix = 'C-' . now()->format('y') . '-';

        $last = static::withTrashed()
            ->where('case_number', 'like', $prefix . '%')
            ->orderByDesc('case_number')
            ->value('case_number');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * نقل الكيس لمرحلة جديدة وتسجيلها برحلة الكيس (مين ومتى وليش)
     */
    public function moveTo(CaseStatus $to, string $event, ?string $note = null, ?JobOrder $jobOrder = null): void
    {
        $from = $this->status;

        $this->status = $to;
        $this->status_changed_at = now();

        if ($to === CaseStatus::Closed) {
            $this->closed_at = now();
            $this->closed_by = auth()->id();
        }

        $this->save();

        $this->stageLogs()->create([
            'job_order_id' => $jobOrder?->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'event' => $event,
            'note' => $note,
            'branch_id' => $this->branch_id,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * تسجيل حدث برحلة الكيس بدون تغيير المرحلة (مثلاً تأكيد موعد)
     */
    public function logEvent(string $event, ?string $note = null, ?JobOrder $jobOrder = null): void
    {
        $this->stageLogs()->create([
            'job_order_id' => $jobOrder?->id,
            'from_status' => $this->status?->value,
            'to_status' => $this->status->value,
            'event' => $event,
            'note' => $note,
            'branch_id' => $this->branch_id,
            'user_id' => auth()->id(),
        ]);
    }

    /**
     * هل الكيس متأخر بالمتابعة؟ بيرجع وصف المشكلة أو null
     * (نفس المدد اللي بتنبعت عليها التنبيهات - config/cases.php)
     */
    public function followUpIssue(): ?string
    {
        $c = config('cases.alerts');

        if ($this->status === CaseStatus::AwaitingAppointment) {
            $days = min($c['book_appointment_within_days'], $c['rebook_after_no_show_days']);

            if ($this->status_changed_at?->lte(now()->subDays($days))) {
                return 'No appointment for ' . $this->status_changed_at->diffForHumans(null, true);
            }
        }

        if ($this->status === CaseStatus::AppointmentScheduled) {
            $appointment = $this->pendingAppointment;

            if ($appointment) {
                if ($appointment->scheduled_at->lte(now()->subHours($c['visit_result_after_hours']))) {
                    return 'Visit result not recorded';
                }

                if ($appointment->confirmation !== AppointmentConfirmation::Confirmed
                    && $appointment->scheduled_at->isFuture()
                    && $appointment->scheduled_at->lte(now()->addHours($c['confirm_before_hours']))) {
                    return 'Appointment not confirmed';
                }
            }
        }

        return null;
    }

    // ---------- العلاقات ----------

    /** موظف الاستقبال المسؤول عن الكيس من الاستلام للتركيب */
    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** الموعد اللي لسا ما صار (آخر موعد محجوز) */
    public function pendingAppointment(): HasOne
    {
        return $this->hasOne(Appointment::class)
            ->where('attendance', AppointmentAttendance::Pending)
            ->latestOfMany();
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function jobOrders(): HasMany
    {
        return $this->hasMany(JobOrder::class)->orderBy('id');
    }

    /** الجوب أوردر الحالي (آخر واحد) */
    public function currentJobOrder(): HasOne
    {
        return $this->hasOne(JobOrder::class)->latestOfMany();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class)->orderByDesc('scheduled_at');
    }

    public function latestAppointment(): HasOne
    {
        return $this->hasOne(Appointment::class)->latestOfMany('scheduled_at');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(BranchTransfer::class)->latest();
    }

    public function pendingTransfer(): HasOne
    {
        return $this->hasOne(BranchTransfer::class)->where('status', TransferStatus::Pending)->latestOfMany();
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(CaseStageLog::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    // ---------- Scopes ----------

    public function scopeOpen($query)
    {
        return $query->whereNotIn('status', [CaseStatus::Closed, CaseStatus::Cancelled]);
    }

    /** مستلمة بالعيادة ولم تُركّب بعد */
    public function scopePendingFollowUp($query)
    {
        return $query->whereIn('status', CaseStatus::pendingFollowUp());
    }

    /** كيسات متأخرة بالمتابعة (نفس شروط followUpIssue) */
    public function scopeNeedsAttention($query)
    {
        $c = config('cases.alerts');
        $days = min($c['book_appointment_within_days'], $c['rebook_after_no_show_days']);

        return $query->where(function ($q) use ($c, $days) {
            $q->where(fn ($a) => $a->where('status', CaseStatus::AwaitingAppointment)
                ->where('status_changed_at', '<=', now()->subDays($days)))
                ->orWhere(fn ($b) => $b->where('status', CaseStatus::AppointmentScheduled)
                    ->whereHas('appointments', fn ($ap) => $ap->where('attendance', AppointmentAttendance::Pending)
                        ->where(fn ($w) => $w->where('scheduled_at', '<=', now()->subHours($c['visit_result_after_hours']))
                            ->orWhere(fn ($u) => $u->where('confirmation', '!=', AppointmentConfirmation::Confirmed)
                                ->whereBetween('scheduled_at', [now(), now()->addHours($c['confirm_before_hours'])])))));
        });
    }

    /** واقفة بنفس المرحلة أكتر من عدد أيام معين */
    public function scopeStuckFor($query, int $days)
    {
        return $query->open()->where('status_changed_at', '<=', now()->subDays($days));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('cases')
            ->logOnly(['patient_id', 'doctor_id', 'assigned_to', 'branch_id', 'status', 'notes'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
