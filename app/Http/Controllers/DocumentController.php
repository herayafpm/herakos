<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Tenancy;
use App\Services\DocumentPdfService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DocumentController extends Controller
{
    public function __construct(private DocumentPdfService $documents) {}

    public function invoiceManager(Request $request, Invoice $invoice): Response
    {
        $user = $request->user();
        abort_unless($user->canAccessProperty($invoice->property_id), 403);

        $allowed = $user->hasPermissionOn($invoice->property_id, Permissions::INVOICES_MANAGE)
            || $user->hasPermissionOn($invoice->property_id, Permissions::PAYMENTS_VERIFY)
            || $user->hasPermissionOn($invoice->property_id, Permissions::PAYMENTS_RECORD);

        abort_unless($allowed, 403);

        return $this->documents->invoicePdf($invoice);
    }

    public function invoicePortal(Request $request, Invoice $invoice): Response
    {
        $tenant = $request->user()->tenant;
        abort_if($tenant === null, 403);

        $invoice->loadMissing('tenancy');
        abort_unless($invoice->tenancy && $invoice->tenancy->tenant_id === $tenant->id, 404);

        return $this->documents->invoicePdf($invoice);
    }

    public function tenancyManager(Request $request, Tenancy $tenancy): Response
    {
        $user = $request->user();
        abort_unless($user->canAccessProperty($tenancy->property_id), 403);

        $allowed = $user->hasPermissionOn($tenancy->property_id, Permissions::TENANCIES_MANAGE)
            || $user->hasPermissionOn($tenancy->property_id, Permissions::TENANTS_MANAGE)
            || $user->hasPermissionOn($tenancy->property_id, Permissions::INVOICES_MANAGE);

        abort_unless($allowed, 403);

        return $this->documents->tenancyPdf($tenancy);
    }

    public function tenancyPortal(Request $request, Tenancy $tenancy): Response
    {
        $tenant = $request->user()->tenant;
        abort_if($tenant === null, 403);
        abort_unless($tenancy->tenant_id === $tenant->id, 404);

        return $this->documents->tenancyPdf($tenancy);
    }
}
