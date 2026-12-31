<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentPdfTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, property: Property, tenantUser: User, tenancy: Tenancy, invoice: Invoice}
     */
    private function scenario(): array
    {
        $owner = User::factory()->manager()->create();
        $tenantUser = User::factory()->tenant()->create(['email' => 'dokumen@example.com']);
        $property = Property::factory()->create(['name' => 'Kos Melati Jaya']);
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $tenantUser->id,
            'email' => $tenantUser->email,
            'name' => 'Budi Santoso',
            'id_number' => '3374010101010001',
        ]);
        $tenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
            'deposit_amount' => 500000,
        ]);
        $invoice = Invoice::factory()->create([
            'tenancy_id' => $tenancy->id,
            'property_id' => $property->id,
            'amount' => 1500000,
        ]);

        return compact('owner', 'property', 'tenantUser', 'tenancy', 'invoice');
    }

    private function assertPdf($response, string $filename): void
    {
        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('inline; filename="'.$filename.'"', (string) $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_owner_and_finance_staff_can_download_invoice_pdf_but_operations_staff_cannot(): void
    {
        ['owner' => $owner, 'property' => $property, 'invoice' => $invoice] = $this->scenario();

        $this->assertPdf(
            $this->actingAs($owner)->get("/manage/tagihan/{$invoice->id}/pdf"),
            'tagihan-'.$invoice->invoice_number.'.pdf',
        );

        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create(['property_id' => $property->id, 'user_id' => $finance->id]);
        $this->assertPdf(
            $this->actingAs($finance)->get("/manage/tagihan/{$invoice->id}/pdf"),
            'tagihan-'.$invoice->invoice_number.'.pdf',
        );

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create(['property_id' => $property->id, 'user_id' => $operations->id]);
        $this->actingAs($operations)->get("/manage/tagihan/{$invoice->id}/pdf")->assertForbidden();
    }

    public function test_tenant_can_only_download_own_invoice_pdf(): void
    {
        ['tenantUser' => $tenantUser, 'invoice' => $invoice] = $this->scenario();
        $other = User::factory()->tenant()->create();
        Tenant::factory()->create([
            'property_id' => $invoice->property_id,
            'user_id' => $other->id,
            'email' => $other->email,
        ]);

        $this->assertPdf(
            $this->actingAs($tenantUser)->get("/portal/tagihan/{$invoice->id}/pdf"),
            'tagihan-'.$invoice->invoice_number.'.pdf',
        );

        $this->actingAs($other)->get("/portal/tagihan/{$invoice->id}/pdf")->assertNotFound();
    }

    public function test_manager_and_tenant_can_download_contract_pdf_with_access_control(): void
    {
        ['owner' => $owner, 'property' => $property, 'tenantUser' => $tenantUser, 'tenancy' => $tenancy] = $this->scenario();

        $this->assertPdf(
            $this->actingAs($owner)->get("/manage/kontrak/{$tenancy->id}/pdf"),
            'kontrak-sewa-'.$tenancy->id.'.pdf',
        );

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->preset('operations')->create(['property_id' => $property->id, 'user_id' => $operations->id]);
        $this->assertPdf(
            $this->actingAs($operations)->get("/manage/kontrak/{$tenancy->id}/pdf"),
            'kontrak-sewa-'.$tenancy->id.'.pdf',
        );

        $this->assertPdf(
            $this->actingAs($tenantUser)->get("/portal/kontrak/{$tenancy->id}/pdf"),
            'kontrak-sewa-'.$tenancy->id.'.pdf',
        );

        $other = User::factory()->tenant()->create();
        Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $other->id,
            'email' => $other->email,
        ]);

        $this->actingAs($other)->get("/portal/kontrak/{$tenancy->id}/pdf")->assertNotFound();
    }

    public function test_guests_are_redirected_to_login_for_pdf_documents(): void
    {
        ['invoice' => $invoice, 'tenancy' => $tenancy] = $this->scenario();

        $this->get("/manage/tagihan/{$invoice->id}/pdf")->assertRedirect('/masuk');
        $this->get("/manage/kontrak/{$tenancy->id}/pdf")->assertRedirect('/masuk');
        $this->get("/portal/tagihan/{$invoice->id}/pdf")->assertRedirect('/masuk');
        $this->get("/portal/kontrak/{$tenancy->id}/pdf")->assertRedirect('/masuk');
    }

    public function test_tenant_without_linked_tenant_record_gets_forbidden(): void
    {
        ['invoice' => $invoice, 'tenancy' => $tenancy] = $this->scenario();
        $unlinked = User::factory()->tenant()->create();

        $this->actingAs($unlinked)->get("/portal/tagihan/{$invoice->id}/pdf")->assertForbidden();
        $this->actingAs($unlinked)->get("/portal/kontrak/{$tenancy->id}/pdf")->assertForbidden();
    }
}
