<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SessionManagementService;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function __construct(
        private TwoFactorService $twoFactor,
        private SessionManagementService $sessions,
    ) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Profile', [
            'profile' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role_label' => $user->roleLabel(),
            ],
            'pushPreferences' => $user->pushPreferences(),
            'pushCategories' => User::PUSH_CATEGORIES,
            'twoFactor' => $this->twoFactorPayload($request, $user),
            'sessions' => $this->sessions->payload(
                $user,
                $request->session()->getId(),
                $request->ip(),
                $request->userAgent(),
            ),
        ]);
    }

    public function destroySession(Request $request, string $device): RedirectResponse
    {
        abort_unless($this->sessions->enabled(), 404);

        $user = $request->user();
        $currentSessionId = $request->session()->getId();

        if (hash_equals($this->sessions->publicId($currentSessionId), $device)) {
            return back()->with('error', 'Sesi saat ini tidak dapat dikeluarkan dari daftar ini. Gunakan tombol Keluar untuk mengakhiri sesi Anda.');
        }

        $revoked = $this->sessions->revoke($user, $device, $currentSessionId);

        return $revoked
            ? back()->with('success', 'Sesi perangkat berhasil dikeluarkan.')
            : back()->with('error', 'Sesi tidak ditemukan atau sudah berakhir.');
    }

    public function destroyOtherSessions(Request $request): RedirectResponse
    {
        abort_unless($this->sessions->enabled(), 404);

        $count = $this->sessions->revokeOthers($request->user(), $request->session()->getId());

        return $count > 0
            ? back()->with('success', "{$count} sesi perangkat lain berhasil dikeluarkan.")
            : back()->with('error', 'Tidak ada sesi perangkat lain yang aktif.');
    }

    public function startTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        if ($user->hasTwoFactorEnabled()) {
            return back()->with('error', 'Verifikasi dua langkah sudah aktif.');
        }

        if (! $user->hasPendingTwoFactorSetup()) {
            $user->forceFill([
                'two_factor_secret' => $this->twoFactor->generateSecret(),
                'two_factor_recovery_codes' => $this->twoFactor->generateRecoveryCodes(),
                'two_factor_confirmed_at' => null,
                'two_factor_last_step' => null,
            ])->save();
        }

        return back()->with('success', 'Pindai kode QR dengan aplikasi autentikator, lalu masukkan kode 6 digit untuk mengaktifkan.');
    }

    public function confirmTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:12'],
        ], [
            'code.required' => 'Masukkan kode 6 digit dari aplikasi autentikator.',
        ]);

        if (! $this->twoFactor->confirmSetup($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi tidak valid. Periksa waktu di ponsel Anda lalu coba lagi.',
            ]);
        }

        return back()
            ->with('success', 'Verifikasi dua langkah berhasil diaktifkan.')
            ->with('two_factor_recovery_codes', $user->fresh()->two_factor_recovery_codes ?? []);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ], [
            'password.required' => 'Masukkan kata sandi akun Anda.',
            'code.required' => 'Masukkan kode autentikator atau kode pemulihan.',
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kata sandi tidak sesuai.']);
        }

        if (! $this->twoFactor->verifyLoginCode($user, $validated['code'])) {
            throw ValidationException::withMessages(['code' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        return back()->with('success', 'Verifikasi dua langkah telah dinonaktifkan.');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canUseTwoFactor(), 403);

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Masukkan kata sandi akun Anda.',
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => 'Kata sandi tidak sesuai.']);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return back()->with('error', 'Verifikasi dua langkah belum aktif.');
        }

        $codes = $this->twoFactor->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return back()
            ->with('success', 'Kode pemulihan baru berhasil dibuat. Kode lama tidak berlaku lagi.')
            ->with('two_factor_recovery_codes', $codes);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function twoFactorPayload(Request $request, User $user): ?array
    {
        if (! $user->canUseTwoFactor()) {
            return null;
        }

        $enabled = $user->hasTwoFactorEnabled();
        $pending = $user->hasPendingTwoFactorSetup();
        $secret = $pending ? (string) $user->two_factor_secret : null;

        return [
            'enabled' => $enabled,
            'pending' => $pending,
            'secret' => $secret,
            'otpauth_uri' => $secret ? $this->twoFactor->otpauthUrl($user, $secret) : null,
            'qr_data_uri' => $secret ? $this->twoFactor->qrDataUri($user, $secret) : null,
            'recovery_codes_remaining' => $enabled && is_array($user->two_factor_recovery_codes)
                ? count($user->two_factor_recovery_codes)
                : 0,
            'recovery_codes' => $request->session()->get('two_factor_recovery_codes'),
        ];
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'preferences' => ['required', 'array'],
            'preferences.*' => ['boolean'],
        ]);

        $submitted = array_map(fn ($value): bool => (bool) $value, $validated['preferences']);
        $preferences = array_merge($user->pushPreferences(), array_intersect_key($submitted, User::PUSH_CATEGORIES));

        $user->forceFill(['notification_preferences' => $preferences])->save();

        return back()->with('success', 'Preferensi notifikasi push berhasil diperbarui.');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;

        $passwordChanged = ! empty($validated['password']);

        if ($passwordChanged) {
            $user->password = $validated['password'];
        }

        $user->save();

        if ($passwordChanged && $this->sessions->enabled()) {
            $revoked = $this->sessions->revokeOthers($user, $request->session()->getId());

            return back()->with(
                'success',
                'Profil berhasil diperbarui.'.($revoked > 0 ? " {$revoked} sesi perangkat lain dikeluarkan karena perubahan kata sandi." : ''),
            );
        }

        return back()->with('success', 'Profil berhasil diperbarui.');
    }
}
