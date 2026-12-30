<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $items = $user->notifications()
            ->latest()
            ->paginate(20)
            ->through(fn (DatabaseNotification $notification): array => $this->present($notification));

        $pushDevices = $user->pushSubscriptions()
            ->latest()
            ->get()
            ->map(fn (PushSubscription $device): array => [
                'id' => $device->id,
                'user_agent' => $device->user_agent,
                'created_at' => $device->created_at?->format('Y-m-d H:i'),
                'created_label' => $device->created_at?->diffForHumans(),
            ])
            ->all();

        return Inertia::render('Notifications/Index', [
            'items' => $items,
            'unread_count' => $user->unreadNotifications()->count(),
            'push_devices' => $pushDevices,
            'push_enabled' => app(WebPushService::class)->isConfigured(),
        ]);
    }

    public function latest(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->notifications()
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (DatabaseNotification $notification): array => $this->present($notification))
            ->all();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    public function read(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $notification = $user->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $user->unreadNotifications()->count(),
            ]);
        }

        return back();
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        $user->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'title' => (string) ($notification->data['title'] ?? 'Notifikasi'),
            'body' => (string) ($notification->data['body'] ?? ''),
            'url' => $notification->data['url'] ?? null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
            'created_label' => $notification->created_at?->diffForHumans(),
        ];
    }
}
