<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function __construct(private AccessService $access) {}

    public function edit(): Response
    {
        $settings = Setting::allValues();

        return Inertia::render('Platform/Settings', [
            'settings' => [
                'site_name' => $settings['site_name'] ?? config('app.name'),
                'site_tagline' => $settings['site_tagline'] ?? 'Kos & kontrakan nyaman, pengelolaan rapi.',
                'site_description' => $settings['site_description'] ?? '',
                'owner_whatsapp' => $settings['owner_whatsapp'] ?? '',
                'site_address' => $settings['site_address'] ?? '',
                'footer_note' => $settings['footer_note'] ?? '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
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

        $this->access->logActivity('settings.updated', 'Pengaturan situs platform diperbarui.', null, null, ['site_name' => $validated['site_name']], $request->user());

        return back()->with('success', 'Pengaturan situs platform berhasil disimpan.');
    }
}
