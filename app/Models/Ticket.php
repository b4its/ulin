<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    protected $fillable = [
        'ticket_code',
        'incident_id',
        'requester_id',
        'service_category_id',
        'assigned_unit_id',
        'assigned_executor_id',
        'title',
        'description',
        'location',
        'urgency_level',
        'status',
        'approval_step',
        'needs_revision',
        'revision_note',
        'supporting_attachment',
        'sla_response_due_at',
        'sla_due_at',
        'is_sla_breached',
        'sla_warning_sent',
        'is_escalated',
        'escalated_at',
        'lat',
        'lng',
        'resolved_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'approval_step' => 'integer',
            'needs_revision' => 'boolean',
            'sla_response_due_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'is_sla_breached' => 'boolean',
            'sla_warning_sent' => 'boolean',
            'is_escalated' => 'boolean',
            'escalated_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function assignedUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'assigned_unit_id');
    }

    public function assignedExecutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_executor_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(TicketApproval::class)->orderBy('level');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(TicketEvidence::class)->orderByDesc('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class)->orderByDesc('id');
    }
}
