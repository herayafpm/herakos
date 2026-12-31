<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreatePlatformAdmin extends Command
{
    protected $signature = 'platform:admin {email} {--name=Admin Platform} {--password=}';

    protected $description = 'Buat atau jadikan akun admin platform (SaaS operator) untuk mengelola organisasi dan artikel';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $name = trim((string) $this->option('name')) ?: 'Admin Platform';
        $password = (string) $this->option('password');
        $generated = false;

        if ($password === '') {
            $password = Str::password(16);
            $generated = true;
        }

        $user = User::query()->firstOrNew(['email' => $email]);
        $user->forceFill([
            'organization_id' => null,
            'is_platform_admin' => true,
            'name' => $name,
            'password' => $password,
            'role' => User::ROLE_PLATFORM,
            'is_active' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info("Admin platform siap: {$email}");
        $this->line('Status 2FA: '.(($user->two_factor_confirmed_at || $user->two_factor_secret) ? 'perlu direset jika berpindah dari akun owner/staf.' : 'tidak aktif'));

        if ($generated) {
            $this->warn("Kata sandi dibuat otomatis: {$password}");
        }

        return self::SUCCESS;
    }
}
