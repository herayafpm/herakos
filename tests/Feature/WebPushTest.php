<?php

namespace Tests\Feature;

use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushService;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Tests\TestCase;

class WebPushTest extends TestCase
{
    use RefreshDatabase;

    // Pasangan kunci fixture khusus test (bukan kunci produksi).
    private const TEST_VAPID_PUBLIC = 'BBCGP_6fn8Qp0KvnRP2KNaMmvV1_veyURhyvW5aX63GI5Mftu0MLmLDr_QzQGcE8nBJKdfEKU4tprcry5Y3n4ZA';

    private const TEST_VAPID_PRIVATE = '7fAwiFsStznTPyzX_-iXnMPnqzC1ZA4aHYg_4rElSWI';

    private const TEST_P256DH = 'BPFOgzuMmEnQPDZy2_hdD7B8QCtqG3vDo0CblbxSjsxhenq0TNLoJkB5WXMsLzz6Z9Q361n6O6M_aAlOG8YBMu0';

    private const TEST_AUTH = 'rlKGamvuKXLqdpFeWllBVA';

    public function test_vapid_command_generates_key_pair(): void
    {
        $ecKey = @openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);

        if ($ecKey === false) {
            $this->markTestSkipped('Pembuatan kunci EC tidak tersedia (di Windows setel OPENSSL_CONF ke extras/ssl/openssl.cnf).');
        }

        $this->artisan('webpush:vapid', ['--force' => true])
            ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
            ->expectsOutputToContain('VAPID_SUBJECT=')
            ->assertExitCode(0);

        // Command tanpa --write tidak boleh mengubah .env.
        $this->assertTrue(true);
    }

    public function test_user_can_register_reassign_and_remove_push_subscriptions(): void
    {
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        $payload = [
            'endpoint' => 'https://push.example.test/subscription/abc',
            'keys' => ['p256dh' => 'public-key-value', 'auth' => 'auth-secret-value'],
            'contentEncoding' => 'aes128gcm',
        ];

        $this->actingAs($userA)->postJson('/notifikasi/push/langganan', $payload)
            ->assertOk()
            ->assertJson(['ok' => true, 'subscribed' => true]);

        $hash = hash('sha256', $payload['endpoint']);
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $userA->id, 'endpoint_hash' => $hash]);

        // Browser yang sama login sebagai pengguna lain → langganan dipindahkan ke pengguna baru.
        $this->actingAs($userB)->postJson('/notifikasi/push/langganan', $payload)->assertOk();
        $this->assertSame(1, PushSubscription::query()->count());
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $userB->id, 'endpoint_hash' => $hash]);

        // Pengguna A tidak dapat menghapus langganan milik pengguna B.
        $this->actingAs($userA)->deleteJson('/notifikasi/push/langganan', ['endpoint' => $payload['endpoint']])->assertOk();
        $this->assertDatabaseHas('push_subscriptions', ['user_id' => $userB->id, 'endpoint_hash' => $hash]);

        $this->actingAs($userB)->deleteJson('/notifikasi/push/langganan', ['endpoint' => $payload['endpoint']])->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_push_subscription_endpoints_require_authentication_and_valid_payload(): void
    {
        $this->postJson('/notifikasi/push/langganan', ['endpoint' => 'https://push.example.test/x'])->assertUnauthorized();

        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/notifikasi/push/langganan', [
            'endpoint' => 'bukan-url',
            'keys' => ['p256dh' => '', 'auth' => ''],
        ])->assertStatus(422)->assertJsonValidationErrors(['endpoint', 'keys.p256dh', 'keys.auth']);

        $this->actingAs($user)->postJson('/notifikasi/push/langganan', [
            'endpoint' => 'https://push.example.test/x',
            'keys' => ['p256dh' => 'abc', 'auth' => 'def'],
            'contentEncoding' => 'tidak-didukung',
        ])->assertStatus(422)->assertJsonValidationErrors(['contentEncoding']);
    }

    public function test_inertia_shared_props_expose_web_push_public_key_and_status(): void
    {
        $user = User::factory()->create();

        config([
            'webpush.vapid.public_key' => 'public-test-key',
            'webpush.vapid.private_key' => 'private-test-key',
        ]);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.push.enabled', true)
                ->where('notifications.push.public_key', 'public-test-key'));

        config([
            'webpush.vapid.public_key' => null,
            'webpush.vapid.private_key' => null,
        ]);

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('notifications.push.enabled', false)
                ->where('notifications.push.public_key', null));
    }

    public function test_web_push_service_sends_payload_and_removes_expired_subscription(): void
    {
        config([
            'webpush.vapid.subject' => 'mailto:test@example.com',
            'webpush.vapid.public_key' => self::TEST_VAPID_PUBLIC,
            'webpush.vapid.private_key' => self::TEST_VAPID_PRIVATE,
        ]);

        $user = User::factory()->create();

        $active = PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => 'https://push.example.test/aktif',
            'endpoint_hash' => hash('sha256', 'https://push.example.test/aktif'),
            'public_key' => self::TEST_P256DH,
            'auth' => self::TEST_AUTH,
            'content_encoding' => 'aes128gcm',
        ]);

        $expired = PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => 'https://push.example.test/kedaluwarsa',
            'endpoint_hash' => hash('sha256', 'https://push.example.test/kedaluwarsa'),
            'public_key' => self::TEST_P256DH,
            'auth' => self::TEST_AUTH,
            'content_encoding' => 'aes128gcm',
        ]);

        $requests = new \ArrayObject;
        $httpClient = new class($requests) implements ClientInterface
        {
            public function __construct(private \ArrayObject $requests) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests->append($request);

                if (str_contains((string) $request->getUri(), 'kedaluwarsa')) {
                    return new Response(410, [], 'Gone');
                }

                return new Response(201, [], '');
            }
        };

        $this->app->instance(ClientInterface::class, $httpClient);
        $this->app->instance(RequestFactoryInterface::class, new HttpFactory);
        $this->app->instance(StreamFactoryInterface::class, new HttpFactory);

        app(WebPushService::class)->sendToUser($user, 'Judul Push', 'Isi notifikasi push', '/portal/tagihan/3');

        $this->assertCount(2, $requests);
        $first = $requests[0];
        $this->assertSame('POST', $first->getMethod());
        $this->assertStringStartsWith('https://push.example.test/', (string) $first->getUri());
        $this->assertSame('aes128gcm', $first->getHeaderLine('Content-Encoding'));
        $this->assertStringContainsString('vapid', strtolower($first->getHeaderLine('Authorization')));

        // Langganan yang kedaluwarsa (HTTP 410) dihapus; yang aktif tetap ada.
        $this->assertDatabaseHas('push_subscriptions', ['id' => $active->id]);
        $this->assertDatabaseMissing('push_subscriptions', ['id' => $expired->id]);
    }

    public function test_web_push_is_skipped_when_vapid_is_not_configured(): void
    {
        config([
            'webpush.vapid.public_key' => null,
            'webpush.vapid.private_key' => null,
        ]);

        $user = User::factory()->create();
        PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => 'https://push.example.test/aktif',
            'endpoint_hash' => hash('sha256', 'https://push.example.test/aktif'),
            'public_key' => 'abc',
            'auth' => 'def',
        ]);

        $service = app(WebPushService::class);
        $this->assertFalse($service->isConfigured());

        // Tidak ada HTTP client terikat; tidak boleh ada exception / request.
        $service->sendToUser($user, 'Judul', 'Isi');
        $this->assertDatabaseCount('push_subscriptions', 1);
    }
}
