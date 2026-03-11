<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Telegram\Bot\Laravel\Facades\Telegram;
use App\Models\BirthdayUser;
use Carbon\Carbon;

class TelegramController extends Controller
{
    public function webhook(Request $request)
    {
        $update = Telegram::commandsHandler(true);

        // Text xabarlarni qayta ishlash (command emas)
        if ($update && $update->getMessage() && !$update->getMessage()->getText()) {
            return response()->json(['ok' => true]);
        }

        if ($update && $update->getMessage()) {
            $message = $update->getMessage();
            $text = $message->getText();
            $chatId = $message->getChat()->getId();

            // Agar command bo'lmasa, text sifatida qayta ishla
            if ($text && !str_starts_with($text, '/')) {
                $this->handleTextMessage($chatId, $text, $message->getChat()->getFirstName());
            }
        }

        return response()->json(['ok' => true]);
    }

    private function handleTextMessage(int $chatId, string $text, string $firstName): void
    {
        $user = BirthdayUser::where('telegram_id', $chatId)->first();

        if (!$user) return;

        if ($user->state === 'waiting_birthday') {
            $this->processBirthdayInput($user, $text);
        }
    }

    private function processBirthdayInput(BirthdayUser $user, string $text): void
    {
        // DD.MM.YYYY formatini tekshirish
        if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $text, $matches)) {
            Telegram::sendMessage([
                'chat_id' => $user->telegram_id,
                'text' => "❌ Format noto'g'ri!\n\nIltimos shu formatda kiriting:\n<code>DD.MM.YYYY</code>\n\nMisol: <code>14.02.1999</code>",
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        [$full, $day, $month, $year] = $matches;

        // Sanani validatsiya qilish
        if (!checkdate((int)$month, (int)$day, (int)$year)) {
            Telegram::sendMessage([
                'chat_id' => $user->telegram_id,
                'text' => "❌ Bunday sana mavjud emas! Qayta kiriting:",
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        $birthday = Carbon::createFromFormat('d.m.Y', $text);

        // Kelajakdagi sana kiritilmasin
        if ($birthday->isAfter(Carbon::today())) {
            Telegram::sendMessage([
                'chat_id' => $user->telegram_id,
                'text' => "❌ Kelajakdagi sana kiritib bo'lmaydi!",
                'parse_mode' => 'HTML',
            ]);
            return;
        }

        $user->update([
            'birthday' => $birthday->format('Y-m-d'),
            'state' => 'idle'
        ]);

        $days = $user->getDaysUntilBirthday();

        Telegram::sendMessage([
            'chat_id' => $user->telegram_id,
            'text' => $this->getSuccessMessage($birthday, $days),
            'parse_mode' => 'HTML',
        ]);
    }

    private function getSuccessMessage($birthday, int $days): string
    {
        return "✅ <b>Sana saqlandi!</b>\n\n" .
            "🎂 Tug'ilgan kun: <b>" . $birthday->format('d.m.Y') . "</b>\n" .
            "⏰ Qolgan kunlar: <b>{$days} kun</b>\n\n" .
            "💕 Men har kuni/oyda sizni eslatib turaman!\n\n" .
            "/status - Batafsil ma'lumot ko'rish";
    }
}
