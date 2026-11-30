<?php

namespace App\Models;

use App\Enums\JobOrderStatus;
use App\Enums\LabType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Lab extends Model
{
    use LogsActivity;

    protected $fillable = [
        'name', 'type', 'contact_person', 'phone', 'phone_2', 'email', 'address', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => LabType::class,
            'is_active' => 'boolean',
        ];
    }

    /** حسابات موظفي المخبر */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function jobOrders(): HasMany
    {
        return $this->hasMany(JobOrder::class);
    }

    /** الجوب أوردرات اللي لسا مسؤولية المخبر */
    public function openJobOrders(): HasMany
    {
        return $this->jobOrders()->whereIn('status', [
            JobOrderStatus::Sent, JobOrderStatus::Received, JobOrderStatus::InProgress,
        ]);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('labs')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
