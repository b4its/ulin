<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalMatrix extends Model
{
    protected $fillable = [
        'service_category_id',
        'unit_id',
        'urgency_level',
        'require_l1',
        'require_l2',
        'resource_threshold',
        'authority_limit',
        'sla_response_hours',
        'sla_resolution_hours',
        'escalation_hours',
        'fast_track_critical',
    ];

    protected function casts(): array
    {
        return [
            'require_l1' => 'boolean',
            'require_l2' => 'boolean',
            'sla_response_hours' => 'integer',
            'sla_resolution_hours' => 'integer',
            'escalation_hours' => 'integer',
            'fast_track_critical' => 'boolean',
        ];
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
