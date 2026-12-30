<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceTicket;
use App\Models\Property;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceTicketController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::MAINTENANCE_MANAGE),
        ));

        abort_if($propertyIds === [], 403);

        $query = MaintenanceTicket::query()
            ->with(['property', 'unit', 'tenant', 'handler'])
            ->whereIn('property_id', $propertyIds);

        if ($request->filled('property_id')) {
            $query->where('property_id', (int) $request->integer('property_id'));
        }

        $status = (string) $request->query('status', '');

        if (in_array($status, MaintenanceTicket::STATUSES, true)) {
            $query->where('status', $status);
        }

        $tickets = $query->latest()->latest('id')->get();

        $allForSummary = MaintenanceTicket::query()
            ->whereIn('property_id', $propertyIds)
            ->get(['status']);

        return Inertia::render('Manage/Maintenance/Index', [
            'tickets' => $tickets->map(fn (MaintenanceTicket $ticket): array => $this->row($ticket))->all(),
            'summary' => [
                'open' => $allForSummary->where('status', MaintenanceTicket::STATUS_OPEN)->count(),
                'in_progress' => $allForSummary->where('status', MaintenanceTicket::STATUS_IN_PROGRESS)->count(),
                'resolved' => $allForSummary->where('status', MaintenanceTicket::STATUS_RESOLVED)->count(),
                'total' => $allForSummary->count(),
            ],
            'properties' => Property::query()
                ->whereIn('id', $propertyIds)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Property $property): array => ['id' => $property->id, 'name' => $property->name])
                ->all(),
            'filters' => [
                'property_id' => $request->integer('property_id') ?: null,
                'status' => $status,
            ],
        ]);
    }

    public function update(Request $request, MaintenanceTicket $ticket): RedirectResponse
    {
        $this->access->authorize($request->user(), $ticket->property_id, Permissions::MAINTENANCE_MANAGE);

        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', MaintenanceTicket::STATUSES)],
            'review_note' => ['nullable', 'required_if:status,'.MaintenanceTicket::STATUS_REJECTED, 'string', 'max:500'],
        ], [
            'review_note.required_if' => 'Alasan penolakan wajib diisi.',
        ]);

        $previousStatus = $ticket->status;

        $ticket->update([
            'status' => $validated['status'],
            'review_note' => $validated['review_note'] ?? null,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        $ticket->load(['property', 'unit', 'tenant.user']);

        $this->access->logActivity(
            'maintenance.updated',
            "Laporan kerusakan #{$ticket->id} ({$ticket->title}) diubah menjadi {$ticket->statusLabel()}.",
            $ticket->property_id,
            $ticket,
            ['status' => $ticket->status, 'previous_status' => $previousStatus],
            $request->user(),
        );

        if ($previousStatus !== $ticket->status && $ticket->status !== MaintenanceTicket::STATUS_OPEN) {
            $lines = [
                "Laporan kerusakan \"{$ticket->title}\" untuk {$ticket->unit?->name} di {$ticket->property?->name} kini berstatus {$ticket->statusLabel()}.",
            ];

            if ($ticket->review_note) {
                $lines[] = 'Catatan pengelola: '.$ticket->review_note;
            }

            $tenant = $ticket->tenant;

            if ($tenant?->email) {
                notify_email($tenant->email, "Laporan kerusakan: {$ticket->statusLabel()}", $lines, '/portal/laporan', 'Lihat laporan', 'general');
            } elseif ($tenant?->user) {
                notify_database($tenant->user, "Laporan kerusakan: {$ticket->statusLabel()}", $lines, '/portal/laporan', 'general');
            }
        }

        return back()->with('success', 'Status laporan kerusakan berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(MaintenanceTicket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'title' => $ticket->title,
            'description' => $ticket->description,
            'status' => $ticket->status,
            'status_label' => $ticket->statusLabel(),
            'status_color' => $ticket->statusColor(),
            'review_note' => $ticket->review_note,
            'property_id' => $ticket->property_id,
            'property' => $ticket->property?->name,
            'unit' => $ticket->unit?->name,
            'tenant' => $ticket->tenant?->name,
            'tenant_phone' => $ticket->tenant?->phone,
            'handler' => $ticket->handler?->name,
            'handled_at' => $ticket->handled_at?->format('Y-m-d H:i'),
            'photo_url' => $ticket->photo_path ? asset('storage/'.$ticket->photo_path) : null,
            'created_at' => $ticket->created_at?->format('Y-m-d H:i'),
            'created_label' => $ticket->created_at?->diffForHumans(),
        ];
    }
}
