<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function show(): Response
    {
        return Inertia::render('Auth/Register', [
            'plans' => collect(Organization::PLANS)->map(fn (array $plan, string $key): array => [
                'value' => $key,
                'label' => $plan['label'],
                'price' => $plan['price'],
                'max_properties' => $plan['max_properties'],
                'max_units' => $plan['max_units'],
                'description' => $plan['description'],
            ])->values()->all(),
            'trialDays' => 14,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan' => ['required', Rule::in(array_keys(Organization::PLANS))],
        ], [
            'organization_name.required' => 'Nama bisnis/organisasi wajib diisi.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $slug = $this->uniqueSlug($validated['organization_name']);

            $organization = Organization::create([
                'name' => $validated['organization_name'],
                'slug' => $slug,
                'plan' => $validated['plan'],
                'subscription_status' => Organization::STATUS_TRIAL,
                'trial_ends_at' => now()->addDays(14),
                'subscription_ends_at' => null,
            ]);

            $user = User::create([
                'organization_id' => $organization->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => null,
                'password' => $validated['password'],
                'role' => User::ROLE_MANAGER,
                'is_active' => true,
            ]);

            $organization->update(['owner_user_id' => $user->id]);

            $this->access->logActivity(
                'organization.registered',
                "Organisasi {$organization->name} mendaftar dengan paket uji coba {$organization->planLabel()} selama 14 hari.",
                null,
                $organization,
                ['organization_id' => $organization->id, 'plan' => $organization->plan],
                $user,
            );

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('manage.dashboard')
            ->with('success', 'Selamat datang di Herakos! Masa uji coba 14 hari untuk paket '.($user->organization?->planLabel() ?? '').' sudah aktif.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'organisasi';
        $slug = $base;
        $counter = 2;

        while (Organization::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
