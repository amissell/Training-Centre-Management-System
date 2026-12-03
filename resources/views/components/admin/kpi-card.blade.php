@props(['label', 'value', 'caption' => null])

<article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    <p class="text-sm font-medium text-slate-600">{{ $label }}</p>
    <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950">{{ $value }}</p>
    @if ($caption)
        <p class="mt-1 text-xs text-slate-500">{{ $caption }}</p>
    @endif
</article>
