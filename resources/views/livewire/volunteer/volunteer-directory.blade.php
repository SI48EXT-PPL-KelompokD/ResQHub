{{-- Daftar relawan untuk koordinator (PBI-19) --}}
<div class="space-y-4">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-[11px] text-slate-400" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="transition hover:text-slate-600">Beranda</a>
        <span>/</span>
        <span class="font-medium text-slate-600">Daftar Relawan</span>
    </nav>

    {{-- Judul halaman --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-[3px] bg-blue-100 px-2 py-0.5 font-mono text-[10px] font-bold uppercase tracking-wider text-blue-800">PBI-19</span>
                <span class="text-[11px] text-slate-400">Manajemen Relawan</span>
            </div>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-900">Daftar Relawan</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Cari relawan dan tenaga kesehatan berdasarkan keahlian serta wilayah domisili sebelum mengirim penawaran tugas.
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-2 text-[11px]">
            <span class="rounded-[4px] border border-slate-200 bg-white px-2.5 py-1 text-slate-600">
                Total <span class="font-semibold text-slate-900">{{ $summary['total'] }}</span>
            </span>
            <span class="rounded-[4px] border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-emerald-700">
                Siap <span class="font-semibold">{{ $summary['ready'] }}</span>
            </span>
            <span class="rounded-[4px] border border-blue-200 bg-blue-50 px-2.5 py-1 text-blue-700">
                Bertugas <span class="font-semibold">{{ $summary['assigned'] }}</span>
            </span>
        </div>
    </div>

    {{-- Filter --}}
    <div class="rounded-[6px] border border-slate-200 bg-white p-3">
        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
            <label class="block">
                <span class="mb-1 block text-[10px] font-medium uppercase tracking-wide text-slate-400">Keahlian</span>
                <select wire:model.live="skillFilter"
                        class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none">
                    <option value="">Semua keahlian</option>
                    @foreach ($skills as $skill)
                        <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block text-[10px] font-medium uppercase tracking-wide text-slate-400">Wilayah</span>
                <select wire:model.live="regencyFilter"
                        class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none">
                    <option value="">Semua wilayah</option>
                    @foreach ($regencyOptions as $regency)
                        <option value="{{ $regency }}">{{ $regency }}</option>
                    @endforeach
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block text-[10px] font-medium uppercase tracking-wide text-slate-400">Kesiapan</span>
                <select wire:model.live="availabilityFilter"
                        class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none">
                    <option value="">Semua status</option>
                    <option value="siap">Siap ditugaskan</option>
                    <option value="tidak_siap">Tidak siap</option>
                </select>
            </label>

            <label class="block">
                <span class="mb-1 block text-[10px] font-medium uppercase tracking-wide text-slate-400">Cari nama</span>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nama relawan..."
                       class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 focus:border-blue-500 focus:outline-none">
            </label>
        </div>

        <div class="mt-2 flex items-center justify-between">
            <p class="text-[11px] text-slate-500">
                Menampilkan <span class="font-medium text-slate-700">{{ $profiles->count() }}</span> dari
                <span class="font-medium text-slate-700">{{ $profiles->total() }}</span> relawan
            </p>
            <button type="button" wire:click="resetFilters"
                    class="rounded-[4px] border border-slate-300 bg-white px-2.5 py-1 text-[10px] font-medium text-slate-600 transition hover:bg-slate-50">
                Reset filter
            </button>
        </div>
    </div>

    {{-- Daftar kartu relawan --}}
    @if ($profiles->isEmpty())
        <div class="rounded-[6px] border border-dashed border-slate-300 bg-white px-4 py-10 text-center">
            <p class="text-sm font-medium text-slate-700">Tidak ada relawan yang cocok</p>
            <p class="mt-1 text-xs text-slate-400">Coba ubah filter keahlian atau wilayah.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($profiles as $profile)
                @php
                    $user = $profile->user;
                    $readiness = $profile->readiness_label;
                    $readinessClass = match ($readiness) {
                        'Siap Ditugaskan' => 'bg-emerald-50 text-emerald-700',
                        'Belum Lengkap' => 'bg-amber-50 text-amber-700',
                        default => 'bg-slate-100 text-slate-600',
                    };
                    $regencyLabel = $user?->regency
                        ? str_replace(['Kabupaten ', 'Kota '], ['Kab. ', 'Kota '], $user->regency)
                        : '—';
                @endphp

                <div class="flex flex-col rounded-[6px] border border-slate-200 bg-white p-3.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $user?->name ?? 'Relawan' }}</p>
                            <p class="mt-0.5 text-[10px] uppercase tracking-wide text-slate-400">
                                {{ $user?->role_label ?? 'Relawan' }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-[3px] px-1.5 py-0.5 text-[10px] font-medium {{ $readinessClass }}">
                            {{ $readiness }}
                        </span>
                    </div>

                    <div class="mt-2 flex flex-wrap gap-1">
                        @forelse ($profile->skills as $skill)
                            <span class="inline-flex items-center rounded-[3px] border border-blue-200 bg-blue-50 px-1.5 py-0.5 text-[10px] font-medium text-blue-700">
                                {{ $skill->name }}
                            </span>
                        @empty
                            <span class="text-[10px] text-slate-400">Belum ada keahlian</span>
                        @endforelse
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-slate-100 pt-2.5 text-[10px] text-slate-500">
                        <span class="inline-flex items-center gap-1">
                            <svg class="h-3 w-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            {{ $regencyLabel }}
                        </span>
                        <span>Radius {{ $profile->radius_km }} km</span>
                        @if ($profile->str_number)
                            <span class="text-emerald-600">STR terverifikasi</span>
                        @endif
                        @if ($profile->active_tasks_count > 0)
                            <span class="ml-auto rounded-[3px] bg-blue-50 px-1.5 py-0.5 font-medium text-blue-700">
                                {{ $profile->active_tasks_count }} tugas aktif
                            </span>
                        @else
                            <span class="ml-auto rounded-[3px] bg-slate-100 px-1.5 py-0.5 text-slate-500">Tersedia</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div>
            {{ $profiles->links() }}
        </div>
    @endif
</div>
