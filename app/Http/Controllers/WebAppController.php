<?php

namespace App\Http\Controllers;

use App\Models\BirthdayUser;
use Illuminate\Http\Request;
use Carbon\Carbon; // <-- shu qo'shildi

class WebAppController extends Controller
{
    public function index($telegramId)
    {
        $user = BirthdayUser::where('telegram_id', $telegramId)->first(); // <-- BirthdayUser (katta U)
        return view('webapp', compact('user', 'telegramId'));
    }

    public function save(Request $request)
    {
        $request->validate([
            'telegram_id' => 'required|integer',   // <-- telegram_id (pastki chiziq)
            'birthday' => 'required|date_format:d.m.Y', // <-- d.m.Y format
        ]);

        $birthday = Carbon::createFromFormat('d.m.Y', $request->birthday);

        BirthdayUser::where('telegram_id', $request->telegram_id)
            ->update([
                'birthday' => $birthday->format('Y-m-d'),
                'state' => 'idle'
            ]); // <-- qavs to'g'rilandi

        return response()->json(['success' => true]);
    }
}
