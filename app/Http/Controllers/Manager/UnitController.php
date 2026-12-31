<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Unit;
use App\Models\User;
use App\Services\AccessService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = $this->managedPropertyIds($user);

        abort_if($propertyIds === [] && ! $user->isManager(), 403);

        $filterProperty = $request->integer('property_id') ?: null;
        $ids = $filterProperty ? array_values(array_intersect($propertyIds, [$filterProperty])) : $propertyIds;

        $units = Unit::query()
            ->with(['property', 'facilities'])
            ->whereIn('property_id', $ids)
            ->orderBy('property_id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $occupied = Tenancy::query()
            ->with(['tenant', 'unit'])
            ->whereIn('unit_id', $units->pluck('id'))
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query): void {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', today());
            })
            ->get()
            ->keyBy('unit_id');

        $properties = Property::query()
            ->whereIn('id', $propertyIds)
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'city'])
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
            ]);

        return Inertia::render('Manage/Units/Index', [
            'units' => $units->map(function (Unit $unit) use ($occupied, $user): array {
                $tenancy = $occupied->get($unit->id);

                return [
                    'id' => $unit->id,
                    'property_id' => $unit->property_id,
                    'property' => $unit->property?->name,
                    'name' => $unit->name,
                    'rental_type' => $unit->rental_type,
                    'rental_type_label' => $unit->rentalTypeLabel(),
                    'billing_cycle' => $unit->billing_cycle,
                    'billing_cycle_label' => $unit->billingCycleLabel(),
                    'price' => (float) $unit->price,
                    'deposit' => (float) $unit->deposit,
                    'size_sqm' => $unit->size_sqm,
                    'capacity' => $unit->capacity,
                    'description' => $unit->description,
                    'status' => $unit->status,
                    'status_label' => $unit->statusLabel(),
                    'sort_order' => $unit->sort_order,
                    'facilities' => $unit->facilities->pluck('id')->all(),
                    'occupant' => $tenancy?->tenant?->name,
                    'occupied' => $tenancy !== null,
                    'can_edit' => $user->hasPermissionOn($unit->property_id, Permissions::UNITS_MANAGE),
                ];
            })->all(),
            'properties' => $properties,
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name']),
            'filters' => ['property_id' => $filterProperty],
            'canManage' => $ids !== [] && collect($ids)->contains(fn (int $id): bool => $user->hasPermissionOn($id, Permissions::UNITS_MANAGE)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $propertyId = (int) $request->input('property_id');

        $this->access->authorize($request->user(), $propertyId, Permissions::UNITS_MANAGE);

        $organization = $request->user()->organization;

        if ($organization && $organization->properties()->whereKey($propertyId)->exists()) {
            $unitCount = Unit::query()->whereIn('property_id', $organization->properties()->pluck('id'))->count();

            if ($unitCount >= $organization->maxUnits()) {
                throw ValidationException::withMessages([
                    'name' => "Batas paket {$organization->planLabel()} tercapai ({$organization->maxUnits()} unit). Perbarui paket di menu Langganan.",
                ]);
            }
        }

        $validated = $this->validateUnit($request);
        $unit = Unit::create($this->extractData($validated));
        $unit->facilities()->sync($validated['facilities'] ?? []);

        $this->access->logActivity(
            'unit.created',
            "Unit {$unit->name} ditambahkan.",
            $propertyId,
            $unit,
            ['name' => $unit->name, 'price' => (float) $unit->price],
        );

        return back()->with('success', 'Unit berhasil ditambahkan.');
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $this->access->authorize($request->user(), $unit->property_id, Permissions::UNITS_MANAGE);

        $validated = $this->validateUnit($request, $unit);
        $unit->update($this->extractData($validated, false));
        $unit->facilities()->sync($validated['facilities'] ?? []);

        $this->access->logActivity(
            'unit.updated',
            "Unit {$unit->name} diperbarui.",
            $unit->property_id,
            $unit,
            ['name' => $unit->name, 'price' => (float) $unit->price, 'status' => $unit->status],
        );

        return back()->with('success', 'Unit berhasil diperbarui.');
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        $this->access->authorize($request->user(), $unit->property_id, Permissions::UNITS_MANAGE);

        if ($unit->tenancies()->where('status', Tenancy::STATUS_ACTIVE)->exists()) {
            return back()->with('error', 'Unit tidak dapat dihapus karena masih memiliki kontrak aktif.');
        }

        if ($unit->bookings()->holdingSlot()->exists()) {
            return back()->with('error', 'Unit tidak dapat dihapus karena masih memiliki booking aktif.');
        }

        $name = $unit->name;
        $propertyId = $unit->property_id;
        $unit->delete();

        $this->access->logActivity('unit.deleted', "Unit {$name} dihapus.", $propertyId, $unit, ['name' => $name]);

        return back()->with('success', 'Unit berhasil dihapus.');
    }

    /**
     * @return list<int>
     */
    private function managedPropertyIds(User $user): array
    {
        return array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::UNITS_MANAGE),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUnit(Request $request, ?Unit $existing = null): array
    {
        $propertyId = $existing?->property_id ?? (int) $request->input('property_id');

        $validated = $request->validate([
            'property_id' => [$existing ? 'nullable' : 'required', 'integer', 'exists:properties,id'],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('units', 'name')->where('property_id', $propertyId)->ignore($existing?->id),
            ],
            'rental_type' => ['required', 'in:per_kamar,unit_utuh'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'price' => ['required', 'numeric', 'min:1'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'size_sqm' => ['nullable', 'string', 'max:20'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:active,maintenance,inactive'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['integer', 'exists:facilities,id'],
        ], [
            'name.unique' => 'Nama unit sudah dipakai di properti ini.',
        ]);

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractData(array $validated, bool $withProperty = true): array
    {
        $data = [
            'name' => $validated['name'],
            'rental_type' => $validated['rental_type'],
            'billing_cycle' => $validated['billing_cycle'],
            'price' => $validated['price'],
            'deposit' => $validated['deposit'] ?? 0,
            'size_sqm' => $validated['size_sqm'] ?? null,
            'capacity' => (int) $validated['capacity'],
            'description' => $validated['description'] ?? null,
            'status' => $validated['status'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];

        if ($withProperty) {
            $data['property_id'] = (int) $validated['property_id'];
        }

        return $data;
    }
}
