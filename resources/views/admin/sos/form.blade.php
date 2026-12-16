@php
    $editing = $sos->exists;
    $title = $editing ? 'Ubah permintaan SOS' : 'Kirim permintaan SOS';
@endphp
@component('layouts.admin', ['title' => $title])
    <div class="mx-auto max-w-2xl space-y-5">
        <a class="rq-link text-sm" href="{{ $editing ? route('admin.sos.show', $sos) : route('admin.sos.index') }}">Kembali ke {{ $editing ? 'detail' : 'daftar' }} SOS</a>
        <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ $title }}</h1>
        <form method="POST" action="{{ $editing ? route('admin.sos.update', $sos) : route('admin.sos.store') }}" class="space-y-5 rounded-lg border border-line bg-white p-4 sm:p-6">
            @csrf
            @if ($editing)
                @method('PUT')
                <p class="font-semibold text-ink">{{ $sos->help_type_label }} · SOS #{{ $sos->id }}</p>
            @else
                <div>
                    <label for="help_type" class="rq-label">Bantuan yang dibutuhkan</label>
                    <select name="help_type" id="help_type" required class="rq-input">
                        <option value="">Pilih jenis bantuan</option>
                        @foreach (\App\Models\SosRequest::helpTypeLabels() as $value => $label)
                            <option value="{{ $value }}" @selected(old('help_type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('help_type') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
                </div>
            @endif
            <div>
                <label for="people_count" class="rq-label">Jumlah orang yang membutuhkan bantuan</label>
                <input type="number" id="people_count" name="people_count" min="1" max="1000" required class="rq-input" value="{{ old('people_count', $sos->people_count ?? 1) }}">
                @error('people_count') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
            </div>
            @unless ($editing)
                <div>
                    <input type="hidden" name="has_vulnerable" value="0">
                    <label class="flex min-h-11 items-center gap-3 text-sm font-semibold text-ink">
                        <input type="checkbox" name="has_vulnerable" value="1" @checked(old('has_vulnerable'))>
                        Ada kelompok rentan (bayi, lansia, ibu hamil, atau penyandang disabilitas)
                    </label>
                    @error('has_vulnerable') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="phone_number" class="rq-label">Nomor HP yang bisa dihubungi</label>
                    <input id="phone_number" name="phone_number" type="tel" autocomplete="tel" required class="rq-input" value="{{ old('phone_number', auth()->user()->phone) }}">
                    @error('phone_number') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
                </div>
            @endunless

            <sos-location class="block space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold text-ink">Lokasi permintaan bantuan</h2>
                    <button data-locate type="button" class="rq-btn-outline">Gunakan lokasi saya</button>
                </div>
                <p data-location-message role="status" class="text-sm text-slate-600">Gunakan GPS, pilih titik di peta, atau isi koordinat.</p>
                <div data-location-map hidden class="relative isolate h-56 rounded-md border border-line" aria-label="Peta untuk memilih lokasi SOS"></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="lat" class="rq-label">Lintang</label>
                        <input id="lat" name="lat" type="number" step="any" min="-90" max="90" required class="rq-input" value="{{ old('lat', $sos->lat) }}">
                        @error('lat') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="lng" class="rq-label">Bujur</label>
                        <input id="lng" name="lng" type="number" step="any" min="-180" max="180" required class="rq-input" value="{{ old('lng', $sos->lng) }}">
                        @error('lng') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                </div>
            </sos-location>

            <div>
                <label for="note" class="rq-label">Keterangan (opsional)</label>
                <textarea id="note" rows="3" maxlength="1000" name="note" class="rq-input h-auto py-2">{{ old('note', $sos->note) }}</textarea>
                @error('note') <p class="rq-error" role="alert">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="rq-btn w-full sm:w-auto">{{ $editing ? 'Simpan perubahan' : 'Kirim SOS' }}</button>
        </form>
    </div>
@endcomponent
