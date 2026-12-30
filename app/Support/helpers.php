<?php

use App\Jobs\SendWebPushNotification;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AppDatabaseNotification;
use App\Notifications\AppMailNotification;
use App\Support\WhatsApp;
use Illuminate\Support\Facades\Notification;

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('terbilang')) {
    /**
     * Ubah nominal rupiah bulat menjadi kata-kata bahasa Indonesia (mis. "Satu juta lima ratus ribu rupiah").
     */
    function terbilang(float|int|string|null $amount): string
    {
        $number = (int) round(abs((float) $amount));

        if ($number === 0) {
            return 'Nol rupiah';
        }

        $words = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        $spell = function (int $value) use (&$spell, $words): string {
            if ($value < 12) {
                return $words[$value];
            }

            if ($value < 20) {
                return $spell($value - 10).' belas';
            }

            if ($value < 100) {
                return $spell(intdiv($value, 10)).' puluh'.($value % 10 > 0 ? ' '.$spell($value % 10) : '');
            }

            if ($value < 200) {
                return 'seratus'.($value - 100 > 0 ? ' '.$spell($value - 100) : '');
            }

            if ($value < 1000) {
                return $spell(intdiv($value, 100)).' ratus'.($value % 100 > 0 ? ' '.$spell($value % 100) : '');
            }

            if ($value < 2000) {
                return 'seribu'.($value - 1000 > 0 ? ' '.$spell($value - 1000) : '');
            }

            foreach ([1000000000 => 'miliar', 1000000 => 'juta', 1000 => 'ribu'] as $unit => $label) {
                if ($value >= $unit) {
                    $rest = $value % $unit;

                    return $spell(intdiv($value, $unit)).' '.$label.($rest > 0 ? ' '.$spell($rest) : '');
                }
            }

            return '';
        };

        return ucfirst(trim($spell($number))).' rupiah';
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

if (! function_exists('app_relative_url')) {
    /**
     * Ubah URL absolut (mis. hasil route()) menjadi path relatif agar aman dipakai di notifikasi in-app.
     */
    function app_relative_url(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url($url);

        if ($parts === false) {
            return null;
        }

        $path = $parts['path'] ?? '/';

        if ($path === '') {
            $path = '/';
        }

        return $path.(isset($parts['query']) ? '?'.$parts['query'] : '');
    }
}

if (! function_exists('notify_database')) {
    /**
     * Simpan notifikasi in-app untuk satu pengguna.
     *
     * @param  list<string>  $lines
     */
    function notify_database(User $user, string $title, array $lines, ?string $url = null, string $category = 'general'): void
    {
        try {
            $body = trim(implode("\n", array_filter(array_map(fn ($line): string => trim((string) $line), $lines))));

            if (mb_strlen($body) > 600) {
                $body = mb_substr($body, 0, 597).'...';
            }

            $relativeUrl = app_relative_url($url);

            $user->notify(new AppDatabaseNotification($title, $body, $relativeUrl, $category));

            // Web Push (PWA) dikirim lewat antrean agar request tidak menunggu layanan push browser.
            SendWebPushNotification::dispatch($user->id, $title, $body, $relativeUrl, $category)->afterCommit();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}

if (! function_exists('notify_email')) {
    /**
     * Kirim email (via mailer aplikasi) sekaligus simpan notifikasi in-app bila email milik pengguna terdaftar.
     *
     * @param  list<string>  $lines
     */
    function notify_email(?string $email, string $subject, array $lines = [], ?string $actionUrl = null, ?string $actionText = null, string $category = 'general'): void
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

        try {
            $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])->first();

            if ($user) {
                notify_database($user, $subject, $lines, $actionUrl, $category);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}

if (! function_exists('notify_staff')) {
    /**
     * Kirim notifikasi in-app ke owner & staf yang memiliki izin tertentu pada sebuah properti.
     *
     * @param  list<string>  $lines
     */
    function notify_staff(int $propertyId, string $permission, string $title, array $lines, ?string $url = null, string $category = 'general'): void
    {
        try {
            $users = User::query()
                ->where('is_active', true)
                ->get()
                ->filter(fn (User $user): bool => $user->hasPermissionOn($propertyId, $permission));

            foreach ($users as $user) {
                notify_database($user, $title, $lines, $url, $category);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
