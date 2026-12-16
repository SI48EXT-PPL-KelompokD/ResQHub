@component('layouts.admin')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold text-ink">Tambah Kebutuhan Bantuan</h1>
            <p class="text-sm text-ink/70">Pilih barang dari katalog dan jelaskan kebutuhan posko yang masih terbuka.</p>
        </div>

        <form method="POST" action="{{ route('admin.needs.store') }}" class="rounded-2xl border border-line bg-white p-6 shadow-sm">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="shelter_id" class="block text-sm font-semibold text-ink/85">Posko</label>
                    <select id="shelter_id" name="shelter_id" required class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                        <option value="">Pilih posko</option>
                        @foreach ($shelters as $shelter)
                            <option value="{{ $shelter->id }}" @selected(old('shelter_id') == $shelter->id)>{{ $shelter->name }} · {{ ucfirst($shelter->status) }}</option>
                        @endforeach
                    </select>
                    @if ($shelters->isEmpty())
                        <p class="text-xs text-amber-700">Belum ada posko aktif yang menjadi tanggung jawab Anda.</p>
                    @endif
                    @error('shelter_id')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5 sm:col-span-2">
                    <label for="item_id" class="block text-sm font-semibold text-ink/85">Barang</label>
                    <select id="item_id" name="item_id" required class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                        <option value="">Pilih barang dari katalog</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>{{ $item->name }} ({{ $item->unit }})</option>
                        @endforeach
                    </select>
                    @error('item_id')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5">
                    <label for="qty_needed" class="block text-sm font-semibold text-ink/85">Jumlah dibutuhkan</label>
                    <input id="qty_needed" type="number" min="1" name="qty_needed" value="{{ old('qty_needed') }}" required class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                    @error('qty_needed')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5">
                    <label for="priority" class="block text-sm font-semibold text-ink/85">Prioritas</label>
                    <select id="priority" name="priority" required class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                        @foreach ($priorities as $value => $label)
                            <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('priority')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5">
                    <label for="deadline" class="block text-sm font-semibold text-ink/85">Batas waktu</label>
                    <input id="deadline" type="date" name="deadline" value="{{ old('deadline') }}" min="{{ now()->toDateString() }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                    <p class="text-xs text-slate-500">Wajib diisi jika prioritas Mendesak.</p>
                    @error('deadline')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <a href="{{ route('admin.needs.index') }}" class="rq-action rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink/85 shadow-sm transition hover:bg-paper">Batal</a>
                <button type="submit" class="rq-action cursor-pointer rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">Simpan kebutuhan</button>
            </div>
        </form>
    </div>
@endcomponent
