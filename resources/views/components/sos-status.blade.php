@props(['sos'])
@php
    $colors = match ($sos->status) {
        \App\Models\SosRequest::STATUS_NEW => 'border-amber-200 bg-amber-50 text-amber-800',
        \App\Models\SosRequest::STATUS_HANDLED => 'border-brand-100 bg-brand-50 text-brand-700',
        \App\Models\SosRequest::STATUS_COMPLETED => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        default => 'border-slate-200 bg-slate-50 text-slate-700',
    };
@endphp
<span class="inline-flex shrink-0 rounded-md border px-2 py-0.5 text-sm font-semibold {{ $colors }}">{{ $sos->status_label }}</span>
