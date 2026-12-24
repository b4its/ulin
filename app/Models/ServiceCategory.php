<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceCategory extends Model
{
    protected $fillable = [
        'name',
        'default_unit_id',
        'description',
        'form_schema',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'form_schema' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function defaultUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'default_unit_id');
    }

    public function approvalMatrices(): HasMany
    {
        return $this->hasMany(ApprovalMatrix::class);
    }
}
