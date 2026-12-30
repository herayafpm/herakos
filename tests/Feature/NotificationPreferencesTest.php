<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushNotification;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushService;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Tests\TestCase;

class NotificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    private const TEST_VAPID_PUBLIC = 'BBCGP_6fn8Qp0KvnRP2KNaMmvV1_veyURhyvW5aX63GI5Mftu0MLmLDr_QzQGcE8nBJKdfEKU4tprcry5Y3n4ZA';

    private const TEST_VAPID_PRIVATE = '7fAwiFsStznTPyzX_-iXnMPnqzC1ZA4aHYg_4rElSWI';

    private const TEST_P256DH = 'BPFOgzuMmEnQPDZy2_hdD7B8QCtqG3vDo0CblbxSjsxhenq0TNLoJkB5WXMsLzz6Z9Q361n6O6M_aAlOG8YBMu0';

    private const TEST_AUTH = 'rlKGamvuKXLqdpFeWllBVA';

    private function configureVapid(): void
    {
        config([
            'webpush.vapid.subject' => 'mailto:test@example.com',
            'webpush.vapid.public_key' => self::TEST_VAPID_PUBLIC,
            'webpush.vapid.private_key' => self::TEST_VAPID_PRIVATE,
        ]);
    }

    private function makeSubscription(User $user, string $endpoint): PushSubscription
    {
        return PushSubscription::query()->create([
            'user_id' => $user->id,
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => self::TEST_P256DH,
            'auth' => self::TEST_AUTH,
            'content_encoding' => 'aes128gcm',
            'user_agent' => 'Mozilla/5.0 (Test Browser)',
        ]);
    }

    private function bindFakeHttpClient(): void
    {
        $store = new \ArrayObject;
        $httpClient = new class($store) implements ClientInterface
        {
            public function __construct(private \ArrayObject $store) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->store->append($request);

                return new Response(201, [], '');
            }
        };

        $this->app->instance(ClientInterface::class, $httpClient);
        $this->app->instance(RequestFactoryInterface::class, new HttpFactory);
        $this->app->instance(StreamFactoryInterface::class, new HttpFactory);

        // Simpan referensi agar test bisa memeriksa request yang terkirim.
        $this->fakeRequests = $store;
    }

    private \ArrayObject $fakeRequests;

    public function test_user_can_update_push_notification_preferences(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pushPreferences.payment', true)
                ->where('pushCategories.booking', 'Booking & perpanjangan sewa'));

        $this->actingAs($user)
            ->put('/profil/notifikasi', [
                'preferences' => [
                    'payment' => false,
                    'booking' => true,
                    'inquiry' => false,
                    'tidak-dikenal' => false,
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertFalse($user->wantsPushFor('payment'));
        $this->assertFalse($user->wantsPushFor('inquiry'));
        $this->assertTrue($user->wantsPushFor('booking'));
        $this->assertTrue($user->wantsPushFor('invoice'));
        $this->assertTrue($user->wantsPushFor('account'));
        $this->assertTrue($user->wantsPushFor('kategori-tidak-dikenal'));
        $this->assertArrayNotHasKey('tidak-dikenal', $user->pushPreferences());

        $this->actingAs($user)
            ->put('/profil/notifikasi', ['preferences' => ['payment' => 'ya']])
            ->assertSessionHasErrors('preferences.payment');

        $this->actingAs($user)
            ->put('/profil/notifikasi', [])
            ->assertSessionHasErrors('preferences');
    }

    public function test_web_push_service_respects_user_category_preferences(): void
    {
        $this->configureVapid();
        $this->bindFakeHttpClient();

        $user = User::factory()->create(['notification_preferences' => [
            'booking' => true,
            'payment' => false,
            'invoice' => true,
            'inquiry' => true,
            'account' => true,
        ]]);

        $this->makeSubscription($user, 'https://push.example.test/perangkat-1');

        $service = app(WebPushService::class);

        // Kategori payment dimatikan → tidak ada request push.
        $service->sendToUser($user, 'Tagihan dibayar', 'Isi', '/portal', 'payment');
        $this->assertCount(0, $this->fakeRequests);

        // Kategori booking aktif → terkirim.
        $service->sendToUser($user, 'Booking baru', 'Isi', '/manage/booking', 'booking');
        $this->assertCount(1, $this->fakeRequests);

        // Kategori di luar daftar preferensi tetap dikirim.
        $service->sendToUser($user, 'Info sistem', 'Isi', '/notifikasi', 'general');
        $this->assertCount(2, $this->fakeRequests);
    }

    public function test_notify_email_records_in_app_notification_and_dispatches_web_push_job(): void
    {
        Queue::fake();

        $user = User::factory()->create(['email' => 'penerima@example.com']);

        notify_email($user->email, 'Pembayaran terverifikasi', ['Pembayaran Anda telah diverifikasi.'], '/portal/pembayaran', 'Lihat', 'payment');

        Queue::assertPushed(SendWebPushNotification::class, fn (SendWebPushNotification $job): bool => $job->userId === $user->id
            && $job->title === 'Pembayaran terverifikasi'
            && $job->url === '/portal/pembayaran'
            && $job->category === 'payment');

        $notification = $user->notifications()->firstOrFail();
        $this->assertSame('Pembayaran terverifikasi', $notification->data['title']);
        $this->assertSame('payment', $notification->data['category']);
    }

    public function test_queue_job_sends_push_and_honours_category_preferences(): void
    {
        $this->configureVapid();
        $this->bindFakeHttpClient();

        $user = User::factory()->create(['notification_preferences' => ['payment' => false]]);
        $this->makeSubscription($user, 'https://push.example.test/perangkat-1');

        (new SendWebPushNotification($user->id, 'Judul', 'Isi', '/notifikasi', 'payment'))->handle(app(WebPushService::class));
        $this->assertCount(0, $this->fakeRequests);

        (new SendWebPushNotification($user->id, 'Judul', 'Isi', '/notifikasi', 'invoice'))->handle(app(WebPushService::class));
        $this->assertCount(1, $this->fakeRequests);
    }

    public function test_user_can_send_test_push_and_manage_own_devices(): void
    {
        $this->configureVapid();
        $this->bindFakeHttpClient();

        $user = User::factory()->create();
        $other = User::factory()->create();

        $ownDevice = $this->makeSubscription($user, 'https://push.example.test/perangkat-saya');
        $otherDevice = $this->makeSubscription($other, 'https://push.example.test/perangkat-lain');

        $this->actingAs($user)
            ->get('/notifikasi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications/Index')
                ->where('push_enabled', true)
                ->has('push_devices', 1)
                ->where('push_devices.0.id', $ownDevice->id));

        $this->actingAs($user)
            ->post('/notifikasi/push/uji')
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertCount(1, $this->fakeRequests);
        $notification = $user->notifications()->firstOrFail();
        $this->assertSame('Notifikasi uji Herakos', $notification->data['title']);

        // Pengguna tidak dapat menghapus perangkat milik pengguna lain.
        $this->actingAs($user)
            ->delete("/notifikasi/push/perangkat/{$otherDevice->id}")
            ->assertNotFound();

        $this->actingAs($user)
            ->delete("/notifikasi/push/perangkat/{$ownDevice->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $ownDevice->id]);
        $this->assertDatabaseHas('push_subscriptions', ['id' => $otherDevice->id]);
    }

    public function test_test_push_requires_configuration_and_subscribed_device(): void
    {
        $user = User::factory()->create();

        config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);

        $this->actingAs($user)
            ->post('/notifikasi/push/uji')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->configureVapid();

        $this->actingAs($user)
            ->post('/notifikasi/push/uji')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('notifications', 0);
    }
}
