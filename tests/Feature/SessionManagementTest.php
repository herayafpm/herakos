<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SessionManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SessionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function insertSession(string $id, ?User $user, string $userAgent, ?string $ip = '10.0.0.1', ?int $lastActivity = null): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $user?->id,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'payload' => base64_encode(''),
            'last_activity' => $lastActivity ?? now()->timestamp,
        ]);
    }

    public function test_device_label_summarises_browser_and_platform(): void
    {
        $service = app(SessionManagementService::class);

        $this->assertSame('Chrome di Windows', $service->deviceLabel('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'));
        $this->assertSame('Edge di Windows', $service->deviceLabel('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0'));
        $this->assertSame('Safari di iOS', $service->deviceLabel('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1'));
        $this->assertSame('Firefox di Linux', $service->deviceLabel('Mozilla/5.0 (X11; Linux x86_64; rv:132.0) Gecko/20100101 Firefox/132.0'));
        $this->assertSame('Chrome di Android', $service->deviceLabel('Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 Chrome/131.0.0.0 Mobile Safari/537.36'));
        $this->assertSame('Perangkat tidak dikenal', $service->deviceLabel(null));
        $this->assertSame('Perangkat tidak dikenal', $service->deviceLabel('   '));
    }

    public function test_profile_lists_active_sessions_without_exposing_raw_session_ids(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->tenant()->create();
        $other = User::factory()->tenant()->create();
        $this->insertSession('other-session-id', $user, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0.0.0 Safari/537.36', '10.0.0.9', now()->subMinutes(5)->timestamp);
        $this->insertSession('expired-session-id', $user, 'Mozilla/5.0 (X11; Linux x86_64; rv:132.0) Firefox/132.0', '10.0.0.8', now()->subDay()->timestamp);
        $this->insertSession('other-user-session', $other, 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0.0.0 Safari/537.36');

        $service = app(SessionManagementService::class);
        $publicId = $service->publicId('other-session-id');

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sessions.enabled', true)
                ->has('sessions.items', 2)
                ->where('sessions.items.0.current', true)
                ->where('sessions.items.0.id', fn (string $id): bool => $id !== 'other-session-id' && strlen($id) === 64)
                ->where('sessions.items.1.id', $publicId)
                ->where('sessions.items.1.device', 'Chrome di Windows')
                ->where('sessions.items.1.current', false));

        $this->assertStringNotContainsString('other-session-id', json_encode(session()->all()));
    }

    public function test_user_can_revoke_other_sessions_but_not_current_or_other_users_sessions(): void
    {
        config(['session.driver' => 'database']);
        $service = app(SessionManagementService::class);

        $user = User::factory()->manager()->create();
        $other = User::factory()->manager()->create();
        $this->insertSession('revoke-me', $user, 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0.0.0 Safari/537.36', '10.0.0.2', now()->subMinutes(3)->timestamp);
        $this->insertSession('keep-other-user', $other, 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0.0.0 Safari/537.36', '10.0.0.3', now()->subMinutes(3)->timestamp);

        $this->actingAs($user)->get('/profil')->assertOk();

        // Sesi saat ini tidak dapat dikeluarkan (dicek di service dengan id sesi saat ini).
        $this->assertFalse($service->revoke($user, $service->publicId('current-session'), 'current-session'));

        // Sesi pengguna lain tidak dapat dikeluarkan.
        $this->actingAs($user)
            ->delete('/profil/sesi/'.$service->publicId('keep-other-user'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sessions', ['id' => 'keep-other-user']);

        // Sesi lain milik sendiri dapat dikeluarkan.
        $this->actingAs($user)
            ->delete('/profil/sesi/'.$service->publicId('revoke-me'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'revoke-me']);

        // Keluarkan semua perangkat lain.
        $this->insertSession('second-device', $user, 'Mozilla/5.0 (Linux; Android 14) Chrome/131.0.0.0 Mobile Safari/537.36', '10.0.0.4', now()->subMinute()->timestamp);

        $this->actingAs($user)
            ->delete('/profil/sesi')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'second-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'keep-other-user']);
    }

    public function test_changing_password_revokes_all_other_sessions(): void
    {
        config(['session.driver' => 'database']);

        $user = User::factory()->manager()->create(['password' => 'password']);
        $this->insertSession('old-device', $user, 'Mozilla/5.0 (X11; Linux x86_64) Firefox/132.0', '10.0.0.5', now()->subMinutes(10)->timestamp);

        $this->insertSession('other-user-device', User::factory()->manager()->create(), 'Mozilla/5.0 (Windows NT 10.0) Chrome/131.0.0.0 Safari/537.36');

        $response = $this->actingAs($user)->put('/profil', [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ]);

        $response->assertRedirect()->assertSessionHas('success');
        $this->assertStringContainsString('sesi perangkat lain dikeluarkan', (string) $response->getSession()->get('success'));
        $this->assertDatabaseMissing('sessions', ['id' => 'old-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-user-device']);
    }

    public function test_session_management_is_unavailable_when_driver_is_not_database(): void
    {
        config(['session.driver' => 'array']);

        $user = User::factory()->manager()->create();

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('sessions.enabled', false)
                ->has('sessions.items', 0));

        $this->actingAs($user)
            ->delete('/profil/sesi/apa-saja')
            ->assertNotFound();

        $this->actingAs($user)
            ->delete('/profil/sesi')
            ->assertNotFound();
    }
}
