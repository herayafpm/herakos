<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Property;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::INQUIRIES_MANAGE),
        ));

        abort_if($propertyIds === [], 403);

        $query = Inquiry::query()
            ->with(['property', 'unit'])
            ->where(function ($inner) use ($propertyIds): void {
                $inner->whereIn('property_id', $propertyIds)->orWhereNull('property_id');
            });

        if ($request->filled('status') && in_array($request->query('status'), ['new', 'contacted', 'closed'], true)) {
            $query->where('status', $request->query('status'));
        }

        $inquiries = $query->latest()->get();

        return Inertia::render('Manage/Inquiries/Index', [
            'inquiries' => $inquiries->map(fn (Inquiry $inquiry): array => [
                'id' => $inquiry->id,
                'property' => $inquiry->property?->name,
                'unit' => $inquiry->unit?->name,
                'name' => $inquiry->name,
                'email' => $inquiry->email,
                'phone' => $inquiry->phone,
                'message' => $inquiry->message,
                'status' => $inquiry->status,
                'status_label' => $inquiry->statusLabel(),
                'created_at' => $inquiry->created_at?->format('Y-m-d H:i'),
                'whatsapp_url' => wa_link($inquiry->phone, "Halo {$inquiry->name}, terima kasih telah menghubungi kami."),
            ])->all(),
            'filters' => ['status' => (string) $request->query('status', '')],
            'properties' => Property::query()->whereIn('id', $propertyIds)->orderBy('name')->get(['id', 'name'])->map(fn (Property $p): array => ['id' => $p->id, 'name' => $p->name])->all(),
        ]);
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $propertyId = $inquiry->property_id;

        if ($propertyId === null) {
            abort_unless($request->user()->isManager(), 403);
        } else {
            abort_unless($request->user()->hasPermissionOn($propertyId, Permissions::INQUIRIES_MANAGE), 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,closed'],
        ]);

        $inquiry->update(['status' => $validated['status']]);

        return back()->with('success', 'Status prospek diperbarui.');
    }

    public function destroy(Request $request, Inquiry $inquiry): RedirectResponse
    {
        if ($inquiry->property_id === null) {
            abort_unless($request->user()->isManager(), 403);
        } else {
            abort_unless($request->user()->hasPermissionOn($inquiry->property_id, Permissions::INQUIRIES_MANAGE), 403);
        }

        $inquiry->delete();

        return back()->with('success', 'Prospek dihapus.');
    }
}
