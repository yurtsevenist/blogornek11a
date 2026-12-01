<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExceptionLog extends Model
{
    protected $fillable = [
        'level', 'status', 'resolved_at', 'resolved_by', 'exception', 'message', 'file', 'line', 'trace',
        'method', 'url', 'user_id', 'ip_address',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];
}
