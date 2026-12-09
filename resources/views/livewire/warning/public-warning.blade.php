@php $levelTone = $warning->level_tone; @endphp

<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <a href="{{ route('warnings.public') }}" class="text-sm font-semibold text-brand-700 underline underline-offset-2">Semua peringatan aktif</a>

    <header class="mt-4 border-l-4 p-4 sm:p-5 {{ $levelTone[0] }} {{ $levelTone[1] }}">
        <p class="flex flex-wrap items-center gap-2 text-[13px] font-semibold text-slate-700">
            <span class="rounded px-2 py-0.5 text-xs font-bold tracking-wide uppercase {{ $levelTone[2] }}">{{ $warning->level_label }}</span>
            <span>Peringatan dini {{ strtolower($warning->hazard_type_label) }}</span>
        </p>
        <h1 class="mt-2 text-2xl font-extrabold tracking-tight break-words text-ink sm:text-3xl">{{ $warning->title }}</h1>
        <p class="mt-2 text-sm text-slate-700">
            Berlaku {{ $warning->starts_at?->translatedFormat('d M Y H:i') }} sampai {{ $warning->ends_at?->translatedFormat('d M Y H:i') }}
        </p>
    </header>

    <section class="mt-8">
        <h2 class="text-lg font-bold text-ink">Yang harus dilakukan</h2>
        <p class="mt-2 text-base leading-relaxed whitespace-pre-line text-slate-800">{{ $warning->instruction }}</p>
        @if ($warning->disasterEvent)
            <p class="mt-3 text-sm text-slate-600">Kejadian terkait: <span class="font-semibold text-ink">{{ $warning->disasterEvent->name }}</span></p>
        @endif
        <div class="mt-5 flex flex-wrap gap-2">
            <a href="{{ route('public.shelters') }}" class="rq-btn h-12 px-6 text-base">Cari Posko Terdekat</a>
            <a href="tel:112" class="rq-btn-outline h-12 px-6 text-base">Telepon 112</a>
        </div>
    </section>

    <section class="mt-10">
        <h2 class="text-lg font-bold text-ink">Area sasaran</h2>
        @if (! empty($warning->target_regencies))
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($warning->target_regencies as $targetRegency)
                    <li class="rounded-full border border-line bg-paper px-3 py-1 text-sm font-medium text-ink">{{ $targetRegency }}</li>
                @endforeach
            </ul>
        @endif

        @if ($warning->radius_km && $warning->center_lat !== null && $warning->center_lng !== null)
            <p class="mt-3 text-sm text-slate-700">Lingkaran merah menandai radius {{ $warning->radius_km }} km dari titik ancaman.</p>
            <div
                wire:ignore
                class="mt-3 overflow-hidden border border-line bg-paper"
                x-data="{
                    init() { this.draw(); },
                    draw() {
                        const container = this.$refs.areaMap;
                        if (! container) { return; }
                        if (typeof L === 'undefined') { setTimeout(() => this.draw(), 200); return; }
                        if (container._leaflet_id) { return; }
                        const center = [{{ $warning->center_lat }}, {{ $warning->center_lng }}];
                        const map = L.map(container, { center: center, zoom: 11, scrollWheelZoom: false });
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);
                        L.marker(center, { title: 'Titik ancaman' }).addTo(map);
                        const circle = L.circle(center, { radius: {{ (int) $warning->radius_km }} * 1000, color: '#b91c1c', fillColor: '#f87171', fillOpacity: 0.2, weight: 2 }).addTo(map);
                        setTimeout(() => { map.invalidateSize(); map.fitBounds(circle.getBounds(), { padding: [20, 20] }); }, 250);
                    },
                }"
            >
                <div x-ref="areaMap" data-testid="peta-area-sasaran" class="w-full" style="height: 340px; min-height: 340px;" role="img" aria-label="Peta area sasaran peringatan"></div>
            </div>
        @elseif (empty($warning->target_regencies))
            <p class="mt-3 text-sm text-slate-600">Area sasaran belum dirinci. Ikuti instruksi di atas bila Anda berada di sekitar lokasi ancaman.</p>
        @endif
    </section>
</div>
