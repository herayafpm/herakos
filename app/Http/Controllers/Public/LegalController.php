<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class LegalController extends Controller
{
    public function privacy(): View
    {
        return view('public.legal.privacy', [
            'metaTitle' => 'Kebijakan Privasi — '.site_setting('site_name', config('app.name')),
            'metaDescription' => 'Kebijakan privasi Herakos: data yang dikumpulkan, tujuan penggunaan, penyimpanan, dan hak penghuni.',
            'updatedAt' => '30 Desember 2026',
        ]);
    }

    public function terms(): View
    {
        return view('public.legal.terms', [
            'metaTitle' => 'Syarat & Ketentuan — '.site_setting('site_name', config('app.name')),
            'metaDescription' => 'Syarat dan ketentuan penggunaan layanan Herakos untuk booking, pembayaran DP, sewa, dan portal penghuni.',
            'updatedAt' => '30 Desember 2026',
        ]);
    }
}
