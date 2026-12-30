<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function __construct(private InvitationService $invitations) {}

    public function show(string $token): Response
    {
        $invitation = Invitation::query()->where('token', $token)->with('user')->first();

        $valid = $invitation !== null && $invitation->isValid();

        return Inertia::render('Auth/Invitation', [
            'token' => $token,
            'valid' => $valid,
            'email' => $invitation?->user?->email,
            'name' => $invitation?->user?->name,
            'role_label' => $invitation?->user?->roleLabel(),
            'reason' => match (true) {
                $invitation === null => 'Undangan tidak ditemukan.',
                $invitation->isAccepted() => 'Undangan ini sudah digunakan. Silakan masuk jika akun sudah aktif.',
                $invitation->isExpired() => 'Undangan ini sudah kedaluwarsa. Minta pengelola mengirim ulang undangan.',
                default => null,
            },
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = Invitation::query()->where('token', $token)->first();

        if (! $invitation) {
            throw ValidationException::withMessages(['token' => 'Undangan tidak ditemukan.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $this->invitations->accept($invitation, $validated['password']);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($user->isTenant() ? 'portal.dashboard' : 'manage.dashboard')
            ->with('success', 'Akun berhasil diaktifkan. Selamat datang, '.$user->name.'!');
    }
}
