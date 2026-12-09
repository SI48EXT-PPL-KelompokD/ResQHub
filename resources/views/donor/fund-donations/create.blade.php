@extends('layouts.donor-fund')

@section('title', 'Donasi Dana')

@section('panel')
    @php
        $field = 'w-full py-2 px-3 text-sm bg-white text-slate-800 rounded-lg border focus:outline-none focus:ring-2 focus:ring-blue-600 focus:border-transparent transition';
        $selectedAccountId = (int) old('donation_account_id', $accounts->first()?->id ?? 0);
        $selectedAccount = $accounts->firstWhere('id', $selectedAccountId) ?? $accounts->first();
    @endphp

    <div class="flex items-center justify-between mb-5">
        <h3 class="text-base font-bold text-slate-900">Donasi Dana</h3>
        <a href="{{ route('donor.fund-donations.index') }}"
           class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-50 transition"
           title="Tutup panel">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </a>
    </div>

    <form method="POST" action="{{ route('donor.fund-donations.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf

        <!-- Kotak Info Biru Rekening Resmi (sesuai Mockup PBI-15) -->
        <div id="account-info-box" class="rounded-lg bg-blue-50 border border-blue-100 p-3.5 text-xs sm:text-sm text-blue-800">
            <p class="font-semibold">Transfer ke rekening resmi</p>
            <p id="account-info-text" class="mt-1 leading-relaxed">
                @if ($selectedAccount)
                    {{ $selectedAccount->bank_name }} {{ $selectedAccount->account_number }} a.n. {{ $selectedAccount->account_holder }}. Hanya rekening yang tampil di sini yang sah.
                @else
                    Belum ada rekening resmi aktif untuk kejadian ini.
                @endif
            </p>
        </div>

        <!-- Kejadian -->
        <div>
            <label for="disaster_event_id" class="block text-xs font-medium text-slate-700 mb-1.5">Kejadian</label>
            <select id="disaster_event_id" name="disaster_event_id"
                    onchange="window.location.href='{{ route('donor.fund-donations.create') }}?event=' + this.value"
                    class="{{ $field }} @error('disaster_event_id') border-red-500 @else border-slate-200 @enderror">
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected((int) old('disaster_event_id', $selectedEventId) === $event->id)>
                        {{ $event->name }}
                    </option>
                @endforeach
            </select>
            @error('disaster_event_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <!-- Rekening Tujuan -->
        <div>
            <label for="donation_account_id" class="block text-xs font-medium text-slate-700 mb-1.5">Rekening tujuan</label>
            <select id="donation_account_id" name="donation_account_id"
                    class="{{ $field }} @error('donation_account_id') border-red-500 @else border-slate-200 @enderror">
                @forelse ($accounts as $account)
                    <option value="{{ $account->id }}"
                            data-bank="{{ $account->bank_name }}"
                            data-number="{{ $account->account_number }}"
                            data-holder="{{ $account->account_holder }}"
                            @selected($selectedAccountId === $account->id)>
                        {{ $account->bank_name }} · {{ $account->account_number }}
                    </option>
                @empty
                    <option value="">Tidak ada rekening aktif</option>
                @endforelse
            </select>
            @error('donation_account_id') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <!-- Nominal -->
        <div>
            <label for="amount" class="block text-xs font-medium text-slate-700 mb-1.5">Nominal</label>
            <div class="flex">
                <span class="inline-flex items-center rounded-l-lg border border-r-0 border-slate-200 bg-slate-100 px-3 text-xs font-medium text-slate-600">Rp</span>
                <input type="number" id="amount" name="amount" min="10000" step="1000"
                       value="{{ old('amount') }}" placeholder="250000"
                       class="block w-full min-w-0 flex-1 rounded-r-lg border bg-slate-50/40 focus:bg-white py-2 px-3 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-600 @error('amount') border-red-500 @else border-slate-200 @enderror">
            </div>
            <p class="mt-1 text-xs text-slate-400">Minimal Rp10.000.</p>
            @error('amount') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <!-- Nama Tampil / Anonim -->
        <div>
            <label for="is_anonymous" class="block text-xs font-medium text-slate-700 mb-1.5">Nama tampil</label>
            @php $anon = (string) old('is_anonymous', '0'); @endphp
            <select id="is_anonymous" name="is_anonymous" class="{{ $field }} border-slate-200">
                <option value="0" @selected($anon === '0')>Tampilkan nama saya ({{ auth()->user()->name }})</option>
                <option value="1" @selected($anon === '1')>Anonim</option>
            </select>
            @error('is_anonymous') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <!-- Bukti Transfer -->
        <div>
            <label for="proof" class="block text-xs font-medium text-slate-700 mb-1.5">Bukti transfer (JPG/PNG/PDF, maksimal 2 MB)</label>
            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.pdf"
                   class="block w-full text-xs text-slate-700 rounded-lg border bg-slate-50/40 file:mr-3 file:py-2 file:px-3 file:border-0 file:bg-slate-200 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-300 @error('proof') border-red-500 @else border-slate-200 @enderror">
            @error('proof') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <!-- Catatan (Opsional) -->
        <div>
            <label for="note" class="block text-xs font-medium text-slate-700 mb-1.5">Catatan (opsional)</label>
            <input type="text" id="note" name="note" maxlength="255" value="{{ old('note') }}"
                   placeholder="Pesan singkat untuk posko/penerima"
                   class="{{ $field }} @error('note') border-red-500 @else border-slate-200 @enderror">
            @error('note') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3 pt-2">
            <a href="{{ route('donor.fund-donations.index') }}"
               class="inline-flex min-h-11 w-full items-center justify-center py-2.5 px-4 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium rounded-lg border border-slate-200 transition">
                Batal
            </a>
            <button type="submit" @disabled($accounts->isEmpty())
                    class="min-h-11 w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 text-white text-sm font-medium rounded-lg shadow-xs transition">
                Kirim Donasi
            </button>
        </div>
    </form>

    <script>
        (() => {
            const select = document.getElementById('donation_account_id');
            const infoText = document.getElementById('account-info-text');
            if (!select || !infoText) return;

            select.addEventListener('change', () => {
                const opt = select.options[select.selectedIndex];
                if (!opt?.dataset.bank) return;
                infoText.textContent = `${opt.dataset.bank} ${opt.dataset.number} a.n. ${opt.dataset.holder}. Hanya rekening yang tampil di sini yang sah.`;
            });
        })();
    </script>
@endsection
