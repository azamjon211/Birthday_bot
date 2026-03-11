<?php
return [
    'bots' => [
        'mybot' => [
            'token' => env('TELEGRAM_BOT_TOKEN'),
            'certificate_path' => env('CERTIFICATE_PATH', false),
            'webhook_url' => env('TELEGRAM_WEBHOOK_URL', ''),
            'commands' => [
                \App\Telegram\Commands\StartCommand::class,
                \App\Telegram\Commands\SetBirthdayCommand::class,
                \App\Telegram\Commands\StatusCommand::class,
            ],
        ],
    ],
    'default' => 'mybot',
    'async_requests' => env('TELEGRAM_ASYNC', false),
    'http_client_handler' => null,
];
