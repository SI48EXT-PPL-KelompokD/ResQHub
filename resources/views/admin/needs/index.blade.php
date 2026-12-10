@component('layouts.admin')
    <div class="mx-auto max-w-7xl space-y-6">
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-2xl font-bold text-ink">Kebutuhan Bantuan Posko</h1>
                <p class="max-w-2xl text-sm text-ink/70">Catat kebutuhan nyata posko agar donatur dapat membantu berdasarkan prioritas dan progres pemenuhan.</p>
            </div>
            <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:gap-3">
                <a href="{{ route('needs.public') }}" class="rq-action col-span-2 inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink/85 shadow-sm transition hover:bg-paper sm:col-span-1">Lihat papan publik</a>
                <a href="{{ route('admin.packages.index') }}" class="rq-action inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink/85 shadow-sm transition hover:bg-paper">Paket standar</a>
                <a href="{{ route('admin.needs.create') }}" class="rq-action inline-flex items-center justify-center rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">Tambah kebutuhan</a>
            </div>
        </div>

        <form method="GET" class="grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-sm sm:grid-cols-3">
            <select name="status" class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="priority" class="cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                <option value="">Semua prioritas</option>
                @foreach ($priorities as $value => $label)
                    <option value="{{ $value }}" @selected(request('priority') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="rq-action cursor-pointer rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-ink/85">Terapkan filter</button>
        </form>

        <div class="space-y-3 md:hidden">
            @forelse ($needs as $need)
                @php $progress = $need->progressPercent(); @endphp
                <article class="rounded-2xl border border-line bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold leading-snug text-ink">{{ $need->item->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $need->shelter->name }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $need->priority === 'mendesak' ? 'bg-rose-50 text-rose-700' : ($need->priority === 'tinggi' ? 'bg-amber-50 text-amber-700' : 'bg-line/60 text-ink/70') }}">{{ $priorities[$need->priority] }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-sm">
                        <div class="rounded-xl bg-paper p-3"><p class="text-[11px] text-slate-500">Jumlah</p><p class="mt-0.5 font-semibold text-ink">{{ number_format($need->qty_needed) }} {{ $need->item->unit }}</p></div>
                        <div class="rounded-xl bg-paper p-3"><p class="text-[11px] text-slate-500">Batas waktu</p><p class="mt-0.5 font-semibold text-ink">{{ $need->deadline?->format('d/m/Y') ?? 'Tidak ditentukan' }}</p></div>
                    </div>
                    <div class="mt-3">
                        <div class="mb-1 flex items-center justify-between text-xs text-slate-500">
                            <span>Dijanjikan {{ number_format($need->qty_pledged) }} · Terpenuhi {{ number_format($need->qty_fulfilled) }}</span>
                            <span>{{ $progress['fulfilled'] + $progress['pledged'] }}%</span>
                        </div>
                        <div role="progressbar" aria-label="Progres pemenuhan kebutuhan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['fulfilled'] + $progress['pledged'] }}" class="flex h-2 overflow-hidden rounded-full bg-line">
                            <div class="h-2 bg-brand-600" style="width: {{ $progress['fulfilled'] }}%"></div>
                            <div class="h-2 bg-brand-600/35" style="width: {{ $progress['pledged'] }}%"></div>
                        </div>
                        <p class="mt-1.5 text-xs text-slate-500">{{ $need->status === 'terbuka' ? number_format($need->remainingQuantity()).' tersisa' : 'Ditutup' }}</p>
                    </div>
                    @if ($need->status === 'terbuka')
                        <div class="mt-4 space-y-2 border-t border-line/60 pt-4">
                            <a href="{{ route('admin.needs.edit', $need) }}" class="rq-action inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-brand-50 px-4 text-sm font-semibold text-brand-700 transition hover:bg-brand-100">Edit</a>
                            <form method="POST" action="{{ route('admin.needs.destroy', $need) }}" class="flex flex-col gap-2 sm:flex-row">
                                @csrf
                                @method('DELETE')
                                <input name="close_reason" required maxlength="255" placeholder="Alasan hapus/tutup" class="min-h-10 w-full rounded-lg border border-slate-300 px-3 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                                <button type="submit" class="rq-action inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center rounded-lg bg-rose-50 px-4 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">Hapus/tutup</button>
                            </form>
                        </div>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl border border-line bg-white p-6 text-center text-sm text-slate-500">Belum ada kebutuhan pada posko Anda.</p>
            @endforelse
        </div>
        <div class="hidden max-h-[70vh] overflow-auto rounded-2xl border border-line bg-white shadow-sm md:block">
            <table class="w-full min-w-[860px] text-left text-sm">
                <thead class="sticky top-0 z-10 bg-paper text-xs uppercase text-slate-500">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-3">Posko</th>
                        <th class="whitespace-nowrap px-4 py-3">Barang</th>
                        <th class="whitespace-nowrap px-4 py-3">Jumlah</th>
                        <th class="whitespace-nowrap px-4 py-3">Prioritas</th>
                        <th class="whitespace-nowrap px-4 py-3">Batas waktu</th>
                        <th class="whitespace-nowrap px-4 py-3">Progres</th>
                        <th class="whitespace-nowrap px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($needs as $need)
                        @php
                            $progress = $need->progressPercent();
                        @endphp
                        <tr class="align-top">
                            <td class="px-4 py-5">
                                <p class="font-semibold text-ink">{{ $need->shelter->name }}</p>
                                <p class="mt-1 hidden text-xs text-slate-500 2xl:block">{{ $need->shelter->address }}</p>
                            </td>
                            <td class="px-4 py-5">
                                <p class="font-semibold text-ink">{{ $need->item->name }}</p>
                            </td>
                            <td class="px-4 py-5 text-ink/85">
                                <p>{{ number_format($need->qty_needed) }} {{ $need->item->unit }}</p>
                                <div class="mt-1.5 space-y-0.5 text-xs text-slate-500">
                                    <p class="whitespace-nowrap">Dijanjikan {{ number_format($need->qty_pledged) }}</p>
                                    <p class="whitespace-nowrap">Terpenuhi {{ number_format($need->qty_fulfilled) }}</p>
                                </div>
                            </td>
                            <td class="px-4 py-5">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $need->priority === 'mendesak' ? 'bg-rose-50 text-rose-700' : ($need->priority === 'tinggi' ? 'bg-amber-50 text-amber-700' : 'bg-line/60 text-ink/70') }}">
                                    {{ $priorities[$need->priority] }}
                                </span>
                                <p class="mt-2 text-xs text-slate-500">{{ ucfirst($need->status) }}</p>
                            </td>
                            <td class="px-4 py-5 text-ink/85">{{ $need->deadline?->format('d/m/Y') ?? 'Tidak ditentukan' }}</td>
                            <td class="px-4 py-5">
                                <div class="min-w-32">
                                    <div class="mb-1 flex items-center justify-between text-xs text-slate-500">
                                        <span>{{ $progress['fulfilled'] + $progress['pledged'] }}%</span>
                                        @if ($need->status === 'terbuka')
                                            <span>{{ number_format($need->remainingQuantity()) }} tersisa</span>
                                        @else
                                            <span>Ditutup</span>
                                        @endif
                                    </div>
                                    <div role="progressbar" aria-label="Progres pemenuhan kebutuhan" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['fulfilled'] + $progress['pledged'] }}" class="flex h-2 overflow-hidden rounded-full bg-line">
                                        <div class="h-2 bg-brand-600" style="width: {{ $progress['fulfilled'] }}%"></div>
                                        <div class="h-2 bg-brand-600/35" style="width: {{ $progress['pledged'] }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-5">
                                @if ($need->status === 'terbuka')
                                    <a href="{{ route('admin.needs.edit', $need) }}" class="rq-action inline-flex items-center rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">Edit</a>
                                    <form method="POST" action="{{ route('admin.needs.destroy', $need) }}" class="mt-3 space-y-2">
                                        @csrf
                                        @method('DELETE')
                                        <input name="close_reason" required maxlength="255" placeholder="Alasan hapus/tutup" class="w-40 rounded-lg border border-slate-300 px-2.5 py-2 text-xs focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                                        <button type="submit" class="rq-action inline-flex cursor-pointer items-center rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">Hapus/tutup</button>
                                    </form>
                                @else
                                    <span class="text-xs text-slate-400">Tidak ada aksi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-12 text-center text-slate-500">Belum ada kebutuhan pada posko Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $needs->links() }}</div>
    </div>
@endcomponent
