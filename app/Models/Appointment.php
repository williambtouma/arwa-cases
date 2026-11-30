<?php

namespace App\Models;

use App\Enums\AppointmentAttendance;
use App\Enums\AppointmentConfirmation;
use App\Enums\AppointmentOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Appointment extends Model
{
    use LogsActivity;

    protected $fillable = [
        'dental_case_id', 'job_order_id', 'branch_id', 'doctor_id', 'scheduled_at',
        'confirmation', 'confirmation_note', 'attendance', 'outcome', 'outcome_note', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'confirmation' => AppointmentConfirmation::class,
            'attendance' => AppointmentAttendance::class,
            'outcome' => AppointmentOutcome::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Appointment $appointment) {
            $appointment->created_by ??= auth()->id();
        });
    }

    public function dentalCase(): BelongsTo
    {
        return $this->belongsTo(DentalCase::class);
    }

    public function jobOrder(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('appointments')
            ->logFillable()
            ->logExcept(['created_by'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
