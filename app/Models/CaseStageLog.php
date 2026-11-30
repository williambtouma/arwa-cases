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
