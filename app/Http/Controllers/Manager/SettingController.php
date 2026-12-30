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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:100'],
            'site_tagline' => ['nullable', 'string', 'max:160'],
            'site_description' => ['nullable', 'string', 'max:500'],
            'owner_whatsapp' => ['nullable', 'string', 'max:30'],
            'site_address' => ['nullable', 'string', 'max:255'],
            'footer_note' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, $value !== null ? trim((string) $value) : null);
        }

        $this->access->logActivity('settings.updated', 'Pengaturan situs diperbarui.', null, null, ['site_name' => $validated['site_name']]);

        return back()->with('success', 'Pengaturan situs berhasil disimpan.');
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isManager(), 403);

        $validated = $this->validateBank($request);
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

        $validated = $this->validateBank($request);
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
