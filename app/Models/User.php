<?php

namespace App\Models;

use App\Enums\UserType;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'type',
        'phone',
        'lab_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'type' => UserType::class,
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    // ---------- العلاقات ----------

    /** الفروع اللي بيشتغل فيها (ممكن أكتر من فرع) */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(Lab::class);
    }

    /** الكيسات الخاصة بالطبيب */
    public function doctorCases(): HasMany
    {
        return $this->hasMany(DentalCase::class, 'doctor_id');
    }

    // ---------- مساعدات ----------

    public function isAdmin(): bool
    {
        return $this->type === UserType::Admin;
    }

    public function isDoctor(): bool
    {
        return $this->type === UserType::Doctor;
    }

    public function isLab(): bool
    {
        return $this->type === UserType::Lab;
    }

    public function isReception(): bool
    {
        return $this->type === UserType::Reception;
    }

    /** الكيسات اللي هو مسؤول عنها */
    public function assignedCases(): HasMany
    {
        return $this->hasMany(DentalCase::class, 'assigned_to');
    }

    public function isClinicStaff(): bool
    {
        return in_array($this->type, [UserType::Reception, UserType::Nurse], true);
    }

    /** هل بيشتغل بهالفرع؟ */
    public function worksAtBranch(?int $branchId): bool
    {
        if ($branchId === null) {
            return false;
        }

        return $this->branches->contains('id', $branchId);
    }

    /** الفرع الافتراضي: إذا بيشتغل بفرع واحد بس */
    public function defaultBranchId(): ?int
    {
        return $this->branches->count() === 1 ? $this->branches->first()->id : null;
    }

    public function scopeDoctors($query)
    {
        return $query->where('type', UserType::Doctor)->where('is_active', true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('users')
            ->logOnly(['name', 'email', 'type', 'phone', 'lab_id', 'is_active'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
