<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Web Push (VAPID)
    |--------------------------------------------------------------------------
    |
    | Kunci VAPID dipakai untuk mengirim notifikasi push ke PWA yang sedang
    | tertutup. Buat kunci dengan: php artisan webpush:vapid --write
    | Jangan pernah mengganti kunci setelah pengguna berlangganan karena
    | langganan lama menjadi tidak valid.
    |
    */

    'vapid' => [
        'subject' => env('VAPID_SUBJECT', 'mailto:'.env('MAIL_FROM_ADDRESS', 'hello@example.com')),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    // Umur pesan push (detik) bila perangkat sedang offline saat pengiriman.
    'ttl' => (int) env('WEBPUSH_TTL', 3600),

    // Timeout HTTP (detik) ke layanan push browser (FCM, Mozilla, Apple, dsb).
    'timeout' => (int) env('WEBPUSH_TIMEOUT', 8),

];
