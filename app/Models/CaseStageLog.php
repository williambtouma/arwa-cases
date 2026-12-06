<?php

namespace App\Models;

use App\Enums\CaseStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سجل رحلة الكيس: سجل ثابت لا يُعدّل ولا يُحذف
 */
class CaseStageLog extends Model
{
    public const UPDATED_AT = null;

    /** أسماء الأحداث للعرض */
    public const EVENTS = [
        'case.opened' => 'Case opened & job order created',
        'job_order.created' => 'New job order created',
        'lab.received' => 'Lab received the impression',
        'lab.update' => 'Lab update',
        'lab.dispatched' => 'Ready & sent with delivery',
        'lab.impression_problem' => 'Lab reported an impression problem',
        'clinic.received' => 'Clinic received the work',
        'appointment.booked' => 'Appointment booked',
        'appointment.confirmed' => 'Appointment confirmed',
        'appointment.problem' => 'Appointment confirmation issue',
        'appointment.no_show' => 'Patient did not attend',
        'appointment.attended' => 'Patient attended',
        'case.fitted' => 'Fitted - case closed',
        'case.revision_requested' => 'Doctor requested a revision',
        'transfer.requested' => 'Branch transfer sent',
        'transfer.received' => 'Branch transfer received',
        'transfer.cancelled' => 'Branch transfer cancelled',
        'case.cancelled' => 'Case cancelled',
        'case.reopened' => 'Case reopened',
        'case.assigned' => 'Responsible employee assigned',
        'job_order.emailed' => 'Job order emailed to lab',
        'job_order.email_failed' => 'Job order email failed',
        'job_order.email_skipped' => 'Job order not emailed',
        'case.reassigned' => 'Responsibility reassigned',
        'alert.no_appointment' => 'Alert: no appointment booked',
        'alert.no_rebook' => 'Alert: not rebooked after no-show',
        'alert.unconfirmed' => 'Alert: appointment not confirmed',
        'alert.no_visit_result' => 'Alert: visit result not recorded',
    ];

    protected $fillable = [
        'dental_case_id', 'job_order_id', 'from_status', 'to_status', 'event', 'note', 'branch_id', 'user_id',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => CaseStatus::class,
            'to_status' => CaseStatus::class,
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // السجل دليل: ممنوع تعديله أو حذفه
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function getEventLabelAttribute(): string
    {
        return self::EVENTS[$this->event] ?? str($this->event)->replace(['.', '_'], ' ')->ucfirst()->toString();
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
