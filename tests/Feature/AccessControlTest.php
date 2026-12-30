<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\PropertyUser;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_access_every_property_and_has_all_permissions(): void
    {
        $first = Property::factory()->create();
        $second = Property::factory()->create();
        $manager = User::factory()->manager()->create();

        $this->assertTrue($manager->isManager());
        $this->assertFalse($manager->isStaff());
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $manager->accessiblePropertyIds());
        $this->assertTrue($manager->canAccessProperty($first));
        $this->assertSame(Permissions::ALL, $manager->permissionsFor($first));
        $this->assertTrue($manager->hasPermissionOn($second->id, Permissions::PAYMENTS_VERIFY));
        $this->assertTrue($manager->hasPermissionOn($second->id, Permissions::REPORTS_FINANCE));
    }

    public function test_staff_preset_permissions_are_scoped_to_assigned_properties(): void
    {
        $assigned = Property::factory()->create();
        $other = Property::factory()->create();

        $operations = User::factory()->staff()->create();
        PropertyUser::factory()->create([
            'property_id' => $assigned->id,
            'user_id' => $operations->id,
            'preset' => 'operations',
            'status' => 'active',
        ]);

        $this->assertSame([$assigned->id], $operations->accessiblePropertyIds());
        $this->assertTrue($operations->canAccessProperty($assigned));
        $this->assertFalse($operations->canAccessProperty($other));
        $this->assertSame(Permissions::forPreset('operations'), $operations->permissionsFor($assigned));
        $this->assertTrue($operations->hasPermissionOn($assigned, Permissions::UNITS_MANAGE));
        $this->assertTrue($operations->hasPermissionOn($assigned, Permissions::BOOKINGS_MANAGE));
        $this->assertTrue($operations->hasPermissionOn($assigned, Permissions::REPORTS_VIEW));
        $this->assertFalse($operations->hasPermissionOn($assigned, Permissions::PAYMENTS_VERIFY));
        $this->assertFalse($operations->hasPermissionOn($assigned, Permissions::BOOKINGS_VERIFY));
        $this->assertFalse($operations->hasPermissionOn($assigned, Permissions::REPORTS_FINANCE));
        $this->assertFalse($operations->hasPermissionOn($assigned, Permissions::EXPENSES_MANAGE));
        $this->assertSame([], $operations->permissionsFor($other));
        $this->assertFalse($operations->hasPermissionOn($other, Permissions::BOOKINGS_VIEW));
        $this->assertNull($operations->assignmentFor($other));
    }

    public function test_finance_and_property_admin_presets_have_expected_permissions(): void
    {
        $property = Property::factory()->create();

        $finance = User::factory()->staff()->create();
        PropertyUser::factory()->preset('finance')->create([
            'property_id' => $property->id,
            'user_id' => $finance->id,
        ]);

        $this->assertTrue($finance->hasPermissionOn($property, Permissions::PAYMENTS_VERIFY));
        $this->assertTrue($finance->hasPermissionOn($property, Permissions::BOOKINGS_VERIFY));
        $this->assertTrue($finance->hasPermissionOn($property, Permissions::REPORTS_FINANCE));
        $this->assertTrue($finance->hasPermissionOn($property, Permissions::EXPENSES_MANAGE));
        $this->assertFalse($finance->hasPermissionOn($property, Permissions::UNITS_MANAGE));
        $this->assertFalse($finance->hasPermissionOn($property, Permissions::TENANCIES_MANAGE));

        $admin = User::factory()->staff()->create();
        PropertyUser::factory()->preset('property_admin')->create([
            'property_id' => $property->id,
            'user_id' => $admin->id,
        ]);

        $this->assertSame(Permissions::ALL, $admin->permissionsFor($property));
    }

    public function test_granular_permissions_override_the_preset_and_unknown_permissions_are_filtered(): void
    {
        $property = Property::factory()->create();
        $staff = User::factory()->staff()->create();

        PropertyUser::factory()->create([
            'property_id' => $property->id,
            'user_id' => $staff->id,
            'preset' => 'finance',
            'permissions' => [
                Permissions::BOOKINGS_VIEW,
                Permissions::INQUIRIES_MANAGE,
                'unknown.permission',
            ],
            'status' => 'active',
        ]);

        $this->assertSame(
            [Permissions::BOOKINGS_VIEW, Permissions::INQUIRIES_MANAGE],
            $staff->permissionsFor($property),
        );
        $this->assertTrue($staff->hasPermissionOn($property, Permissions::INQUIRIES_MANAGE));
        $this->assertFalse($staff->hasPermissionOn($property, Permissions::PAYMENTS_VERIFY));
        $this->assertFalse($staff->hasPermissionOn($property, Permissions::EXPENSES_MANAGE));
    }

    public function test_invited_or_inactive_staff_do_not_receive_access(): void
    {
        $property = Property::factory()->create();

        $invited = User::factory()->staff()->create();
        PropertyUser::factory()->invited()->create([
            'property_id' => $property->id,
            'user_id' => $invited->id,
            'preset' => 'property_admin',
        ]);

        $this->assertSame([], $invited->accessiblePropertyIds());
        $this->assertSame([], $invited->permissionsFor($property));
        $this->assertFalse($invited->hasPermissionOn($property, Permissions::BOOKINGS_VIEW));

        $inactive = User::factory()->staff()->inactive()->create();
        PropertyUser::factory()->create([
            'property_id' => $property->id,
            'user_id' => $inactive->id,
            'preset' => 'property_admin',
            'status' => 'active',
        ]);

        $this->assertSame([], $inactive->accessiblePropertyIds());
        $this->assertSame([], $inactive->permissionsFor($property));
        $this->assertFalse($inactive->hasPermissionOn($property, Permissions::BOOKINGS_VIEW));
    }

    public function test_guests_and_wrong_roles_are_redirected_from_protected_areas(): void
    {
        $this->get('/manage')->assertRedirect('/masuk');
        $this->get('/portal')->assertRedirect('/masuk');

        $manager = User::factory()->manager()->create();
        $tenant = $this->makePortalTenant();

        $this->actingAs($manager)->get('/portal')->assertRedirect('/manage');
        $this->actingAs($manager)->get('/masuk')->assertRedirect('/manage');
        $this->actingAs($tenant->user)->get('/manage')->assertRedirect('/portal');
        $this->actingAs($tenant->user)->get('/masuk')->assertRedirect('/portal');
        $this->actingAs($tenant->user)->get('/portal')->assertOk();
    }

    public function test_inactive_staff_cannot_open_the_manager_area(): void
    {
        $inactive = User::factory()->staff()->inactive()->create();

        $this->actingAs($inactive)->get('/manage')->assertForbidden();
    }

    public function test_invoice_payment_verification_requires_payments_verify_permission(): void
    {
        $property = Property::factory()->create();
        [$invoice, $payment] = $this->makeInvoiceWithPendingPayment($property);

        $operations = $this->staffOn($property, 'operations');

        $this->actingAs($operations)
            ->post(route('manage.payments.verify', $payment))
            ->assertForbidden();

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);

        $finance = $this->staffOn($property, 'finance');

        $this->actingAs($finance)
            ->from(route('manage.payments.index'))
            ->post(route('manage.payments.verify', $payment))
            ->assertRedirect(route('manage.payments.index'))
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_VERIFIED, $payment->fresh()->status);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame($finance->id, $payment->fresh()->verified_by);
    }

    public function test_booking_dp_can_be_verified_with_bookings_verify_or_payments_verify(): void
    {
        $property = Property::factory()->create();
        $unit = Unit::factory()->create(['property_id' => $property->id]);

        $operations = $this->staffOn($property, 'operations');

        $bookingForOperations = Booking::factory()->waitingVerification()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'start_date' => today()->addDays(4)->toDateString(),
        ]);
        $paymentForOperations = Payment::factory()->forBooking($bookingForOperations)->create();

        $this->actingAs($operations)
            ->post(route('manage.payments.verify', $paymentForOperations))
            ->assertForbidden();

        $this->assertSame(Booking::STATUS_WAITING_VERIFICATION, $bookingForOperations->fresh()->status);

        $finance = $this->staffOn($property, 'finance');
        $bookingForFinance = Booking::factory()->waitingVerification()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'start_date' => today()->addDays(5)->toDateString(),
        ]);
        $paymentForFinance = Payment::factory()->forBooking($bookingForFinance)->create();

        $this->actingAs($finance)
            ->from(route('manage.bookings.index'))
            ->post(route('manage.payments.verify', $paymentForFinance))
            ->assertRedirect(route('manage.bookings.index'))
            ->assertSessionHas('success');

        $this->assertSame(Payment::STATUS_VERIFIED, $paymentForFinance->fresh()->status);
        $this->assertSame(Booking::STATUS_CONFIRMED, $bookingForFinance->fresh()->status);
        $this->assertSame($finance->id, $bookingForFinance->fresh()->verified_by);
    }

    public function test_staff_cannot_verify_payments_for_properties_outside_their_assignment(): void
    {
        $assigned = Property::factory()->create();
        $foreign = Property::factory()->create();

        [$invoice, $payment] = $this->makeInvoiceWithPendingPayment($foreign);
        $finance = $this->staffOn($assigned, 'finance');

        $this->actingAs($finance)
            ->post(route('manage.payments.verify', $payment))
            ->assertForbidden();

        $this->assertSame(Payment::STATUS_PENDING, $payment->fresh()->status);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);

        $this->actingAs($finance)->get(route('manage.payments.proof', $payment))->assertForbidden();
    }

    public function test_owner_only_pages_are_blocked_for_staff_even_with_property_admin_preset(): void
    {
        $property = Property::factory()->create();
        $admin = $this->staffOn($property, 'property_admin');
        $owner = User::factory()->manager()->create();

        foreach (['manage.staff.index', 'manage.settings.index', 'manage.qris.index'] as $routeName) {
            $this->actingAs($admin)->get(route($routeName))->assertRedirect(route('manage.dashboard'));
            $this->actingAs($admin)->getJson(route($routeName))->assertForbidden();
            $this->actingAs($owner)->get(route($routeName))->assertOk();
        }

        $staffCount = User::query()->count();

        $this->actingAs($admin)
            ->postJson(route('manage.staff.store'), [
                'name' => 'Staf Liar',
                'email' => 'liar@example.com',
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->putJson(route('manage.qris.update', $property), ['payload' => 'x'])
            ->assertForbidden();

        $this->assertSame($staffCount, User::query()->count());

        $this->actingAs($admin)->get(route('manage.reports.index'))->assertOk();
    }

    public function test_staff_module_access_follows_permissions(): void
    {
        $property = Property::factory()->create();
        $operations = $this->staffOn($property, 'operations');
        $finance = $this->staffOn($property, 'finance');

        $this->actingAs($operations)->get(route('manage.payments.index'))->assertOk();
        $this->actingAs($operations)->get(route('manage.expenses.index'))->assertForbidden();
        $this->actingAs($operations)->post(route('manage.expenses.store'), [
            'property_id' => $property->id,
            'expense_category_id' => 1,
            'date' => today()->toDateString(),
            'amount' => 10000,
            'description' => 'Coba catat',
        ])->assertForbidden();

        $this->actingAs($finance)->get(route('manage.units.index'))->assertForbidden();
        $this->actingAs($finance)->get(route('manage.expenses.index'))->assertOk();
        $this->actingAs($finance)->get(route('manage.payments.index'))->assertOk();
    }

    private function staffOn(Property $property, string $preset): User
    {
        $staff = User::factory()->staff()->create();
        PropertyUser::factory()->preset($preset)->create([
            'property_id' => $property->id,
            'user_id' => $staff->id,
        ]);

        return $staff;
    }

    /**
     * @return array{0: Invoice, 1: Payment}
     */
    private function makeInvoiceWithPendingPayment(Property $property): array
    {
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        $tenant = Tenant::factory()->create(['property_id' => $property->id]);
        $tenancy = Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);
        $invoice = Invoice::factory()->create([
            'property_id' => $property->id,
            'tenancy_id' => $tenancy->id,
            'amount' => 1500000,
        ]);
        $payment = Payment::factory()->create([
            'property_id' => $property->id,
            'invoice_id' => $invoice->id,
            'amount' => 1500000,
        ]);

        return [$invoice, $payment];
    }

    private function makePortalTenant(): Tenant
    {
        $property = Property::factory()->create();
        $user = User::factory()->tenant()->create();
        $tenant = Tenant::factory()->create([
            'property_id' => $property->id,
            'user_id' => $user->id,
        ]);
        $unit = Unit::factory()->create(['property_id' => $property->id]);
        Tenancy::factory()->create([
            'property_id' => $property->id,
            'unit_id' => $unit->id,
            'tenant_id' => $tenant->id,
        ]);

        return $tenant->load('user');
    }
}
