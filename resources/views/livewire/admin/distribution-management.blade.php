<div class="space-y-6">
    <!-- Header Page & Action Button -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded font-mono">Modul F</span>
                <span>•</span>
                <span class="text-blue-600">PBI-18</span>
                <span>•</span>
                <span>Logistik & Penyaluran</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Penyaluran Bantuan Posko</h1>
            <p class="text-sm text-slate-500 mt-1">
                Catat penyaluran barang satuan atau paket bantuan dari stok posko ke keluarga pengungsi maupun kelompok penerima secara transparan.
            </p>
        </div>
        <div class="flex items-center space-x-3 shrink-0">
            <a 
                href="{{ route('admin.stocks.index') }}" 
                wire:navigate
                class="inline-flex items-center px-3.5 py-2.5 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-sm font-semibold rounded-xl transition"
            >
                <svg class="w-4 h-4 mr-1.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                Stok Posko
            </a>
            <button 
                wire:click="openCreateModal"
                class="inline-flex items-center px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm hover:shadow transition duration-150 ease-in-out cursor-pointer"
            >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Catat Penyaluran
            </button>
        </div>
    </div>

    <!-- Alert / Notification -->
    @if ($notification)
        <div class="rounded-xl p-4 transition-all duration-200 {{ $notification['type'] === 'success' ? 'bg-emerald-50 border border-emerald-200 text-emerald-800' : 'bg-rose-50 border border-rose-200 text-rose-800' }}">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    @if ($notification['type'] === 'success')
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    @else
                        <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    @endif
                    <span class="text-sm font-medium">{{ $notification['message'] }}</span>
                </div>
                <button wire:click="dismissNotification" class="text-slate-400 hover:text-slate-600 p-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @endif

    <!-- KPI Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Penyaluran</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ number_format($stats['total']) }}</p>
                <p class="text-xs text-slate-400 mt-0.5">Catatan aktif tersalurkan</p>
            </div>
            <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Penyaluran Hari Ini</p>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ number_format($stats['today']) }}</p>
                <p class="text-xs text-emerald-600/80 mt-0.5">Dapat dikoreksi / dibatalkan</p>
            </div>
            <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Keluarga Terlayani</p>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ number_format($stats['families']) }}</p>
                <p class="text-xs text-indigo-500 mt-0.5">Kepala keluarga terdaftar</p>
            </div>
            <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Dibatalkan</p>
                <p class="text-2xl font-bold text-rose-600 mt-1">{{ number_format($stats['cancelled']) }}</p>
                <p class="text-xs text-rose-500 mt-0.5">Stok dikembalikan ke gudang</p>
            </div>
            <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Banner Peringatan Bila Ada Penerimaan Ganda Hari yang Sama di Daftar -->
    @if (! empty($duplicateFlags))
        <div class="rounded-2xl p-4 bg-amber-50 border border-amber-300 text-amber-900 flex items-start space-x-3">
            <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div class="text-xs sm:text-sm">
                <p class="font-bold">Peringatan Pemerataan Bantuan Terdeteksi</p>
                <p class="text-amber-800 mt-0.5">
                    Terdapat <strong>{{ count($duplicateFlags) }} catatan penyaluran</strong> pada halaman ini di mana keluarga yang sama menerima barang yang sama pada hari yang sama. Periksa baris bertanda <strong>"Ganda Hari Ini"</strong> untuk memastikan pembagian bantuan merata.
                </p>
            </div>
        </div>
    @endif

    <!-- Filter & Search Controls -->
    <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <!-- Pencarian Penerima / Barang -->
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Cari Penerima / Barang / Paket</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input 
                        type="text" 
                        wire:model.live.debounce.300ms="filters.search"
                        placeholder="Cari nama kepala keluarga, kelompok, barang, atau paket..." 
                        class="w-full pl-9 pr-4 py-2 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400"
                    />
                </div>
            </div>

            <!-- Filter Posko -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Posko</label>
                <select 
                    wire:model.live="filters.shelter"
                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Posko</option>
                    @foreach ($userShelters as $shelter)
                        <option value="{{ $shelter->id }}">{{ $shelter->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Barang -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Barang Katalog</label>
                <select 
                    wire:model.live="filters.item"
                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->unit }})</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2 border-t border-slate-100">
            <!-- Filter Tipe Penerima -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Tipe Penerima</label>
                <select 
                    wire:model.live="filters.recipient"
                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="">Semua Penerima</option>
                    <option value="refugee">Keluarga Pengungsi</option>
                    <option value="group">Kelompok / Fasilitas</option>
                </select>
            </div>

            <!-- Filter Status -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Status</label>
                <select 
                    wire:model.live="filters.status"
                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                >
                    <option value="all">Semua Status</option>
                    <option value="aktif">Tersalurkan (Aktif)</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>

            <!-- Tanggal Mulai -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Tanggal Mulai</label>
                <input 
                    type="date" 
                    wire:model.live="filters.start_date"
                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                />
            </div>

            <!-- Tanggal Akhir -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 uppercase tracking-wider mb-1">Tanggal Akhir</label>
                <input 
                    type="date" 
                    wire:model.live="filters.end_date"
                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                />
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="bg-slate-50/75 border-b border-slate-200 text-xs uppercase font-semibold text-slate-500 tracking-wider">
                    <tr>
                        <th class="py-3.5 px-4">Barang / Paket Bantuan</th>
                        <th class="py-3.5 px-4">Penerima & Posko</th>
                        <th class="py-3.5 px-4 text-center">Jumlah</th>
                        <th class="py-3.5 px-4">Petugas & Waktu</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($distributions as $dist)
                        @php
                            $isCancelled = $dist->isCancelled();
                            $canModify = $dist->canBeModifiedOrCancelled();
                            $dupInfo = $duplicateFlags[$dist->id] ?? null;
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition duration-150 {{ $isCancelled ? 'bg-slate-50/40 text-slate-400' : ($dupInfo ? 'bg-amber-50/30' : '') }}">
                            <!-- Barang / Paket -->
                            <td class="py-4 px-4 align-top">
                                <div class="flex items-start space-x-3">
                                    <div class="w-8 h-8 rounded-lg {{ $dist->isPackageDistribution() ? 'bg-indigo-50 text-indigo-700' : 'bg-blue-50 text-blue-700' }} font-bold flex items-center justify-center text-xs shrink-0 mt-0.5">
                                        {{ $dist->isPackageDistribution() ? 'PK' : strtoupper(substr($dist->item?->name ?? 'BR', 0, 2)) }}
                                    </div>
                                    <div>
                                        @if ($dist->isPackageDistribution())
                                            <div class="flex items-center space-x-1.5">
                                                <span class="font-semibold text-slate-900 {{ $isCancelled ? 'line-through text-slate-400' : '' }}">
                                                    {{ $dist->aidPackage?->name ?? 'Paket Bantuan' }}
                                                </span>
                                                <span class="text-[10px] bg-indigo-50 text-indigo-700 border border-indigo-200 px-1.5 py-0.5 rounded font-medium">Paket</span>
                                            </div>
                                            @if ($dist->aidPackage && $dist->aidPackage->packageItems->isNotEmpty())
                                                <div class="text-[11px] text-slate-500 mt-0.5">
                                                    Isi: {{ $dist->aidPackage->packageItems->map(fn($pi) => ($pi->item?->name ?? 'Barang') . ' ×' . ($pi->quantity * $dist->quantity))->implode(', ') }}
                                                </div>
                                            @endif
                                        @else
                                            <div class="font-semibold text-slate-900 {{ $isCancelled ? 'line-through text-slate-400' : '' }}">
                                                {{ $dist->item?->name ?? 'Barang Bantuan' }}
                                            </div>
                                            @if ($dist->item?->category_label)
                                                <span class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded mt-0.5 inline-block">
                                                    {{ $dist->item->category_label }}
                                                </span>
                                            @endif
                                        @endif

                                        @if ($dist->photo_path)
                                            <span class="inline-flex items-center text-[10px] text-emerald-700 bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 rounded mt-1">
                                                Ada Foto Bukti
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Penerima & Posko -->
                            <td class="py-4 px-4 align-top">
                                <div class="flex flex-col">
                                    <div class="flex items-center flex-wrap gap-1.5">
                                        @if ($dist->refugee)
                                            <span class="font-semibold text-slate-900 {{ $isCancelled ? 'line-through text-slate-400' : '' }}">
                                                {{ $dist->refugee->head_name }}
                                            </span>
                                            <span class="text-[10px] bg-sky-50 text-sky-700 border border-sky-200 px-1.5 py-0.5 rounded font-medium">
                                                KK ({{ $dist->refugee->members }} jiwa)
                                            </span>
                                        @else
                                            <span class="font-semibold text-slate-900 {{ $isCancelled ? 'line-through text-slate-400' : '' }}">
                                                {{ $dist->recipient_note }}
                                            </span>
                                            <span class="text-[10px] bg-purple-50 text-purple-700 border border-purple-200 px-1.5 py-0.5 rounded font-medium">
                                                Kelompok
                                            </span>
                                        @endif
                                    </div>

                                    @if ($dist->refugee && $dist->recipient_note)
                                        <span class="text-[11px] text-slate-500 mt-0.5">{{ $dist->recipient_note }}</span>
                                    @endif

                                    <span class="text-xs text-slate-500 mt-0.5">
                                        Posko: <strong class="text-slate-700 font-medium">{{ $dist->shelter?->name ?? '-' }}</strong>
                                    </span>

                                    @if ($dupInfo)
                                        <div class="mt-1.5 inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-300 w-fit" title="{{ implode('; ', $dupInfo) }}">
                                            ⚠️ Ganda Hari Ini: {{ implode(', ', $dupInfo) }}
                                        </div>
                                    @endif
                                </div>
                            </td>

                            <!-- Jumlah -->
                            <td class="py-4 px-4 align-top text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $isCancelled ? 'bg-slate-100 text-slate-500 line-through' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                    {{ number_format($dist->quantity) }} {{ $dist->isPackageDistribution() ? 'paket' : ($dist->item?->unit ?? 'unit') }}
                                </span>
                            </td>

                            <!-- Petugas & Waktu -->
                            <td class="py-4 px-4 align-top">
                                <div class="text-xs text-slate-800 font-medium">
                                    {{ $dist->distributed_at ? $dist->distributed_at->translatedFormat('d M Y, H:i') : '-' }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Petugas: <span class="text-slate-700">{{ $dist->distributor?->name ?? '-' }}</span>
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="py-4 px-4 align-top text-center">
                                @if ($isCancelled)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200" title="{{ $dist->cancel_reason }}">
                                        Dibatalkan
                                    </span>
                                    <p class="text-[10px] text-rose-500 mt-1 max-w-[130px] truncate mx-auto" title="{{ $dist->cancel_reason }}">
                                        {{ $dist->cancel_reason }}
                                    </p>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Disalurkan
                                    </span>
                                    @if (! $dist->isSameDay())
                                        <p class="text-[10px] text-slate-400 mt-1">Terkunci (&gt;1 hari)</p>
                                    @endif
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="py-4 px-4 align-top text-right whitespace-nowrap">
                                <div class="flex items-center justify-end space-x-1.5">
                                    <!-- Detail -->
                                    <button 
                                        wire:click="openDetailModal({{ $dist->id }})" 
                                        class="p-1.5 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition cursor-pointer"
                                        title="Lihat Detail & Mutasi Stok"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    @if ($canModify)
                                        <!-- Ubah / Koreksi (hari yang sama) -->
                                        <button 
                                            wire:click="openEditModal({{ $dist->id }})" 
                                            class="p-1.5 text-slate-500 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition cursor-pointer"
                                            title="Koreksi Jumlah / Penerima (Hari yang sama)"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                            </svg>
                                        </button>

                                        <!-- Batalkan (hari yang sama) -->
                                        <button 
                                            wire:click="openCancelModal({{ $dist->id }})" 
                                            class="p-1.5 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                            title="Batalkan Penyaluran (Hari yang sama)"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <div class="max-w-sm mx-auto text-center">
                                    <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
                                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                        </svg>
                                    </div>
                                    <h3 class="text-sm font-semibold text-slate-800">Belum ada catatan penyaluran</h3>
                                    <p class="text-xs text-slate-500 mt-1">
                                        Belum ada bantuan yang tercatat disalurkan sesuai kriteria filter saat ini.
                                    </p>
                                    <button 
                                        wire:click="openCreateModal"
                                        class="mt-4 inline-flex items-center px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-lg"
                                    >
                                        Catat Penyaluran Sekarang
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($distributions->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $distributions->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: Catat Penyaluran Bantuan (Tambah) -->
    @if ($activeModal === 'create')
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeModal"></div>

            <div class="relative bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl border border-slate-100 z-10 my-8">
                <form wire:submit.prevent="saveDistribution">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Catat Penyaluran Bantuan Posko</h3>
                                <p class="text-xs text-slate-500">Salurkan barang satuan atau paket bantuan dari stok posko.</p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 p-1">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 space-y-4">
                        <!-- Peringatan Penerimaan Ganda pada Hari yang Sama -->
                        @if (! empty($duplicateWarnings))
                            <div class="p-3.5 bg-amber-50 border border-amber-300 rounded-2xl text-xs text-amber-900 space-y-1">
                                <div class="font-bold flex items-center space-x-1.5">
                                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span>Peringatan: Keluarga ini sudah menerima barang yang sama hari ini!</span>
                                </div>
                                <ul class="list-disc pl-5 text-amber-800 space-y-0.5">
                                    @foreach ($duplicateWarnings as $warn)
                                        <li><strong>{{ $warn['item_name'] }}</strong> — sudah diterima {{ $warn['total_today'] }} {{ $warn['unit'] }} ({{ $warn['count'] }}× penyaluran hari ini).</li>
                                    @endforeach
                                </ul>
                                <p class="text-[11px] text-amber-700">Pastikan penyaluran tambahan ini memang diperlukan agar bantuan terbagi merata.</p>
                            </div>
                        @endif

                        <!-- Posko -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                Posko Asal Stok <span class="text-rose-500">*</span>
                            </label>
                            <select 
                                wire:model.live="createForm.shelter_id"
                                class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                            >
                                <option value="">-- Pilih Posko --</option>
                                @foreach ($userShelters as $shelter)
                                    <option value="{{ $shelter->id }}">{{ $shelter->name }}</option>
                                @endforeach
                            </select>
                            @error('createForm.shelter_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <!-- Jenis Penyaluran: Barang Satuan vs Paket Bantuan (PBI-12) -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Jenis Bantuan <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <button 
                                    type="button" 
                                    wire:click="$set('createForm.distribution_type', 'item')"
                                    class="py-2 px-3 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $createForm['distribution_type'] === 'item' ? 'bg-blue-50 border-blue-600 text-blue-700' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50' }}"
                                >
                                    Barang Satuan
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="$set('createForm.distribution_type', 'package')"
                                    class="py-2 px-3 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $createForm['distribution_type'] === 'package' ? 'bg-indigo-50 border-indigo-600 text-indigo-700' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50' }}"
                                >
                                    Paket Bantuan (PBI-12)
                                </button>
                            </div>
                        </div>

                        <!-- Pilih Barang atau Paket -->
                        @if ($createForm['distribution_type'] === 'item')
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Barang dari Stok Posko <span class="text-rose-500">*</span>
                                </label>
                                <select 
                                    wire:model.live="createForm.item_id"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                                >
                                    <option value="">-- Pilih Barang Tersedia --</option>
                                    @foreach ($availableStocks as $stock)
                                        <option value="{{ $stock->item_id }}">
                                            {{ $stock->item?->name }} — Tersedia: {{ $stock->quantity }} {{ $stock->item?->unit }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('createForm.item_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        @else
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Paket Bantuan Standar <span class="text-rose-500">*</span>
                                </label>
                                <select 
                                    wire:model.live="createForm.aid_package_id"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-slate-800"
                                >
                                    <option value="">-- Pilih Paket Bantuan --</option>
                                    @foreach ($availablePackages as $pkg)
                                        <option value="{{ $pkg->id }}">{{ $pkg->name }} (Target: {{ $pkg->target_label }})</option>
                                    @endforeach
                                </select>
                                @error('createForm.aid_package_id') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror

                                @if ($selectedPackagePreview)
                                    <div class="mt-2 p-3 bg-indigo-50/60 border border-indigo-200/80 rounded-xl text-xs space-y-1">
                                        <p class="font-bold text-indigo-900">Komposisi Paket (×{{ max(1, (int) $createForm['quantity']) }} paket):</p>
                                        @foreach ($selectedPackagePreview->packageItems as $pi)
                                            @php
                                                $needed = $pi->quantity * max(1, (int) $createForm['quantity']);
                                                $avail = $stockByItemId[$pi->item_id] ?? 0;
                                                $enough = $avail >= $needed;
                                            @endphp
                                            <div class="flex items-center justify-between">
                                                <span class="text-slate-700">{{ $pi->item?->name }}: <strong>{{ $needed }} {{ $pi->item?->unit }}</strong></span>
                                                <span class="font-semibold {{ $enough ? 'text-emerald-700' : 'text-rose-600' }}">
                                                    Stok: {{ $avail }} {{ $enough ? '✓' : '(Kurang!)' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        <!-- Jumlah & Waktu Penyaluran -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Jumlah {{ $createForm['distribution_type'] === 'package' ? 'Paket' : 'Disalurkan' }} <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="number" 
                                    min="1"
                                    wire:model.live="createForm.quantity"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                                />
                                @error('createForm.quantity') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                    Waktu Penyaluran <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="datetime-local" 
                                    wire:model.live="createForm.distributed_at"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800"
                                />
                                @error('createForm.distributed_at') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <!-- Tipe Penerima -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                                Penerima Bantuan <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2 mb-2.5">
                                <button 
                                    type="button" 
                                    wire:click="$set('createForm.recipient_type', 'refugee')"
                                    class="py-2 px-3 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $createForm['recipient_type'] === 'refugee' ? 'bg-sky-50 border-sky-600 text-sky-700' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50' }}"
                                >
                                    Kepala Keluarga Terdaftar
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="$set('createForm.recipient_type', 'group')"
                                    class="py-2 px-3 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $createForm['recipient_type'] === 'group' ? 'bg-purple-50 border-purple-600 text-purple-700' : 'bg-white border-slate-300 text-slate-600 hover:bg-slate-50' }}"
                                >
                                    Kelompok / Fasilitas Posko
                                </button>
                            </div>

                            @if ($createForm['recipient_type'] === 'refugee')
                                <select 
                                    wire:model.live="createForm.refugee_id"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 mb-2"
                                >
                                    <option value="">-- Pilih Kepala Keluarga di Posko --</option>
                                    @foreach ($availableRefugees as $ref)
                                        <option value="{{ $ref->id }}">
                                            {{ $ref->head_name }} ({{ $ref->members }} jiwa • NIK: {{ $ref->masked_nik }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('createForm.refugee_id') <p class="text-xs text-rose-500 mb-2">{{ $message }}</p> @enderror

                                <input 
                                    type="text" 
                                    wire:model="createForm.recipient_note"
                                    placeholder="Catatan tambahan opsional (misal: Tenda A2 / prioritas balita)"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400"
                                />
                                @error('createForm.recipient_note') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            @else
                                <input 
                                    type="text" 
                                    wire:model="createForm.recipient_note"
                                    placeholder="Contoh: Dapur Umum Posko Baleendah / Kelompok Lansia Blok B"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-slate-800 placeholder-slate-400"
                                />
                                @error('createForm.recipient_note') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                            @endif
                        </div>

                        <!-- Foto Bukti Opsional -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                Foto Bukti Penyerahan <span class="text-slate-400 font-normal normal-case">(Opsional, maks. 2 MB)</span>
                            </label>
                            <input 
                                type="file" 
                                wire:model="photo" 
                                accept="image/*"
                                class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border border-slate-300 rounded-xl p-1"
                            />
                            @error('photo') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 pt-4 flex items-center justify-end space-x-3 border-t border-slate-100">
                        <button 
                            type="button" 
                            wire:click="closeModal"
                            class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer"
                        >
                            Simpan Penyaluran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 2: Detail Penyaluran & Mutasi Stok Terkait (Lihat) -->
    @if ($activeModal === 'detail' && $activeDistribution)
        @php $detailDistribution = $activeDistribution; @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeModal"></div>

            <div class="relative bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl border border-slate-100 z-10 my-8">
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center space-x-3">
                        <div class="w-10 h-10 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Detail Penyaluran Bantuan #{{ $detailDistribution->id }}</h3>
                            <p class="text-xs text-slate-500">{{ $detailDistribution->distributed_at?->translatedFormat('d M Y, H:i') }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="mt-4 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-2xl">
                        <div>
                            <p class="font-semibold text-slate-500 uppercase tracking-wider text-[10px]">Penerima Bantuan</p>
                            <p class="font-bold text-slate-900 text-sm mt-0.5">{{ $detailDistribution->recipient_display }}</p>
                            @if ($detailDistribution->refugee)
                                <p class="text-slate-500">NIK: {{ $detailDistribution->refugee->masked_nik }} • {{ $detailDistribution->refugee->members }} jiwa</p>
                            @endif
                            @if ($detailDistribution->recipient_note)
                                <p class="text-slate-600 mt-1">Catatan: {{ $detailDistribution->recipient_note }}</p>
                            @endif
                        </div>

                        <div>
                            <p class="font-semibold text-slate-500 uppercase tracking-wider text-[10px]">Posko & Petugas</p>
                            <p class="font-bold text-slate-900 text-sm mt-0.5">{{ $detailDistribution->shelter?->name ?? '-' }}</p>
                            <p class="text-slate-500">Petugas: {{ $detailDistribution->distributor?->name ?? '-' }}</p>
                            <p class="text-blue-600 font-medium mt-0.5">{{ $detailDistribution->shelter?->disasterEvent?->name ?? '-' }}</p>
                        </div>
                    </div>

                    <div class="p-3.5 border border-slate-200 rounded-2xl">
                        <p class="text-slate-400 text-[11px]">Bantuan yang Disalurkan</p>
                        @if ($detailDistribution->isPackageDistribution())
                            <p class="font-bold text-slate-900 text-sm mt-0.5">
                                {{ $detailDistribution->aidPackage?->name }} — {{ $detailDistribution->quantity }} paket
                            </p>
                            @if ($detailDistribution->aidPackage)
                                <ul class="list-disc pl-5 mt-1.5 text-slate-600 space-y-0.5">
                                    @foreach ($detailDistribution->aidPackage->packageItems as $pi)
                                        <li>{{ $pi->item?->name }}: <strong>{{ $pi->quantity * $detailDistribution->quantity }} {{ $pi->item?->unit }}</strong></li>
                                    @endforeach
                                </ul>
                            @endif
                        @else
                            <p class="font-bold text-slate-900 text-sm mt-0.5">
                                {{ $detailDistribution->item?->name }} — {{ $detailDistribution->quantity }} {{ $detailDistribution->item?->unit }}
                            </p>
                        @endif
                    </div>

                    @if ($detailDistribution->photo_url)
                        <div class="p-3.5 border border-slate-200 rounded-2xl">
                            <p class="font-semibold text-slate-700 mb-2">Foto Bukti Penyerahan</p>
                            <img src="{{ $detailDistribution->photo_url }}" alt="Bukti penyaluran" class="max-h-56 rounded-xl border border-slate-200 object-cover" />
                        </div>
                    @endif

                    @if ($detailDistribution->isCancelled())
                        <div class="p-3 bg-rose-50 border border-rose-200 rounded-2xl">
                            <p class="font-bold text-rose-800">Penyaluran Telah Dibatalkan</p>
                            <p class="text-rose-700 mt-1">Alasan: <span class="font-medium">{{ $detailDistribution->cancel_reason }}</span></p>
                        </div>
                    @endif

                    <!-- Riwayat Mutasi Stok Terkait -->
                    <div>
                        <h4 class="font-bold text-slate-800 uppercase tracking-wider text-[11px] mb-2">Mutasi Stok Gudang Terkait</h4>
                        <div class="border border-slate-200 rounded-2xl overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-slate-50 border-b border-slate-200 text-slate-500">
                                    <tr>
                                        <th class="py-2 px-3">Barang</th>
                                        <th class="py-2 px-3">Tipe</th>
                                        <th class="py-2 px-3 text-center">Jumlah</th>
                                        <th class="py-2 px-3">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($detailDistribution->stockMovements as $mv)
                                        <tr>
                                            <td class="py-2 px-3 font-medium text-slate-800">{{ $mv->stock?->item?->name ?? '-' }}</td>
                                            <td class="py-2 px-3">
                                                @if ($mv->type === 'keluar')
                                                    <span class="text-rose-700 font-semibold bg-rose-50 px-1.5 py-0.5 rounded">Keluar</span>
                                                @else
                                                    <span class="text-amber-700 font-semibold bg-amber-50 px-1.5 py-0.5 rounded">Penyesuaian</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-center font-mono font-bold {{ $mv->type === 'keluar' || $mv->quantity < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                                {{ $mv->type === 'keluar' ? '-' . abs($mv->quantity) : ($mv->quantity > 0 ? '+' . $mv->quantity : $mv->quantity) }}
                                            </td>
                                            <td class="py-2 px-3 text-slate-600">{{ $mv->reason }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-3 text-center text-slate-400">Belum ada log mutasi tercatat.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 text-right">
                    <button 
                        type="button" 
                        wire:click="closeModal"
                        class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl transition"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL 3: Koreksi Penyaluran (Ubah pada hari yang sama) -->
    @if ($activeModal === 'edit' && $activeDistribution)
        @php $editDistribution = $activeDistribution; @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeModal"></div>

            <div class="relative bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-slate-100 z-10 my-8">
                <form wire:submit.prevent="updateDistribution">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                        <div class="flex items-center space-x-3">
                            <div class="w-10 h-10 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">Koreksi Penyaluran Bantuan</h3>
                                <p class="text-xs text-slate-500">{{ $editDistribution->aidPackage?->name ?? $editDistribution->item?->name }}</p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeModal" class="text-slate-400 hover:text-slate-600 p-1">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="mt-4 space-y-3.5">
                        @if (! empty($editDuplicateWarnings))
                            <div class="p-3 bg-amber-50 border border-amber-300 rounded-2xl text-xs text-amber-900">
                                <p class="font-bold">⚠️ Peringatan: Keluarga ini juga menerima barang yang sama hari ini.</p>
                            </div>
                        @endif

                        <div class="p-3 bg-amber-50/70 border border-amber-200/80 rounded-2xl text-xs text-amber-800">
                            Koreksi jumlah atau penerima hanya diperbolehkan pada hari yang sama. Stok gudang dan status donasi disesuaikan otomatis.
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                Jumlah Baru <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                type="number" 
                                min="1"
                                wire:model="editForm.quantity"
                                class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800"
                            />
                            @error('editForm.quantity') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Penerima</label>
                            <div class="grid grid-cols-2 gap-2 mb-2">
                                <button 
                                    type="button" 
                                    wire:click="$set('editForm.recipient_type', 'refugee')"
                                    class="py-1.5 px-2.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $editForm['recipient_type'] === 'refugee' ? 'bg-sky-50 border-sky-600 text-sky-700' : 'bg-white border-slate-300 text-slate-600' }}"
                                >
                                    Kepala Keluarga
                                </button>
                                <button 
                                    type="button" 
                                    wire:click="$set('editForm.recipient_type', 'group')"
                                    class="py-1.5 px-2.5 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $editForm['recipient_type'] === 'group' ? 'bg-purple-50 border-purple-600 text-purple-700' : 'bg-white border-slate-300 text-slate-600' }}"
                                >
                                    Kelompok
                                </button>
                            </div>

                            @if ($editForm['recipient_type'] === 'refugee')
                                <select 
                                    wire:model.live="editForm.refugee_id"
                                    class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 mb-2"
                                >
                                    <option value="">-- Pilih Kepala Keluarga --</option>
                                    @foreach ($editRefugees as $ref)
                                        <option value="{{ $ref->id }}">{{ $ref->head_name }} ({{ $ref->members }} jiwa)</option>
                                    @endforeach
                                </select>
                                @error('editForm.refugee_id') <p class="text-xs text-rose-500 mb-2">{{ $message }}</p> @enderror
                            @endif

                            <input 
                                type="text" 
                                wire:model="editForm.recipient_note"
                                placeholder="{{ $editForm['recipient_type'] === 'group' ? 'Keterangan kelompok penerima (wajib)' : 'Catatan tambahan (opsional)' }}"
                                class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800"
                            />
                            @error('editForm.recipient_note') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Alasan Koreksi</label>
                            <input 
                                type="text" 
                                wire:model="editForm.reason"
                                placeholder="Contoh: Koreksi jumlah dus yang diserahkan"
                                class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Ganti Foto Bukti (Opsional)</label>
                            <input 
                                type="file" 
                                wire:model="editPhoto" 
                                accept="image/*"
                                class="w-full text-xs text-slate-600 border border-slate-300 rounded-xl p-1"
                            />
                            @error('editPhoto') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 pt-4 flex items-center justify-end space-x-3 border-t border-slate-100">
                        <button 
                            type="button" 
                            wire:click="closeModal"
                            class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="px-5 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer"
                        >
                            Simpan Koreksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 4: Pembatalan Penyaluran (Hapus pada hari yang sama) -->
    @if ($activeModal === 'cancel' && $activeDistribution)
        @php $cancelDistribution = $activeDistribution; @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 overflow-y-auto">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="closeModal"></div>

            <div class="relative bg-white rounded-3xl max-w-md w-full p-6 sm:p-8 shadow-2xl border border-slate-100 z-10 my-8">
                <form wire:submit.prevent="confirmCancel">
                    <div class="flex items-center space-x-3 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Batalkan Penyaluran Bantuan</h3>
                            <p class="text-xs text-slate-500">{{ $cancelDistribution->aidPackage?->name ?? $cancelDistribution->item?->name }} ({{ $cancelDistribution->quantity }})</p>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div class="p-3 bg-rose-50 border border-rose-200 rounded-2xl text-xs text-rose-800 space-y-1">
                            <p class="font-bold">Konfirmasi Pembatalan Penyaluran</p>
                            <p>Stok barang yang disalurkan akan <strong>dikembalikan ke gudang posko</strong> dan status donasi terkait akan disesuaikan kembali secara otomatis.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">
                                Alasan Pembatalan <span class="text-rose-500">*</span>
                            </label>
                            <textarea 
                                wire:model="cancelReason"
                                rows="3"
                                placeholder="Tuliskan alasan pembatalan penyaluran (misal: Salah input keluarga penerima / batal diserahkan)..."
                                class="w-full py-2 px-3 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500 text-slate-800 placeholder-slate-400"
                            ></textarea>
                            @error('cancelReason') <p class="text-xs text-rose-500 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-6 pt-4 flex items-center justify-end space-x-3 border-t border-slate-100">
                        <button 
                            type="button" 
                            wire:click="closeModal"
                            class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl transition"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl shadow-xs transition cursor-pointer"
                        >
                            Ya, Batalkan Penyaluran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
