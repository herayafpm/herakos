<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Tenancy;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);

        $propertyIds = Tenancy::query()
            ->where('tenant_id', $tenant->id)
            ->pluck('property_id')
            ->unique()
            ->values()
            ->all();

        $announcements = Announcement::query()
            ->with(['property', 'author'])
            ->whereIn('property_id', $propertyIds)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->latest('id')
            ->get();

        return Inertia::render('Portal/Announcements/Index', [
            'announcements' => $announcements->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'property' => $announcement->property?->name,
                'author' => $announcement->author?->name,
                'published_at' => $announcement->published_at?->format('Y-m-d H:i'),
                'published_label' => $announcement->published_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->user()->tenant;

        abort_if($tenant === null, 403, 'Akun Anda belum tertaut ke data penghuni. Hubungi pengelola properti.');

        return $tenant;
    }
}
