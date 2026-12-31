<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Tenancy;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class DocumentPdfService
{
    public function invoicePdf(Invoice $invoice): Response
    {
        $invoice->loadMissing([
            'property.bankAccounts',
            'tenancy.unit',
            'tenancy.tenant',
            'installments.payments',
            'payments',
        ]);

        $html = view('documents.invoice-pdf', [
            'invoice' => $invoice,
            'siteName' => site_setting('site_name', config('app.name', 'Herakos')),
            'siteAddress' => site_setting('site_address'),
            'siteWhatsapp' => site_setting('owner_whatsapp'),
            'bankAccounts' => $invoice->property?->bankAccounts?->where('is_active', true)->values() ?? collect(),
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->render();

        return $this->render($html, 'tagihan-'.$invoice->invoice_number.'.pdf');
    }

    public function tenancyPdf(Tenancy $tenancy): Response
    {
        $tenancy->loadMissing(['property', 'unit', 'tenant', 'booking', 'depositSettler']);

        $organizationId = $tenancy->property?->organization_id;

        $manager = User::query()
            ->where('role', User::ROLE_MANAGER)
            ->when($organizationId, fn ($query) => $query->where('organization_id', $organizationId))
            ->orderBy('id')
            ->first();

        $html = view('documents.tenancy-contract', [
            'tenancy' => $tenancy,
            'siteName' => site_setting('site_name', config('app.name', 'Herakos')),
            'siteAddress' => site_setting('site_address'),
            'managerName' => $manager?->name ?? 'Pengelola '.site_setting('site_name', config('app.name', 'Herakos')),
            'lateFeeLabel' => $tenancy->property?->lateFeeLabel() ?? 'Tanpa denda',
            'generatedAt' => now()->format('d/m/Y H:i'),
            'today' => today()->translatedFormat('d F Y'),
        ])->render();

        return $this->render($html, 'kontrak-sewa-'.$tenancy->id.'.pdf');
    }

    private function render(string $html, string $filename): Response
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
