<?php

namespace App\Telegram\Commands;

use Telegram\Bot\Commands\Command;
use App\Models\BirthdayUser;

class SetBirthdayCommand extends Command
{
    protected string $name = 'setbirthday';
    protected string $description = "Tug'ilgan sanani o'rnatish";

    public function handle(): void
    {
        $chat = $this->getUpdate()->getChat();

        $user = BirthdayUser::where('telegram_id', $chat->getId())->first();

        if ($user) {
            $user->update(['state' => 'waiting_birthday']);
        }

        $this->replyWithMessage([
            'text' => "📅 Yangi tug'ilgan sanani kiriting:\n" .
                "Format: <code>DD.MM.YYYY</code>\n\n" .
                "Misol: <code>14.02.1999</code>",
            'parse_mode' => 'HTML',
        ]);
    }
}
