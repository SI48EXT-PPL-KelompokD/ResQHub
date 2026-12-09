@props(['warnings'])

{{-- Banner peringatan dini aktif (PBI-02 AC 2). Peringatan tingkat tertinggi ditampilkan paling atas. --}}
@if ($warnings->isNotEmpty())
    @php
        $warning = $warnings->first();
        $levelTone = $warning->level_tone;
    @endphp

    <section {{ $attributes->class(['border-l-4 p-4 sm:p-5', $levelTone[0], $levelTone[1]]) }} role="alert" aria-label="Peringatan dini aktif">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p class="flex flex-wrap items-center gap-2 text-[13px] font-semibold text-slate-700">
                    <span class="rounded px-2 py-0.5 text-xs font-bold tracking-wide uppercase {{ $levelTone[2] }}">{{ $warning->level_label }}</span>
                    <span>Peringatan dini {{ strtolower($warning->hazard_type_label) }}</span>
                    <span class="font-normal text-slate-600">berlaku sampai {{ $warning->ends_at?->translatedFormat('d M Y H:i') }}</span>
                </p>
                <h2 class="mt-1.5 text-lg font-extrabold tracking-tight break-words text-ink">{{ $warning->title }}</h2>
                <p class="mt-1 max-w-3xl text-[15px] leading-relaxed text-slate-800">{{ \Illuminate\Support\Str::limit($warning->instruction, 180) }}</p>
                @if (! empty($warning->target_regencies))
                    <p class="mt-1 text-[13px] text-slate-600">Wilayah: {{ implode(', ', $warning->target_regencies) }}</p>
                @endif
            </div>

            <div class="flex shrink-0 flex-col gap-2 sm:items-end">
                <a href="{{ route('public.shelters') }}" class="rq-btn">Cari Posko Terdekat</a>
                <a href="{{ route('warnings.public.show', $warning) }}" class="rq-btn-outline">Lihat Area dan Instruksi</a>
            </div>
        </div>

        @if ($warnings->count() > 1)
            <p class="mt-3 border-t border-black/10 pt-3 text-sm text-slate-700">
                Ada {{ $warnings->count() - 1 }} peringatan aktif lainnya.
                <a href="{{ route('warnings.public') }}" class="font-semibold text-brand-700 underline underline-offset-2">Lihat semua peringatan</a>
            </p>
        @endif
    </section>
@endif
