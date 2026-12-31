<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\User;
use App\Services\AccessService;
use App\Services\InvitationService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function __construct(
        private AccessService $access,
        private InvitationService $invitations,
    ) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->isManager(), 403);

        $staff = User::query()
            ->where('organization_id', $request->user()->organization_id)
            ->where('role', User::ROLE_STAFF)
            ->with(['propertyAssignments.property', 'invitations' => fn ($query) => $query->latest()])
            ->orderBy('name')
            ->get();

        return Inertia::render('Manage/Staff/Index', [
            'staff' => $staff->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->format('Y-m-d'),
                'assignments' => $user->propertyAssignments->map(fn (PropertyUser $assignment): array => [
                    'property_id' => $assignment->property_id,
                    'property' => $assignment->property?->name,
                    'preset' => $assignment->preset,
                    'preset_label' => Permissions::PRESETS[$assignment->preset]['label'] ?? $assignment->preset,
                    'permissions' => is_array($assignment->permissions)
                        ? array_values(array_intersect($assignment->permissions, Permissions::ALL))
                        : Permissions::forPreset($assignment->preset),
                    'status' => $assignment->status,
                ])->all(),
                'last_invitation' => ($invite = $user->invitations->first()) ? [
                    'expires_at' => $invite->expires_at->format('Y-m-d H:i'),
                    'accepted_at' => $invite->accepted_at?->format('Y-m-d H:i'),
                ] : null,
            ])->all(),
            'properties' => Property::query()->where('organization_id', $request->user()->organization_id)->orderBy('name')->get(['id', 'name', 'city'])->map(fn (Property $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'city' => $p->city,
            ])->all(),
            'presets' => collect(Permissions::PRESETS)->map(fn (array $preset, string $key): array => [
                'value' => $key,
                'label' => $preset['label'],
                'description' => $preset['description'],
                'permissions' => $preset['permissions'],
            ])->values()->all(),
            'permissionLabels' => Permissions::labels(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $this->validateStaff($request);
        $this->assertAssignments($validated['assignments'] ?? [], $request->user());

        $user = DB::transaction(function () use ($validated, $request): User {
            $user = User::create([
                'organization_id' => $request->user()->organization_id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => str()->random(32),
                'role' => User::ROLE_STAFF,
                'is_active' => false,
            ]);

            $this->syncAssignments($user, $validated['assignments'] ?? [], $request->user()->id, 'invited');

            $this->access->logActivity(
                'staff.created',
                "Staf {$user->name} ({$user->email}) ditambahkan.",
                null,
                $user,
                ['email' => $user->email, 'properties' => array_column($validated['assignments'] ?? [], 'property_id')],
                $request->user(),
            );

            return $user;
        });

        $invitation = $this->invitations->send($user);

        return back()
            ->with('success', 'Staf berhasil ditambahkan. Undangan aktivasi akun telah dibuat.')
            ->with('invite_url', route('invitation.show', ['token' => $invitation->token]));
    }

    public function update(Request $request, User $staff): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);
        abort_unless($staff->isStaff() && (int) $staff->organization_id === (int) $request->user()->organization_id, 404);

        $validated = $this->validateStaff($request, $staff);
        $this->assertAssignments($validated['assignments'] ?? [], $request->user());

        DB::transaction(function () use ($staff, $validated, $request): void {
            $staff->update([
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
            ]);

            $this->syncAssignments(
                $staff,
                $validated['assignments'] ?? [],
                $request->user()->id,
                $staff->is_active ? 'active' : 'invited',
            );

            $this->access->logActivity(
                'staff.updated',
                "Data staf {$staff->name} diperbarui.",
                null,
                $staff,
                ['email' => $staff->email, 'properties' => array_column($validated['assignments'] ?? [], 'property_id')],
                $request->user(),
            );
        });

        return back()->with('success', 'Data staf dan penugasan properti diperbarui.');
    }

    public function destroy(Request $request, User $staff): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);
        abort_unless($staff->isStaff() && (int) $staff->organization_id === (int) $request->user()->organization_id, 404);

        $name = $staff->name;
        $email = $staff->email;
        $staff->delete();

        $this->access->logActivity('staff.deleted', "Staf {$name} ({$email}) dihapus.", null, $staff, ['email' => $email], $request->user());

        return back()->with('success', 'Staf berhasil dihapus.');
    }

    public function resend(Request $request, User $staff): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);
        abort_unless($staff->isStaff() && (int) $staff->organization_id === (int) $request->user()->organization_id, 404);

        if ($staff->is_active) {
            return back()->with('error', 'Akun staf ini sudah aktif.');
        }

        $invitation = $this->invitations->send($staff);

        return back()
            ->with('success', 'Undangan aktivasi dikirim ulang.')
            ->with('invite_url', route('invitation.show', ['token' => $invitation->token]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStaff(Request $request, ?User $existing = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($existing?->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'assignments' => ['required', 'array', 'min:1'],
            'assignments.*.property_id' => ['required', 'integer', 'distinct', 'exists:properties,id'],
            'assignments.*.preset' => ['required', 'in:property_admin,operations,finance'],
            'assignments.*.permissions' => ['nullable', 'array'],
            'assignments.*.permissions.*' => ['string', Rule::in(Permissions::ALL)],
        ], [
            'assignments.required' => 'Pilih minimal satu properti untuk staf ini.',
            'assignments.min' => 'Pilih minimal satu properti untuk staf ini.',
            'assignments.*.property_id.distinct' => 'Properti tidak boleh dipilih lebih dari sekali.',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $assignments
     */
    private function assertAssignments(array $assignments, User $owner): void
    {
        if ($assignments === []) {
            throw ValidationException::withMessages(['assignments' => 'Pilih minimal satu properti untuk staf ini.']);
        }

        $allowed = $owner->accessiblePropertyIds();

        foreach ($assignments as $assignment) {
            if (! in_array((int) $assignment['property_id'], $allowed, true)) {
                throw ValidationException::withMessages(['assignments' => 'Properti yang dipilih tidak tersedia untuk organisasi Anda.']);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $assignments
     */
    private function syncAssignments(User $user, array $assignments, int $invitedBy, string $status): void
    {
        $propertyIds = [];

        foreach ($assignments as $assignment) {
            $propertyIds[] = (int) $assignment['property_id'];
            $preset = $assignment['preset'];
            $permissions = isset($assignment['permissions']) && is_array($assignment['permissions'])
                ? array_values(array_intersect($assignment['permissions'], Permissions::ALL))
                : null;

            PropertyUser::query()->updateOrCreate(
                ['property_id' => (int) $assignment['property_id'], 'user_id' => $user->id],
                [
                    'preset' => $preset,
                    'permissions' => $permissions,
                    'status' => $status,
                    'invited_by' => $invitedBy,
                ],
            );
        }

        PropertyUser::query()
            ->where('user_id', $user->id)
            ->whereNotIn('property_id', $propertyIds)
            ->delete();
    }
}
