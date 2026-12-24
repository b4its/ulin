<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketEvidence extends Model
{
    protected $table = 'ticket_evidences';

    protected $fillable = [
        'ticket_id',
        'uploaded_by',
        'file_path',
        'original_name',
        'file_type',
        'version',
        'notes',
        'realization_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'realization_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}
