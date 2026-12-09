{{-- Halaman Tugas Relawan (PBI-20) --}}
<div class="space-y-4">

    {{-- Breadcrumb --}}
    <nav class="flex items-center gap-1.5 text-[11px] text-slate-400" aria-label="Breadcrumb">
        <a href="{{ route('admin.dashboard') }}" wire:navigate class="transition hover:text-slate-600">Beranda</a>
        <span>/</span>
        <span class="font-medium text-slate-600">Tugas Relawan</span>
    </nav>

    {{-- Judul halaman --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Tugas Relawan</h1>
            <p class="mt-0.5 text-xs text-slate-500">
                Buat tugas, dapatkan rekomendasi relawan yang cocok, dan kirim penawaran
            </p>
        </div>

        @if ($this->isCoordinator())
            <button type="button" wire:click="openCreate"
                    class="inline-flex shrink-0 items-center gap-1.5 rounded-[4px] bg-blue-600 px-3.5 py-2 text-xs font-medium text-white transition hover:bg-blue-700">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Buat Tugas
            </button>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

        {{-- Kolom kiri --}}
        <div class="space-y-4 lg:col-span-2">

            {{-- Daftar tugas --}}
            <div class="overflow-hidden rounded-[6px] border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                    <p class="text-sm font-semibold text-slate-900">
                        {{ $this->isCoordinator() ? 'Daftar tugas' : 'Tugas saya' }}
                    </p>

                    <div class="flex items-center gap-1">
                        @php
                            $filterTabs = $this->isCoordinator()
                                ? ['semua' => 'Semua', 'terbuka' => 'Terbuka', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai']
                                : ['semua' => 'Semua', 'ditawarkan' => 'Ditawarkan', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'];
                            $filterCounts = $this->isCoordinator() ? $counts : $myCounts;
                            $activeFilter = $this->isCoordinator() ? $statusFilter : $myStatusFilter;
                        @endphp
                        @foreach ($filterTabs as $key => $label)
                            <button type="button" wire:click="{{ $this->isCoordinator() ? "setFilter('{$key}')" : "setMyFilter('{$key}')" }}"
                                    class="rounded-[4px] px-2 py-0.5 text-[10px] font-medium transition {{ $activeFilter === $key ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-200' : 'text-slate-400 hover:bg-slate-50 hover:text-slate-600' }}">
                                {{ $label }} {{ $filterCounts[$key] ?? 0 }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <table class="w-full border-collapse text-left">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-medium uppercase tracking-wide text-slate-400">
                            <th class="px-4 py-2 font-medium">Tugas</th>
                            <th class="w-16 px-2 py-2 font-medium">Kuota</th>
                            <th class="w-24 px-2 py-2 font-medium">Status</th>
                            <th class="w-40 px-4 py-2 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($tasks as $task)
                            @php
                                $statusMap = [
                                    'terbuka' => ['Terbuka', 'bg-amber-100 text-amber-700'],
                                    'berjalan' => ['Berjalan', 'bg-blue-100 text-blue-700'],
                                    'selesai' => ['Selesai', 'bg-emerald-100 text-emerald-700'],
                                    'dibatalkan' => ['Dibatalkan', 'bg-rose-100 text-rose-700'],
                                ];
                                [$statusLabel, $statusClass] = $statusMap[$task->status] ?? [ucfirst($task->status), 'bg-slate-100 text-slate-600'];
                                $mine = $myAssignments[$task->id] ?? null;
                            @endphp

                            <tr class="align-middle transition hover:bg-slate-50/60">
                                <td class="px-4 py-2.5">
                                    <p class="text-[11px] font-medium leading-snug text-slate-800">
                                        {{ $task->title }}@if ($task->sos_request_id) <span class="font-normal text-slate-400">(dari SOS #{{ str_pad($task->sos_request_id, 2, '0', STR_PAD_LEFT) }})</span>@endif
                                    </p>

                                    @if ($mine)
                                        @php
                                            $offerMap = [
                                                'ditawarkan' => ['Penawaran masuk', 'bg-amber-50 text-amber-700'],
                                                'diterima' => ['Diterima', 'bg-blue-50 text-blue-700'],
                                                'selesai' => ['Selesai', 'bg-emerald-50 text-emerald-700'],
                                                'ditolak' => ['Ditolak', 'bg-rose-50 text-rose-700'],
                                            ];
                                            [$offerLabel, $offerClass] = $offerMap[$mine->status] ?? [ucfirst($mine->status), 'bg-slate-100 text-slate-600'];
                                        @endphp
                                        <span class="mt-1 inline-flex items-center rounded-[3px] px-1.5 py-0.5 text-[10px] font-medium {{ $offerClass }}">
                                            {{ $offerLabel }}
                                        </span>
                                    @endif
                                </td>

                                <td class="px-2 py-2.5 text-[11px] text-slate-500">{{ (int) $task->taken }}/{{ $task->quota }}</td>

                                <td class="px-2 py-2.5">
                                    <span class="inline-flex items-center rounded-[3px] px-1.5 py-0.5 text-[10px] font-medium {{ $statusClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>

                                <td class="px-4 py-2.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if ($this->isCoordinator())
                                            @if (in_array($task->status, ['terbuka', 'berjalan'], true))
                                                <button type="button" wire:click="openEdit({{ $task->id }})"
                                                        class="rounded-[4px] border border-slate-300 bg-white px-2.5 py-1 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50">
                                                    Ubah
                                                </button>
                                            @endif

                                            @if ($task->status === 'terbuka')
                                                <button type="button" wire:click="requestCancel({{ $task->id }})"
                                                        class="rounded-[4px] bg-rose-600 px-2.5 py-1 text-[10px] font-medium text-white transition hover:bg-rose-700">
                                                    Batalkan
                                                </button>
                                            @endif

                                            <button type="button" wire:click="openDetail({{ $task->id }})"
                                                    class="rounded-[4px] border border-slate-300 bg-white px-2.5 py-1 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50">
                                                Detail
                                            </button>
                                        @else
                                            @if ($mine && $mine->status === 'ditawarkan' && in_array($task->status, ['terbuka', 'berjalan'], true))
                                                <button type="button" wire:click="acceptOffer({{ $mine->id }})"
                                                        class="rounded-[4px] bg-blue-600 px-2.5 py-1 text-[10px] font-medium text-white transition hover:bg-blue-700">
                                                    Terima
                                                </button>
                                                <button type="button" wire:click="declineOffer({{ $mine->id }})"
                                                        class="rounded-[4px] border border-slate-300 bg-white px-2.5 py-1 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50">
                                                    Tolak
                                                </button>
                                            @endif
                                            <button type="button" wire:click="openDetail({{ $task->id }})"
                                                    class="rounded-[4px] border border-slate-300 bg-white px-2.5 py-1 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50">
                                                Detail
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-[11px] text-slate-400">
                                    Belum ada tugas pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Rekomendasi relawan --}}
            @if ($this->isCoordinator() && $showForm)
                <div class="overflow-hidden rounded-[6px] border border-slate-200 bg-white">
                    <div class="px-4 py-3">
                        <p class="text-sm font-semibold text-slate-900">
                            Rekomendasi relawan &middot; {{ $skillName ?? 'pilih keahlian' }}
                        </p>
                    </div>

                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                <th class="px-4 py-2 font-medium">Relawan</th>
                                <th class="w-20 px-2 py-2 font-medium">Jarak</th>
                                <th class="w-24 px-2 py-2 font-medium">Tugas aktif</th>
                                <th class="w-24 px-4 py-2 text-right font-medium">Pilih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recommendations as $row)
                                <tr class="{{ $row['selected'] ? 'bg-blue-50/70' : 'hover:bg-slate-50/60' }} transition">
                                    <td class="px-4 py-2.5 text-[11px] font-medium text-slate-800">{{ $row['name'] }}</td>
                                    <td class="px-2 py-2.5 text-[11px] text-slate-500">
                                        {{ $row['distance'] !== null ? number_format($row['distance'], 1, ',', '.').' km' : '-' }}
                                    </td>
                                    <td class="px-2 py-2.5 text-[11px] text-slate-500">{{ $row['active'] }}</td>
                                    <td class="px-4 py-2.5 text-right">
                                        <button type="button" wire:click="toggleProfile({{ $row['profile_id'] }})"
                                                class="rounded-[4px] border px-2.5 py-1 text-[10px] font-medium transition {{ $row['selected'] ? 'border-blue-200 bg-blue-100 text-blue-700 hover:bg-blue-200' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50' }}">
                                            {{ $row['selected'] ? 'Dipilih' : 'Pilih' }}
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-[11px] text-slate-400">
                                        {{ $skillName ? 'Belum ada relawan berstatus Siap dengan keahlian ini yang bebas jadwal bentrok.' : 'Rekomendasi muncul setelah keahlian dan jadwal diisi.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <p class="border-t border-slate-100 px-4 py-2.5 text-[10px] leading-relaxed text-slate-400">
                        Diurutkan berdasarkan jarak domisili lalu jumlah tugas aktif; relawan dengan jadwal bentrok tidak ditampilkan.
                    </p>
                </div>
            @endif
        </div>

        {{-- Kolom kanan --}}
        <div class="lg:col-span-1">
            <div class="lg:sticky lg:top-20">
                @if ($showForm)
                    <div class="overflow-hidden rounded-[6px] border border-slate-200 bg-white">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $editingId ? 'Ubah tugas: '.$title : 'Buat tugas' }}
                            </p>
                        </div>

                        <form wire:submit="{{ $editingId ? 'saveChanges' : 'sendOffers' }}" class="space-y-3 px-4 py-3.5">

                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-700">Sumber</label>
                                <select wire:model.live="sosRequestId"
                                        class="w-full rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                    <option value="">Tanpa SOS</option>
                                    @foreach ($sosOptions as $sos)
                                        <option value="{{ $sos->id }}">
                                            SOS #{{ str_pad($sos->id, 2, '0', STR_PAD_LEFT) }} &middot; {{ $sos->requester->name }} &middot; {{ $sos->people_count }} orang
                                        </option>
                                    @endforeach
                                </select>
                                @error('sosRequestId')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-700">Judul tugas</label>
                                <input type="text" wire:model="title" placeholder="Evakuasi lansia RW 07"
                                       class="w-full rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 placeholder:text-slate-300 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                @error('title')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-700">Deskripsi</label>
                                <textarea wire:model="description" rows="3" placeholder="Bantu evakuasi 2 lansia dan 4 warga ke GOR Baleendah"
                                          class="w-full resize-none rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] leading-relaxed text-slate-800 placeholder:text-slate-300 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100"></textarea>
                                @error('description')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Keahlian</label>
                                    <select wire:model.live="skillId"
                                            class="w-full rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                        <option value="">Pilih</option>
                                        @foreach ($skills as $skill)
                                            <option value="{{ $skill->id }}">{{ $skill->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('skillId')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Kuota</label>
                                    <input type="number" wire:model.live="quota" min="1" max="50"
                                           class="w-full rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                    @error('quota')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Mulai</label>
                                    <input type="datetime-local" wire:model.live="startAt"
                                           class="w-full rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                    @error('startAt')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Selesai</label>
                                    <input type="datetime-local" wire:model.live="endAt"
                                           class="w-full rounded-[4px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-400 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                    @error('endAt')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            {{-- Peta lokasi --}}
                            <div class="relative h-32 overflow-hidden rounded-[4px] border border-slate-200">
                                <svg class="h-full w-full" viewBox="0 0 300 128" preserveAspectRatio="none" aria-hidden="true">
                                    <rect width="300" height="128" fill="#f8fafc" />
                                    <rect x="0" y="0" width="96" height="46" fill="#dcfce7" />
                                    <rect x="196" y="0" width="104" height="38" fill="#dcfce7" />
                                    <rect x="0" y="84" width="70" height="44" fill="#dcfce7" />
                                    <rect x="232" y="76" width="68" height="52" fill="#dcfce7" />
                                    <path d="M-10 96 C 60 96, 90 40, 160 40 S 250 78, 310 62" fill="none" stroke="#bae6fd" stroke-width="14" />
                                    <path d="M0 62 L 300 46" stroke="#e2e8f0" stroke-width="8" />
                                    <path d="M0 62 L 300 46" stroke="#ffffff" stroke-width="4" />
                                    <path d="M150 0 L 168 128" stroke="#e2e8f0" stroke-width="7" />
                                    <path d="M150 0 L 168 128" stroke="#ffffff" stroke-width="3" />
                                    <path d="M0 112 L 300 104" stroke="#e2e8f0" stroke-width="6" />
                                    <path d="M0 112 L 300 104" stroke="#ffffff" stroke-width="2.5" />
                                    <g transform="translate(205 62)">
                                        <path d="M0 12 C 6 4, 8 1, 8 -4 A 8 8 0 1 0 -8 -4 C -8 1, -6 4, 0 12 Z" fill="#dc2626" />
                                        <circle cx="0" cy="-4" r="3" fill="#ffffff" />
                                    </g>
                                </svg>

                                <select wire:model.live="shelterId"
                                        title="Posko lokasi tugas"
                                        class="absolute right-2 top-2 max-w-[58%] rounded-[3px] border border-slate-200 bg-white/95 px-1.5 py-1 text-[10px] text-slate-600 shadow-sm focus:border-blue-400 focus:outline-none">
                                    <option value="">Pilih posko</option>
                                    @foreach ($shelters as $shelter)
                                        <option value="{{ $shelter->id }}">{{ $shelter->name }}</option>
                                    @endforeach
                                </select>

                                <div class="absolute bottom-2 left-2 flex gap-1">
                                    <input type="text" wire:model.live.debounce.500ms="lat" placeholder="Lat"
                                           aria-label="Latitude"
                                           class="w-[74px] rounded-[3px] border border-slate-200 bg-white/95 px-1.5 py-0.5 text-[10px] text-slate-600 shadow-sm focus:border-blue-400 focus:outline-none">
                                    <input type="text" wire:model.live.debounce.500ms="lng" placeholder="Lng"
                                           aria-label="Longitude"
                                           class="w-[74px] rounded-[3px] border border-slate-200 bg-white/95 px-1.5 py-0.5 text-[10px] text-slate-600 shadow-sm focus:border-blue-400 focus:outline-none">
                                </div>
                            </div>
                            @error('lat')<p class="text-[10px] text-rose-500">{{ $message }}</p>@enderror
                            @error('lng')<p class="text-[10px] text-rose-500">{{ $message }}</p>@enderror
                            @error('shelterId')<p class="text-[10px] text-rose-500">{{ $message }}</p>@enderror

                            <p class="text-[10px] text-slate-400">
                                Dipilih {{ count($selectedProfiles) }} dari kuota {{ $quota }} relawan.
                            </p>

                            <div class="flex gap-2 border-t border-slate-100 pt-3">
                                <button type="button" wire:click="closePanel"
                                        class="flex-1 rounded-[4px] border border-slate-300 bg-white py-2 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50">
                                    Batal
                                </button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="{{ $editingId ? 'saveChanges' : 'sendOffers' }}"
                                        class="flex-1 rounded-[4px] bg-blue-600 py-2 text-[11px] font-medium text-white transition hover:bg-blue-700 disabled:opacity-60">
                                    @if ($editingId)
                                        <span wire:loading.remove wire:target="saveChanges">
                                            {{ count($selectedProfiles) > 0 ? 'Kirim Penawaran ('.count($selectedProfiles).')' : 'Simpan Perubahan' }}
                                        </span>
                                        <span wire:loading wire:target="saveChanges">Menyimpan...</span>
                                    @else
                                        <span wire:loading.remove wire:target="sendOffers">Kirim Penawaran ({{ count($selectedProfiles) }})</span>
                                        <span wire:loading wire:target="sendOffers">Mengirim...</span>
                                    @endif
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif ($detailId)
                    <div class="overflow-hidden rounded-[6px] border border-slate-200 bg-white">
                        <div class="border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">{{ $this->isCoordinator() ? 'Detail tugas' : 'Tugas saya' }}</p>
                        </div>

                        @if ($detailTask)
                            <div class="space-y-3 px-4 py-3.5">
                                <div>
                                    <p class="text-[11px] font-semibold text-slate-900">{{ $detailTask->title }}</p>
                                    @if (! $this->isCoordinator() && $myAssignment)
                                        @php
                                            $myMap = [
                                                'ditawarkan' => ['Ditawarkan', 'bg-amber-100 text-amber-700'],
                                                'diterima' => ['Berjalan', 'bg-blue-100 text-blue-700'],
                                                'selesai' => ['Selesai', 'bg-emerald-100 text-emerald-700'],
                                                'ditolak' => ['Ditolak', 'bg-rose-100 text-rose-700'],
                                            ];
                                            [$myLabel, $myClass] = $myMap[$myAssignment->status] ?? [ucfirst($myAssignment->status), 'bg-slate-100 text-slate-600'];
                                        @endphp
                                        <span class="mt-1 inline-flex items-center rounded-[3px] px-1.5 py-0.5 text-[10px] font-medium {{ $myClass }}">{{ $myLabel }}</span>
                                    @endif
                                    <p class="mt-1 text-[10px] leading-relaxed text-slate-500">{{ $detailTask->description }}</p>
                                </div>

                                <dl class="space-y-1.5 text-[10px]">
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-400">Keahlian</dt>
                                        <dd class="text-right font-medium text-slate-700">{{ $detailTask->skill?->name ?? '-' }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-400">Kuota</dt>
                                        <dd class="text-right font-medium text-slate-700">
                                            {{ $detailTask->assignments()->whereIn('status', ['ditawarkan', 'diterima', 'selesai'])->count() }}/{{ $detailTask->quota }} terisi
                                        </dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-400">Jadwal</dt>
                                        <dd class="text-right font-medium text-slate-700">
                                            {{ $detailTask->start_at?->translatedFormat('d M Y H:i') }}
                                            &ndash; {{ $detailTask->end_at?->translatedFormat('d M Y H:i') }}
                                        </dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-400">Lokasi</dt>
                                        <dd class="text-right font-medium text-slate-700">{{ $detailTask->lat }}, {{ $detailTask->lng }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-3">
                                        <dt class="text-slate-400">Koordinator</dt>
                                        <dd class="text-right font-medium text-slate-700">{{ $detailTask->creator?->name ?? '-' }}</dd>
                                    </div>
                                </dl>

                                <div class="overflow-hidden rounded-[4px] border border-slate-200">
                                    <p class="border-b border-slate-100 bg-slate-50 px-3 py-2 text-[10px] font-medium uppercase tracking-wide text-slate-400">
                                        Status penawaran relawan
                                    </p>
                                    @if (empty($offers))
                                        <p class="px-3 py-4 text-center text-[10px] text-slate-400">Belum ada penawaran terkirim.</p>
                                    @else
                                        <div class="divide-y divide-slate-100">
                                            @foreach ($offers as $offer)
                                                @php
                                                    $offerMap = [
                                                        'ditawarkan' => ['Ditawarkan', 'bg-amber-100 text-amber-700'],
                                                        'diterima' => ['Diterima', 'bg-blue-100 text-blue-700'],
                                                        'selesai' => ['Selesai', 'bg-emerald-100 text-emerald-700'],
                                                        'ditolak' => ['Ditolak', 'bg-rose-100 text-rose-700'],
                                                    ];
                                                    [$offerLabel, $offerClass] = $offerMap[$offer->status] ?? [ucfirst($offer->status), 'bg-slate-100 text-slate-600'];
                                                @endphp
                                                <div class="flex items-center justify-between gap-2 px-3 py-2">
                                                    <p class="truncate text-[11px] text-slate-700">{{ $offer->name }}</p>
                                                    <div class="flex shrink-0 items-center gap-1.5">
                                                        <span class="rounded-[3px] px-1.5 py-0.5 text-[10px] font-medium {{ $offerClass }}">{{ $offerLabel }}</span>
                                                        @if ($this->isCoordinator() && $offer->status === 'ditolak' && in_array($detailTask->status, ['terbuka', 'berjalan'], true))
                                                            <button type="button" wire:click="reoffer({{ $offer->id }})"
                                                                    class="rounded-[3px] border border-slate-300 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-600 transition hover:bg-slate-50">
                                                                Tawar Ulang
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="border-t border-slate-100 pt-3">
                                    <p class="text-xs font-semibold text-slate-900">Laporan pelaksanaan</p>

                                    @if ($taskReports->isEmpty())
                                        <p class="mt-2 rounded-[4px] border border-dashed border-slate-200 px-3 py-4 text-center text-[10px] text-slate-400">
                                            {{ $this->isCoordinator() ? 'Belum ada laporan dari relawan untuk tugas ini.' : 'Belum ada laporan. Kirim check-in saat tiba di lokasi.' }}
                                        </p>
                                    @else
                                        <div class="mt-2 space-y-2">
                                            @foreach ($taskReports as $report)
                                                @php
                                                    $distance = $report->type === 'checkin' ? $report->distanceFromTaskMeters() : null;
                                                    $distanceLabel = $distance === null
                                                        ? null
                                                        : ($distance >= 1000
                                                            ? number_format($distance / 1000, 1, ',', '.').' km'
                                                            : number_format($distance, 0, ',', '.').' m');
                                                @endphp

                                                <div class="rounded-[5px] border border-slate-200 bg-white p-3">
                                                    <div class="flex items-start justify-between gap-2">
                                                        <p class="text-[11px] font-semibold text-slate-800">
                                                            {{ $report->typeLabel() }} &middot; {{ $report->created_at?->format('H.i') }}
                                                        </p>
                                                        @if ($report->isConfirmed())
                                                            <span class="shrink-0 rounded-[3px] bg-emerald-100 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700">Dikonfirmasi</span>
                                                        @else
                                                            <span class="shrink-0 rounded-[3px] bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Belum dikonfirmasi</span>
                                                        @endif
                                                    </div>

                                                    @if ($this->isCoordinator())
                                                        <p class="mt-0.5 text-[10px] text-slate-400">
                                                            {{ $report->assignment?->volunteerProfile?->user?->name ?? 'Relawan' }}
                                                        </p>
                                                    @endif

                                                    @if ($distanceLabel !== null)
                                                        <p class="mt-1 text-[10px] {{ $distance > 1000 ? 'font-medium text-amber-600' : 'text-slate-500' }}">
                                                            GPS {{ number_format((float) $report->lat, 3, ',', '.') }}, {{ number_format((float) $report->lng, 3, ',', '.') }}
                                                            &middot; {{ $distanceLabel }} dari lokasi tugas
                                                            @if ($distance > 1000)
                                                                &middot; &gt;1 km, mohon konfirmasi ke koordinator
                                                            @endif
                                                        </p>
                                                    @endif

                                                    @if ($report->note)
                                                        <p class="mt-1 text-[11px] leading-relaxed text-slate-600">{{ $report->note }}</p>
                                                    @endif

                                                    @php
                                                        $photoPaths = array_values(array_filter(
                                                            $report->photoPaths(),
                                                            fn (string $path) => \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
                                                        ));
                                                    @endphp

                                                    @if ($photoPaths !== [])
                                                        <div class="mt-2 grid grid-cols-3 gap-1.5">
                                                            @foreach ($photoPaths as $photoPath)
                                                                <a href="{{ asset('storage/'.$photoPath) }}" target="_blank" rel="noopener"
                                                                   class="block overflow-hidden rounded-[4px] border border-slate-200">
                                                                    <img src="{{ asset('storage/'.$photoPath) }}" alt="Foto laporan"
                                                                         class="h-16 w-full object-cover">
                                                                </a>
                                                            @endforeach
                                                        </div>
                                                    @endif

                                                    <p class="mt-1 text-[10px] text-slate-400">
                                                        {{ $photoPaths === [] ? 'Tanpa foto' : count($photoPaths).' foto' }}
                                                    </p>

                                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                                        @if ($this->isCoordinator())
                                                            @if (! $report->isConfirmed())
                                                                <button type="button" wire:click="confirmReport({{ $report->id }})"
                                                                        class="rounded-[4px] bg-emerald-600 px-2.5 py-1 text-[10px] font-medium text-white transition hover:bg-emerald-700">
                                                                    Konfirmasi
                                                                </button>
                                                            @endif
                                                        @elseif (! $report->isConfirmed())
                                                            <button type="button" wire:click="editReport({{ $report->id }})"
                                                                    class="rounded-[4px] border border-slate-300 bg-white px-2.5 py-1 text-[10px] font-medium text-slate-700 transition hover:bg-slate-50">
                                                                Ubah
                                                            </button>
                                                            <button type="button" wire:click="requestDeleteReport({{ $report->id }})"
                                                                    class="rounded-[4px] bg-rose-600 px-2.5 py-1 text-[10px] font-medium text-white transition hover:bg-rose-700">
                                                                Hapus
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    @unless ($this->isCoordinator())
                                        @if ($myAssignment && $myAssignment->status === 'diterima' && in_array($detailTask->status, ['terbuka', 'berjalan'], true))
                                            <button type="button" wire:click="openReportModal({{ $detailTask->id }}, 'checkin')"
                                                    class="mt-3 w-full rounded-[4px] bg-blue-600 py-2.5 text-[11px] font-semibold text-white transition hover:bg-blue-700">
                                                Tambah Laporan
                                            </button>
                                        @endif
                                    @endunless
                                </div>

                                @if ($this->isCoordinator() && in_array($detailTask->status, ['terbuka', 'berjalan'], true))
                                    <button type="button" wire:click="completeTask({{ $detailTask->id }})"
                                            wire:confirm="Tandai tugas ini selesai? Relawan yang ditugaskan akan menerima notifikasi."
                                            class="w-full rounded-[4px] bg-emerald-600 py-2 text-[11px] font-medium text-white transition hover:bg-emerald-700">
                                        Selesaikan Tugas
                                    </button>
                                @endif

                                <button type="button" wire:click="closePanel"
                                        class="w-full rounded-[4px] border border-slate-300 bg-white py-2 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50">
                                    Tutup
                                </button>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rounded-[6px] border border-dashed border-slate-200 bg-white px-4 py-8 text-center">
                        <p class="text-[11px] font-medium text-slate-600">
                            {{ $this->isCoordinator() ? 'Belum ada tugas yang dipilih' : 'Pilih tugas untuk melihat detail' }}
                        </p>
                        <p class="mt-1 text-[10px] leading-relaxed text-slate-400">
                            @if ($this->isCoordinator())
                                Tekan Buat Tugas untuk menyusun tugas baru, atau Ubah pada daftar tugas.
                            @else
                                Tekan Detail pada daftar tugas untuk melihat jadwal dan status penawaran Anda.
                            @endif
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal tambah/ubah laporan pelaksanaan --}}
    @if ($showReportModal)
        @php
            $mapLat = is_numeric($reportLat) ? (float) $reportLat : (float) ($detailTask?->lat ?? 0);
            $mapLng = is_numeric($reportLng) ? (float) $reportLng : (float) ($detailTask?->lng ?? 0);
            $photoTotal = count($reportExistingPhotos) + count($reportPhotos);
        @endphp

        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true"
             x-data
             x-init="
                const locateReport = () => {
                    if ($wire.reportType !== 'checkin' || $wire.reportLat || $wire.reportLng) { return; }
                    if (! navigator.geolocation) { return; }
                    navigator.geolocation.getCurrentPosition((position) => {
                        const lat = position.coords.latitude.toFixed(7);
                        const lng = position.coords.longitude.toFixed(7);
                        $wire.set('reportLat', lat);
                        $wire.set('reportLng', lng);
                        window.dispatchEvent(new CustomEvent('report-location-updated', {
                            detail: { lat: Number(lat), lng: Number(lng) },
                        }));
                    }, () => {}, { enableHighAccuracy: true, timeout: 8000, maximumAge: 60000 });
                };
                locateReport();
                $wire.$watch('reportType', locateReport);
             ">
            <div class="absolute inset-0 bg-slate-900/50" wire:click="closeReportModal"></div>
            <div class="relative w-full max-w-md overflow-y-auto rounded-[6px] bg-white p-5 shadow-lg" style="max-height: 92vh;">
                <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                    <button type="button" wire:click="closeReportModal" aria-label="Tutup"
                            class="-ml-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[4px] text-slate-500 transition hover:bg-slate-100 hover:text-slate-700">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24">
                            <path d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>
                    <h3 class="text-sm font-semibold text-slate-900">{{ $editingReportId ? 'Ubah Laporan' : 'Tambah Laporan' }}</h3>
                </div>

                <form wire:submit="{{ $editingReportId ? 'updateReport' : 'saveReport' }}" class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Jenis laporan</label>
                        <select wire:model.live="reportType"
                                class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-2 text-[11px] text-slate-800 focus:border-blue-500 focus:outline-none">
                            @foreach (\App\Livewire\Volunteer\TaskManager::REPORT_TYPES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('reportType')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div wire:ignore
                         class="relative overflow-hidden rounded-[4px] border border-slate-200 bg-slate-100"
                         x-data="{
                            map: null,
                            marker: null,
                            init() {
                                const start = () => {
                                    if (typeof L === 'undefined') { setTimeout(start, 150); return; }
                                    this.map = L.map(this.$refs.canvas, {
                                        zoomControl: false,
                                        dragging: false,
                                        scrollWheelZoom: false,
                                        doubleClickZoom: false,
                                        boxZoom: false,
                                        keyboard: false,
                                        attributionControl: false,
                                    }).setView([@js($mapLat), @js($mapLng)], 15);
                                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18 }).addTo(this.map);
                                    this.marker = L.circleMarker([@js($mapLat), @js($mapLng)], {
                                        radius: 7,
                                        color: '#dc2626',
                                        fillColor: '#dc2626',
                                        fillOpacity: 1,
                                        weight: 2,
                                    }).addTo(this.map);
                                    setTimeout(() => this.map && this.map.invalidateSize(), 150);
                                };
                                start();
                            },
                            move(lat, lng) {
                                if (! this.map || ! this.marker) { return; }
                                const point = [Number(lat), Number(lng)];
                                this.marker.setLatLng(point);
                                this.map.setView(point, 15);
                            },
                         }"
                         x-on:report-location-updated.window="move($event.detail.lat, $event.detail.lng)">
                        <div x-ref="canvas" class="w-full" style="height: 9rem;" role="img" aria-label="Peta lokasi laporan"></div>
                    </div>

                    @if ($reportType === 'checkin' && $reportDistance !== null && $reportDistance > 1000)
                        <div class="rounded-[4px] border border-amber-200 bg-amber-50 px-3 py-2">
                            <p class="text-[11px] font-medium text-amber-700">
                                Lokasi Anda {{ number_format($reportDistance / 1000, 1, ',', '.') }} km dari lokasi tugas
                            </p>
                            <p class="mt-0.5 text-[10px] text-amber-600">Check-in tetap dicatat bersama lokasi GPS Anda.</p>
                        </div>
                    @endif

                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">
                            Catatan
                            @if (in_array($reportType, ['progres', 'selesai'], true))
                                <span class="font-normal text-slate-400">(wajib)</span>
                            @endif
                        </label>
                        <textarea wire:model="reportNote" rows="3" maxlength="1000"
                                  placeholder="{{ $reportType === 'checkin' ? 'Kondisi awal di lokasi tugas' : 'Tulis perkembangan atau hasil tugas' }}"
                                  class="w-full resize-none rounded-[4px] border border-slate-300 px-2.5 py-1.5 text-[11px] leading-relaxed text-slate-800 focus:border-blue-500 focus:outline-none"></textarea>
                        @error('reportNote')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">
                            Foto <span class="font-normal text-slate-400">(maksimal 3)</span>
                        </label>

                        @if ($reportExistingPhotos !== [])
                            <div class="mb-2 grid grid-cols-4 gap-1.5">
                                @foreach ($reportExistingPhotos as $existingPhoto)
                                    <div class="relative overflow-hidden rounded-[4px] border border-slate-200" wire:key="existing-photo-{{ md5($existingPhoto) }}">
                                        <img src="{{ asset('storage/'.$existingPhoto) }}" alt="Foto laporan"
                                             class="h-12 w-full object-cover">
                                        <button type="button" wire:click="removeExistingReportPhoto('{{ $existingPhoto }}')"
                                                class="absolute right-1 top-1 rounded-[3px] bg-rose-600 px-1 py-0.5 text-[10px] font-semibold text-white">
                                            Hapus
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <label for="report-photo-input"
                               class="flex cursor-pointer items-center rounded-[4px] border border-slate-300 px-2.5 py-2 text-[11px] text-slate-600 transition hover:border-blue-400 {{ $photoTotal >= 3 ? 'cursor-not-allowed bg-slate-50' : 'bg-white' }}">
                            <span>{{ $photoTotal > 0 ? $photoTotal.' foto dipilih' : 'Pilih foto' }}</span>
                            <input id="report-photo-input" type="file" wire:model="reportPhotos" accept="image/*" multiple
                                   class="sr-only" @disabled($photoTotal >= 3)>
                        </label>

                        <div wire:loading wire:target="reportPhotos" class="mt-1 text-[10px] text-slate-400">Mengunggah foto...</div>
                        @error('reportPhotos')<p class="mt-1 text-[10px] text-rose-500">{{ $message }}</p>@enderror
                        @foreach ($errors->getMessages() as $errorKey => $errorMessages)
                            @if (str_starts_with($errorKey, 'reportPhotos.'))
                                @foreach ($errorMessages as $errorMessage)
                                    <p class="mt-1 text-[10px] text-rose-500">{{ $errorMessage }}</p>
                                @endforeach
                            @endif
                        @endforeach
                    </div>

                    <button type="submit" wire:loading.attr="disabled" wire:target="{{ $editingReportId ? 'updateReport' : 'saveReport' }}"
                            class="mt-1 w-full rounded-[4px] bg-blue-600 py-2.5 text-[11px] font-semibold text-white transition hover:bg-blue-700 disabled:opacity-60">
                        {{ $editingReportId ? 'Simpan Perubahan' : 'Kirim Laporan' }}
                    </button>

                    <p class="text-[10px] leading-relaxed text-slate-400">
                        Laporan dapat diubah atau dihapus selama belum dikonfirmasi koordinator.
                    </p>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal penolakan penawaran --}}
    @if ($showDeclineModal)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50" wire:click="dismissDeclineModal"></div>
            <div class="relative w-full max-w-md rounded-[6px] bg-white p-5 shadow-lg">
                <h3 class="text-sm font-semibold text-slate-900">Tolak penawaran tugas?</h3>
                @if ($declineTaskTitle !== '')
                    <p class="mt-1 text-[11px] font-medium text-slate-600">"{{ $declineTaskTitle }}"</p>
                @endif
                <p class="mt-2 text-[11px] leading-relaxed text-slate-500">
                    Penolakan wajib disertai alasan agar koordinator dapat menawarkan tugas ke relawan lain.
                </p>

                <div class="mt-4">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Alasan (wajib)</label>
                    <select wire:model.live="declineReasonOption"
                            class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-2 text-[11px] text-slate-800 focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih alasan penolakan</option>
                        @foreach (\App\Livewire\Volunteer\TaskManager::DECLINE_REASONS as $reasonOption)
                            <option value="{{ $reasonOption }}">{{ $reasonOption }}</option>
                        @endforeach
                        <option value="lainnya">Lainnya</option>
                    </select>
                    @error('declineReasonOption')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>

                @if ($declineReasonOption === 'lainnya')
                    <div class="mt-3">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Alasan lainnya</label>
                        <textarea wire:model="declineReasonOther" rows="3" maxlength="200"
                                  placeholder="Tulis alasan penolakan"
                                  class="w-full rounded-[4px] border border-slate-300 px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-500 focus:outline-none"></textarea>
                        @error('declineReasonOther')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="dismissDeclineModal"
                            class="rounded-[4px] border border-slate-300 bg-white px-3.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50">
                        Kembali
                    </button>
                    <button type="button" wire:click="submitDecline" wire:loading.attr="disabled" wire:target="submitDecline"
                            class="rounded-[4px] bg-rose-600 px-3.5 py-1.5 text-[11px] font-medium text-white transition hover:bg-rose-700 disabled:opacity-60">
                        Tolak Penawaran
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal konfirmasi hapus laporan --}}
    @if ($showDeleteReportModal)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50" wire:click="dismissDeleteReportModal"></div>
            <div class="relative w-full max-w-sm rounded-[6px] bg-white p-5 shadow-lg">
                <h3 class="text-sm font-semibold text-slate-900">Hapus laporan "{{ $deletingReportLabel }}"?</h3>
                <p class="mt-2 text-[11px] leading-relaxed text-slate-500">
                    Laporan dan seluruh fotonya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.
                </p>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="dismissDeleteReportModal"
                            class="rounded-[4px] border border-slate-300 bg-white px-3.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50">
                        Kembali
                    </button>
                    <button type="button" wire:click="confirmDeleteReport" wire:loading.attr="disabled" wire:target="confirmDeleteReport"
                            class="rounded-[4px] bg-rose-600 px-3.5 py-1.5 text-[11px] font-medium text-white transition hover:bg-rose-700 disabled:opacity-60">
                        Hapus Laporan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal pembatalan tugas --}}
    @if ($showCancelModal)
        <div class="fixed inset-0 z-[70] flex items-center justify-center p-4" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/50" wire:click="dismissCancelModal"></div>
            <div class="relative w-full max-w-md rounded-[6px] bg-white p-5 shadow-lg">
                <h3 class="text-sm font-semibold text-slate-900">Batalkan tugas "{{ $cancelTaskTitle }}"?</h3>
                <p class="mt-2 text-[11px] leading-relaxed text-slate-500">
                    Tugas yang belum berjalan dapat dibatalkan. Seluruh penawaran ikut dibatalkan dan relawan menerima notifikasi.
                </p>

                <div class="mt-4">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-700">Alasan (wajib)</label>
                    <select wire:model.live="cancelReason"
                            class="w-full rounded-[4px] border border-slate-300 bg-white px-2.5 py-2 text-[11px] text-slate-800 focus:border-blue-500 focus:outline-none">
                        <option value="">Pilih alasan pembatalan</option>
                        @foreach (\App\Livewire\Volunteer\TaskManager::CANCEL_REASONS as $reasonOption)
                            <option value="{{ $reasonOption }}">{{ $reasonOption }}</option>
                        @endforeach
                        <option value="lainnya">Lainnya</option>
                    </select>
                    @error('cancelReason')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>

                @if ($cancelReason === 'lainnya')
                    <div class="mt-3">
                        <label class="mb-1 block text-[11px] font-semibold text-slate-700">Alasan lainnya</label>
                        <textarea wire:model="cancelReasonOther" rows="3" maxlength="200"
                                  placeholder="Tulis alasan pembatalan"
                                  class="w-full rounded-[4px] border border-slate-300 px-2.5 py-1.5 text-[11px] text-slate-800 focus:border-blue-500 focus:outline-none"></textarea>
                        @error('cancelReasonOther')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                @endif

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" wire:click="dismissCancelModal"
                            class="rounded-[4px] border border-slate-300 bg-white px-3.5 py-1.5 text-[11px] font-medium text-slate-700 transition hover:bg-slate-50">
                        Kembali
                    </button>
                    <button type="button" wire:click="cancelTask({{ $cancelTaskId }})" wire:loading.attr="disabled" wire:target="cancelTask"
                            class="rounded-[4px] bg-rose-600 px-3.5 py-1.5 text-[11px] font-medium text-white transition hover:bg-rose-700 disabled:opacity-60">
                        Batalkan Tugas
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Notifikasi --}}
    @if ($notification)
        <div class="fixed left-4 right-4 top-4 z-[80] mx-auto max-w-lg rounded-lg px-4 py-3 text-sm text-white shadow-xl {{ $notificationType === 'success' ? 'bg-emerald-600' : ($notificationType === 'warning' ? 'bg-amber-600' : 'bg-rose-600') }}">
            <div class="flex items-start justify-between gap-3">
                <span>{{ $notification }}</span>
                <button type="button" wire:click="dismissNotification" class="shrink-0 text-white/80 hover:text-white" aria-label="Tutup notifikasi">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    @endif
</div>
