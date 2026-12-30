<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWebPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(
        public int $userId,
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $category = 'general',
    ) {}

    public function handle(WebPushService $webPush): void
    {
        $user = User::query()->find($this->userId);

        if ($user) {
            $webPush->sendToUser($user, $this->title, $this->body, $this->url, $this->category);
        }
    }
}
