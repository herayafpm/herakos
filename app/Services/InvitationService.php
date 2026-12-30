<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    public function __construct(private AccessService $access) {}

    public function send(User $user, ?int $propertyId = null): Invitation
    {
        $invitation = Invitation::create([
            'user_id' => $user->id,
            'expires_at' => now()->addDays(7),
        ]);

        $url = route('invitation.show', ['token' => $invitation->token]);
        $siteName = site_setting('site_name', config('app.name'));

        $lines = match ($user->role) {
            User::ROLE_STAFF => [
                "Anda diundang untuk bergabung sebagai staf di {$siteName}.",
                'Klik tombol di bawah untuk membuat kata sandi dan mengaktifkan akun Anda.',
                'Tautan berlaku selama 7 hari.',
            ],
            User::ROLE_TENANT => [
                "Akun portal penghuni {$siteName} telah dibuat untuk Anda.",
                'Klik tombol di bawah untuk membuat kata sandi dan mengakses tagihan serta riwayat pembayaran.',
                'Tautan berlaku selama 7 hari.',
            ],
            default => [
                "Akun {$siteName} telah dibuat untuk Anda.",
                'Klik tombol di bawah untuk mengatur kata sandi.',
            ],
        };

        notify_email($user->email, "Undangan bergabung di {$siteName}", $lines, $url, 'Aktifkan akun', 'account');

        $this->access->logActivity(
            'invitation.sent',
            "Undangan dikirim ke {$user->email}.",
            $propertyId,
            $user,
            ['user_id' => $user->id, 'role' => $user->role],
        );

        return $invitation;
    }

    public function accept(Invitation $invitation, string $password): User
    {
        if (! $invitation->isValid()) {
            throw ValidationException::withMessages([
                'token' => $invitation->isAccepted()
                    ? 'Undangan ini sudah digunakan.'
                    : 'Undangan ini sudah kedaluwarsa. Minta pengelola mengirim ulang undangan.',
            ]);
        }

        return DB::transaction(function () use ($invitation, $password): User {
            $invitation = Invitation::query()->lockForUpdate()->findOrFail($invitation->id);

            if (! $invitation->isValid()) {
                throw ValidationException::withMessages([
                    'token' => 'Undangan ini sudah tidak berlaku.',
                ]);
            }

            $user = $invitation->user;

            $user->update([
                'password' => $password,
                'is_active' => true,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);

            $invitation->update(['accepted_at' => now()]);

            $user->propertyAssignments()
                ->where('status', 'invited')
                ->update(['status' => 'active']);

            $this->access->logActivity(
                'invitation.accepted',
                "{$user->email} menerima undangan dan mengaktifkan akun.",
                null,
                $user,
                ['user_id' => $user->id],
                $user,
            );

            return $user->fresh();
        });
    }
}
