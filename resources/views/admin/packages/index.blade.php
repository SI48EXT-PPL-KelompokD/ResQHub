@component('layouts.admin')
    <div class="mx-auto max-w-7xl space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold text-brand-700">Modul D · Kebutuhan bantuan</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-ink">Paket Bantuan Standar</h1>
                <p class="mt-1 max-w-2xl text-sm text-ink/70">Susun komposisi bantuan yang bisa dihitung ulang untuk kebutuhan posko.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.needs.index') }}" class="rq-action cursor-pointer rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink/85 shadow-sm transition hover:bg-paper focus:outline-none focus:ring-2 focus:ring-brand-600/20">Kebutuhan posko</a>
                <a href="{{ route('admin.packages.create') }}" class="rq-action cursor-pointer rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600/20">Tambah paket</a>
            </div>
        </div>

        <form method="GET" class="grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-sm md:grid-cols-[1fr_180px_160px_auto]">
            <div>
                <label for="search" class="sr-only">Cari paket</label>
                <input id="search" name="search" value="{{ request('search') }}" placeholder="Cari nama paket..." class="block w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-ink placeholder:text-slate-400 focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
            </div>
            <div>
                <label for="target" class="sr-only">Target paket</label>
                <select id="target" name="target" class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                    <option value="">Semua target</option>
                    @foreach ($targets as $value => $label)
                        <option value="{{ $value }}" @selected(request('target') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="sr-only">Status paket</label>
                <select id="status" name="status" class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-600/20">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="rq-action cursor-pointer rounded-lg bg-ink px-4 py-2.5 text-sm font-semibold text-white hover:bg-ink/85 focus:outline-none focus:ring-2 focus:ring-slate-300">Terapkan</button>
        </form>

        <div class="space-y-3 md:hidden">
            @forelse ($packages as $package)
                <article class="rounded-2xl border border-line bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.packages.show', $package) }}" class="font-semibold leading-snug text-ink hover:text-brand-700">{{ $package->name }}</a>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $package->target_label }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $package->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-line/60 text-ink/70' }}">{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    @if ($package->description)<p class="mt-2 text-xs leading-5 text-slate-500">{{ $package->description }}</p>@endif
                    <ul class="mt-3 space-y-1 rounded-xl bg-paper p-3 text-xs leading-5 text-ink/80">
                        @foreach ($package->packageItems as $packageItem)
                            <li class="flex justify-between gap-3"><span>{{ $packageItem->item?->name ?? 'Barang tidak tersedia' }}</span><span class="shrink-0 font-semibold">× {{ $packageItem->quantity }}</span></li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-xs text-slate-500">Riwayat salur: <span class="font-semibold text-ink/85">{{ $package->distributions_count }} kali</span></p>
                    <div class="mt-3 flex flex-wrap gap-2 border-t border-line/60 pt-3">
                        <a href="{{ route('admin.packages.show', $package) }}" class="rq-action inline-flex min-h-10 items-center rounded-lg bg-brand-50 px-4 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">Hitung</a>
                        <a href="{{ route('admin.packages.edit', $package) }}" class="rq-action inline-flex min-h-10 items-center rounded-lg bg-line/60 px-4 text-xs font-semibold text-ink/85 transition hover:bg-line">Edit</a>
                        @if ($package->is_active)
                            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('{{ $package->distributions_count > 0 ? 'Paket sudah pernah disalurkan dan akan dinonaktifkan. Lanjutkan?' : 'Hapus paket ini?' }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rq-action inline-flex min-h-10 cursor-pointer items-center rounded-lg bg-rose-50 px-4 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">{{ $package->distributions_count > 0 ? 'Nonaktifkan' : 'Hapus' }}</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-line bg-white p-6 text-center"><p class="font-semibold text-ink/85">Belum ada paket bantuan</p><p class="mt-1 text-sm text-slate-500">Tambahkan paket pertama dengan minimal satu barang dan jumlahnya.</p></div>
            @endforelse
        </div>
        <div class="hidden overflow-x-auto rounded-2xl border border-line bg-white shadow-sm md:block">
            <table class="w-full min-w-[760px] text-left text-sm">
                <caption class="sr-only">Daftar paket bantuan standar</caption>
                <thead class="bg-paper text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3">Nama paket</th>
                        <th scope="col" class="px-5 py-3">Target</th>
                        <th scope="col" class="px-5 py-3">Komposisi</th>
                        <th scope="col" class="px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Riwayat salur</th>
                        <th scope="col" class="px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($packages as $package)
                        <tr class="align-top hover:bg-paper/70">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.packages.show', $package) }}" class="font-semibold text-ink hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-600/20">{{ $package->name }}</a>
                                @if ($package->description)<p class="mt-1 max-w-xs text-xs leading-5 text-slate-500">{{ $package->description }}</p>@endif
                            </td>
                            <td class="px-5 py-4 text-ink/85">{{ $package->target_label }}</td>
                            <td class="px-5 py-4 text-xs leading-6 text-ink/70">
                                <ul class="w-56 space-y-1">
                                    @foreach ($package->packageItems as $packageItem)
                                        <li class="flex justify-between gap-3"><span>{{ $packageItem->item?->name ?? 'Barang tidak tersedia' }}</span><span class="shrink-0 whitespace-nowrap font-semibold">× {{ $packageItem->quantity }}</span></li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $package->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-line/60 text-ink/70' }}">{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="px-5 py-4 text-ink/85">{{ $package->distributions_count }} kali</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-x-3 gap-y-2">
                                    <a href="{{ route('admin.packages.show', $package) }}" class="rq-action inline-flex items-center rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100 focus:outline-none focus:ring-2 focus:ring-brand-600/20">Hitung</a>
                                    <a href="{{ route('admin.packages.edit', $package) }}" class="rq-action inline-flex items-center rounded-lg bg-line/60 px-3 py-1.5 text-xs font-semibold text-ink/85 transition hover:bg-line focus:outline-none focus:ring-2 focus:ring-slate-200">Edit</a>
                                    @if ($package->is_active)
                                        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('{{ $package->distributions_count > 0 ? 'Paket sudah pernah disalurkan dan akan dinonaktifkan. Lanjutkan?' : 'Hapus paket ini?' }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rq-action inline-flex cursor-pointer items-center rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100 focus:outline-none focus:ring-2 focus:ring-rose-200">{{ $package->distributions_count > 0 ? 'Nonaktifkan' : 'Hapus' }}</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center"><p class="font-semibold text-ink/85">Belum ada paket bantuan</p><p class="mt-1 text-sm text-slate-500">Tambahkan paket pertama dengan minimal satu barang dan jumlahnya.</p><a href="{{ route('admin.packages.create') }}" class="mt-4 inline-block font-semibold text-brand-700 hover:text-brand-700">Tambah paket</a></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div>{{ $packages->links() }}</div>
    </div>
@endcomponent
