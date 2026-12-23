<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApprovalMatrix extends Model
{
    protected $fillable = [
        'service_category_id',
        'urgency_level',
        'require_l1',
        'require_l2',
        'sla_response_hours',
        'sla_resolution_hours',
    ];

    protected function casts(): array
    {
        return [
            'require_l1' => 'boolean',
            'require_l2' => 'boolean',
            'sla_response_hours' => 'integer',
            'sla_resolution_hours' => 'integer',
        ];
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }
}
