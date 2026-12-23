<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoleNotification extends Model
{
    protected $fillable = [
        'role_key',
        'title',
        'detail',
    ];
}
