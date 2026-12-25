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
        'incident_report_id',
        'requester_id',
        'service_category_id',
        'assigned_unit_id',
        'assigned_executor_id',
        'reassignment_requested_to_unit_id',
        'reassignment_reason',
        'reassignment_status',
        'title',
        'description',
        'reason',
        'quantity',
        'unit_measure',
        'needed_at',
        'dynamic_fields',
        'location',
        'urgency_level',
        'proposed_urgency',
        'ai_suggested_urgency',
        'ai_suggestion_status',
        'ai_content_valid',
        'status',
        'sub_status',
        'approval_step',
        'needs_revision',
        'revision_note',
        'needs_consideration',
        'ai_review_status',
        'ai_review_note',
        'ai_review_meta',
        'ai_reviewed_at',
        'is_blocked',
        'blocked_reason',
        'execution_progress',
        'supporting_attachment',
        'supporting_original_name',
        'sla_response_due_at',
        'sla_due_at',
        'started_at',
        'is_sla_breached',
        'sla_warning_sent',
        'is_escalated',
        'escalated_at',
        'reopened_count',
        'lat',
        'lng',
        'location_confirmed',
        'resolved_at',
        'closed_at',
        'confirmation_type',
        'reminder_before_autoclose_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'approval_step' => 'integer',
            'needs_revision' => 'boolean',
            'needs_consideration' => 'boolean',
            'ai_content_valid' => 'boolean',
            'ai_review_meta' => 'array',
            'ai_reviewed_at' => 'datetime',
            'is_blocked' => 'boolean',
            'dynamic_fields' => 'array',
            'needed_at' => 'datetime',
            'sla_response_due_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'started_at' => 'datetime',
            'is_sla_breached' => 'boolean',
            'sla_warning_sent' => 'boolean',
            'is_escalated' => 'boolean',
            'escalated_at' => 'datetime',
            'reopened_count' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
            'location_confirmed' => 'boolean',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'reminder_before_autoclose_sent_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function incidentReport(): BelongsTo
    {
        return $this->belongsTo(IncidentReport::class, 'incident_report_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id')->withTrashed();
    }

    public function serviceCategory(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function assignedUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'assigned_unit_id');
    }

    public function reassignmentTargetUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'reassignment_requested_to_unit_id');
    }

    public function assignedExecutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_executor_id')->withTrashed();
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(TicketApproval::class)->orderBy('round')->orderBy('level');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(TicketEvidence::class)->orderByDesc('version')->orderByDesc('id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(TicketLog::class)->orderByDesc('id');
    }
}
