@component('layouts.admin')
        <div class="mx-auto max-w-7xl space-y-6">
        @if (session('success'))<div class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700">{{ session('success') }}</div>@endif
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div><h1 class="text-2xl font-bold text-ink">Katalog Barang Bantuan</h1></div>
            <a href="{{ route('admin.items.create') }}" class="rq-action rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">+ Tambah barang</a>
        </div>
        <form method="GET" class="grid gap-3 rounded-2xl border border-line bg-white p-4 shadow-sm md:grid-cols-[1fr_220px_auto]">
            <input name="search" value="{{ request('search') }}" placeholder="Cari nama barang..." class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
            <select name="category" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20"><option value="">Semua kategori</option>@foreach(['pangan'=>'Pangan','sandang'=>'Sandang','kebersihan'=>'Kebersihan','obat_obatan'=>'Obat-obatan','perlengkapan_bayi'=>'Perlengkapan bayi','peralatan'=>'Peralatan'] as $value => $label)<option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>@endforeach</select>
            <button class="rq-action rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-ink/85">Terapkan</button>
        </form>
        <div class="space-y-3 md:hidden">
            @forelse($items as $item)
                <article class="rounded-2xl border border-line bg-white p-4 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold leading-snug text-ink">{{ $item->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ ucwords(str_replace('_', ' ', $item->category)) }} · {{ $item->unit }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-line/60 text-slate-500' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <dl class="mt-3 grid grid-cols-4 gap-2 rounded-xl bg-paper p-3 text-center">
                        <div><dt class="text-[11px] text-slate-500">Ambang</dt><dd class="mt-0.5 text-sm font-semibold text-ink">{{ $item->min_threshold }}</dd></div>
                        <div><dt class="text-[11px] text-slate-500">Posko</dt><dd class="mt-0.5 text-sm font-semibold text-ink">{{ $item->aid_needs_count }}</dd></div>
                        <div><dt class="text-[11px] text-slate-500">Paket</dt><dd class="mt-0.5 text-sm font-semibold text-ink">{{ $item->aid_package_items_count }}</dd></div>
                        <div><dt class="text-[11px] text-slate-500">Stok</dt><dd class="mt-0.5 text-sm font-semibold text-ink">{{ $item->stocks_sum_quantity ?? 0 }}</dd></div>
                    </dl>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ route('admin.items.edit', $item) }}" class="rq-action inline-flex min-h-10 items-center rounded-lg bg-brand-50 px-4 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">Edit</a>
                        @if($item->is_active)
                            <form method="POST" action="{{ route('admin.items.destroy', $item) }}" onsubmit="return confirm('{{ $item->isInUse() ? 'Barang sudah pernah dipakai atau masih memiliki stok di posko, sehingga akan dinonaktifkan (stok tetap tersimpan). Lanjutkan?' : 'Hapus barang ini? Tindakan ini tidak dapat dibatalkan.' }}')">@csrf @method('DELETE')<button class="rq-action inline-flex min-h-10 items-center rounded-lg bg-rose-50 px-4 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">{{ $item->isInUse() ? 'Nonaktifkan' : 'Hapus' }}</button></form>
                        @else
                            <form method="POST" action="{{ route('admin.items.activate', $item) }}" onsubmit="return confirm('Aktifkan kembali barang ini? Barang akan tersedia untuk pilihan baru.')">@csrf @method('PATCH')<button class="rq-action inline-flex min-h-10 items-center rounded-lg bg-emerald-50 px-4 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">Aktifkan kembali</button></form>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-line bg-white p-6 text-center text-sm text-slate-500">Belum ada barang yang sesuai.</p>
            @endforelse
        </div>
        <div class="hidden max-h-[70vh] overflow-auto rounded-2xl border border-line bg-white shadow-sm md:block"><table class="w-full min-w-[900px] text-left text-sm"><thead class="sticky top-0 z-10 bg-paper text-xs uppercase text-slate-500"><tr><th class="whitespace-nowrap px-5 py-3">Nama</th><th class="whitespace-nowrap px-5 py-3">Kategori</th><th class="whitespace-nowrap px-5 py-3">Satuan</th><th class="whitespace-nowrap px-5 py-3">Ambang menipis</th><th class="whitespace-nowrap px-5 py-3">Status</th><th class="whitespace-nowrap px-5 py-3">Pemakaian</th><th class="whitespace-nowrap px-5 py-3">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse($items as $item)<tr><td class="px-5 py-4 font-semibold text-ink">{{ $item->name }}</td><td class="px-5 py-4">{{ ucwords(str_replace('_', ' ', $item->category)) }}</td><td class="px-5 py-4">{{ $item->unit }}</td><td class="px-5 py-4">{{ $item->min_threshold }}</td><td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-line/60 text-slate-500' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td class="px-5 py-4 text-xs text-ink/70"><div>Kebutuhan posko: <b>{{ $item->aid_needs_count }}</b></div><div>Paket: <b>{{ $item->aid_package_items_count }}</b></div><div>Stok: <b>{{ $item->stocks_sum_quantity ?? 0 }}</b></div></td><td class="px-5 py-4"><div class="flex gap-3"><a href="{{ route('admin.items.edit', $item) }}" class="rq-action inline-flex items-center rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 transition hover:bg-brand-100">Edit</a>@if($item->is_active)<form method="POST" action="{{ route('admin.items.destroy', $item) }}" onsubmit="return confirm('{{ $item->isInUse() ? 'Barang sudah pernah dipakai atau masih memiliki stok di posko, sehingga akan dinonaktifkan (stok tetap tersimpan). Lanjutkan?' : 'Hapus barang ini? Tindakan ini tidak dapat dibatalkan.' }}')">@csrf @method('DELETE')<button class="rq-action inline-flex items-center rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">{{ $item->isInUse() ? 'Nonaktifkan' : 'Hapus' }}</button></form>@else<form method="POST" action="{{ route('admin.items.activate', $item) }}" onsubmit="return confirm('Aktifkan kembali barang ini? Barang akan tersedia untuk pilihan baru.')">@csrf @method('PATCH')<button class="rq-action inline-flex items-center rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">Aktifkan kembali</button></form>@endif</div></td></tr>@empty<tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada barang yang sesuai.</td></tr>@endforelse</tbody></table></div>
        <div>{{ $items->links() }}</div>
    </div>
@endcomponent
