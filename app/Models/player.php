<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class player extends Model
{
    use HasFactory;

    protected $fillable = [
        'number',
        'balance',
        'first_played_at',
        'reminders_enabled',
        'reminder_last_sent_at',
    ];

    protected $casts = [
        'first_played_at' => 'datetime',
        'reminder_last_sent_at' => 'datetime',
        'reminders_enabled' => 'boolean',
    ];
}
