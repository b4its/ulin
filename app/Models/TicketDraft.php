<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketDraft extends Model
{
    protected $fillable = [
        'user_id',
        'step',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'payload' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
