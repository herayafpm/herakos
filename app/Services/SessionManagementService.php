<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SessionManagementService
{
    public function enabled(): bool
    {
        if (config('session.driver') !== 'database') {
            return false;
        }

        try {
            return Schema::hasTable((string) config('session.table', 'sessions'));
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{enabled: bool, items: list<array<string, mixed>>}
     */
    public function payload(User $user, string $currentSessionId, ?string $currentIp = null, ?string $currentUserAgent = null): array
    {
        if (! $this->enabled()) {
            return ['enabled' => false, 'items' => []];
        }

        $lifetime = max(1, (int) config('session.lifetime', 120));
        $threshold = now()->subMinutes($lifetime)->timestamp;

        $rows = DB::table($this->table())
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', $threshold)
            ->orderByDesc('last_activity')
            ->get();

        $items = [];
        $currentFound = false;

        foreach ($rows as $row) {
            $isCurrent = hash_equals((string) $row->id, $currentSessionId);
            $currentFound = $currentFound || $isCurrent;

            $items[] = [
                'id' => $this->publicId((string) $row->id),
                'device' => $this->deviceLabel($row->user_agent),
                'ip_address' => $row->ip_address,
                'user_agent' => $row->user_agent,
                'last_activity' => Carbon::createFromTimestamp((int) $row->last_activity)->format('Y-m-d H:i'),
                'last_activity_label' => Carbon::createFromTimestamp((int) $row->last_activity)->diffForHumans(),
                'current' => $isCurrent,
            ];
        }

        if (! $currentFound && $currentSessionId !== '') {
            array_unshift($items, [
                'id' => $this->publicId($currentSessionId),
                'device' => $this->deviceLabel($currentUserAgent),
                'ip_address' => $currentIp,
                'user_agent' => $currentUserAgent,
                'last_activity' => now()->format('Y-m-d H:i'),
                'last_activity_label' => 'Aktif sekarang',
                'current' => true,
            ]);
        }

        return ['enabled' => true, 'items' => $items];
    }

    public function publicId(string $sessionId): string
    {
        return hash_hmac('sha256', $sessionId, (string) config('app.key'));
    }

    public function revoke(User $user, string $publicId, string $currentSessionId): bool
    {
        if ($publicId === '' || hash_equals($this->publicId($currentSessionId), $publicId)) {
            return false;
        }

        $ids = DB::table($this->table())->where('user_id', $user->id)->pluck('id');

        foreach ($ids as $id) {
            if (hash_equals($this->publicId((string) $id), $publicId)) {
                DB::table($this->table())->where('id', $id)->where('user_id', $user->id)->delete();

                return true;
            }
        }

        return false;
    }

    public function revokeOthers(User $user, string $currentSessionId): int
    {
        return DB::table($this->table())
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentSessionId)
            ->delete();
    }

    public function deviceLabel(?string $userAgent): string
    {
        $ua = (string) $userAgent;

        if (trim($ua) === '') {
            return 'Perangkat tidak dikenal';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/'), str_contains($ua, 'EdgA/'), str_contains($ua, 'EdgiOS/') => 'Edge',
            str_contains($ua, 'OPR/'), str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/'), str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Chrome/'), str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => null,
        };

        $platform = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone'), str_contains($ua, 'iPad'), str_contains($ua, 'iPod') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh'), str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'CrOS') => 'ChromeOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };

        if ($browser && $platform) {
            return $browser.' di '.$platform;
        }

        if ($browser) {
            return $browser;
        }

        if ($platform) {
            return $platform;
        }

        return mb_substr(trim($ua), 0, 80);
    }

    private function table(): string
    {
        return (string) config('session.table', 'sessions');
    }
}
