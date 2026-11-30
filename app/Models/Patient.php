<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Patient extends Model
{
    use LogsActivity, SoftDeletes;

    protected $fillable = ['file_number', 'name', 'phone', 'notes'];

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
