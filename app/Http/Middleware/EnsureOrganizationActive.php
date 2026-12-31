<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOrganizationActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isPlatformAdmin()) {
            return $next($request);
        }

        $organization = $user->organization()->first();

        if (! $organization || $organization->isActive()) {
            return $next($request);
        }

        if ($user->isManager()) {
            if ($request->routeIs('manage.subscription.*')) {
                return $next($request);
            }

            return redirect()
                ->route('manage.subscription.index')
                ->with('error', 'Masa aktif langganan organisasi Anda sudah berakhir atau ditangguhkan. Pilih paket untuk melanjutkan.');
        }

        abort(403, 'Langganan organisasi tidak aktif. Hubungi owner untuk memperpanjang langganan.');
    }
}
