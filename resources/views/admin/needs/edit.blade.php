@component('layouts.admin')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold text-ink">Edit Kebutuhan Bantuan</h1>
            <p class="text-sm text-ink/70">Jumlah tidak boleh lebih kecil dari komitmen yang sudah dijanjikan atau terpenuhi.</p>
        </div>

        <form method="POST" action="{{ route('admin.needs.update', $aidNeed) }}" class="rounded-2xl border border-line bg-white p-6 shadow-sm">
            @csrf
            @method('PUT')
            <div class="mb-6 grid gap-4 rounded-xl bg-paper p-4 text-sm sm:grid-cols-2">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Posko</span>
                    <p class="mt-1 font-semibold text-ink">{{ $aidNeed->shelter->name }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Barang</span>
                    <p class="mt-1 font-semibold text-ink">{{ $aidNeed->item->name }} ({{ $aidNeed->item->unit }})</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dijanjikan</span>
                    <p class="mt-1 text-ink/85">{{ number_format($aidNeed->qty_pledged) }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terpenuhi</span>
                    <p class="mt-1 text-ink/85">{{ number_format($aidNeed->qty_fulfilled) }}</p>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-1.5">
                    <label for="qty_needed" class="block text-sm font-semibold text-ink/85">Jumlah dibutuhkan</label>
                    <input id="qty_needed" type="number" min="{{ max(1, $aidNeed->qty_pledged + $aidNeed->qty_fulfilled) }}" name="qty_needed" value="{{ old('qty_needed', $aidNeed->qty_needed) }}" required class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                    @error('qty_needed')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5">
                    <label for="priority" class="block text-sm font-semibold text-ink/85">Prioritas</label>
                    <select id="priority" name="priority" required class="block w-full cursor-pointer rounded-lg border border-slate-300 px-3 py-2.5 text-sm text-ink focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                        @foreach ($priorities as $value => $label)
                            <option value="{{ $value }}" @selected(old('priority', $aidNeed->priority) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('priority')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="space-y-1.5">
                    <label for="deadline" class="block text-sm font-semibold text-ink/85">Batas waktu</label>
                    <input id="deadline" type="date" name="deadline" value="{{ old('deadline', $aidNeed->deadline?->format('Y-m-d')) }}" min="{{ now()->toDateString() }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-ink shadow-sm transition focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20">
                    <p class="text-xs text-slate-500">Wajib diisi jika prioritas Mendesak.</p>
                    @error('deadline')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <a href="{{ route('admin.needs.index') }}" class="rq-action rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-ink/85 shadow-sm transition hover:bg-paper">Batal</a>
                <button type="submit" class="rq-action cursor-pointer rounded-lg bg-brand-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">Simpan perubahan</button>
            </div>
        </form>
    </div>
@endcomponent
