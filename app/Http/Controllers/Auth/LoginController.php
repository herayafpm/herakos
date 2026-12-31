<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    public function show(Request $request): Response|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->route($this->targetFor($request->user()));
        }

        // Kembali ke halaman masuk membatalkan proses verifikasi dua langkah yang tertunda.
        $request->session()->forget(['two_factor_user_id', 'two_factor_remember']);

        return Inertia::render('Auth/Login', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Akun belum aktif. Silakan buka tautan undangan yang dikirim ke email Anda atau hubungi pengelola.',
            ]);
        }

        if ($user->canUseTwoFactor() && $user->hasTwoFactorEnabled()) {
            $request->session()->put([
                'two_factor_user_id' => $user->id,
                'two_factor_remember' => $request->boolean('remember'),
            ]);
            $request->session()->regenerate();

            return redirect()->route('login.two-factor');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended($this->targetFor($user));
    }

    public function showChallenge(Request $request): Response|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login');
        }

        return Inertia::render('Auth/TwoFactorChallenge', [
            'email' => $user->email,
        ]);
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [
            'code.required' => 'Masukkan kode verifikasi dua langkah.',
        ]);

        $user = $this->pendingUser($request);

        if (! $user) {
            return redirect()->route('login')->with('status', 'Sesi verifikasi berakhir. Silakan masuk kembali.');
        }

        if (! $this->twoFactor->verifyLoginCode($user, $validated['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        $remember = (bool) $request->session()->get('two_factor_remember', false);
        $request->session()->forget(['two_factor_user_id', 'two_factor_remember']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended($this->targetFor($user));
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get('two_factor_user_id');

        if (! $userId) {
            return null;
        }

        $user = User::query()->find($userId);

        if (! $user || ! $user->is_active || ! $user->canUseTwoFactor() || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor_user_id', 'two_factor_remember']);

            return null;
        }

        return $user;
    }

    private function targetFor(User $user): string
    {
        if ($user->isPlatformAdmin()) {
            return route('platform.index', absolute: false);
        }

        return $user->isTenant() ? route('portal.dashboard', absolute: false) : route('manage.dashboard', absolute: false);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }
}
