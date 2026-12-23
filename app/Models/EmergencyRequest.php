<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmergencyRequest extends Model
{
    protected $fillable = [
        'code',
        'title',
        'unit',
        'location',
        'priority',
        'priority_detail',
        'deadline',
        'remaining',
        'status',
        'status_tone',
        'stage',
        'current_handler',
        'requester',
        'proof_file',
        'description',
        'needs',
        'needs_short',
        'field_tasks',
        'lat',
        'lng',
        'last_note',
    ];

    protected function casts(): array
    {
        return [
            'needs' => 'array',
            'needs_short' => 'array',
            'field_tasks' => 'array',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }
}
