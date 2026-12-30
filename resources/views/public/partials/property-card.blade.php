@php
    $card = $card ?? $property;
    $typeColors = [
        'kos' => 'bg-emerald-50 text-emerald-700',
        'kontrakan' => 'bg-teal-50 text-teal-700',
        'campuran' => 'bg-sky-50 text-sky-700',
    ];
@endphp
<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
    <a href="{{ route('public.properties.show', $card['slug']) }}" class="relative block aspect-[16/10] overflow-hidden bg-gradient-to-br from-emerald-100 via-teal-50 to-emerald-50">
        @if (! empty($card['cover_url']))
            <img src="{{ $card['cover_url'] }}" alt="{{ $card['name'] }}" loading="lazy" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]">
        @else
            <div class="flex h-full w-full flex-col items-center justify-center text-emerald-700/60">
                <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-5h6v5M9 10h.01M15 10h.01M9 13h.01M15 13h.01"/></svg>
                <span class="mt-2 text-xs font-semibold tracking-wide uppercase">{{ $card['type_label'] }}</span>
            </div>
        @endif
        <span class="absolute top-3 left-3 rounded-full px-2.5 py-1 text-xs font-semibold {{ $typeColors[$card['type']] ?? 'bg-slate-100 text-slate-700' }}">{{ $card['type_label'] }}</span>
        @if (($card['units_count'] ?? 0) > 0)
            <span class="absolute top-3 right-3 rounded-full bg-slate-900/75 px-2.5 py-1 text-xs font-semibold text-white">{{ $card['units_count'] }} unit</span>
        @endif
    </a>
    <div class="flex flex-1 flex-col p-5">
        <h3 class="text-base font-bold text-slate-900 group-hover:text-emerald-700">
            <a href="{{ route('public.properties.show', $card['slug']) }}">{{ $card['name'] }}</a>
        </h3>
        <p class="mt-1 flex items-center gap-1.5 text-sm text-slate-500">
            <svg class="h-4 w-4 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            {{ $card['city'] }}{{ ! empty($card['province']) ? ', '.$card['province'] : '' }}
        </p>
        @if (! empty($card['excerpt']))
            <p class="mt-2 line-clamp-2 text-sm leading-6 text-slate-500">{{ $card['excerpt'] }}</p>
        @endif
        @if (! empty($card['facilities']))
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($card['facilities'] as $facility)
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">{{ $facility }}</span>
                @endforeach
            </div>
        @endif
        <div class="mt-4 flex items-end justify-between gap-3 border-t border-slate-100 pt-4">
            <div>
                @if ($card['min_price'])
                    <p class="text-[11px] font-medium text-slate-400">Mulai dari</p>
                    <p class="text-base font-extrabold text-slate-900">{{ rupiah($card['min_price']) }}<span class="text-xs font-medium text-slate-500">/{{ strtolower($card['price_cycle'] ?? 'bulan') }}</span></p>
                @else
                    <p class="text-sm font-medium text-slate-400">Harga belum tersedia</p>
                @endif
            </div>
            <a href="{{ route('public.properties.show', $card['slug']) }}" class="inline-flex items-center gap-1 rounded-xl bg-emerald-50 px-3.5 py-2 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                Detail
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>
    </div>
</article>
