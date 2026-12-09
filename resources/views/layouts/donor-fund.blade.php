@extends('layouts.admin', ['title' => View::yieldContent('title', 'Donasi Dana Saya')])

@section('content')
    @php
        $donations ??= \App\Models\FundDonation::query()
            ->with(['disasterEvent', 'donationAccount'])
            ->ownedBy(auth()->user())
            ->orderByDesc('id')
            ->paginate(10);

        $eventSummary ??= (function () use ($donations) {
            $eventId = $donations->first()?->disaster_event_id
                ?? \App\Models\DisasterEvent::active()->value('id');

            return $eventId
                ? app(\App\Services\FundDonationService::class)->verifiedSummaryForEvent((int) $eventId)
                : ['total_amount' => 0.0, 'donor_count' => 0];
        })();

        $activeDonationId = isset($donation) ? $donation->id : null;
        $hasPanel = View::hasSection('panel');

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

        @foreach (['status', 'cancel_reason', 'donation_account_id'] as $key)
            @error($key)
                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-2xs">
                    {{ $message }}
                </div>
            @enderror
        @endforeach

        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Donasi Dana Saya</h1>
                <p class="text-sm text-slate-500 mt-0.5">PBI-15 · Kelola donasi dana dengan bukti transfer ke rekening resmi</p>
            </div>

            <a href="{{ route('donor.fund-donations.create') }}"
               class="inline-flex min-h-11 items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-xs transition duration-150">
                Donasi Dana Baru
            </a>
        </div>

        <!-- Dua Kolom Terpadu (Daftar Kiri & Panel Form/Detail Kanan) -->
        <div class="grid grid-cols-1 {{ $hasPanel ? 'lg:grid-cols-12' : 'lg:grid-cols-1' }} gap-6 items-start">

            <!-- Kolom Kiri: Daftar Riwayat Donasi Dana + Total Terverifikasi -->
            <div class="{{ $hasPanel ? 'lg:col-span-7 xl:col-span-8' : 'w-full' }} space-y-4">
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                    @forelse ($donations as $item)
                        <div class="relative rounded-lg border p-4 transition {{ $activeDonationId === $item->id ? 'bg-blue-50/70 border-blue-200' : 'bg-white border-slate-200/80 hover:bg-slate-50/60' }}">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('donor.fund-donations.show', $item) }}" class="text-sm font-semibold text-slate-900 after:absolute after:inset-0">
                                    {{ $item->code }} · Rp{{ number_format((float) $item->amount, 0, ',', '.') }}
                                </a>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-medium border {{ $badge[$item->status->value] }}">
                                    {{ $item->status->label() }}
                                </span>
                            </div>

                            <p class="mt-1 text-xs text-slate-500">
                                @switch($item->status->value)
                                    @case('menunggu_verifikasi')
                                        {{ $item->disasterEvent?->name ?? 'Kejadian' }} · dikirim {{ $item->created_at->locale('id')->translatedFormat('j M H.i') }}
                                        @break
                                    @case('terverifikasi')
                                        Diverifikasi admin {{ ($item->verified_at ?? $item->updated_at)->locale('id')->translatedFormat('j M H.i') }}
                                        @break
                                    @case('ditolak')
                                        Ditolak: {{ $item->note ?? 'Bukti transfer tidak sesuai' }}
                                        @break
                                    @default
                                        Dibatalkan: {{ $item->cancel_reason ?? '-' }}
                                @endswitch
                            </p>

                            <div class="relative z-10 mt-3 flex flex-wrap items-center gap-2">
                                <a href="{{ route('donor.fund-donations.show', $item) }}"
                                   class="inline-flex min-h-9 items-center px-3 py-1.5 text-xs font-medium text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-md shadow-2xs transition">
                                    Detail
                                </a>

                                @if ($item->isPending())
                                    <a href="{{ route('donor.fund-donations.edit', $item) }}"
                                       class="inline-flex min-h-9 items-center px-3 py-1.5 text-xs font-medium text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-md shadow-2xs transition">
                                        Ganti bukti
                                    </a>
                                    <button type="button"
                                            data-fund-cancel
                                            data-action="{{ route('donor.fund-donations.destroy', $item) }}"
                                            data-code="{{ $item->code }}"
                                            class="min-h-9 px-3 py-1.5 text-xs font-medium text-white bg-red-600 hover:bg-red-700 rounded-md shadow-2xs transition">
                                        Batalkan
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-slate-400">
                            <p class="text-sm font-semibold text-slate-700">Belum ada riwayat donasi dana.</p>
                            <p class="text-xs text-slate-400 mt-1">Klik tombol "Donasi Dana Baru" di kanan atas untuk mengirim donasi dana.</p>
                        </div>
                    @endforelse

                    @if ($donations->hasPages())
                        <div class="pt-2">
                            {{ $donations->links() }}
                        </div>
                    @endif
                </div>

                <!-- Kotak Hijau: Total Dana Terverifikasi Kejadian (sesuai Mockup PBI-15) -->
                <div class="rounded-xl border border-emerald-200/80 bg-emerald-50 p-4 text-emerald-800 shadow-2xs">
                    <p class="text-xs font-semibold">Total dana terverifikasi kejadian ini</p>
                    <p class="mt-1 text-base font-bold">
                        Rp{{ number_format($eventSummary['total_amount'], 0, ',', '.') }}
                        <span class="text-xs font-medium text-emerald-700">dari {{ $eventSummary['donor_count'] }} donatur</span>
                    </p>
                </div>
            </div>

            <!-- Kolom Kanan: Panel Form / Detail -->
            @if ($hasPanel)
                <div class="lg:col-span-5 xl:col-span-4 lg:sticky lg:top-24 self-start">
                    <div class="bg-white rounded-xl border border-slate-200/80 p-6 shadow-2xs">
                        @yield('panel')
                    </div>
                </div>
            @endif

        </div>
    </div>

    @include('donor.fund-donations._cancel-modal')
@endsection
