<?php

namespace App\Models;

use App\Enums\Gender;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

class Patient extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = ['file_number', 'name', 'gender', 'age', 'phone', 'branch_id', 'notes'];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'age' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function dentalCases(): HasMany
    {
        return $this->hasMany(DentalCase::class);
    }

    /** الاسم مع رقم الملف للعرض بالقوائم */
    public function getDisplayNameAttribute(): string
    {
        return $this->file_number ? "{$this->name} ({$this->file_number})" : $this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('patients')->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
