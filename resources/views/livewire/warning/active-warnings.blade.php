<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
    <header>
        <h1 class="text-3xl font-extrabold tracking-tight text-ink">Peringatan Dini Aktif</h1>
        <p class="mt-2 text-[15px] leading-relaxed text-slate-700">
            @if ($regency)
                Peringatan yang sedang berlaku untuk {{ $regency }}, tingkat tertinggi di atas.
            @else
                Peringatan yang sedang berlaku dari Pusdalops, tingkat tertinggi di atas.
            @endif
        </p>
    </header>

    @if ($warnings->isEmpty())
        <div class="mt-8 border border-line bg-paper px-5 py-10 text-center">
            <p class="font-semibold text-ink">Tidak ada peringatan dini yang sedang berlaku.</p>
            <p class="mt-1 text-sm text-slate-600">Tetap pantau halaman ini saat cuaca atau kondisi di sekitar Anda memburuk.</p>
            <a href="{{ route('public.shelters') }}" class="rq-btn-outline mt-5">Lihat Peta Posko</a>
        </div>
    @else
        <ul class="mt-8 space-y-4">
            @foreach ($warnings as $warning)
                @php $levelTone = $warning->level_tone; @endphp
                <li wire:key="warning-{{ $warning->id }}" class="border-l-4 p-4 sm:p-5 {{ $levelTone[0] }} {{ $levelTone[1] }}">
                    <p class="flex flex-wrap items-center gap-2 text-[13px] font-semibold text-slate-700">
                        <span class="rounded px-2 py-0.5 text-xs font-bold tracking-wide uppercase {{ $levelTone[2] }}">{{ $warning->level_label }}</span>
                        <span>{{ $warning->hazard_type_label }}</span>
                        <span class="font-normal text-slate-600">berlaku sampai {{ $warning->ends_at?->translatedFormat('d M Y H:i') }}</span>
                    </p>
                    <h2 class="mt-1.5 text-lg font-extrabold tracking-tight break-words text-ink">
                        <a href="{{ route('warnings.public.show', $warning) }}" class="hover:underline">{{ $warning->title }}</a>
                    </h2>
                    <p class="mt-1 text-[15px] leading-relaxed text-slate-800">{{ \Illuminate\Support\Str::limit($warning->instruction, 240) }}</p>
                    @if (! empty($warning->target_regencies))
                        <p class="mt-1 text-[13px] text-slate-600">Wilayah: {{ implode(', ', $warning->target_regencies) }}</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('warnings.public.show', $warning) }}" class="rq-btn-outline">Lihat Area dan Instruksi</a>
                        <a href="{{ route('public.shelters') }}" class="rq-btn">Cari Posko Terdekat</a>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
