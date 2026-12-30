<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Setting;
use App\Models\Tenancy;
use App\Models\Unit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'type' => (string) $request->query('type', ''),
            'city' => (string) $request->query('city', ''),
            'max_price' => (string) $request->query('max_price', ''),
        ];

        $query = Property::query()
            ->published()
            ->with(['facilities', 'units'])
            ->withCount('units');

        if ($filters['q'] !== '') {
            $keyword = '%'.$filters['q'].'%';
            $query->where(function ($inner) use ($keyword): void {
                $inner->where('name', 'like', $keyword)
                    ->orWhere('city', 'like', $keyword)
                    ->orWhere('address', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword);
            });
        }

        if (in_array($filters['type'], ['kos', 'kontrakan', 'campuran'], true)) {
            $query->where(function ($inner) use ($filters): void {
                $inner->where('type', $filters['type']);
                if ($filters['type'] !== 'campuran') {
                    $inner->orWhere('type', 'campuran');
                }
            });
        }

        if ($filters['city'] !== '') {
            $query->where('city', $filters['city']);
        }

        if (is_numeric($filters['max_price']) && (float) $filters['max_price'] > 0) {
            $maxPrice = (float) $filters['max_price'];
            $query->whereHas('units', function ($inner) use ($maxPrice): void {
                $inner->where('status', Unit::STATUS_ACTIVE)->where('price', '<=', $maxPrice);
            });
        }

        $properties = $query
            ->orderBy('sort_order')
            ->latest()
            ->paginate(9)
            ->withQueryString()
            ->through(fn (Property $property): array => $property->toPublicCard());

        $cities = Property::query()->published()->select('city')->distinct()->orderBy('city')->pluck('city')->all();

        return view('public.properties.index', [
            'properties' => $properties,
            'cities' => $cities,
            'filters' => $filters,
            'metaTitle' => 'Cari Kos & Kontrakan — '.Setting::get('site_name', config('app.name')),
            'metaDescription' => 'Jelajahi daftar kos dan kontrakan yang tersedia. Filter berdasarkan kota, jenis properti, dan harga.',
        ]);
    }

    public function show(Property $property): View
    {
        abort_unless($property->is_published, 404);

        $property->load(['photos', 'facilities', 'units.facilities', 'bankAccounts']);

        $unitIds = $property->units->pluck('id');
        $activeTenancies = Tenancy::query()
            ->whereIn('unit_id', $unitIds)
            ->where('status', Tenancy::STATUS_ACTIVE)
            ->get()
            ->groupBy('unit_id');

        $units = $property->units->map(function (Unit $unit) use ($activeTenancies, $property): array {
            $tenancies = $activeTenancies->get($unit->id, collect());
            $current = $tenancies->first(fn (Tenancy $tenancy): bool => $tenancy->start_date->lte(today())
                && ($tenancy->end_date === null || $tenancy->end_date->gte(today())));
            $openEnded = $tenancies->contains(fn (Tenancy $tenancy): bool => $tenancy->end_date === null);

            $bookable = $property->booking_enabled
                && $unit->status === Unit::STATUS_ACTIVE
                && ! $openEnded;

            if ($unit->status === Unit::STATUS_MAINTENANCE) {
                $statusLabel = 'Maintenance';
            } elseif ($unit->status === Unit::STATUS_INACTIVE) {
                $statusLabel = 'Nonaktif';
            } elseif ($openEnded) {
                $statusLabel = 'Sedang disewa';
            } elseif ($current) {
                $statusLabel = 'Terisi s.d. '.$current->end_date?->translatedFormat('d M Y');
            } else {
                $statusLabel = 'Tersedia';
            }

            return [
                'id' => $unit->id,
                'name' => $unit->name,
                'rental_type_label' => $unit->rentalTypeLabel(),
                'billing_cycle' => $unit->billing_cycle,
                'billing_cycle_label' => $unit->billingCycleLabel(),
                'price' => (float) $unit->price,
                'deposit' => (float) $unit->deposit,
                'size_sqm' => $unit->size_sqm,
                'capacity' => $unit->capacity,
                'description' => $unit->description,
                'status_label' => $statusLabel,
                'bookable' => $bookable,
                'facilities' => $unit->facilities->pluck('name')->all(),
            ];
        })->values()->all();

        $whatsappPhone = $property->whatsapp ?: Setting::get('owner_whatsapp');
        $whatsappUrl = wa_link(
            $whatsappPhone,
            "Halo, saya tertarik dengan {$property->name} ({$property->typeLabel()}) di {$property->city}. Apakah masih ada unit yang tersedia?"
        );

        $mapsUrl = ($property->latitude && $property->longitude)
            ? 'https://www.google.com/maps?q='.$property->latitude.','.$property->longitude
            : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($property->address.', '.$property->city);

        $bankAccounts = $property->bankAccounts->where('is_active', true)->values()->map(fn ($account): array => [
            'bank_name' => $account->bank_name,
            'account_number' => $account->account_number,
            'account_holder' => $account->account_holder,
        ])->all();

        $dpInfo = $property->dp_type === 'fixed'
            ? 'DP sebesar '.rupiah($property->dp_value).' (mengurangi sewa periode pertama)'
            : 'DP sebesar '.(float) $property->dp_value.'% dari sewa periode pertama (mengurangi tagihan pertama)';

        return view('public.properties.show', [
            'property' => $property,
            'units' => $units,
            'whatsappUrl' => $whatsappUrl,
            'mapsUrl' => $mapsUrl,
            'bankAccounts' => $bankAccounts,
            'dpInfo' => $dpInfo,
            'metaTitle' => $property->name.' — '.$property->typeLabel().' di '.$property->city,
            'metaDescription' => Str::limit(trim(strip_tags((string) $property->description)) ?: $property->name.' di '.$property->city, 155),
            'ogImage' => $property->coverUrl() ?: asset('images/logo/herakos-og.png'),
        ]);
    }
}
