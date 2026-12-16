@extends('layouts.donor-fund')

@section('title', 'Detail Donasi Dana')

@section('panel')
    @php
        $badge = [
            'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200/80',
            'terverifikasi' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            'ditolak' => 'bg-red-50 text-red-700 border-red-200/60',
            'dibatalkan' => 'bg-slate-100 text-slate-600 border-slate-200/60',
        ];
        $status = $donation->status->value;
        $isImage = $donation->proof_path && preg_match('/\.(jpe?g|png)$/i', $donation->proof_path);
    @endphp

    <div class="flex items-center justify-between mb-5">
        <div class="flex items-center gap-2.5">
            <h3 class="text-base font-bold font-mono text-slate-900">{{ $donation->code }}</h3>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium border {{ $badge[$status] }}">
                {{ $donation->status->label() }}
            </span>
        </div>
        <a href="{{ route('donor.fund-donations.index') }}"
           class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-50 transition"
           title="Tutup panel">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </a>
    </div>

    <div class="space-y-5">
        <dl class="space-y-2.5 text-xs sm:text-sm border-b border-slate-100 pb-4">
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Nominal</dt>
                <dd class="text-right font-bold text-slate-900">Rp{{ number_format((float) $donation->amount, 0, ',', '.') }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Kejadian</dt>
                <dd class="text-right font-medium text-slate-800">{{ $donation->disasterEvent?->name ?? '-' }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Rekening tujuan</dt>
                <dd class="text-right font-medium text-slate-800">
                    {{ $donation->donationAccount?->bank_name }} · {{ $donation->donationAccount?->account_number }}
                </dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Nama tampil</dt>
                <dd class="text-right font-medium text-slate-800">{{ $donation->displayDonorName() }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-500">Dikirim pada</dt>
                <dd class="text-right font-medium text-slate-800">{{ $donation->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd>
            </div>
            @if ($donation->verified_at)
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">{{ $donation->isVerified() ? 'Diverifikasi pada' : 'Ditolak pada' }}</dt>
                    <dd class="text-right font-medium text-slate-800">{{ $donation->verified_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd>
                </div>
            @endif
            @if ($donation->note)
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">{{ $donation->isRejected() ? 'Alasan penolakan' : 'Catatan' }}</dt>
                    <dd class="text-right font-medium {{ $donation->isRejected() ? 'text-red-600' : 'text-slate-800' }}">{{ $donation->note }}</dd>
                </div>
            @endif
            @if ($donation->cancel_reason)
                <div class="flex justify-between gap-4">
                    <dt class="text-slate-500">Alasan pembatalan</dt>
                    <dd class="text-right font-medium text-red-600">{{ $donation->cancel_reason }}</dd>
                </div>
            @endif
        </dl>

        <!-- Pratinjau Bukti Transfer -->
        <div>
            <div class="flex items-center justify-between mb-2">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Bukti transfer</h4>
                @if ($donation->proof_path)
                    <a href="{{ route('fund-donations.proof', $donation) }}" target="_blank"
                       class="text-xs font-semibold text-blue-600 hover:underline">
                        Buka penuh
                    </a>
                @endif
            </div>

            @if ($donation->proof_path && $isImage)
                <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                    <img src="{{ route('fund-donations.proof', $donation) }}" alt="Bukti transfer {{ $donation->code }}"
                         class="max-h-64 w-full object-contain">
                </div>
            @elseif ($donation->proof_path)
                <a href="{{ route('fund-donations.proof', $donation) }}" target="_blank"
                   class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    <span class="truncate">{{ basename($donation->proof_path) }}</span>
                    <span class="shrink-0 text-blue-600">Lihat PDF</span>
                </a>
            @else
                <p class="text-xs text-slate-400">Tidak ada bukti terlampir.</p>
            @endif
        </div>

        @if ($donation->isPending())
            <div class="grid grid-cols-2 gap-3 pt-2">
                <a href="{{ route('donor.fund-donations.edit', $donation) }}"
                   class="inline-flex min-h-11 w-full items-center justify-center py-2.5 px-4 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium rounded-lg border border-slate-200 transition">
                    Ganti bukti
                </a>
                <button type="button"
                        data-fund-cancel
                        data-action="{{ route('donor.fund-donations.destroy', $donation) }}"
                        data-code="{{ $donation->code }}"
                        class="min-h-11 w-full py-2.5 px-4 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow-xs transition">
                    Batalkan
                </button>
            </div>
        @endif
    </div>
@endsection
