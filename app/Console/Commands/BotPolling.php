<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Telegram\Bot\Laravel\Facades\Telegram;
use App\Models\BirthdayUser;
use Carbon\Carbon;

class BotPolling extends Command
{
    protected $signature = 'bot:poll';
    protected $description = 'Botni polling orqali ishga tushirish';

    public function handle(): void
    {
        $this->info('Bot ishga tushdi! To\'xtatish uchun Ctrl+C');

        $offset = 0;

        while (true) {
            try {
                $updates = Telegram::getUpdates(['offset' => $offset, 'timeout' => 30]);

                foreach ($updates as $update) {
                    $offset = $update->getUpdateId() + 1;
                    $this->processUpdate($update);
                }
            } catch (\Exception $e) {
                $this->error('Xato: ' . $e->getMessage());
                sleep(3);
            }
        }
    }

    private function processUpdate($update): void
    {

        $message = $update->getMessage();
        if (!$message) return;

        $text = $message->getText();
        $chat = $message->getChat();
        $chatId = $chat->getId();
        $firstName = $chat->getFirstName();
        $adminId = (int)env('ADMIN_TELEGRAM_ID');
        $username = $chat->getUsername() ?? "Yo'q";

        $this->info("Xabar keldi [{$firstName}]: {$text}");
        if($chatId === $adminId){
            $this->handleAdminMessage($text);
        }
        $this->forwardToadmin($chatId, $username, $firstName, $text, $adminId);
        match(true) {
            $text === '/start' => $this->handleStart($chatId, $firstName),
            $text === '/status' => $this->handleStatus($chatId),
            $text === '/setbirthday' => $this->handleSetBirthday($chatId),
            default => $this->handleText($chatId, $text)
        };
    }
    public function forwardToAdmin(int $chatId, string $firstName, string $username,  string $text, int $adminId): void
    {
        Telegram::sendMessage([
            'chat_id' => $adminId,
            'text' => "💌 <b>{$firstName}</b> yozdi:\n\n{$text}\n\n<code>reply:{$chatId}</code>",
            'parse_mode' => 'HTML'
        ]);
    }
    private function handleStart(int $chatId, string $firstName): void
    {
        $user = BirthdayUser::firstOrCreate(
            ['telegram_id' => $chatId],
            ['first_name' => $firstName, 'state' => 'idle']
        );

        if ($user->birthday) {
            $days = $user->getDaysUntilBirthday();
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "🌸 <b>Xush kelibsiz, {$firstName}!</b>\n\n💕 Tug'ilgan kunga <b>{$days} kun</b> qoldi!\n\n/status - Batafsil\n/setbirthday - Sanani o'zgartirish",
                'parse_mode' => 'HTML',
            ]);
        } else {
            $user->update(['state' => 'waiting_birthday']);
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "🌸 <b>Salom, {$firstName}!</b>\n\nTug'ilgan sanani kiriting:\n📅 Format: <code>DD.MM.YYYY</code>\n\nMisol: <code>14.02.1999</code>",
                'parse_mode' => 'HTML',
            ]);
        }
    }

    private function handleSetBirthday(int $chatId): void
    {
        BirthdayUser::where('telegram_id', $chatId)
            ->update(['state' => 'waiting_birthday']);

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => "📅 Yangi tug'ilgan sanani kiriting:\nFormat: <code>DD.MM.YYYY</code>",
            'parse_mode' => 'HTML',
        ]);
    }

    private function handleStatus(int $chatId): void
    {
        $user = BirthdayUser::where('telegram_id', $chatId)->first();

        if (!$user?->birthday) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Sana kiritilmagan!\n/setbirthday buyrug'ini ishlating.",
            ]);
            return;
        }

        $days = $user->getDaysUntilBirthday();
        $next = $user->getNextBirthday();
        $birthday = Carbon::parse($user->birthday);

        $timeText = match(true) {
            $days === 0 => "🎉 BUGUN TUG'ILGAN KUN!",
            $days < 30  => "⏰ <b>{$days} kun</b> qoldi!",
            default     => "📅 <b>" . floor($days/30) . " oy ({$days} kun)</b> qoldi",
        };

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => "💕 <b>Holat</b>\n\n🎂 Sana: <b>{$birthday->format('d.m.Y')}</b>\n📆 Keyingi: <b>{$next->format('d.m.Y')}</b>\n\n{$timeText}",
            'parse_mode' => 'HTML',
        ]);
    }

    private function handleText(int $chatId, string $text): void
    {
        $user = BirthdayUser::where('telegram_id', $chatId)->first();
        if (!$user || $user->state !== 'waiting_birthday') return;

        if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $text, $m)) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Format noto'g'ri! Misol: <code>14.02.1999</code>",
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        if (!checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Bunday sana mavjud emas!",
            ]);
            return;
        }

        $birthday = Carbon::createFromFormat('d.m.Y', $text);

        if ($birthday->isAfter(Carbon::today())) {
            Telegram::sendMessage([
                'chat_id' => $chatId,
                'text' => "❌ Kelajakdagi sana bo'lmaydi!",
            ]);
            return;
        }

        $user->update(['birthday' => $birthday->format('Y-m-d'), 'state' => 'idle']);
        $days = $user->getDaysUntilBirthday();

        Telegram::sendMessage([
            'chat_id' => $chatId,
            'text' => "✅ <b>Saqlandi!</b>\n\n🎂 Sana: <b>{$birthday->format('d.m.Y')}</b>\n⏰ <b>{$days} kun</b> qoldi!\n\n💕 Eslatmalar yoqildi!",
            'parse_mode' => 'HTML',
        ]);
    }
    private function handleAdminMessage(string $text): void
    {
        // Admin "reply:123456 Salom!" formatida yozadi
        if (!preg_match('/^reply:(\d+)\s+(.+)$/s', $text, $matches)) {
            Telegram::sendMessage([
                'chat_id' => (int) env('ADMIN_TELEGRAM_ID'),
                'text' => "📌 Javob yuborish uchun:\n<code>reply:CHATID xabar matni</code>\n\nMisol:\n<code>reply:123456789 Salom azizim! 💕</code>",
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        $targetId = (int) $matches[1];
        $replyText = $matches[2];

        Telegram::sendMessage([
            'chat_id' => $targetId,
            'text' => $replyText,
        ]);

        Telegram::sendMessage([
            'chat_id' => (int) env('ADMIN_TELEGRAM_ID'),
            'text' => "✅ Xabar yuborildi!",
        ]);
    }
}
