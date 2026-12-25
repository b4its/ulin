<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncidentReport extends Model
{
    protected $fillable = [
        'report_code',
        'reporter_id',
        'incident_id',
        'title',
        'incident_type',
        'occurred_at',
        'description',
        'affected_location',
        'impact_scope',
        'estimated_affected_count',
        'supporting_attachment',
        'supporting_original_name',
        'lat',
        'lng',
        'status',
        'needs_consideration',
        'ai_suggested_severity',
        'ai_suggestion_status',
        'ai_content_valid',
        'ai_review_status',
        'ai_review_note',
        'ai_review_meta',
        'ai_reviewed_at',
        'verified_by',
        'verified_at',
        'verification_method',
        'verification_result',
        'verification_notes',
        'verification_evidence_path',
        'info_request_note',
        'invalid_reason',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'verified_at' => 'datetime',
            'ai_reviewed_at' => 'datetime',
            'needs_consideration' => 'boolean',
            'ai_content_valid' => 'boolean',
            'ai_review_meta' => 'array',
            'estimated_affected_count' => 'integer',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id')->withTrashed();
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'incident_report_id');
    }
}
