<?php

use App\Models\Setting;
use App\Notifications\AppMailNotification;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Notification;

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('wa_link')) {
    function wa_link(?string $phone, ?string $text = null): ?string
    {
        return WhatsApp::link($phone, $text);
    }
}

if (! function_exists('site_setting')) {
    function site_setting(string $key, ?string $default = null): ?string
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('notify_email')) {
    /**
     * @param  list<string>  $lines
     */
    function notify_email(?string $email, string $subject, array $lines = [], ?string $actionUrl = null, ?string $actionText = null): void
    {
        if ($email === null || trim($email) === '') {
            return;
        }

        try {
            Notification::route('mail', $email)->notify(
                new AppMailNotification($subject, $lines, $actionUrl, $actionText)
            );
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
