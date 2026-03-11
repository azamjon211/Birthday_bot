<?php

namespace App\Telegram\Commands;

use Telegram\Bot\Commands\Command;
use App\Models\BirthdayUser;

class StartCommand extends Command
{
    protected string $name = 'start';
    protected string $description = 'Botni boshlash';

    public function handle(): void
    {
        $chat = $this->getUpdate()->getChat();

        $user = BirthdayUser::firstOrCreate(
            ['telegram_id' => $chat->getId()],
            [
                'first_name' => $chat->getFirstName(),
                'username' => $chat->getUsername(),
                'state' => 'idle'
            ]
        );

        if ($user->birthday) {
            $days = $user->getDaysUntilBirthday();
            $this->replyWithMessage([
                'text' => $this->getWelcomeBackMessage($user->first_name, $days),
                'parse_mode' => 'HTML',
            ]);
        } else {
            $user->update(['state' => 'waiting_birthday']);
            $this->replyWithMessage([
                'text' => $this->getWelcomeMessage($chat->getFirstName()),
                'parse_mode' => 'HTML',
            ]);
        }
    }

    private function getWelcomeMessage(string $name): string
    {
        return "🌸 <b>Salom, {$name}!</b>\n\n" .
            "Men sizning suyukli insoningizning tug'ilgan kunini kuzatib boraman 💕\n\n" .
            "Iltimos, <b>tug'ilgan sanani</b> kiriting:\n" .
            "📅 Format: <code>DD.MM.YYYY</code>\n\n" .
            "Misol: <code>14.02.1999</code>";
    }

    private function getWelcomeBackMessage(string $name, int $days): string
    {
        return "🌸 <b>Xush kelibsiz, {$name}!</b>\n\n" .
            "💕 Tug'ilgan kunga <b>{$days} kun</b> qoldi!\n\n" .
            "/status - Batafsil ma'lumot\n" .
            "/setbirthday - Sanani o'zgartirish";
    }
}
