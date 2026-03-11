<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReminderLog extends Model
{
    protected $fillable = [
        'telegram_id',
        'reminder_type',
        'sent_date'
    ];

    protected $casts = [
        'sent_date' => 'date',
    ];
}
