<?php

namespace App\Models;

use App\Enums\JobOrderStatus;
use App\Enums\JobOrderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class JobOrder extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = [
        'dental_case_id', 'parent_id', 'type', 'lab_id', 'branch_id', 'doctor_id',
        'order_number', 'sent_at', 'due_date', 'teeth', 'work_description', 'shade',
        'is_urgent', 'call_before_start', 'try_in', 'try_in_details', 'patient_photo_sent',
        'attachments', 'cost', 'status', 'problem_reason',
        'received_by_lab_at', 'dispatched_at', 'received_at_clinic_at', 'received_at_clinic_by',
        'fitted_at', 'emailed_at', 'emailed_to', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => JobOrderType::class,
            'status' => JobOrderStatus::class,
            'sent_at' => 'date',
            'due_date' => 'date',
            'teeth' => 'array',
            'attachments' => 'array',
            'is_urgent' => 'boolean',
            'call_before_start' => 'boolean',
            'try_in' => 'boolean',
            'patient_photo_sent' => 'boolean',
            'cost' => 'decimal:2',
            'received_by_lab_at' => 'datetime',
            'dispatched_at' => 'datetime',
            'received_at_clinic_at' => 'datetime',
            'fitted_at' => 'datetime',
            'emailed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (JobOrder $order) {
            $order->created_by ??= auth()->id();
            $order->status ??= JobOrderStatus::Sent;
            $order->type ??= JobOrderType::New;
            $order->sent_at ??= today();
        });
    }

    // ---------- العلاقات ----------

    public function dentalCase(): BelongsTo
    {
        return $this->belongsTo(DentalCase::class);
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /** الجوب أوردر السابق (اللي طلع منه هالتعديل أو الطبعة الجديدة) */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(JobOrder::class, 'parent_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function clinicReceiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_at_clinic_by');
    }

    public function stageLogs(): HasMany
    {
        return $this->hasMany(CaseStageLog::class)->orderByDesc('created_at');
    }

    // ---------- مساعدات ----------

    /** متأخر: تجاوز تاريخ التسليم ولسا ما انبعت من المخبر */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->status->isLabResponsibility()
            && $this->due_date->isBefore(today());
    }

    /** هل سلّم المخبر بالوقت؟ (null إذا لسا ما سلّم أو ما في تاريخ مطلوب) */
    public function deliveredOnTime(): ?bool
    {
        if (! $this->dispatched_at || ! $this->due_date) {
            return null;
        }

        return $this->dispatched_at->startOfDay()->lte($this->due_date);
    }

    /** مدة الإنجاز بالأيام: من الإرسال للمخبر حتى الجاهزية */
    public function turnaroundDays(): ?int
    {
        return $this->dispatched_at ? (int) $this->sent_at->diffInDays($this->dispatched_at->startOfDay()) : null;
    }

    public function scopeForLab($query, int $labId)
    {
        return $query->where('lab_id', $labId);
    }

    public function scopeOverdue($query)
    {
        return $query->whereIn('status', [JobOrderStatus::Sent, JobOrderStatus::Received, JobOrderStatus::InProgress])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', today());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('job_orders')
            ->logFillable()
            ->logExcept(['created_by'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
