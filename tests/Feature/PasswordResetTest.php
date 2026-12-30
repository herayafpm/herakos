<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\AppMailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_and_reset_password_pages_are_accessible_to_guests(): void
    {
        $this->get('/lupa-sandi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));

        $this->get('/reset-sandi/contoh-token?email=owner@example.com')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('token', 'contoh-token')
                ->where('email', 'owner@example.com')
                ->where('valid', false));
    }

    public function test_active_user_can_request_reset_link_and_set_a_new_password(): void
    {
        Notification::fake();

        $user = User::factory()->manager()->create([
            'email' => 'pemilik@example.com',
            'password' => 'password-lama',
        ]);

        $this->post('/lupa-sandi', ['email' => 'Pemilik@Example.com'])
            ->assertSessionHas('status', 'Jika email terdaftar dan aktif, tautan reset kata sandi telah dikirim. Silakan periksa email Anda.');

        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotNull($record);
        $this->assertStringStartsWith('$2y$', $record->token, 'Token harus disimpan dalam bentuk hash, bukan teks biasa.');

        $actionUrl = null;

        Notification::assertSentOnDemand(AppMailNotification::class, function (AppMailNotification $notification, array $channels, object $notifiable) use (&$actionUrl, $user): bool {
            $actionUrl = $notification->actionUrl;

            return $notification->actionUrl !== null
                && str_contains($notification->actionUrl, '/reset-sandi/')
                && ($notifiable->routes['mail'] ?? null) === $user->email;
        });

        $this->assertNotNull($actionUrl);

        $this->assertMatchesRegularExpression('#/reset-sandi/[A-Za-z0-9]+\?email=#', $actionUrl);
        preg_match('#/reset-sandi/([^?]+)#', $actionUrl, $matches);
        $token = (string) ($matches[1] ?? '');
        $this->assertNotSame('', $token);
        $this->assertTrue(Hash::check($token, $record->token));

        $this->get('/reset-sandi/'.$token.'?email='.urlencode($user->email))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/ResetPassword')
                ->where('valid', true));

        $this->post('/reset-sandi', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])
            ->assertRedirect('/masuk')
            ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');

        $user->refresh();
        $this->assertTrue(Hash::check('kata-sandi-baru-123', $user->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'password.reset_completed', 'user_id' => $user->id]);

        // Tautan tidak dapat dipakai dua kali.
        $this->post('/reset-sandi', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'kata-sandi-lain-456',
            'password_confirmation' => 'kata-sandi-lain-456',
        ])->assertSessionHasErrors('token');

        // Login dengan kata sandi baru berhasil.
        $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'kata-sandi-baru-123',
        ])->assertRedirect('/manage');

        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_or_inactive_email_does_not_create_token_and_returns_the_same_message(): void
    {
        Notification::fake();

        User::factory()->inactive()->create(['email' => 'nonaktif@example.com']);

        $this->post('/lupa-sandi', ['email' => 'tidak-ada@example.com'])
            ->assertSessionHas('status', 'Jika email terdaftar dan aktif, tautan reset kata sandi telah dikirim. Silakan periksa email Anda.');

        $this->post('/lupa-sandi', ['email' => 'nonaktif@example.com'])
            ->assertSessionHas('status', 'Jika email terdaftar dan aktif, tautan reset kata sandi telah dikirim. Silakan periksa email Anda.');

        $this->assertDatabaseCount('password_reset_tokens', 0);
        Notification::assertNothingSent();
    }

    public function test_expired_or_wrong_reset_token_is_rejected(): void
    {
        $user = User::factory()->manager()->create([
            'email' => 'pemilik@example.com',
            'password' => 'password-lama',
        ]);

        $insert = fn (string $token, $createdAt) => DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => $createdAt],
        );

        $insert('token-kedaluwarsa', now()->subMinutes(61));

        $this->post('/reset-sandi', [
            'token' => 'token-kedaluwarsa',
            'email' => $user->email,
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertSessionHasErrors('token');

        $insert('token-benar', now());

        $this->post('/reset-sandi', [
            'token' => 'token-salah',
            'email' => $user->email,
            'password' => 'kata-sandi-baru-123',
            'password_confirmation' => 'kata-sandi-baru-123',
        ])->assertSessionHasErrors('token');

        $this->assertTrue(Hash::check('password-lama', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }
}
