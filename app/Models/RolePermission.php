<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    protected $fillable = [
        'role_key',
        'modules',
    ];

    protected function casts(): array
    {
        return [
            'modules' => 'array',
        ];
    }
}
