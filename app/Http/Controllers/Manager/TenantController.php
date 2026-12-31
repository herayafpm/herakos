<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AccessService;
use App\Services\InvitationService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function __construct(
        private AccessService $access,
        private InvitationService $invitations,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $propertyIds = array_values(array_filter(
            $user->accessiblePropertyIds(),
            fn (int $id): bool => $user->hasPermissionOn($id, Permissions::TENANTS_MANAGE)
                || $user->hasPermissionOn($id, Permissions::TENANCIES_MANAGE),
        ));

        abort_if($propertyIds === [] && ! $user->isManager(), 403);

        $tenants = Tenant::query()
            ->with(['property', 'user', 'tenancies' => fn ($query) => $query->where('status', Tenancy::STATUS_ACTIVE)->with(['unit', 'property'])])
            ->where(function ($query) use ($propertyIds): void {
                $query->whereIn('property_id', $propertyIds)
                    ->orWhereHas('tenancies', fn ($inner) => $inner->whereIn('property_id', $propertyIds));
            })
            ->when($request->filled('q'), function ($query) use ($request): void {
                $keyword = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($keyword): void {
                    $inner->where('name', 'like', $keyword)
                        ->orWhere('email', 'like', $keyword)
                        ->orWhere('phone', 'like', $keyword);
                });
            })
            ->orderBy('name')
            ->get();

        $properties = Property::query()->whereIn('id', $propertyIds)->orderBy('name')->get(['id', 'name']);

        return Inertia::render('Manage/Tenants/Index', [
            'tenants' => $tenants->map(function (Tenant $tenant) use ($user): array {
                $tenancy = $tenant->tenancies->first();
                $propId = $tenancy?->property_id ?? $tenant->property_id;

                return [
                    'id' => $tenant->id,
                    'property_id' => $tenant->property_id,
                    'property' => $tenant->property?->name,
                    'name' => $tenant->name,
                    'email' => $tenant->email,
                    'phone' => $tenant->phone,
                    'id_number' => $tenant->id_number,
                    'address' => $tenant->address,
                    'emergency_name' => $tenant->emergency_name,
                    'emergency_phone' => $tenant->emergency_phone,
                    'notes' => $tenant->notes,
                    'has_portal' => $tenant->user_id !== null,
                    'portal_active' => (bool) $tenant->user?->is_active,
                    'portal_email' => $tenant->user?->email,
                    'active_unit' => $tenancy?->unit?->name,
                    'active_property' => $tenancy?->property?->name,
                    'whatsapp_url' => wa_link($tenant->phone, "Halo {$tenant->name}, kami dari pengelola."),
                    'can_edit' => $propId !== null && $user->hasPermissionOn($propId, Permissions::TENANTS_MANAGE),
                ];
            })->all(),
            'properties' => $properties,
            'filters' => ['q' => (string) $request->query('q', '')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $propertyId = (int) $request->input('property_id');

        $this->access->authorize($request->user(), $propertyId, Permissions::TENANTS_MANAGE);

        $validated = $this->validateTenant($request, null);
        $tenant = Tenant::create($this->extractData($validated));

        $this->access->logActivity(
            'tenant.created',
            "Penghuni {$tenant->name} ditambahkan.",
            $propertyId,
            $tenant,
            ['name' => $tenant->name, 'email' => $tenant->email],
        );

        return back()->with('success', 'Penghuni berhasil ditambahkan.');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->access->authorize($request->user(), $tenant->property_id ?? (int) $request->input('property_id'), Permissions::TENANTS_MANAGE);

        $propertyId = (int) $request->input('property_id');
        $this->access->authorize($request->user(), $propertyId, Permissions::TENANTS_MANAGE);

        $validated = $this->validateTenant($request, $tenant);
        $tenant->update($this->extractData($validated));

        $this->access->logActivity(
            'tenant.updated',
            "Penghuni {$tenant->name} diperbarui.",
            $propertyId,
            $tenant,
            ['name' => $tenant->name],
        );

        return back()->with('success', 'Data penghuni berhasil diperbarui.');
    }

    public function destroy(Request $request, Tenant $tenant): RedirectResponse
    {
        $propertyId = $tenant->property_id ?? $tenant->tenancies()->value('property_id');
        abort_if($propertyId === null, 404);

        $this->access->authorize($request->user(), $propertyId, Permissions::TENANTS_MANAGE);

        if ($tenant->tenancies()->where('status', Tenancy::STATUS_ACTIVE)->exists()) {
            return back()->with('error', 'Penghuni tidak dapat dihapus karena masih memiliki kontrak aktif.');
        }

        if ($tenant->invoices()->exists()) {
            return back()->with('error', 'Penghuni tidak dapat dihapus karena memiliki riwayat tagihan. Nonaktifkan akun portalnya bila perlu.');
        }

        $name = $tenant->name;
        $tenant->delete();

        $this->access->logActivity('tenant.deleted', "Penghuni {$name} dihapus.", $propertyId, $tenant, ['name' => $name]);

        return back()->with('success', 'Penghuni berhasil dihapus.');
    }

    public function invitePortal(Request $request, Tenant $tenant): RedirectResponse
    {
        $propertyId = $tenant->property_id ?? $tenant->tenancies()->value('property_id');
        abort_if($propertyId === null, 404);

        $this->access->authorize($request->user(), $propertyId, Permissions::TENANTS_MANAGE);

        if (! $tenant->email) {
            return back()->with('error', 'Lengkapi email penghuni terlebih dahulu untuk mengirim undangan portal.');
        }

        if ($tenant->user_id && $tenant->user) {
            if ($tenant->user->is_active) {
                return back()->with('error', 'Akun portal penghuni ini sudah aktif.');
            }

            $invitation = $this->invitations->send($tenant->user, $propertyId);

            return back()
                ->with('success', 'Undangan portal dikirim ulang.')
                ->with('invite_url', route('invitation.show', ['token' => $invitation->token]));
        }

        $existingUser = User::query()->whereRaw('LOWER(email) = ?', [strtolower($tenant->email)])->first();
        $organizationId = Property::query()->whereKey($propertyId)->value('organization_id');

        if ($existingUser) {
            if (! $existingUser->isTenant()) {
                return back()->with('error', 'Email ini sudah terdaftar sebagai pengguna lain (bukan penghuni).');
            }

            if ((int) $existingUser->organization_id !== (int) $organizationId) {
                return back()->with('error', 'Email ini terdaftar pada organisasi lain dan tidak dapat ditautkan ke penghuni ini.');
            }

            if ($existingUser->tenant()->exists()) {
                return back()->with('error', 'Akun portal untuk email ini sudah tertaut ke data penghuni lain.');
            }

            $user = $existingUser;
        } else {
            $user = User::create([
                'organization_id' => $organizationId,
                'name' => $tenant->name,
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'password' => str()->random(32),
                'role' => User::ROLE_TENANT,
                'is_active' => false,
            ]);
        }

        DB::transaction(function () use ($tenant, $user): void {
            $tenant->update(['user_id' => $user->id]);
        });

        $invitation = $this->invitations->send($user, $propertyId);

        return back()
            ->with('success', 'Undangan portal penghuni berhasil dibuat.')
            ->with('invite_url', route('invitation.show', ['token' => $invitation->token]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTenant(Request $request, ?Tenant $existing): array
    {
        return $request->validate([
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('tenants', 'email')->ignore($existing?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'id_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_name' => ['nullable', 'string', 'max:255'],
            'emergency_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'email.unique' => 'Email penghuni sudah terdaftar.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractData(array $validated): array
    {
        return [
            'property_id' => (int) $validated['property_id'],
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'id_number' => $validated['id_number'] ?? null,
            'address' => $validated['address'] ?? null,
            'emergency_name' => $validated['emergency_name'] ?? null,
            'emergency_phone' => $validated['emergency_phone'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];
    }
}
