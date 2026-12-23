<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'reference',
        'activity',
        'actor',
        'note',
        'category',
        'logged_time',
    ];
}
