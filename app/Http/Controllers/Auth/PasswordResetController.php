<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    private const TOKEN_TTL_MINUTES = 60;

    private const GENERIC_STATUS = 'Jika email terdaftar dan aktif, tautan reset kata sandi telah dikirim. Silakan periksa email Anda.';

    public function __construct(private AccessService $access) {}

    public function showRequest(Request $request): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = $this->findUser($validated['email']);

        if (! $user || ! $user->is_active) {
            return back()->with('status', self::GENERIC_STATUS);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => Hash::make($token), 'created_at' => now()],
        );

        $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

        notify_email(
            $user->email,
            'Atur ulang kata sandi '.site_setting('site_name', config('app.name')),
            [
                "Halo {$user->name},",
                'Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.',
                'Klik tombol di bawah untuk membuat kata sandi baru. Tautan berlaku '.self::TOKEN_TTL_MINUTES.' menit dan hanya dapat dipakai sekali.',
                'Abaikan email ini jika Anda tidak meminta reset kata sandi.',
            ],
            $url,
            'Atur ulang kata sandi',
            'account',
        );

        $this->access->logActivity(
            'password.reset_requested',
            "Permintaan reset kata sandi untuk {$user->email}.",
            null,
            $user,
            ['email' => $user->email],
            $user,
        );

        return back()->with('status', self::GENERIC_STATUS);
    }

    public function showReset(Request $request, string $token): Response
    {
        $email = (string) $request->query('email', '');

        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $email,
            'valid' => $this->tokenIsValid($email, $token),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $this->findUser($validated['email']);

        if (! $user || ! $user->is_active || ! $this->tokenIsValid($user->email, $validated['token'])) {
            throw ValidationException::withMessages([
                'token' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        $this->access->logActivity(
            'password.reset_completed',
            "Kata sandi {$user->email} diatur ulang melalui tautan reset.",
            null,
            $user,
            ['email' => $user->email],
            $user,
        );

        return redirect()
            ->route('login')
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }

    private function findUser(string $email): ?User
    {
        $email = Str::lower(trim($email));

        return User::query()->whereRaw('lower(email) = ?', [$email])->first();
    }

    private function tokenIsValid(string $email, string $token): bool
    {
        $email = Str::lower(trim($email));

        if ($email === '' || $token === '') {
            return false;
        }

        $record = DB::table('password_reset_tokens')->whereRaw('lower(email) = ?', [$email])->first();

        if (! $record) {
            return false;
        }

        $fresh = Carbon::parse($record->created_at)->addMinutes(self::TOKEN_TTL_MINUTES)->isFuture();

        return $fresh && Hash::check($token, $record->token);
    }
}
