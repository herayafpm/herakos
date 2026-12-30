<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyQris;
use App\Services\AccessService;
use App\Services\QrCodeRenderer;
use App\Services\QrisPayloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class QrisController extends Controller
{
    public function __construct(
        private AccessService $access,
        private QrisPayloadService $qris,
        private QrCodeRenderer $renderer,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->isManager(), 403);

        $properties = Property::query()
            ->with('qris')
            ->orderBy('name')
            ->get()
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
                'qris' => $property->qris ? [
                    'merchant_name' => $property->qris->merchant_name,
                    'merchant_city' => $property->qris->merchant_city,
                    'nmid' => $property->qris->nmid,
                    'is_active' => $property->qris->is_active,
                    'verified_at' => $property->qris->verified_at?->format('Y-m-d H:i'),
                    'updated_at' => $property->qris->updated_at?->format('Y-m-d H:i'),
                ] : null,
            ])->all();

        return Inertia::render('Manage/Qris/Index', [
            'properties' => $properties,
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $request->validate([
            'payload' => ['required', 'string', 'max:4000'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'payload.required' => 'Payload QRIS wajib diisi. Unggah gambar QRIS atau tempel payload-nya.',
        ]);

        $payload = str_replace(["\r", "\n", "\t"], '', trim($validated['payload']));

        try {
            $this->qris->validate($payload);
            $info = $this->qris->extractInfo($payload);
        } catch (Throwable $exception) {
            throw ValidationException::withMessages([
                'payload' => $exception->getMessage(),
            ]);
        }

        PropertyQris::query()->updateOrCreate(
            ['property_id' => $property->id],
            [
                'payload' => $payload,
                'merchant_name' => $info['merchant_name'],
                'merchant_city' => $info['merchant_city'],
                'nmid' => $info['nmid'],
                'is_active' => $request->boolean('is_active', true),
                'verified_at' => now(),
                'updated_by' => $request->user()->id,
            ],
        );

        $this->access->logActivity(
            'qris.updated',
            "QRIS statis properti {$property->name} disimpan (merchant: {$info['merchant_name']}).",
            $property->id,
            $property,
            ['merchant_name' => $info['merchant_name'], 'merchant_city' => $info['merchant_city'], 'nmid' => $info['nmid']],
        );

        return back()->with('success', 'QRIS statis berhasil disimpan dan tervalidasi.');
    }

    public function toggle(Request $request, Property $property): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $qris = $property->qris;

        if (! $qris) {
            return back()->with('error', 'Properti ini belum memiliki QRIS.');
        }

        $qris->update(['is_active' => ! $qris->is_active]);

        $this->access->logActivity(
            'qris.toggled',
            'QRIS properti '.$property->name.' '.($qris->is_active ? 'diaktifkan' : 'dinonaktifkan').'.',
            $property->id,
            $property,
            ['is_active' => $qris->is_active],
        );

        return back()->with('success', $qris->is_active ? 'QRIS diaktifkan.' : 'QRIS dinonaktifkan.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $property->qris?->delete();

        $this->access->logActivity('qris.deleted', "QRIS properti {$property->name} dihapus.", $property->id, $property);

        return back()->with('success', 'QRIS properti berhasil dihapus.');
    }

    public function preview(Request $request, Property $property): JsonResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ]);

        $qris = $property->qris;

        if (! $qris) {
            return response()->json(['message' => 'Properti ini belum memiliki QRIS.'], 422);
        }

        try {
            $payload = $this->qris->generateDynamic($qris->payload, (int) $validated['amount']);
            $tags = $this->qris->parse($payload);
        } catch (Throwable $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'image' => $this->renderer->dataUri($payload, 420),
            'merchant_name' => $qris->merchant_name,
            'merchant_city' => $qris->merchant_city,
            'amount' => (int) $validated['amount'],
            'point_of_initiation' => $tags['01'] ?? null,
            'crc' => $tags['63'] ?? null,
        ]);
    }
}
