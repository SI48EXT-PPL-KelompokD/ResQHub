@php
    $warga = auth()->user()->isWarga();
    $title = $warga ? 'Permintaan SOS Saya' : 'SOS Masuk';
    $statuses = \App\Models\SosRequest::statusLabels();
    if (! $warga) {
        unset($statuses[\App\Models\SosRequest::STATUS_CANCELLED]);
    }
@endphp
@component('layouts.admin', ['title' => $title])
    <div class="mx-auto max-w-5xl space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">{{ $title }}</h1>
            @can('create', \App\Models\SosRequest::class)
                <a class="rq-btn" href="{{ route('admin.sos.create') }}">Kirim SOS</a>
            @endcan
        </header>

        <form method="GET" action="{{ route('admin.sos.index') }}" class="grid gap-3 sm:flex sm:flex-wrap sm:items-end">
            <div>
                <label for="status" class="rq-label">Status</label>
                <select name="status" id="status" class="rq-input">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="help_type" class="rq-label">Jenis bantuan</label>
                <select name="help_type" id="help_type" class="rq-input">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\SosRequest::helpTypeLabels() as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['help_type'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="rq-btn-outline" type="submit">Terapkan filter</button>
            @if (array_filter($filters))
                <a href="{{ route('admin.sos.index') }}" class="rq-link inline-flex min-h-11 items-center">Hapus filter</a>
            @endif
        </form>

        <ul class="divide-y divide-line rounded-lg border border-line bg-white">
            @forelse ($requests as $sos)
                <li class="flex items-start justify-between gap-3 p-4">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-ink">
                            <a href="{{ route('admin.sos.show', $sos) }}" class="rq-link inline-flex min-h-11 items-center sm:min-h-0">{{ $sos->help_type_label }} · SOS #{{ $sos->id }}</a>
                        </h2>
                        <p class="mt-1 text-sm">
                            {{ $sos->people_count }} orang
                            @if ($sos->has_vulnerable) · <span class="font-semibold text-amber-800">Ada kelompok rentan</span>@endif
                            @unless ($warga) · {{ $sos->requester->name }}@endunless
                        </p>
                        <p class="mt-1 text-sm text-slate-600">{{ $sos->disasterEvent?->name ?? 'Belum terkait kejadian' }} · <time datetime="{{ $sos->created_at->toAtomString() }}" class="tabular-nums">{{ $sos->created_at->translatedFormat('j M Y, H:i') }}</time></p>
                    </div>
                    <x-sos-status :sos="$sos" />
                </li>
            @empty
                <li class="p-5 text-slate-600">{{ array_filter($filters) ? 'Tidak ada SOS yang sesuai dengan filter.' : 'Belum ada permintaan SOS.' }}</li>
            @endforelse
        </ul>
        {{ $requests->links() }}
    </div>
@endcomponent
