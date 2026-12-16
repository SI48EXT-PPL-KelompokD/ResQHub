@extends('layouts.admin', ['title' => 'Verifikasi Donasi Dana'])

@section('content')
    @php
        $badge = [
            'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200/80',
            'terverifikasi' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            'ditolak' => 'bg-red-50 text-red-700 border-red-200/60',
            'dibatalkan' => 'bg-slate-100 text-slate-600 border-slate-200/60',
        ];
    @endphp

    <div class="space-y-6">
        @if (session('success'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-2xs">
                {{ session('success') }}
            </div>
        @endif

        @foreach (['status', 'decision', 'note'] as $key)
            @error($key)
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-2xs">
                    {{ $message }}
                </div>
            @enderror
        @endforeach

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Verifikasi Donasi Dana</h1>
                <p class="text-sm text-slate-500 mt-0.5">PBI-15 · Antrean verifikasi bukti transfer donasi dana resmi</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="rounded-xl border border-amber-200/80 bg-amber-50 px-3.5 py-2 text-xs">
                    <span class="text-amber-700 font-medium">Menunggu:</span>
                    <span class="font-bold text-amber-900 ml-1">{{ $pendingCount }}</span>
                </div>
                <div class="rounded-xl border border-emerald-200/80 bg-emerald-50 px-3.5 py-2 text-xs">
                    <span class="text-emerald-700 font-medium">Terverifikasi:</span>
                    <span class="font-bold text-emerald-900 ml-1">Rp{{ number_format($verifiedTotal, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('admin.fund-donations.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            <div>
                <label for="disaster_event_id" class="block text-xs font-semibold text-slate-700 mb-1.5">Kejadian</label>
                <select id="disaster_event_id" name="disaster_event_id" onchange="this.form.submit()"
                        class="w-full py-2.5 px-3.5 bg-white text-slate-800 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-2xs">
                    <option value="">Semua kejadian</option>
                    @foreach ($events as $event)
                        <option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-semibold text-slate-700 mb-1.5">Status</label>
                <select id="status" name="status" onchange="this.form.submit()"
                        class="w-full py-2.5 px-3.5 bg-white text-slate-800 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-2xs">
                    <option value="menunggu_verifikasi" @selected($statusFilter === 'menunggu_verifikasi')>Menunggu Verifikasi</option>
                    <option value="terverifikasi" @selected($statusFilter === 'terverifikasi')>Terverifikasi</option>
                    <option value="ditolak" @selected($statusFilter === 'ditolak')>Ditolak</option>
                    <option value="dibatalkan" @selected($statusFilter === 'dibatalkan')>Dibatalkan</option>
                    <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                </select>
            </div>

            <div class="flex sm:justify-end">
                <a href="{{ route('admin.fund-donations.index') }}"
                   class="inline-flex min-h-10 items-center px-4 py-2 text-xs font-medium text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg shadow-2xs transition">
                    Reset Filter
                </a>
            </div>
        </form>

        <!-- Tabel Antrean (Gaya PBI-14) -->
        <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs">
            <div class="border border-slate-200/80 rounded-lg overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50/70 text-slate-500 text-[11px] font-semibold uppercase tracking-wider border-b border-slate-200/80">
                        <tr>
                            <th class="py-3 px-4">KODE & DIKIRIM</th>
                            <th class="py-3 px-4">DONATUR</th>
                            <th class="py-3 px-4">NOMINAL & REKENING</th>
                            <th class="py-3 px-4 text-center">STATUS</th>
                            <th class="py-3 px-4">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($donations as $item)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4">
                                    <span class="font-mono font-semibold text-slate-900 block">{{ $item->code }}</span>
                                    <span class="text-[11px] text-slate-400 block mt-0.5">{{ $item->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-slate-800 block">{{ $item->donor?->name ?? 'Donatur' }}</span>
                                    <span class="text-[11px] text-slate-400 block mt-0.5">
                                        {{ $item->is_anonymous ? 'Tampil: Anonim' : 'Tampil: Nama asli' }} · {{ $item->disasterEvent?->name ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-bold text-slate-900 block">Rp{{ number_format((float) $item->amount, 0, ',', '.') }}</span>
                                    <span class="font-mono text-[11px] text-slate-500 block mt-0.5">
                                        {{ $item->donationAccount?->bank_name }} · {{ $item->donationAccount?->account_number }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium border {{ $badge[$item->status->value] }}">
                                        {{ $item->status->label() }}
                                    </span>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center justify-start gap-2">
                                        <a href="{{ route('admin.fund-donations.show', $item) }}"
                                           class="px-3 py-1.5 text-xs font-medium text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-md shadow-2xs transition">
                                            Detail
                                        </a>
                                        @if ($item->isPending())
                                            <button type="button"
                                                    data-fund-verify
                                                    data-action="{{ route('admin.fund-donations.verify', $item) }}"
                                                    data-code="{{ $item->code }}"
                                                    data-summary="Rp{{ number_format((float) $item->amount, 0, ',', '.') }} · {{ $item->donor?->name ?? 'Donatur' }} · ke {{ $item->donationAccount?->bank_name }} {{ $item->donationAccount?->account_number }}"
                                                    data-proof="{{ route('fund-donations.proof', $item) }}"
                                                    class="px-3 py-1.5 text-xs font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-md shadow-2xs transition">
                                                Tinjau
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-slate-400">
                                    <p class="text-sm font-semibold text-slate-700">Tidak ada data donasi dana untuk filter ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($donations->hasPages())
                <div class="mt-4">
                    {{ $donations->links() }}
                </div>
            @endif
        </div>
    </div>

    @include('admin.fund-donations._verify-modal')
@endsection
