@extends('layouts.admin', ['title' => 'Detail Donasi ' . $donation->code])

@section('content')
    @php
        $badge = [
            'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200/80',
            'terverifikasi' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
            'ditolak' => 'bg-red-50 text-red-700 border-red-200/60',
            'dibatalkan' => 'bg-slate-100 text-slate-600 border-slate-200/60',
        ];
        $isImage = $donation->proof_path && preg_match('/\.(jpe?g|png)$/i', $donation->proof_path);
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-bold font-mono tracking-tight text-slate-900">{{ $donation->code }}</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium border {{ $badge[$donation->status->value] }}">
                    {{ $donation->status->label() }}
                </span>
            </div>

            <a href="{{ route('admin.fund-donations.index') }}"
               class="inline-flex min-h-10 items-center px-4 py-2 text-sm font-medium text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg shadow-2xs transition">
                Kembali ke Antrean
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kiri: Pratinjau Bukti Transfer -->
            <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-slate-900">Bukti Transfer</h2>
                    @if ($donation->proof_path)
                        <a href="{{ route('fund-donations.proof', $donation) }}" target="_blank"
                           class="text-xs font-semibold text-blue-600 hover:underline">
                            Buka di tab baru
                        </a>
                    @endif
                </div>

                @if ($donation->proof_path && $isImage)
                    <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50 p-2">
                        <img src="{{ route('fund-donations.proof', $donation) }}" alt="Bukti transfer {{ $donation->code }}"
                             class="max-h-[480px] w-full object-contain">
                    </div>
                @elseif ($donation->proof_path)
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-6 text-center">
                        <p class="text-sm font-medium text-slate-700">{{ basename($donation->proof_path) }}</p>
                        <a href="{{ route('fund-donations.proof', $donation) }}" target="_blank"
                           class="mt-3 inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold">
                            Buka Dokumen PDF
                        </a>
                    </div>
                @else
                    <p class="text-sm text-slate-400">Tidak ada berkas bukti transfer.</p>
                @endif
            </div>

            <!-- Kanan: Ringkasan & Aksi Verifikasi -->
            <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/80 p-6 shadow-2xs space-y-5">
                <h2 class="text-base font-bold text-slate-900">Rincian Donasi</h2>

                <dl class="space-y-2.5 text-sm border-b border-slate-100 pb-4">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500">Donatur</dt>
                        <dd class="text-right font-semibold text-slate-900">
                            {{ $donation->donor?->name ?? 'Donatur' }}
                            @if ($donation->is_anonymous)
                                <span class="text-xs font-normal text-slate-500">(Anonim)</span>
                            @endif
                        </dd>
                    </div>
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
                        <dt class="text-slate-500">Dikirim</dt>
                        <dd class="text-right font-medium text-slate-800">{{ $donation->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</dd>
                    </div>
                    @if ($donation->verified_at)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Diproses oleh</dt>
                            <dd class="text-right font-medium text-slate-800">
                                {{ $donation->verifier?->name ?? 'Admin' }} ({{ $donation->verified_at->locale('id')->translatedFormat('j M Y, H.i') }})
                            </dd>
                        </div>
                    @endif
                    @if ($donation->note)
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Catatan / Alasan</dt>
                            <dd class="text-right font-medium {{ $donation->isRejected() ? 'text-red-600' : 'text-slate-800' }}">{{ $donation->note }}</dd>
                        </div>
                    @endif
                </dl>

                @if ($donation->isPending())
                    <form method="POST" action="{{ route('admin.fund-donations.verify', $donation) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label for="note" class="block text-xs font-medium text-slate-700 mb-1.5">Catatan / alasan penolakan</label>
                            <textarea id="note" name="note" rows="3" maxlength="255"
                                      placeholder="Wajib diisi jika menolak donasi (misal: bukti transfer tidak terbaca)"
                                      class="w-full py-2 px-3 text-sm bg-white text-slate-800 rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('note') }}</textarea>
                            @error('note') <span class="mt-1 block text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <button type="submit" name="decision" value="ditolak"
                                    class="min-h-11 w-full py-2.5 px-4 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg shadow-xs transition">
                                Tolak
                            </button>
                            <button type="submit" name="decision" value="terverifikasi"
                                    class="min-h-11 w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg shadow-xs transition">
                                Verifikasi
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
@endsection
