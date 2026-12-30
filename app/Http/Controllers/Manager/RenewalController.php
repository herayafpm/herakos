<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\TenancyRenewal;
use App\Services\AccessService;
use App\Services\RenewalService;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RenewalController extends Controller
{
    public function __construct(
        private AccessService $access,
        private RenewalService $renewals,
    ) {}

    public function approve(Request $request, TenancyRenewal $renewal): RedirectResponse
    {
        $renewal->loadMissing('tenancy');
        $this->access->authorize($request->user(), $renewal->tenancy->property_id, Permissions::TENANCIES_MANAGE);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->renewals->approve($renewal, $request->user(), $validated['review_note'] ?? null);

        return back()->with('success', 'Perpanjangan disetujui. Kontrak diperpanjang dan tagihan periode baru telah dibuat.');
    }

    public function reject(Request $request, TenancyRenewal $renewal): RedirectResponse
    {
        $renewal->loadMissing('tenancy');
        $this->access->authorize($request->user(), $renewal->tenancy->property_id, Permissions::TENANCIES_MANAGE);

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $this->renewals->reject($renewal, $request->user(), $validated['review_note'] ?? null);

        return back()->with('success', 'Pengajuan perpanjangan ditolak dan penghuni telah diberi tahu.');
    }
}
