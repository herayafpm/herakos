<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\View\View;

class PricingController extends Controller
{
    public function index(): View
    {
        $siteName = site_setting('site_name', config('app.name', 'Herakos'));

        return view('public.pricing', [
            'plans' => Organization::PLANS,
            'metaTitle' => 'Harga & Paket Langganan Aplikasi Kos | '.$siteName,
            'metaDescription' => 'Pilih paket Herakos untuk mengelola kos dan kontrakan: mulai Rp 99.000/bulan, gratis uji coba 14 hari. Bandingkan fitur paket Starter, Pro, dan Bisnis.',
            'canonical' => route('public.pricing'),
        ]);
    }
}
