<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function enableTwoFactor(User $user): array
    {
        $service = app(TwoFactorService::class);
        $secret = $service->generateSecret();
        $codes = $service->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => null,
        ])->save();

        return [$secret, $codes];
    }

    public function test_owner_can_enable_two_factor_with_authenticator_and_recovery_codes(): void
    {
        $owner = User::factory()->manager()->create();
        $service = app(TwoFactorService::class);

        $this->actingAs($owner)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('twoFactor.enabled', false)
                ->where('twoFactor.pending', false));

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/mulai')
            ->assertRedirect()
            ->assertSessionHas('success');

        $owner->refresh();
        $this->assertTrue($owner->hasPendingTwoFactorSetup());
        $this->assertNotEmpty($owner->two_factor_secret);
        $this->assertCount(8, $owner->two_factor_recovery_codes);

        // Rahasia & kode pemulihan tidak boleh ikut terserialisasi.
        $this->assertArrayNotHasKey('two_factor_secret', $owner->toArray());
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $owner->toArray());
        $raw = (string) DB::table('users')->where('id', $owner->id)->value('two_factor_recovery_codes');
        $this->assertStringNotContainsString($owner->two_factor_recovery_codes[0], $raw);

        $this->actingAs($owner)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('twoFactor.pending', true)
                ->where('twoFactor.enabled', false)
                ->where('twoFactor.secret', $owner->two_factor_secret)
                ->where('twoFactor.otpauth_uri', fn (string $uri): bool => str_starts_with($uri, 'otpauth://totp/') && str_contains($uri, 'secret='.$owner->two_factor_secret))
                ->where('twoFactor.qr_data_uri', fn (string $uri): bool => str_starts_with($uri, 'data:image/svg+xml;base64,')));

        // Kode salah ditolak.
        $this->actingAs($owner)
            ->post('/profil/dua-faktor/konfirmasi', ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->assertNull($owner->fresh()->two_factor_confirmed_at);

        $code = $service->currentCode($owner->two_factor_secret);

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/konfirmasi', ['code' => $code])
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('two_factor_recovery_codes');

        $owner->refresh();
        $this->assertTrue($owner->hasTwoFactorEnabled());

        $this->actingAs($owner)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('twoFactor.enabled', true)
                ->where('twoFactor.pending', false)
                ->where('twoFactor.recovery_codes_remaining', 8)
                ->has('twoFactor.recovery_codes', 8));
    }

    public function test_owner_login_requires_valid_two_factor_code_and_blocks_replay(): void
    {
        $owner = User::factory()->manager()->create(['email' => 'owner2fa@example.com']);
        [$secret] = $this->enableTwoFactor($owner);
        $service = app(TwoFactorService::class);

        $this->post('/masuk', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect('/masuk/dua-faktor');

        $this->assertGuest();

        $this->get('/masuk/dua-faktor')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/TwoFactorChallenge')
                ->where('email', $owner->email));

        $this->post('/masuk/dua-faktor', ['code' => '111111'])
            ->assertSessionHasErrors('code');

        $this->assertGuest();

        $code = $service->currentCode($secret);

        $this->post('/masuk/dua-faktor', ['code' => $code])
            ->assertRedirect('/manage');

        $this->assertAuthenticatedAs($owner);

        // Logout lalu coba pakai kode yang sama (replay) harus ditolak.
        $this->post('/keluar');
        $this->assertGuest();

        $this->post('/masuk', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect('/masuk/dua-faktor');

        $this->post('/masuk/dua-faktor', ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertGuest();

        // Kode periode berikutnya diterima.
        $nextCode = $service->currentCode($secret, time() + 30);

        $this->post('/masuk/dua-faktor', ['code' => $nextCode])
            ->assertRedirect('/manage');

        $this->assertAuthenticatedAs($owner);
    }

    public function test_recovery_code_can_be_used_once_when_authenticator_is_unavailable(): void
    {
        $owner = User::factory()->manager()->create(['email' => 'recovery2fa@example.com']);
        [, $codes] = $this->enableTwoFactor($owner);

        $this->post('/masuk', ['email' => $owner->email, 'password' => 'password']);
        $this->post('/masuk/dua-faktor', ['code' => $codes[0]])
            ->assertRedirect('/manage');

        $this->assertAuthenticatedAs($owner);
        $this->assertCount(7, $owner->fresh()->two_factor_recovery_codes);

        $this->post('/keluar');

        $this->post('/masuk', ['email' => $owner->email, 'password' => 'password']);
        $this->post('/masuk/dua-faktor', ['code' => $codes[0]])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_owner_can_disable_two_factor_and_regenerate_recovery_codes(): void
    {
        $owner = User::factory()->manager()->create();
        [$secret, $codes] = $this->enableTwoFactor($owner);
        $service = app(TwoFactorService::class);

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/kode-pemulihan', ['password' => 'salah'])
            ->assertSessionHasErrors('password');

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/kode-pemulihan', ['password' => 'password'])
            ->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('two_factor_recovery_codes');

        $owner->refresh();
        $newCodes = $owner->two_factor_recovery_codes;
        $this->assertCount(8, $newCodes);
        $this->assertNotSame($codes[0], $newCodes[0]);
        $this->assertNotContains($codes[0], $newCodes);

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/nonaktifkan', ['password' => 'salah', 'code' => $service->currentCode($secret)])
            ->assertSessionHasErrors('password');

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/nonaktifkan', ['password' => 'password', 'code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->actingAs($owner)
            ->post('/profil/dua-faktor/nonaktifkan', ['password' => 'password', 'code' => $service->currentCode($secret)])
            ->assertRedirect()
            ->assertSessionHas('success');

        $owner->refresh();
        $this->assertFalse($owner->hasTwoFactorEnabled());
        $this->assertNull($owner->two_factor_secret);
        $this->assertNull($owner->two_factor_recovery_codes);
        $this->assertNull($owner->two_factor_confirmed_at);

        // Setelah dinonaktifkan, login langsung masuk tanpa tantangan.
        $this->post('/keluar');
        $this->post('/masuk', ['email' => $owner->email, 'password' => 'password'])
            ->assertRedirect('/manage');

        $this->assertAuthenticatedAs($owner);
    }

    public function test_tenant_cannot_manage_two_factor(): void
    {
        $tenant = User::factory()->tenant()->create();

        $this->actingAs($tenant)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('twoFactor', null));

        $this->actingAs($tenant)->post('/profil/dua-faktor/mulai')->assertForbidden();
        $this->actingAs($tenant)->post('/profil/dua-faktor/konfirmasi', ['code' => '123456'])->assertForbidden();
        $this->actingAs($tenant)->post('/profil/dua-faktor/nonaktifkan', ['password' => 'password', 'code' => '123456'])->assertForbidden();
    }

    public function test_staff_can_enable_two_factor_and_login_requires_challenge(): void
    {
        $staff = User::factory()->staff()->create(['email' => 'staf2fa@example.com']);
        $service = app(TwoFactorService::class);

        $this->actingAs($staff)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('twoFactor.enabled', false)
                ->where('twoFactor.pending', false));

        $this->actingAs($staff)
            ->post('/profil/dua-faktor/mulai')
            ->assertRedirect()
            ->assertSessionHas('success');

        $staff->refresh();
        $this->assertTrue($staff->hasPendingTwoFactorSetup());

        $this->actingAs($staff)
            ->post('/profil/dua-faktor/konfirmasi', ['code' => $service->currentCode($staff->two_factor_secret)])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($staff->fresh()->hasTwoFactorEnabled());
        $this->assertTrue($staff->canUseTwoFactor());

        // Logout lalu login: staf dengan 2FA aktif harus melewati tantangan.
        $this->post('/keluar');

        $this->post('/masuk', ['email' => $staff->email, 'password' => 'password'])
            ->assertRedirect('/masuk/dua-faktor');
        $this->assertGuest();

        $this->post('/masuk/dua-faktor', ['code' => $service->currentCode($staff->two_factor_secret)])
            ->assertRedirect('/manage');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_two_factor_service_rejects_wrong_and_expired_codes(): void
    {
        $service = app(TwoFactorService::class);
        $secret = $service->generateSecret();
        $code = $service->currentCode($secret);

        $this->assertTrue($service->verifyTotp($secret, $code));
        $this->assertFalse($service->verifyTotp($secret, '000000'));
        $this->assertFalse($service->verifyTotp($secret, 'abcdef'));

        $oldCode = $service->currentCode($secret, time() - 120);
        $this->assertFalse($service->verifyTotp($secret, $oldCode));

        // Toleransi satu langkah waktu ke belakang.
        $previousCode = $service->currentCode($secret, time() - 30);
        $this->assertTrue($service->verifyTotp($secret, $previousCode));
    }
}
