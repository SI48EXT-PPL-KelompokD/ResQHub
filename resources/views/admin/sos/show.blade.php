@component('layouts.admin', ['title' => 'Detail SOS'])
    <div class="mx-auto max-w-3xl space-y-5">
        <a class="rq-link text-sm" href="{{ route('admin.sos.index') }}">Kembali ke daftar SOS</a>
        <header class="flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ $sos->help_type_label }} · SOS #{{ $sos->id }}</h1>
            <x-sos-status :sos="$sos" />
        </header>
        @if (session('success'))
            <p role="status" class="rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</p>
        @endif
        <dl class="grid gap-4 rounded-lg border border-line bg-white p-5 sm:grid-cols-2">
            <div><dt class="rq-label">Pemohon</dt><dd>{{ $sos->requester->name }}</dd></div>
            <div><dt class="rq-label">Waktu permintaan</dt><dd><time class="tabular-nums" datetime="{{ $sos->created_at->toAtomString() }}">{{ $sos->created_at->translatedFormat('j M Y, H:i') }}</time></dd></div>
            <div><dt class="rq-label">Jumlah orang</dt><dd>{{ $sos->people_count }} orang</dd></div>
            <div><dt class="rq-label">Kelompok rentan</dt><dd>{{ $sos->has_vulnerable ? 'Ada' : 'Tidak ada' }}</dd></div>
            <div><dt class="rq-label">Nomor HP</dt><dd>@if ($sos->phone_number)<a class="rq-link" href="tel:{{ $sos->phone_number }}">{{ $sos->phone_number }}</a>@else — @endif</dd></div>
            <div><dt class="rq-label">Kejadian terkait</dt><dd>{{ $sos->disasterEvent?->name ?? 'Belum terkait kejadian' }}</dd></div>
            <div><dt class="rq-label">Lokasi</dt><dd><a class="rq-link" href="https://www.openstreetmap.org/?mlat={{ $sos->lat }}&amp;mlon={{ $sos->lng }}#map=16/{{ $sos->lat }}/{{ $sos->lng }}" target="_blank" rel="noopener noreferrer">{{ $sos->lat }}, {{ $sos->lng }}</a></dd></div>
            @if ($sos->note)
                <div class="sm:col-span-2"><dt class="rq-label">Keterangan</dt><dd class="whitespace-pre-line break-words">{{ $sos->note }}</dd></div>
            @endif
            @if ($sos->isCancelled())
                <div class="sm:col-span-2"><dt class="rq-label">Alasan pembatalan</dt><dd class="break-words">{{ $sos->cancel_reason }}</dd></div>
            @endif
        </dl>
        @can('updateStatus', $sos)
            <section class="space-y-3 rounded-lg border border-line bg-white p-5">
                <h2 class="font-bold text-ink">Tindak lanjut koordinator</h2>
                <form method="POST" action="{{ route('admin.sos.status', $sos) }}" class="flex flex-wrap items-end gap-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="status" class="rq-label">Status penanganan</label>
                        <select name="status" id="status" required class="rq-input">
                            @foreach ($sos->nextStatusesForCoordinator() as $value)
                                <option value="{{ $value }}">{{ \App\Models\SosRequest::statusLabels()[$value] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="rq-btn" type="submit">Perbarui status</button>
                </form>
                @error('status') <p role="alert" class="rq-error">{{ $message }}</p> @enderror
                <a class="rq-link inline-flex min-h-11 items-center" href="{{ route('admin.tasks', ['sos' => $sos->id]) }}">Buat tugas relawan</a>
            </section>
        @endcan
        @can('update', $sos)
            <div x-data class="flex flex-wrap gap-3" @if ($errors->has('cancel_reason')) x-init="$nextTick(() => $refs.cancel.showModal())" @endif>
                <a href="{{ route('admin.sos.edit', $sos) }}" class="rq-btn-outline">Ubah permintaan</a>
                <button type="button" class="rq-btn-outline text-red-700" @click="$refs.cancel.showModal()">Batalkan SOS</button>
                <dialog x-ref="cancel" aria-labelledby="cancel-title" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-lg p-5 text-ink backdrop:bg-black/40">
                    <h2 id="cancel-title" class="text-lg font-bold">Batalkan permintaan SOS?</h2>
                    <p class="mt-2 text-sm">Permintaan akan dikeluarkan dari daftar penanganan koordinator.</p>
                    <form method="POST" action="{{ route('admin.sos.destroy', $sos) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('DELETE')
                        <div>
                            <label class="rq-label" for="cancel_reason">Alasan pembatalan</label>
                            <textarea id="cancel_reason" name="cancel_reason" rows="3" required maxlength="255" class="rq-input h-auto py-2">{{ old('cancel_reason') }}</textarea>
                            @error('cancel_reason') <p role="alert" class="rq-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="flex flex-wrap justify-end gap-2">
                            <button type="button" class="rq-btn-outline" @click="$refs.cancel.close()">Kembali</button>
                            <button type="submit" class="rq-btn bg-red-700 hover:bg-red-800">Ya, batalkan SOS</button>
                        </div>
                    </form>
                </dialog>
            </div>
        @endcan
        @if ($history->isNotEmpty())
            <section>
                <h2 class="font-bold text-ink">Riwayat permintaan</h2>
                <ol class="mt-2 divide-y divide-line">
                    @foreach ($history as $entry)
                        <li class="flex flex-wrap items-baseline justify-between gap-2 py-2 text-sm">
                            <span>{{ match ($entry->action) {
                                'sos_dibuat' => 'Permintaan dikirim',
                                'sos_diubah' => 'Data permintaan diperbarui',
                                'sos_status_diubah' => 'Status menjadi '.(\App\Models\SosRequest::statusLabels()[$entry->changes['to'] ?? ''] ?? 'diperbarui'),
                                'sos_dibatalkan' => 'Permintaan dibatalkan',
                                default => 'Permintaan diperbarui',
                            } }}</span>
                            <time class="tabular-nums text-slate-600" datetime="{{ $entry->created_at->toAtomString() }}">{{ $entry->created_at->translatedFormat('j M Y, H:i') }}</time>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
@endcomponent
