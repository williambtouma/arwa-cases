<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseAlert extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'no_appointment' => 'No appointment booked after receipt',
        'no_rebook' => 'Not rebooked after no-show',
        'unconfirmed' => 'Appointment not confirmed',
        'no_visit_result' => 'Visit result not recorded',
    ];

    protected $fillable = ['dental_case_id', 'type', 'reference', 'assignee_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function dentalCase(): BelongsTo
    {
        return $this->belongsTo(DentalCase::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }
}
