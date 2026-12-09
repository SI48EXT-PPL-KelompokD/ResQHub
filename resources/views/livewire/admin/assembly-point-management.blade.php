<div class="space-y-6">

    @if ($notification)
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => { show = false; $wire.dismissNotification(); }, 4000)"
             role="status"
             class="fixed top-20 right-6 z-[110] w-full max-w-sm rounded-xl border p-4 shadow-lg {{ $notification['type'] === 'error' ? 'border-red-200 bg-red-50 text-red-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }}">
            <div class="flex items-start justify-between gap-3">
                <p class="text-sm font-semibold">{{ $notification['message'] }}</p>
                <button type="button" wire:click="dismissNotification" class="text-slate-400 hover:text-slate-600" aria-label="Tutup notifikasi">&times;</button>
            </div>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Titik Kumpul Evakuasi</h1>
            <p class="text-sm text-slate-500">Tempat warga berkumpul sebelum diarahkan ke posko. Hanya titik kumpul buatan Anda yang tampil di sini.</p>
        </div>
        <button type="button" wire:click="openCreateModal"
                class="inline-flex h-10 items-center rounded-md bg-brand-600 px-4 text-sm font-semibold text-white hover:bg-brand-700">
            Tambah Titik Kumpul
        </button>
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Kejadian</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Kapasitas</th>
                    <th class="px-4 py-3">Posko Tujuan</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($points as $point)
                    <tr wire:key="point-{{ $point->id }}">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $point->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $point->disasterEvent?->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $point->place_type_label }}</td>
                        <td class="px-4 py-3 tabular-nums text-slate-600">{{ number_format($point->capacity, 0, ',', '.') }} jiwa</td>
                        <td class="px-4 py-3 text-slate-600">{{ $point->shelter?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $point->status === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">{{ $point->status_label }}</span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right">
                            <button type="button" wire:click="openEditModal({{ $point->id }})" class="text-sm font-semibold text-brand-600 hover:text-brand-700">Ubah</button>
                            <button type="button" wire:click="confirmDelete({{ $point->id }})" class="ml-3 text-sm font-semibold text-red-600 hover:text-red-700">Hapus</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada titik kumpul. Klik "Tambah Titik Kumpul" untuk membuat yang pertama.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $points->links() }}

    <!-- Modal tambah titik kumpul -->
    <div x-data="{ open: $wire.entangle('showCreateModal') }"
         x-show="open" x-cloak
         x-effect="if (open) { setTimeout(() => window.dispatchEvent(new CustomEvent('render-assembly-map')), 250); }"
         @keydown.escape.window="if (open) { open = false; $wire.closeCreateModal() }"
         class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="assembly-modal-title">
        <div class="fixed inset-0 bg-slate-900/60" @click="open = false; $wire.closeCreateModal()" aria-hidden="true"></div>

        <div class="relative z-10 flex min-h-full items-center justify-center p-4">
            <form wire:submit="{{ $editingId ? 'update' : 'store' }}" class="w-full max-w-2xl space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                <h2 id="assembly-modal-title" class="text-lg font-bold text-slate-900">{{ $editingId ? 'Ubah' : 'Tambah' }} Titik Kumpul</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ap-event" class="mb-1 block text-sm font-medium text-slate-700">Kejadian bencana <span class="text-red-600">*</span></label>
                        <select id="ap-event" wire:model.live="disaster_event_id" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                            <option value="">Pilih kejadian aktif</option>
                            @foreach ($events as $event)
                                <option value="{{ $event->id }}">{{ $event->name }}</option>
                            @endforeach
                        </select>
                        @error('disaster_event_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ap-name" class="mb-1 block text-sm font-medium text-slate-700">Nama titik kumpul <span class="text-red-600">*</span></label>
                        <input id="ap-name" type="text" wire:model="name" maxlength="150" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ap-type" class="mb-1 block text-sm font-medium text-slate-700">Jenis tempat <span class="text-red-600">*</span></label>
                        <select id="ap-type" wire:model="place_type" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                            @foreach (\App\Models\AssemblyPoint::PLACE_TYPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('place_type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="ap-capacity" class="mb-1 block text-sm font-medium text-slate-700">Kapasitas (jiwa) <span class="text-red-600">*</span></label>
                        <input id="ap-capacity" type="number" min="1" wire:model="capacity" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                        @error('capacity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="ap-shelter" class="mb-1 block text-sm font-medium text-slate-700">Posko tujuan (opsional)</label>
                        <select id="ap-shelter" wire:model="shelter_id" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                            <option value="">Belum ditentukan</option>
                            @foreach ($shelterOptions as $shelter)
                                <option value="{{ $shelter->id }}">{{ $shelter->name }}</option>
                            @endforeach
                        </select>
                        @error('shelter_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($editingId)
                        <div class="sm:col-span-2">
                            <label for="ap-status" class="mb-1 block text-sm font-medium text-slate-700">Status <span class="text-red-600">*</span></label>
                            <select id="ap-status" wire:model="status" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                                @foreach (\App\Models\AssemblyPoint::STATUSES as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <label for="ap-access" class="mb-1 block text-sm font-medium text-slate-700">Catatan akses (opsional)</label>
                        <input id="ap-access" type="text" wire:model="access_note" maxlength="255" placeholder="Contoh: masuk lewat gerbang barat, jalan beraspal" class="h-10 w-full rounded-md border border-slate-300 px-3 text-sm">
                        @error('access_note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <!-- Peta Leaflet: klik peta atau geser pin untuk menentukan titik -->
                <div x-data="assemblyMapPicker()" @render-assembly-map.window="setupMap()" class="space-y-2">
                    <p class="text-sm font-medium text-slate-700">Titik lokasi <span class="text-red-600">*</span> <span class="font-normal text-slate-500">(klik peta atau geser pin)</span></p>
                    <div wire:ignore class="overflow-hidden rounded-xl border border-slate-200">
                        <div x-ref="mapContainer" class="z-0 w-full" style="height: 240px;"></div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="ap-lat" class="mb-1 block text-xs font-medium text-slate-600">Latitude</label>
                            <input id="ap-lat" type="number" step="any" wire:model.blur="lat" @change="syncFromInputs()" class="h-9 w-full rounded-md border border-slate-300 px-3 text-sm">
                            @error('lat') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="ap-lng" class="mb-1 block text-xs font-medium text-slate-600">Longitude</label>
                            <input id="ap-lng" type="number" step="any" wire:model.blur="lng" @change="syncFromInputs()" class="h-9 w-full rounded-md border border-slate-300 px-3 text-sm">
                            @error('lng') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" @click="open = false; $wire.closeCreateModal()" class="h-10 rounded-md border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="store, update" class="h-10 rounded-md bg-brand-600 px-5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60">{{ $editingId ? 'Simpan Perubahan' : 'Simpan Titik Kumpul' }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Konfirmasi hapus titik kumpul -->
    @if ($deletingPoint)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="assembly-delete-title"
             x-data @keydown.escape.window="$wire.cancelDelete()">
            <div class="fixed inset-0 bg-slate-900/60" wire:click="cancelDelete" aria-hidden="true"></div>
            <div class="relative z-10 w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
                <h2 id="assembly-delete-title" class="text-lg font-bold text-slate-900">Hapus Titik Kumpul?</h2>
                <p class="text-sm text-slate-600">Titik kumpul <strong>{{ $deletingPoint->name }}</strong> akan dihapus dan tidak lagi tampil di peta publik.</p>
                <div class="flex justify-end gap-3">
                    <button type="button" wire:click="cancelDelete" class="h-10 rounded-md border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="button" wire:click="delete" wire:loading.attr="disabled" class="h-10 rounded-md bg-red-600 px-5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60">Hapus</button>
                </div>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
    function assemblyMapPicker() {
        return {
            map: null,
            marker: null,

            current() {
                const lat = parseFloat(this.$wire.get('lat'));
                const lng = parseFloat(this.$wire.get('lng'));
                return [isNaN(lat) ? -6.9935 : lat, isNaN(lng) ? 107.625 : lng];
            },

            setupMap() {
                this.$nextTick(() => {
                    const container = this.$refs.mapContainer;
                    if (!container) return;
                    if (typeof L === 'undefined') { setTimeout(() => this.setupMap(), 200); return; }

                    const [lat, lng] = this.current();
                    if (!this.map) {
                        this.map = L.map(container, { center: [lat, lng], zoom: 14, attributionControl: false });
                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(this.map);
                        this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
                        this.marker.on('dragend', (e) => this.save(e.target.getLatLng()));
                        this.map.on('click', (e) => { this.marker.setLatLng(e.latlng); this.save(e.latlng); });
                    } else {
                        this.map.setView([lat, lng], this.map.getZoom() || 14);
                        this.marker.setLatLng([lat, lng]);
                    }
                    setTimeout(() => this.map && this.map.invalidateSize(), 250);
                });
            },

            save(pos) {
                this.$wire.set('lat', Number(pos.lat.toFixed(7)));
                this.$wire.set('lng', Number(pos.lng.toFixed(7)));
            },

            syncFromInputs() {
                this.$nextTick(() => {
                    if (!this.map) return;
                    const [lat, lng] = this.current();
                    this.marker.setLatLng([lat, lng]);
                    this.map.panTo([lat, lng]);
                });
            },
        };
    }
</script>
@endpush
