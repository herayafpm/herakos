<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceTicket;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceTicketController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $tenant = $this->tenant($request);

        $tenancies = Tenancy::query()
            ->with(['property', 'unit'])
            ->where('tenant_id', $tenant->id)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->orderByDesc('start_date')
            ->get();

        $tickets = MaintenanceTicket::query()
            ->with(['property', 'unit', 'handler'])
            ->where('tenant_id', $tenant->id)
            ->latest()
            ->latest('id')
            ->get();

        return Inertia::render('Portal/Maintenance/Index', [
            'tenancies' => $tenancies->map(fn (Tenancy $tenancy): array => [
                'id' => $tenancy->id,
                'property' => $tenancy->property?->name,
                'unit' => $tenancy->unit?->name,
            ])->all(),
            'tickets' => $tickets->map(fn (MaintenanceTicket $ticket): array => [
                'id' => $ticket->id,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'status' => $ticket->status,
                'status_label' => $ticket->statusLabel(),
                'status_color' => $ticket->statusColor(),
                'review_note' => $ticket->review_note,
                'property' => $ticket->property?->name,
                'unit' => $ticket->unit?->name,
                'handler' => $ticket->handler?->name,
                'handled_at' => $ticket->handled_at?->format('Y-m-d H:i'),
                'photo_url' => $ticket->photo_path ? asset('storage/'.$ticket->photo_path) : null,
                'created_at' => $ticket->created_at?->format('Y-m-d H:i'),
                'created_label' => $ticket->created_at?->diffForHumans(),
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenant($request);

        $validated = $request->validate([
            'tenancy_id' => ['required', 'integer', 'exists:tenancies,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'tenancy_id.required' => 'Pilih kontrak/unit yang bermasalah.',
            'photo.mimes' => 'Foto harus berupa JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $tenancy = Tenancy::query()
            ->with(['property', 'unit'])
            ->where('tenant_id', $tenant->id)
            ->find($validated['tenancy_id']);

        if (! $tenancy) {
            throw ValidationException::withMessages(['tenancy_id' => 'Kontrak tidak ditemukan pada akun Anda.']);
        }

        if ($tenancy->status !== Tenancy::STATUS_ACTIVE) {
            throw ValidationException::withMessages(['tenancy_id' => 'Laporan hanya dapat dibuat untuk kontrak yang masih aktif.']);
        }

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('maintenance', 'public')
            : null;

        $ticket = MaintenanceTicket::create([
            'property_id' => $tenancy->property_id,
            'unit_id' => $tenancy->unit_id,
            'tenancy_id' => $tenancy->id,
            'tenant_id' => $tenant->id,
            'created_by' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'photo_path' => $photoPath,
            'status' => MaintenanceTicket::STATUS_OPEN,
        ]);

        $this->access->logActivity(
            'maintenance.created',
            "Laporan kerusakan \"{$ticket->title}\" dibuat untuk unit {$tenancy->unit?->name}.",
            $ticket->property_id,
            $ticket,
            ['title' => $ticket->title, 'unit_id' => $ticket->unit_id, 'tenancy_id' => $ticket->tenancy_id],
            $request->user(),
        );

        notify_staff(
            $ticket->property_id,
            Permissions::MAINTENANCE_MANAGE,
            'Laporan kerusakan baru',
            [
                "{$tenant->name} melaporkan: {$ticket->title}.",
                "Unit: {$tenancy->unit?->name} - {$tenancy->property?->name}.",
                'Tinjau laporan di menu Laporan Kerusakan.',
            ],
            '/manage/laporan-kerusakan',
            'general',
        );

        return back()->with('success', 'Laporan kerusakan berhasil dikirim. Pengelola akan menindaklanjuti laporan Anda.');
    }

    private function tenant(Request $request): Tenant
    {
        $tenant = $request->user()->tenant;

        abort_if($tenant === null, 403, 'Akun Anda belum tertaut ke data penghuni. Hubungi pengelola properti.');

        return $tenant;
    }
}
