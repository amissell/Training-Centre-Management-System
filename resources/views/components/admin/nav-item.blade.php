@props(['label', 'route'])

@php
    $available = \Illuminate\Support\Facades\Route::has($route);
    $activePattern = \Illuminate\Support\Str::endsWith($route, '.index')
        ? \Illuminate\Support\Str::beforeLast($route, '.').'.*'
        : $route;
    $active = $available && request()->routeIs($activePattern);
@endphp

@if ($available)
    <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif {{ $attributes->class([
        'group flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium transition',
        'bg-white/10 text-white ring-1 ring-inset ring-white/10' => $active,
        'text-slate-400 hover:bg-white/5 hover:text-slate-100' => ! $active,
    ]) }}>
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/5 text-[10px] font-bold uppercase tracking-wide text-slate-300 group-hover:bg-white/10" aria-hidden="true">{{ mb_substr($label, 0, 1) }}</span>
        <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
    </a>
@else
    <span {{ $attributes->class(['flex min-h-10 items-center gap-3 rounded-xl px-3 text-sm font-medium text-slate-500']) }} aria-disabled="true" title="This section will be available in a later phase">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-white/5 text-[10px] font-bold uppercase tracking-wide text-slate-500" aria-hidden="true">{{ mb_substr($label, 0, 1) }}</span>
        <span class="min-w-0 flex-1 truncate">{{ $label }}</span>
        <span class="rounded-md bg-white/5 px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-wide text-slate-500">Bientôt</span>
    </span>
@endif
