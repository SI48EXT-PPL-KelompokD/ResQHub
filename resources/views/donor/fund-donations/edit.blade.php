@extends('layouts.donor-fund')

@section('title', 'Ubah Donasi Dana')

@section('panel')
    @php
        $field = 'w-full py-2 px-3 text-sm bg-white text-slate-800 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition';
    @endphp

    <div class="flex items-center justify-between mb-5">
        <h3 class="text-base font-bold text-slate-900">Ubah donasi: {{ $donation->code }}</h3>
        <a href="{{ route('donor.fund-donations.index') }}"
           class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-50 transition"
           title="Tutup panel">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </a>
    </div>

    <form method="POST" action="{{ route('donor.fund-donations.update', $donation) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="rounded-lg bg-blue-50 border border-blue-100 p-3.5 text-xs sm:text-sm text-blue-800">
            <p class="font-semibold">{{ $donation->disasterEvent?->name ?? 'Kejadian' }}</p>
            <p class="mt-1">
                {{ $donation->donationAccount?->bank_name }} · {{ $donation->donationAccount?->account_number }}
                a.n. {{ $donation->donationAccount?->account_holder }}
            </p>
        </div>

        <div>
            <label for="amount" class="block text-xs font-medium text-slate-700 mb-1.5">Nominal</label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-lg border border-r-0 border-slate-200 bg-slate-100 px-3 text-xs font-medium text-slate-600">Rp</span>
                <input type="number" id="amount" name="amount" min="10000" step="1000"
                       value="{{ old('amount', (int) $donation->amount) }}"
                       class="block w-full min-w-0 flex-1 rounded-r-lg border bg-slate-50/40 focus:bg-white py-2 px-3 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 @error('amount') border-red-500 @else border-slate-200 @enderror">
            </div>
            <p class="mt-1 text-xs text-slate-400">Minimal Rp10.000.</p>
            @error('amount') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="is_anonymous" class="block text-xs font-medium text-slate-700 mb-1.5">Nama tampil</label>
            @php $anon = (string) old('is_anonymous', $donation->is_anonymous ? '1' : '0'); @endphp
            <select id="is_anonymous" name="is_anonymous" class="{{ $field }} border-slate-200">
                <option value="0" @selected($anon === '0')>Tampilkan nama saya ({{ auth()->user()->name }})</option>
                <option value="1" @selected($anon === '1')>Anonim</option>
            </select>
            @error('is_anonymous') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="proof" class="block text-xs font-medium text-slate-700 mb-1.5">Ganti bukti transfer (opsional, JPG/PNG/PDF maks 2 MB)</label>
            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.pdf"
                   class="block w-full text-xs text-slate-700 rounded-lg border bg-slate-50/40 file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-slate-200 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-300 @error('proof') border-red-500 @else border-slate-200 @enderror">
            @if ($donation->proof_path)
                <p class="mt-1 text-xs text-slate-500">
                    Bukti saat ini:
                    <a href="{{ route('fund-donations.proof', $donation) }}" target="_blank" class="text-blue-600 hover:underline font-medium">Lihat bukti terlampir</a>
                </p>
            @endif
            @error('proof') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div>
            <label for="note" class="block text-xs font-medium text-slate-700 mb-1.5">Catatan (opsional)</label>
            <input type="text" id="note" name="note" maxlength="255" value="{{ old('note', $donation->note) }}"
                   class="{{ $field }} @error('note') border-red-500 @else border-slate-200 @enderror">
            @error('note') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2">
            <a href="{{ route('donor.fund-donations.show', $donation) }}"
               class="inline-flex min-h-11 w-full items-center justify-center py-2.5 px-4 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium rounded-lg border border-slate-200 transition">
                Batal
            </a>
            <button type="submit"
                    class="min-h-11 w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-xs transition">
                Simpan Perubahan
            </button>
        </div>
    </form>
@endsection
