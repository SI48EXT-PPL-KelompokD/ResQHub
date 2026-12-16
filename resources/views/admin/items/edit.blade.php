@component('layouts.admin')
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <p class="text-sm font-medium text-brand-600">Katalog Barang Bantuan</p>
            <h1 class="text-2xl font-bold text-ink">Edit Barang</h1>
        </div>

        <form method="POST" action="{{ route('admin.items.update', $item) }}" class="rounded-2xl border border-line bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <div class="space-y-5">
                <div><label for="name" class="block text-sm font-semibold text-ink/85">Nama barang</label><input id="name" name="name" value="{{ old('name', $item->name) }}" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">@error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror</div>
                <div><label for="category" class="block text-sm font-semibold text-ink/85">Kategori</label><select id="category" name="category" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">@foreach(['pangan'=>'Pangan','sandang'=>'Sandang','kebersihan'=>'Kebersihan','obat_obatan'=>'Obat-obatan','perlengkapan_bayi'=>'Perlengkapan bayi','peralatan'=>'Peralatan'] as $value => $label)<option value="{{ $value }}" @selected(old('category', $item->category) === $value)>{{ $label }}</option>@endforeach</select>@error('category')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror</div>
                <div><label for="unit" class="block text-sm font-semibold text-ink/85">Satuan</label>@if($item->stocks()->exists())<input type="hidden" name="unit" value="{{ $item->unit }}">@endif<input id="unit" name="unit" value="{{ old('unit', $item->unit) }}" required @disabled($item->stocks()->exists()) class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 disabled:bg-line/60">@if($item->stocks()->exists())<p class="mt-1 text-xs text-amber-700">Satuan terkunci karena barang sudah memiliki stok.</p>@endif @error('unit')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror</div>
                <div><label for="min_threshold" class="block text-sm font-semibold text-ink/85">Ambang menipis bawaan</label><input id="min_threshold" type="number" min="0" name="min_threshold" value="{{ old('min_threshold', $item->min_threshold) }}" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">@error('min_threshold')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror</div>
            </div>
            <div class="mt-6 flex gap-3"><a href="{{ route('admin.items.index') }}" class="rq-action rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink/85 shadow-sm transition hover:bg-paper">Batal</a><button class="rq-action rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">Simpan perubahan</button></div>
        </form>
    </div>
@endcomponent
