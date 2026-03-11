<?php

namespace App\Telegram\Commands;

use Telegram\Bot\Commands\Command;
use App\Models\BirthdayUser;
use Carbon\Carbon;

class StatusCommand extends Command
{
    protected string $name = 'status';
    protected string $description = "Tug'ilgan kun holatini ko'rish";

    public function handle(): void
    {
        $chat = $this->getUpdate()->getChat();
        $user = BirthdayUser::where('telegram_id', $chat->getId())->first();

        if (!$user || !$user->birthday) {
            $this->replyWithMessage([
                'text' => "❌ Tug'ilgan sana kiritilmagan!\n/setbirthday buyrug'ini ishlating.",
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        $days = $user->getDaysUntilBirthday();
        $nextBirthday = $user->getNextBirthday();
        $birthday = Carbon::parse($user->birthday);

        $this->replyWithMessage([
            'text' => $this->buildStatusMessage($user->first_name, $birthday, $nextBirthday, $days),
            'parse_mode' => 'HTML',
        ]);
    }

    private function buildStatusMessage(string $name, $birthday, $nextBirthday, int $days): string
    {
        $months = floor($days / 30);
        $remainingDays = $days % 30;

        $timeText = '';
        if ($days === 0) {
            $timeText = "🎉 <b>BUGUN TUG'ILGAN KUN!</b>";
        } elseif ($days < 30) {
            $timeText = "⏰ <b>{$days} kun</b> qoldi!";
        } elseif ($months === 1) {
            $timeText = "📅 <b>1 oy {$remainingDays} kun</b> qoldi";
        } else {
            $timeText = "📅 <b>{$months} oy {$remainingDays} kun</b> qoldi";
        }

        return "💕 <b>Tug'ilgan kun ma'lumotlari</b>\n\n" .
            "👤 Kim uchun: <b>{$name}</b>\n" .
            "🎂 Sana: <b>" . $birthday->format('d.m.Y') . "</b>\n" .
            "📆 Keyingi: <b>" . $nextBirthday->format('d.m.Y') . "</b>\n\n" .
            $timeText . "\n\n" .
            $this->getMotivationalText($days);
    }

    private function getMotivationalText(int $days): string
    {
        if ($days === 0) return "🌹 Uni xursand qiling bugun!";
        if ($days <= 7) return "🛍 Sovg'a tayyorlashni boshlang!";
        if ($days <= 30) return "💌 Kartochka yozishni unutmang!";
        if ($days <= 90) return "💭 Sovg'a haqida o'ylashni boshlang!";
        return "💕 Vaqt bor, lekin unutmang!";
    }
}
