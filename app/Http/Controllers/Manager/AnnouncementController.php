<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Property;
use App\Models\Tenancy;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::TENANTS_MANAGE),
        ));

        abort_if($propertyIds === [], 403);

        $announcements = Announcement::query()
            ->with(['property', 'author'])
            ->whereIn('property_id', $propertyIds)
            ->latest('published_at')
            ->latest('id')
            ->get();

        return Inertia::render('Manage/Announcements/Index', [
            'announcements' => $announcements->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'body' => $announcement->body,
                'property_id' => $announcement->property_id,
                'property' => $announcement->property?->name,
                'author' => $announcement->author?->name,
                'published_at' => $announcement->published_at?->format('Y-m-d H:i'),
                'published_label' => $announcement->published_at?->diffForHumans(),
            ])->all(),
            'properties' => Property::query()
                ->whereIn('id', $propertyIds)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Property $property): array => ['id' => $property->id, 'name' => $property->name])
                ->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $propertyId = (int) $validated['property_id'];
        $this->access->authorize($request->user(), $propertyId, Permissions::TENANTS_MANAGE);

        $property = Property::query()->findOrFail($propertyId);

        $announcement = Announcement::create([
            'property_id' => $propertyId,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'created_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        $tenants = Tenancy::query()
            ->with(['tenant.user'])
            ->where('property_id', $propertyId)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->get()
            ->pluck('tenant')
            ->filter()
            ->unique('id')
            ->values();

        foreach ($tenants as $tenant) {
            $lines = [
                $validated['body'],
                "Pengumuman dari pengelola {$property->name}.",
            ];

            if ($tenant->email) {
                notify_email(
                    $tenant->email,
                    'Pengumuman: '.$validated['title'],
                    $lines,
                    '/portal/pengumuman',
                    'Lihat pengumuman',
                    'general',
                );
            } elseif ($tenant->user) {
                notify_database($tenant->user, 'Pengumuman: '.$validated['title'], $lines, '/portal/pengumuman', 'general');
            }
        }

        $this->access->logActivity(
            'announcement.published',
            "Pengumuman \"{$announcement->title}\" dikirim ke {$tenants->count()} penghuni aktif {$property->name}.",
            $propertyId,
            $announcement,
            ['title' => $announcement->title, 'recipients' => $tenants->count()],
            $request->user(),
        );

        return back()->with('success', "Pengumuman berhasil dikirim ke {$tenants->count()} penghuni aktif.");
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->access->authorize($request->user(), $announcement->property_id, Permissions::TENANTS_MANAGE);

        $title = $announcement->title;
        $propertyId = $announcement->property_id;

        $announcement->delete();

        $this->access->logActivity(
            'announcement.deleted',
            "Pengumuman \"{$title}\" dihapus.",
            $propertyId,
            null,
            ['title' => $title],
            $request->user(),
        );

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
