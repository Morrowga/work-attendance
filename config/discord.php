<?php

// config/discord.php

return [
    /*
    |--------------------------------------------------------------------------
    | Discord Webhook URL
    |--------------------------------------------------------------------------
    |
    | The webhook URL for your Discord channel where attendance notifications
    | will be sent. You can create a webhook in your Discord channel settings.
    |
    */
    'webhook_url' => env('DISCORD_WEBHOOK_URL'),

    /*
    |--------------------------------------------------------------------------
    | Enable Discord Notifications
    |--------------------------------------------------------------------------
    |
    | Set to false to disable Discord notifications globally
    |
    */
    'enabled' => env('DISCORD_NOTIFICATIONS_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Notification Types
    |--------------------------------------------------------------------------
    |
    | Control which types of notifications to send
    |
    */
    'notifications' => [
        'clock_in' => env('DISCORD_NOTIFY_CLOCK_IN', true),
        'start_break' => env('DISCORD_NOTIFY_START_BREAK', true),
        'end_break' => env('DISCORD_NOTIFY_END_BREAK', true),
        'clock_out' => env('DISCORD_NOTIFY_CLOCK_OUT', true),
    ],
];
