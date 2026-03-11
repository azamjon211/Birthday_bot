<?php

namespace App\Services;

use App\Models\BirthdayUser;
use App\Models\ReminderLog;
use Telegram\Bot\Laravel\Facades\Telegram;
use Carbon\Carbon;

class BirthdayReminderService
{
    public function sendReminders(): void
    {
        $users = BirthdayUser::whereNotNull('birthday')->get();

        foreach ($users as $user) {
            $this->processUserReminder($user);
        }
    }

    private function processUserReminder(BirthdayUser $user): void
    {
        $today = Carbon::today();
        $days = $user->getDaysUntilBirthday();

        // Bugun tug'ilgan kun bo'lsa
        if ($user->isBirthdayToday()) {
            $this->sendBirthdayMessage($user);
            return;
        }

        // 1 oydan kam qolsa - har kuni eslatish
        if ($days < 30) {
            if (!$this->alreadySentToday($user->telegram_id, 'daily')) {
                $this->sendDailyReminder($user, $days);
                $this->logReminder($user->telegram_id, 'daily');
            }
            return;
        }

        // 1 oydan ko'p qolsa - har oy 1 marta (birinchi kuni) eslatish
        if ($today->day === 1) {
            if (!$this->alreadySentThisMonth($user->telegram_id, 'monthly')) {
                $this->sendMonthlyReminder($user, $days);
                $this->logReminder($user->telegram_id, 'monthly');
            }
        }
    }

    private function sendDailyReminder(BirthdayUser $user, int $days): void
    {
        $message = $this->buildDailyReminderMessage($user->first_name, $days);

        Telegram::sendMessage([
            'chat_id' => $user->telegram_id,
            'text' => $message,
            'parse_mode' => 'HTML',
        ]);
    }

    private function sendMonthlyReminder(BirthdayUser $user, int $days): void
    {
        $months = (int)floor($days / 30);
        $message = $this->buildMonthlyReminderMessage($user->first_name, $days, $months);

        Telegram::sendMessage([
            'chat_id' => $user->telegram_id,
            'text' => $message,
            'parse_mode' => 'HTML',
        ]);
    }

    private function sendBirthdayMessage(BirthdayUser $user): void
    {
        if ($this->alreadySentToday($user->telegram_id, 'birthday')) {
            return;
        }

        Telegram::sendMessage([
            'chat_id' => $user->telegram_id,
            'text' => $this->buildBirthdayMessage($user->first_name),
            'parse_mode' => 'HTML',
        ]);

        $this->logReminder($user->telegram_id, 'birthday');
    }

    private function buildDailyReminderMessage(string $name, int $days): string
    {
        $hearts = str_repeat('💕', min($days, 5));

        $emoji = match(true) {
            $days === 1 => '🚨',
            $days <= 3  => '⚡',
            $days <= 7  => '⏰',
            $days <= 14 => '📅',
            default     => '🌸',
        };

        $urgency = match(true) {
            $days === 1 => "ERTAGA TUG'ILGAN KUNINGIZ! 🎉",
            $days <= 3  => "Atigi {$days} kun qoldi!",
            $days <= 7  => "{$days} kun qoldi!",
            $days <= 14 => "{$days} kun qoldi!",
            default     => "{$days} kun qoldi",
        };

        return "{$emoji} <b>Eslatma!</b>\n\n" .
            "🎂 <b>{$name}</b>, tug'ilgan kuningizga\n" .
            "⏳ <b>{$urgency}</b>\n\n" .
            $this->getDailyTip($days) . "\n\n" .
            $hearts;
    }

    private function buildMonthlyReminderMessage(string $name, int $days, int $months): string
    {
        return "🌙 <b>Oylik eslatma</b>\n\n" .
            "🎂 <b>{$name}</b>, tug'ilgan kuningizga\n" .
            "📅 <b>~{$months} oy ({$days} kun) qoldi</b>\n\n" .
            "🌸 Yaqinlaringiz bilan ajoyib kun o'tkazishni rejalashtiring!";
    }

    private function buildBirthdayMessage(string $name): string
    {
        return "🎊🎂🎉 <b>BUGUN SIZNING TUG'ILGAN KUNINGIZ!</b> 🎉🎂🎊\n\n" .
            "💕 <b>{$name}, tug'ilgan kuningiz muborak!</b> 💕\n\n" .
            "✨ Bugun siz uchun eng ajoyib kun bo'lsin!\n" .
            "🌹 Sevganlaringiz yoningizda bo'lsin\n" .
            "🎁 Ko'p sovg'alar oling\n" .
            "💝 Baxtli va sog'lom bo'ling!\n\n" .
            "🥰 Umringiz uzoq bo'lsin!\n\n" .
            "━━━━━━━━━━━━━━━\n" .
            "💌 Bu kun faqat siz uchun! 🎈";
    }

    private function getDailyTip(int $days): string
    {
        return match(true) {
            $days === 1 => "🚨 Ertaga! Yaqinlaringizni xabardor qiling!",
            $days <= 3  => "🎁 Sovg'a tayyorlash vaqti keldi!",
            $days <= 7  => "💌 Yaqinlaringizdan tabrik kutib turing!",
            $days <= 14 => "🎀 Nima xohlashingizni o'ylab qo'ying!",
            default     => "💭 Tug'ilgan kuningiz yaqinlashmoqda!",
        };
    }

    private function alreadySentToday(int $telegramId, string $type): bool
    {
        return ReminderLog::where('telegram_id', $telegramId)
            ->where('reminder_type', $type)
            ->where('sent_date', Carbon::today())
            ->exists();
    }

    private function alreadySentThisMonth(int $telegramId, string $type): bool
    {
        return ReminderLog::where('telegram_id', $telegramId)
            ->where('reminder_type', $type)
            ->whereMonth('sent_date', Carbon::now()->month)
            ->whereYear('sent_date', Carbon::now()->year)
            ->exists();
    }

    private function logReminder(int $telegramId, string $type): void
    {
        ReminderLog::create([
            'telegram_id' => $telegramId,
            'reminder_type' => $type,
            'sent_date' => Carbon::today(),
        ]);
    }
}
