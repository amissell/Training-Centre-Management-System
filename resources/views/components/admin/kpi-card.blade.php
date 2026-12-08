@props(['label', 'value', 'caption' => null, 'tone' => 'indigo'])

@php
    $tones = [
        'indigo' => 'bg-indigo-50 text-indigo-700 ring-indigo-100',
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
        'amber' => 'bg-amber-50 text-amber-700 ring-amber-100',
        'sky' => 'bg-sky-50 text-sky-700 ring-sky-100',
        'rose' => 'bg-rose-50 text-rose-700 ring-rose-100',
    ];
@endphp

<article {{ $attributes->class(['rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm shadow-slate-200/50 sm:p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-xs font-semibold leading-5 text-slate-500 sm:text-sm">{{ $label }}</p>
        <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-xl px-2 text-[10px] font-black uppercase tracking-wide ring-1 ring-inset {{ $tones[$tone] ?? $tones['indigo'] }}" aria-hidden="true">{{ mb_substr($label, 0, 2) }}</span>
    </div>
    <p class="mt-3 text-2xl font-semibold tracking-tight text-slate-950 sm:text-[1.75rem]">{{ $value }}</p>
    @if ($caption)
        <p class="mt-1.5 text-xs leading-5 text-slate-500">{{ $caption }}</p>
    @endif
</article>
