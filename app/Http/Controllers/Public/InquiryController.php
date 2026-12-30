<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Property;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class InquiryController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('website')) {
            return back()->with('success', 'Pesan Anda sudah kami terima.');
        }

        $validated = $request->validate([
            'property_id' => ['nullable', 'integer', 'exists:properties,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $property = isset($validated['property_id']) ? Property::query()->find($validated['property_id']) : null;

        if ($property && ! $property->is_published) {
            abort(404);
        }

        $inquiry = Inquiry::create([
            'property_id' => $property?->id,
            'unit_id' => $validated['unit_id'] ?? null,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'message' => $validated['message'] ?? null,
            'status' => 'new',
        ]);

        $this->access->logActivity(
            'inquiry.created',
            "Prospek baru dari {$inquiry->name} ({$inquiry->phone}).",
            $property?->id,
            $inquiry,
        );

        if ($property) {
            notify_staff(
                $property->id,
                Permissions::INQUIRIES_MANAGE,
                "Pesan baru dari {$inquiry->name}",
                [
                    "{$inquiry->name} ({$inquiry->phone}) mengirim pertanyaan untuk {$property->name}.",
                    $inquiry->message ? Str::limit($inquiry->message, 140) : 'Calon penyewa tertarik dengan properti ini.',
                ],
                '/manage/prospek',
                'inquiry',
            );
        }

        return back()->with('success', 'Terima kasih! Pesan Anda sudah terkirim. Pengelola akan menghubungi Anda melalui WhatsApp atau telepon.');
    }
}
