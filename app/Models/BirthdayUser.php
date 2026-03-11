<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class BirthdayUser extends Model
{
    protected $fillable = [
        'telegram_id',
        'first_name',
        'username',
        'birthday',
        'state'
    ];

    protected $casts = [
        'birthday' => 'date',
    ];

    public function getDaysUntilBirthday(): int
    {
        $today = Carbon::today();
        $birthday = Carbon::parse($this->birthday);

        $nextBirthday = $birthday->copy()->setYear($today->year);

        if ($nextBirthday->isPast() || $nextBirthday->isToday()) {
            $nextBirthday->addYear();
        }

        return $today->diffInDays($nextBirthday);
    }

    public function getNextBirthday(): Carbon
    {
        $today = Carbon::today();
        $birthday = Carbon::parse($this->birthday);

        $nextBirthday = $birthday->copy()->setYear($today->year);

        if ($nextBirthday->isPast() || $nextBirthday->isToday()) {
            $nextBirthday->addYear();
        }

        return $nextBirthday;
    }

    public function isBirthdayToday(): bool
    {
        $today = Carbon::today();
        $birthday = Carbon::parse($this->birthday);

        return $today->month === $birthday->month && $today->day === $birthday->day;
    }
}
