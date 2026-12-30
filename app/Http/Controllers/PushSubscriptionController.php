<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Notifications\AppDatabaseNotification;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:2048'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', Rule::in(['aes128gcm', 'aesgcm'])],
        ]);

        $endpoint = $validated['endpoint'];
        $userAgent = $request->userAgent();

        PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $endpoint,
                'public_key' => $validated['keys']['p256dh'],
                'auth' => $validated['keys']['auth'],
                'content_encoding' => $validated['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => $userAgent !== null ? Str::limit($userAgent, 250, '') : null,
            ],
        );

        return response()->json(['ok' => true, 'subscribed' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2048'],
        ]);

        PushSubscription::query()
            ->where('user_id', $request->user()->id)
            ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->delete();

        return response()->json(['ok' => true, 'subscribed' => false]);
    }

    public function destroyDevice(Request $request, PushSubscription $device): RedirectResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);

        $device->delete();

        return back()->with('success', 'Perangkat notifikasi berhasil dihapus.');
    }

    public function testPush(Request $request, WebPushService $webPush): RedirectResponse
    {
        $user = $request->user();

        if (! $webPush->isConfigured()) {
            return back()->with('error', 'Web Push belum dikonfigurasi di server (kunci VAPID belum diisi).');
        }

        if (! $user->pushSubscriptions()->exists()) {
            return back()->with('error', 'Belum ada perangkat yang berlangganan. Aktifkan notifikasi lewat ikon lonceng terlebih dahulu.');
        }

        $title = 'Notifikasi uji Herakos';
        $body = 'Jika Anda melihat pesan ini, notifikasi push di perangkat ini berfungsi dengan baik.';

        $user->notify(new AppDatabaseNotification($title, $body, '/notifikasi', 'account'));
        $webPush->sendToUser($user, $title, $body, '/notifikasi', 'general');

        return back()->with('success', 'Notifikasi uji dikirim ke perangkat yang berlangganan.');
    }
}
