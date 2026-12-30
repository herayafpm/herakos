@extends('layouts.public')

@section('content')
<div class="border-b border-slate-100 bg-gradient-to-b from-emerald-50/70 to-white">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        <p class="text-xs font-bold tracking-wider text-emerald-600 uppercase">Katalog properti</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-900">Cari kos &amp; kontrakan</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Temukan hunian yang sesuai dengan lokasi, anggaran, dan kebutuhan Anda. Klik properti untuk melihat unit yang tersedia dan melakukan booking online.</p>
    </div>
</div>

<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
    <form method="GET" action="{{ route('public.properties.index') }}" class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-4">
                <label class="mb-1.5 block text-xs font-semibold text-slate-500">Kata kunci</label>
                <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Nama properti, alamat, kota..." class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>
            <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-500">Jenis</label>
                <select name="type" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">Semua</option>
                    <option value="kos" @selected($filters['type'] === 'kos')>Kos</option>
                    <option value="kontrakan" @selected($filters['type'] === 'kontrakan')>Kontrakan</option>
                    <option value="campuran" @selected($filters['type'] === 'campuran')>Campuran</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="mb-1.5 block text-xs font-semibold text-slate-500">Kota</label>
                <select name="city" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                    <option value="">Semua kota</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="mb-1.5 block text-xs font-semibold text-slate-500">Harga maks.</label>
                <input type="number" name="max_price" value="{{ $filters['max_price'] }}" min="0" step="50000" placeholder="Rp" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
            </div>
            <div class="flex items-end gap-2 md:col-span-1">
                <button type="submit" class="w-full rounded-xl bg-emerald-600 px-3 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">Cari</button>
            </div>
        </div>
        @if ($filters['q'] !== '' || $filters['type'] !== '' || $filters['city'] !== '' || $filters['max_price'] !== '')
            <div class="mt-3">
                <a href="{{ route('public.properties.index') }}" class="text-xs font-semibold text-slate-500 hover:text-emerald-700">Reset filter</a>
            </div>
        @endif
    </form>

    <div class="mt-6 flex items-center justify-between">
        <p class="text-sm text-slate-500">Menampilkan <span class="font-semibold text-slate-800">{{ $properties->total() }}</span> properti</p>
    </div>

    @if ($properties->count() > 0)
        <div class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($properties as $card)
                @include('public.partials.property-card', ['card' => $card])
            @endforeach
        </div>
        <div class="mt-8">
            {{ $properties->links() }}
        </div>
    @else
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <p class="text-base font-semibold text-slate-800">Properti tidak ditemukan</p>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Coba ubah kata kunci, kota, atau rentang harga. Atau hubungi kami melalui WhatsApp untuk rekomendasi lain.</p>
            <a href="{{ route('public.properties.index') }}" class="mt-5 inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">Lihat semua properti</a>
        </div>
    @endif
</div>
@endsection
