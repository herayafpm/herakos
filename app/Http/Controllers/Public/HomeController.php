<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Setting;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $featured = Property::query()
            ->published()
            ->with(['facilities', 'units'])
            ->orderBy('sort_order')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Property $property): array => $property->toPublicCard())
            ->all();

        $cities = Property::query()
            ->published()
            ->select('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->all();

        $stats = [
            'properties' => Property::query()->published()->count(),
            'cities' => count($cities),
        ];

        return view('public.home', [
            'featured' => $featured,
            'cities' => $cities,
            'stats' => $stats,
            'metaTitle' => Setting::get('site_name', config('app.name')).' — '.Setting::get('site_tagline', 'Kos & kontrakan nyaman, pengelolaan rapi.'),
            'metaDescription' => Setting::get('site_description', 'Temukan kos dan kontrakan nyaman dengan informasi harga, fasilitas, dan ketersediaan terbaru.'),
        ]);
    }
}
