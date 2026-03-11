<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BirthdayReminderService;

class SendBirthdayReminders extends Command
{
    protected $signature = 'birthday:remind';
    protected $description = "Tug'ilgan kun eslatmalarini yuborish";

    public function __construct(private BirthdayReminderService $service)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->info('Eslatmalar yuborilmoqda...');
        $this->service->sendReminders();
        $this->info('Bajarildi!');
    }
}
