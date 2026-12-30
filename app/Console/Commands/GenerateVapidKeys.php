<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeys extends Command
{
    protected $signature = 'webpush:vapid
        {--write : Tulis kunci VAPID ke berkas .env secara otomatis}
        {--force : Timpa kunci VAPID yang sudah ada}';

    protected $description = 'Buat pasangan kunci VAPID untuk notifikasi Web Push (PWA)';

    public function handle(): int
    {
        $envPath = base_path('.env');
        $current = is_file($envPath) ? (string) file_get_contents($envPath) : '';
        $hasKeys = preg_match('/^VAPID_PUBLIC_KEY=.+$/m', $current) === 1;

        if ($hasKeys && ! $this->option('force')) {
            $this->components->warn('Kunci VAPID sudah ada di .env. Gunakan --force untuk menimpa (semua langganan push lama akan tidak valid).');

            return self::SUCCESS;
        }

        try {
            $keys = VAPID::createVapidKeys();
        } catch (\Throwable $exception) {
            $this->components->error('Gagal membuat kunci VAPID: '.$exception->getMessage());

            if (PHP_OS_FAMILY === 'Windows') {
                $this->line('Di Windows, setel environment variable OPENSSL_CONF ke berkas extras/ssl/openssl.cnf milik PHP sebelum menjalankan command ini, misalnya:');
                $this->line('  $env:OPENSSL_CONF = "C:\\php\\extras\\ssl\\openssl.cnf"');
                $this->line('Path contoh di atas sesuaikan dengan lokasi instalasi PHP Anda.');
            }

            return self::FAILURE;
        }

        $subject = $this->existingValue($current, 'VAPID_SUBJECT') ?: 'mailto:admin@example.com';

        $this->line('VAPID_SUBJECT='.$subject);
        $this->line('VAPID_PUBLIC_KEY='.$keys['publicKey']);
        $this->line('VAPID_PRIVATE_KEY='.$keys['privateKey']);

        if (! $this->option('write')) {
            $this->newLine();
            $this->components->info('Salin tiga baris di atas ke .env, atau jalankan ulang dengan --write.');

            return self::SUCCESS;
        }

        if (! is_file($envPath)) {
            $this->components->error('Berkas .env tidak ditemukan. Buat .env terlebih dahulu (mis. salin dari .env.example).');

            return self::FAILURE;
        }

        $updated = preg_replace('/^VAPID_(SUBJECT|PUBLIC_KEY|PRIVATE_KEY)=.*(\r?\n)?/m', '', $current) ?? $current;
        $updated = rtrim($updated).PHP_EOL.PHP_EOL
            .'# Web Push (VAPID) — dibuat oleh php artisan webpush:vapid'.PHP_EOL
            .'VAPID_SUBJECT='.$subject.PHP_EOL
            .'VAPID_PUBLIC_KEY='.$keys['publicKey'].PHP_EOL
            .'VAPID_PRIVATE_KEY='.$keys['privateKey'].PHP_EOL;

        file_put_contents($envPath, $updated);

        $this->components->info('Kunci VAPID berhasil ditulis ke .env. Jalankan `php artisan config:clear` (atau config:cache di produksi) bila konfigurasi pernah di-cache.');

        return self::SUCCESS;
    }

    private function existingValue(string $contents, string $key): ?string
    {
        if (preg_match('/^'.preg_quote($key, '/').'=(.+)$/m', $contents, $matches) === 1) {
            $value = trim($matches[1], " \t\"'");

            return $value !== '' ? $value : null;
        }

        return null;
    }
}
