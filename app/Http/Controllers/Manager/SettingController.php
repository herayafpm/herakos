<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Property;
use App\Models\Setting;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()->isManager(), 403);

        $settings = Setting::allValues();

        $properties = Property::query()
            ->where('organization_id', $request->user()->organization_id)
            ->with('bankAccounts')
            ->orderBy('name')
            ->get()
            ->map(fn (Property $property): array => [
                'id' => $property->id,
                'name' => $property->name,
                'city' => $property->city,
                'whatsapp' => $property->whatsapp,
                'bank_accounts' => $property->bankAccounts->map(fn (BankAccount $account): array => [
                    'id' => $account->id,
                    'bank_name' => $account->bank_name,
                    'account_number' => $account->account_number,
                    'account_holder' => $account->account_holder,
                    'is_active' => $account->is_active,
                    'sort_order' => $account->sort_order,
                ])->all(),
            ])->all();

        return Inertia::render('Manage/Settings/Index', [
            'settings' => [
                'site_name' => $settings['site_name'] ?? config('app.name'),
                'site_tagline' => $settings['site_tagline'] ?? 'Kos & kontrakan nyaman, pengelolaan rapi.',
                'site_description' => $settings['site_description'] ?? '',
                'owner_whatsapp' => $settings['owner_whatsapp'] ?? '',
                'site_address' => $settings['site_address'] ?? '',
                'footer_note' => $settings['footer_note'] ?? '',
            ],
            'properties' => $properties,
            'canEditSite' => false,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort(403, 'Pengaturan identitas situs dikelola oleh admin platform.');
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $this->validateBank($request);

        if (! $request->user()->canAccessProperty((int) $validated['property_id'])) {
            abort(403, 'Properti tidak tersedia untuk organisasi Anda.');
        }

        $account = BankAccount::create($this->bankData($request, $validated));

        $this->access->logActivity(
            'bank_account.created',
            "Rekening {$account->bank_name} {$account->account_number} ditambahkan.",
            $account->property_id,
            $account,
        );

        return back()->with('success', 'Rekening bank berhasil ditambahkan.');
    }

    public function updateBankAccount(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        if (! $request->user()->canAccessProperty($bankAccount->property_id)) {
            abort(404);
        }

        $validated = $this->validateBank($request);

        if (! $request->user()->canAccessProperty((int) $validated['property_id'])) {
            abort(403, 'Properti tidak tersedia untuk organisasi Anda.');
        }

        $bankAccount->update($this->bankData($request, $validated));

        $this->access->logActivity(
            'bank_account.updated',
            "Rekening {$bankAccount->bank_name} {$bankAccount->account_number} diperbarui.",
            $bankAccount->property_id,
            $bankAccount,
        );

        return back()->with('success', 'Rekening bank berhasil diperbarui.');
    }

    public function destroyBankAccount(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        if (! $request->user()->canAccessProperty($bankAccount->property_id)) {
            abort(404);
        }

        $label = "{$bankAccount->bank_name} {$bankAccount->account_number}";
        $propertyId = $bankAccount->property_id;
        $bankAccount->delete();

        $this->access->logActivity('bank_account.deleted', "Rekening {$label} dihapus.", $propertyId, $bankAccount);

        return back()->with('success', 'Rekening bank berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBank(Request $request): array
    {
        return $request->validate([
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'bank_name' => ['required', 'string', 'max:80'],
            'account_number' => ['required', 'string', 'max:50'],
            'account_holder' => ['required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function bankData(Request $request, array $validated): array
    {
        return [
            'property_id' => (int) $validated['property_id'],
            'bank_name' => $validated['bank_name'],
            'account_number' => $validated['account_number'],
            'account_holder' => $validated['account_holder'],
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }
}
