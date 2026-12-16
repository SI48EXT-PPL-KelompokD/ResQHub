@extends('layouts.admin', ['title' => 'Rekening Donasi Resmi'])

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">Rekening Donasi Resmi</h1>
                <p class="text-sm text-slate-500 mt-0.5">PBI-14 · Daftar rekening resmi aktif penyelenggara untuk transfer donasi dana</p>
            </div>

            <a href="{{ route('donor.fund-donations.create', $eventId > 0 ? ['event' => $eventId] : []) }}"
               class="inline-flex min-h-11 items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg shadow-xs transition">
                Kirim Donasi Dana
            </a>
        </div>

        <form method="GET" action="{{ route('donor.donation-accounts.index') }}" class="max-w-md">
            <label for="event" class="block text-xs font-semibold text-slate-700 mb-1.5">Filter Kejadian</label>
            <select id="event" name="event" onchange="this.form.submit()"
                    class="w-full py-2.5 px-3.5 bg-white text-slate-800 text-sm rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-600 shadow-2xs">
                <option value="">Semua kejadian aktif</option>
                @foreach ($events as $event)
                    <option value="{{ $event->id }}" @selected($eventId === $event->id)>{{ $event->name }}</option>
                @endforeach
            </select>
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse ($accounts as $account)
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between gap-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="text-sm font-bold text-slate-900">{{ $account->bank_name }}</h2>
                            <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium border bg-emerald-50 text-emerald-700 border-emerald-200/60">
                                Aktif
                            </span>
                        </div>
                        <p class="mt-2 font-mono text-base font-bold text-slate-900">{{ $account->account_number }}</p>
                        <p class="mt-1 text-xs text-slate-600">a.n. {{ $account->account_holder }}</p>
                        @if ($account->disasterEvent)
                            <p class="mt-2 text-xs font-medium text-blue-700">{{ $account->disasterEvent->name }}</p>
                        @endif
                        @if ($account->notes)
                            <p class="mt-1.5 text-xs text-slate-500">{{ $account->notes }}</p>
                        @endif
                    </div>

                    <a href="{{ route('donor.fund-donations.create', ['event' => $account->disaster_event_id]) }}"
                       class="inline-flex min-h-10 w-full items-center justify-center px-3 py-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition">
                        Donasi ke Rekening Ini
                    </a>
                </div>
            @empty
                <div class="md:col-span-2 lg:col-span-3 bg-white rounded-xl border border-slate-200/80 p-10 text-center text-slate-500">
                    <p class="text-sm font-semibold text-slate-700">Belum ada rekening donasi aktif untuk kejadian ini.</p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
