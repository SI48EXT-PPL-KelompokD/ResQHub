<!-- Informasi Kejadian -->
<section class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 space-y-4">
    <h2 class="text-sm font-bold text-slate-800">Informasi Kejadian</h2>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="disaster_type" class="block text-xs font-semibold text-slate-600 mb-1">Jenis Bencana <span class="text-red-500">*</span></label>
            <select id="disaster_type" wire:model="disaster_type" class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 bg-white focus:outline-none focus:ring-2 focus:ring-blue-600">
                <option value="">Pilih jenis bencana</option>
                @foreach ($disasterTypes as $type)
                    <option value="{{ $type }}">{{ \App\Models\DisasterReport::disasterTypeLabel($type) }}</option>
                @endforeach
            </select>
            @error('disaster_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="occurred_at" class="block text-xs font-semibold text-slate-600 mb-1">Waktu Kejadian <span class="text-red-500">*</span></label>
            <input id="occurred_at" type="datetime-local" wire:model="occurred_at" max="{{ now()->format('Y-m-d\TH:i') }}" class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600">
            @error('occurred_at') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="title" class="block text-xs font-semibold text-slate-600 mb-1">Judul Laporan <span class="text-red-500">*</span></label>
        <input id="title" type="text" wire:model="title" maxlength="255" placeholder="Contoh: Banjir setinggi 1 meter di Jl. Raya Dayeuhkolot" class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600">
        @error('title') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="block text-xs font-semibold text-slate-600 mb-1">Deskripsi Kondisi <span class="text-red-500">*</span></label>
        <textarea id="description" wire:model="description" rows="4" maxlength="2000" placeholder="Jelaskan kondisi di lokasi, akses jalan, dan kebutuhan mendesak." class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600"></textarea>
        @error('description') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>

    <div class="sm:w-1/2">
        <label for="estimated_affected" class="block text-xs font-semibold text-slate-600 mb-1">Perkiraan Jumlah Terdampak (jiwa)</label>
        <input id="estimated_affected" type="number" min="0" wire:model="estimated_affected" placeholder="Opsional" class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600">
        @error('estimated_affected') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
</section>

<!-- Lokasi Kejadian (Peta Leaflet) -->
<section
    class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 space-y-4"
    x-data="{
        map: null,
        marker: null,
        lat: $wire.entangle('lat'),
        lng: $wire.entangle('lng'),
        address: $wire.entangle('address'),
        autoAddress: '',
        suggestedAddress: '',
        addressLoading: false,
        addressError: '',
        addressTimer: null,
        addressRequest: 0,
        locating: false,
        geoError: '',
        init() {
            this.setupMap();
        },
        setupMap() {
            const container = this.$refs.mapContainer;
            if (!container) return;
            if (typeof L === 'undefined') {
                setTimeout(() => this.setupMap(), 200);
                return;
            }
            if (container._leaflet_id) {
                container._leaflet_id = null;
            }
            const hasPoint = this.lat !== null && this.lat !== '' && this.lng !== null && this.lng !== '';
            const center = hasPoint ? [parseFloat(this.lat), parseFloat(this.lng)] : [-6.9935, 107.625];

            this.map = L.map(container, { center: center, zoom: hasPoint ? 15 : 12, attributionControl: false });
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(this.map);

            if (hasPoint) {
                this.placeMarker(center[0], center[1]);
            }

            this.map.on('click', (e) => this.setPoint(e.latlng.lat, e.latlng.lng));

            setTimeout(() => this.map && this.map.invalidateSize(), 250);
        },
        placeMarker(lat, lng) {
            if (!this.marker) {
                this.marker = L.marker([lat, lng], { draggable: true, autoPan: true }).addTo(this.map);
                this.marker.on('dragend', (e) => {
                    const pos = e.target.getLatLng();
                    this.setPoint(pos.lat, pos.lng, false);
                });
            } else {
                this.marker.setLatLng([lat, lng]);
            }
        },
        setPoint(lat, lng, moveMarker = true) {
            this.lat = Number(parseFloat(lat).toFixed(7));
            this.lng = Number(parseFloat(lng).toFixed(7));
            if (moveMarker) this.placeMarker(this.lat, this.lng);
            this.lookupAddress();
        },
        lookupAddress() {
            const request = ++this.addressRequest;
            const lat = this.lat;
            const lng = this.lng;
            this.suggestedAddress = '';
            this.addressError = '';
            this.addressLoading = true;
            clearTimeout(this.addressTimer);
            // Jeda agar klik atau geser beruntun hanya memanggil Nominatim sekali
            this.addressTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18`, {
                        headers: { 'Accept-Language': 'id,en' },
                        signal: AbortSignal.timeout(10000)
                    });
                    if (!res.ok) throw new Error('reverse geocoding gagal');
                    const data = await res.json();
                    if (request !== this.addressRequest) return;
                    if (!data.display_name) throw new Error('alamat tidak ditemukan');
                    this.applyAddress(data.display_name.slice(0, 255));
                } catch (e) {
                    if (request === this.addressRequest) {
                        this.addressError = 'Alamat otomatis tidak tersedia. Periksa atau isi alamat secara manual.';
                    }
                } finally {
                    if (request === this.addressRequest) this.addressLoading = false;
                }
            }, 1000);
        },
        applyAddress(found) {
            const current = (this.address ?? '').trim();
            // Alamat yang diketik pelapor tidak ditimpa, hanya ditawarkan sebagai saran
            if (current === '' || current === this.autoAddress) {
                this.address = found;
                this.autoAddress = found.trim();
            } else if (current !== found.trim()) {
                this.suggestedAddress = found;
            }
        },
        useSuggestedAddress() {
            this.address = this.suggestedAddress;
            this.autoAddress = this.suggestedAddress.trim();
            this.suggestedAddress = '';
        },
        useMyLocation() {
            this.geoError = '';
            if (!navigator.geolocation) {
                this.geoError = 'Peramban tidak mendukung GPS. Tentukan titik langsung di peta.';
                return;
            }
            this.locating = true;
            navigator.geolocation.getCurrentPosition((pos) => {
                this.locating = false;
                this.setPoint(pos.coords.latitude, pos.coords.longitude);
                this.map.setView([this.lat, this.lng], 16);
            }, () => {
                this.locating = false;
                this.geoError = 'Lokasi tidak dapat diambil. Izinkan akses lokasi atau klik titik di peta.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        }
    }"
>
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Lokasi Kejadian <span class="text-red-500">*</span></h2>
            <p class="text-xs text-slate-500 mt-0.5">Klik peta atau geser pin untuk menandai titik lokasi.</p>
        </div>
        <button type="button" @click="useMyLocation()" :disabled="locating" class="inline-flex items-center justify-center space-x-2 px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 transition">
            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span x-text="locating ? 'Mencari lokasi...' : 'Gunakan lokasi saya'"></span>
        </button>
    </div>

    <div wire:ignore class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
        <div x-ref="mapContainer" class="w-full" style="height: 280px; min-height: 280px;"></div>
    </div>

    <p x-show="geoError" x-cloak x-text="geoError" class="text-xs text-amber-600"></p>

    <div class="grid grid-cols-2 gap-3 text-xs">
        <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Latitude</span>
            <span class="font-mono text-slate-700" x-text="lat ?? 'Belum ditentukan'"></span>
        </div>
        <div class="px-3 py-2 rounded-xl bg-slate-50 border border-slate-200">
            <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Longitude</span>
            <span class="font-mono text-slate-700" x-text="lng ?? 'Belum ditentukan'"></span>
        </div>
    </div>
    @error('lat') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
    @if (! $errors->has('lat'))
        @error('lng') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
    @endif

    <div>
        <label for="address" class="block text-xs font-semibold text-slate-600 mb-1">Alamat / Patokan Lokasi <span class="text-red-500">*</span></label>
        <input id="address" type="text" wire:model="address" maxlength="255" placeholder="Nama jalan, RT/RW, desa/kelurahan, kecamatan" class="w-full px-3 py-2.5 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600">
        <p class="text-xs text-slate-500 mt-1">Terisi otomatis dari titik di peta (data &copy; OpenStreetMap) dan tetap bisa diubah.</p>
        <p x-show="addressLoading" x-cloak class="text-xs text-slate-500 mt-1">Mencari alamat...</p>
        <p x-show="addressError" x-cloak x-text="addressError" class="text-xs text-amber-600 mt-1"></p>
        <div x-show="suggestedAddress" x-cloak class="mt-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
            <span>Alamat titik baru: </span><span x-text="suggestedAddress"></span>
            <button type="button" @click="useSuggestedAddress()" class="ml-1 font-semibold text-blue-600 hover:underline">Pakai alamat ini</button>
        </div>
        @error('address') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
</section>
