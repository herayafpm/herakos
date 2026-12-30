<?php

namespace App\Services;

use App\Models\PushSubscription;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Psr\Http\Client\ClientInterface;
use Throwable;

class WebPushService
{
    /**
     * @return array{public_key: ?string, enabled: bool}
     */
    public function clientConfig(): array
    {
        $publicKey = trim((string) config('webpush.vapid.public_key'));
        $privateKey = trim((string) config('webpush.vapid.private_key'));

        return [
            'public_key' => $publicKey !== '' ? $publicKey : null,
            'enabled' => $publicKey !== '' && $privateKey !== '',
        ];
    }

    public function isConfigured(): bool
    {
        return $this->clientConfig()['enabled'];
    }

    /**
     * Kirim notifikasi Web Push ke semua perangkat pengguna yang berlangganan.
     */
    public function sendToUser(User $user, string $title, string $body, ?string $url = null, string $category = 'general'): void
    {
        if (! $this->isConfigured() || ! $user->wantsPushFor($category)) {
            return;
        }

        try {
            $subscriptions = PushSubscription::query()
                ->where('user_id', $user->id)
                ->get();

            if ($subscriptions->isEmpty()) {
                return;
            }

            $this->send($subscriptions, [
                'title' => $title,
                'body' => $body,
                'url' => app_relative_url($url) ?? '/notifikasi',
                'icon' => '/icons/icon-192.png',
                'badge' => '/icons/icon-192.png',
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @param  Collection<int, PushSubscription>  $subscriptions
     * @param  array<string, mixed>  $payload
     */
    public function send(Collection $subscriptions, array $payload): void
    {
        if (! $this->isConfigured() || $subscriptions->isEmpty()) {
            return;
        }

        $publicKey = trim((string) config('webpush.vapid.public_key'));
        $privateKey = trim((string) config('webpush.vapid.private_key'));
        $subject = trim((string) config('webpush.vapid.subject'));

        if (! str_starts_with($subject, 'mailto:') && ! str_starts_with($subject, 'https://')) {
            $subject = 'mailto:'.$subject;
        }

        $webPush = new WebPush(
            [
                'VAPID' => [
                    'subject' => $subject,
                    'publicKey' => $publicKey,
                    'privateKey' => $privateKey,
                ],
            ],
            [
                'TTL' => max(0, (int) config('webpush.ttl', 3600)),
                'urgency' => 'normal',
            ],
            $this->resolveHttpClient(),
        );

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        /** @var array<string, PushSubscription> $byEndpoint */
        $byEndpoint = [];

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth,
                    'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
                ]),
                $json,
            );

            $byEndpoint[$subscription->endpoint] = $subscription;
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                continue;
            }

            $endpoint = $report->getEndpoint();
            $subscription = $byEndpoint[$endpoint] ?? null;

            if ($report->isSubscriptionExpired()) {
                $subscription?->delete();

                continue;
            }

            logger()->warning('Web Push gagal dikirim.', [
                'subscription_id' => $subscription?->id,
                'reason' => $report->getReason(),
            ]);
        }
    }

    private function resolveHttpClient(): ClientInterface
    {
        if (app()->bound(ClientInterface::class)) {
            return app(ClientInterface::class);
        }

        return new Client([
            'timeout' => max(1, (int) config('webpush.timeout', 8)),
            'connect_timeout' => 5,
        ]);
    }
}
