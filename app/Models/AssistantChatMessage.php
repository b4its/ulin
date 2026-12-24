<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantChatMessage extends Model
{
    protected $fillable = [
        'user_id',
        'role',
        'content',
        'links',
        'items',
        'actions',
        'previews',
        'provider',
    ];

    protected function casts(): array
    {
        return [
            'links' => 'array',
            'items' => 'array',
            'actions' => 'array',
            'previews' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
