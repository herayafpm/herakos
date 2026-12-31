<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Property;
use App\Models\PropertyPhoto;
use App\Models\Tenancy;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PropertyController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::PROPERTIES_UPDATE)
        ));

        abort_if($propertyIds === [] && ! $user->isManager(), 403);

        $properties = Property::query()
            ->whereIn('id', $propertyIds)
            ->withCount('units')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $occupiedByProperty = Tenancy::query()
            ->whereIn('property_id', $propertyIds)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->get(['property_id', 'unit_id'])
            ->unique(fn (Tenancy $tenancy): string => $tenancy->property_id.'-'.$tenancy->unit_id)
            ->countBy('property_id');

        $rows = $properties->map(fn (Property $property): array => [
            'id' => $property->id,
            'name' => $property->name,
            'slug' => $property->slug,
            'type' => $property->type,
            'type_label' => $property->typeLabel(),
            'city' => $property->city,
            'province' => $property->province,
            'address' => $property->address,
            'is_published' => $property->is_published,
            'booking_enabled' => $property->booking_enabled,
            'cover_url' => $property->coverUrl(),
            'units_count' => $property->units_count,
            'occupied_units' => (int) ($occupiedByProperty[$property->id] ?? 0),
            'can_edit' => $user->hasPermissionOn($property->id, Permissions::PROPERTIES_UPDATE),
        ])->all();

        return Inertia::render('Manage/Properties/Index', [
            'properties' => $rows,
            'canCreate' => $user->isManager(),
            'canDelete' => $user->isManager(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->isManager(), 403);

        return Inertia::render('Manage/Properties/Form', [
            'property' => null,
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $this->validateProperty($request);
        $user = $request->user();
        $organization = $user->organization;

        if ($organization && $organization->properties()->count() >= $organization->maxProperties()) {
            throw ValidationException::withMessages([
                'name' => "Batas paket {$organization->planLabel()} tercapai ({$organization->maxProperties()} properti). Perbarui paket di menu Langganan.",
            ]);
        }

        $data = $this->extractData($request, $validated);
        $data['organization_id'] = $user->organization_id;
        $data['slug'] = $this->uniqueSlug($validated['name']);

        if ($request->hasFile('cover')) {
            $data['cover_image'] = $request->file('cover')->store('properties', 'public');
        }

        $property = Property::create($data);
        $property->facilities()->sync($validated['facilities'] ?? []);

        $this->storePhotos($property, $request->file('photos', []));

        $this->access->logActivity(
            'property.created',
            "Properti {$property->name} dibuat.",
            $property,
            $property,
            ['name' => $property->name, 'is_published' => $property->is_published],
        );

        return redirect()
            ->route('manage.properties.edit', $property)
            ->with('success', 'Properti berhasil dibuat.');
    }

    public function edit(Request $request, Property $property): Response
    {
        $this->access->authorize($request->user(), $property, Permissions::PROPERTIES_UPDATE);

        $property->load(['photos', 'facilities']);

        return Inertia::render('Manage/Properties/Form', [
            'property' => [
                'id' => $property->id,
                'name' => $property->name,
                'slug' => $property->slug,
                'type' => $property->type,
                'description' => $property->description,
                'address' => $property->address,
                'city' => $property->city,
                'province' => $property->province,
                'postal_code' => $property->postal_code,
                'latitude' => $property->latitude,
                'longitude' => $property->longitude,
                'whatsapp' => $property->whatsapp,
                'is_published' => $property->is_published,
                'booking_enabled' => $property->booking_enabled,
                'booking_hold_minutes' => $property->booking_hold_minutes,
                'dp_type' => $property->dp_type,
                'dp_value' => (float) $property->dp_value,
                'late_fee_type' => $property->late_fee_type ?? 'none',
                'late_fee_value' => (float) $property->late_fee_value,
                'late_fee_grace_days' => (int) $property->late_fee_grace_days,
                'cover_url' => $property->coverUrl(),
                'facilities' => $property->facilities->pluck('id')->all(),
                'photos' => $property->photos->map(fn (PropertyPhoto $photo): array => [
                    'id' => $photo->id,
                    'url' => $photo->url(),
                    'caption' => $photo->caption,
                ])->all(),
                'public_url' => $property->is_published ? route('public.properties.show', $property->slug) : null,
            ],
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $this->access->authorize($request->user(), $property, Permissions::PROPERTIES_UPDATE);

        $validated = $this->validateProperty($request);
        $data = $this->extractData($request, $validated);

        if ($request->hasFile('cover')) {
            $this->deletePublicFile($property->cover_image);
            $data['cover_image'] = $request->file('cover')->store('properties', 'public');
        }

        $property->update($data);
        $property->facilities()->sync($validated['facilities'] ?? []);

        $this->storePhotos($property, $request->file('photos', []));

        $this->access->logActivity(
            'property.updated',
            "Properti {$property->name} diperbarui.",
            $property,
            $property,
            ['name' => $property->name, 'is_published' => $property->is_published, 'booking_enabled' => $property->booking_enabled],
        );

        return redirect()
            ->route('manage.properties.edit', $property)
            ->with('success', 'Properti berhasil diperbarui.');
    }

    public function destroy(Request $request, Property $property): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);
        abort_unless((int) $property->organization_id === (int) $request->user()->organization_id, 404);

        if ($property->tenancies()->where('status', Tenancy::STATUS_ACTIVE)->exists()) {
            return back()->with('error', 'Properti tidak dapat dihapus karena masih memiliki kontrak aktif.');
        }

        if ($property->bookings()->holdingSlot()->exists()) {
            return back()->with('error', 'Properti tidak dapat dihapus karena masih memiliki booking aktif.');
        }

        foreach ($property->photos as $photo) {
            $this->deletePublicFile($photo->path);
        }

        $this->deletePublicFile($property->cover_image);

        $this->access->logActivity(
            'property.deleted',
            "Properti {$property->name} dihapus.",
            null,
            $property,
            ['name' => $property->name, 'city' => $property->city],
        );

        $property->delete();

        return redirect()
            ->route('manage.properties.index')
            ->with('success', 'Properti berhasil dihapus.');
    }

    public function destroyPhoto(Request $request, Property $property, PropertyPhoto $photo): RedirectResponse
    {
        $this->access->authorize($request->user(), $property, Permissions::PROPERTIES_UPDATE);
        abort_unless($photo->property_id === $property->id, 404);

        $this->deletePublicFile($photo->path);
        $photo->delete();

        $this->access->logActivity(
            'property.photo_deleted',
            "Foto properti {$property->name} dihapus.",
            $property,
            $property,
        );

        return back()->with('success', 'Foto berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProperty(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:kos,kontrakan,campuran'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'province' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'is_published' => ['sometimes', 'boolean'],
            'booking_enabled' => ['sometimes', 'boolean'],
            'booking_hold_minutes' => ['required', 'integer', 'between:5,10080'],
            'dp_type' => ['required', 'in:percent,fixed'],
            'dp_value' => ['required', 'numeric', 'min:1'],
            'late_fee_type' => ['sometimes', 'in:none,fixed,percent'],
            'late_fee_value' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'late_fee_grace_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
            'cover' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'cover.mimes' => 'Sampul harus berupa JPG, PNG, atau WEBP.',
            'photos.*.mimes' => 'Setiap foto harus berupa JPG, PNG, atau WEBP.',
            'cover.max' => 'Ukuran sampul maksimal 4 MB.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 4 MB.',
        ]);

        if ($validated['dp_type'] === 'percent' && (float) $validated['dp_value'] > 100) {
            throw ValidationException::withMessages([
                'dp_value' => 'DP persentase tidak boleh melebihi 100%.',
            ]);
        }

        $lateFeeType = $validated['late_fee_type'] ?? 'none';

        if ($lateFeeType !== 'none') {
            $lateFeeValue = (float) ($validated['late_fee_value'] ?? 0);

            if ($lateFeeValue <= 0) {
                throw ValidationException::withMessages([
                    'late_fee_value' => 'Nominal/persentase denda keterlambatan harus lebih dari 0.',
                ]);
            }

            if ($lateFeeType === 'percent' && $lateFeeValue > 100) {
                throw ValidationException::withMessages([
                    'late_fee_value' => 'Denda persentase tidak boleh melebihi 100%.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractData(Request $request, array $validated): array
    {
        $lateFeeType = $validated['late_fee_type'] ?? 'none';

        return [
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'],
            'city' => $validated['city'],
            'province' => $validated['province'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'whatsapp' => $validated['whatsapp'] ?? null,
            'is_published' => $request->boolean('is_published'),
            'booking_enabled' => $request->boolean('booking_enabled'),
            'booking_hold_minutes' => (int) $validated['booking_hold_minutes'],
            'dp_type' => $validated['dp_type'],
            'dp_value' => $validated['dp_value'],
            'late_fee_type' => $lateFeeType,
            'late_fee_value' => $lateFeeType === 'none' ? 0 : ($validated['late_fee_value'] ?? 0),
            'late_fee_grace_days' => $lateFeeType === 'none' ? 0 : (int) ($validated['late_fee_grace_days'] ?? 0),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    /**
     * @param  array<int, UploadedFile>|UploadedFile|null  $photos
     */
    private function storePhotos(Property $property, array|UploadedFile|null $photos): void
    {
        if (! $photos) {
            return;
        }

        if ($photos instanceof UploadedFile) {
            $photos = [$photos];
        }

        $order = (int) $property->photos()->max('sort_order');

        foreach ($photos as $photo) {
            $property->photos()->create([
                'path' => $photo->store('properties', 'public'),
                'sort_order' => ++$order,
            ]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'properti';
        $slug = $base;
        $counter = 2;

        while (Property::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
