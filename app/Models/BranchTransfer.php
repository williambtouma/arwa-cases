<?php

namespace App\Models;

use App\Enums\CaseStatus;
use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class BranchTransfer extends Model
{
    use LogsActivity;

    protected $fillable = [
        'dental_case_id', 'from_branch_id', 'to_branch_id', 'requested_by_party', 'reason',
        'previous_status', 'status', 'requested_by', 'received_by', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TransferStatus::class,
            'previous_status' => CaseStatus::class,
            'received_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (BranchTransfer $transfer) {
            $transfer->requested_by ??= auth()->id();
            $transfer->status ??= TransferStatus::Pending;
        });
    }

    public function dentalCase(): BelongsTo
    {
        return $this->belongsTo(DentalCase::class);
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_branch_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_branch_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('transfers')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
