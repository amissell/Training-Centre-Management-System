@props(['status'])

@php
    $normalizedStatus = strtolower((string) $status);
    $styles = [
        'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'present' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/15',
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/15',
        'partial' => 'bg-amber-50 text-amber-700 ring-amber-600/15',
        'planned' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
        'scheduled' => 'bg-sky-50 text-sky-700 ring-sky-600/15',
        'late' => 'bg-orange-50 text-orange-700 ring-orange-600/15',
        'inactive' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        'cancelled' => 'bg-slate-100 text-slate-600 ring-slate-500/15',
        'absent' => 'bg-rose-50 text-rose-700 ring-rose-600/15',
        'unpaid' => 'bg-rose-50 text-rose-700 ring-rose-600/15',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold capitalize ring-1 ring-inset', $styles[$normalizedStatus] ?? 'bg-slate-100 text-slate-600 ring-slate-500/15']) }}>
    {{ $slot->isEmpty() ? str_replace('_', ' ', $normalizedStatus) : $slot }}
</span>
