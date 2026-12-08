@props(['variant' => 'primary', 'type' => 'button', 'size' => 'md'])

@php
    $variants = [
        'primary' => 'border border-transparent bg-indigo-600 text-white shadow-sm hover:bg-indigo-700 focus-visible:outline-indigo-600',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 focus-visible:outline-indigo-600',
        'danger' => 'border border-transparent bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:outline-rose-600',
        'ghost' => 'border border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-indigo-600',
    ];
    $sizes = [
        'sm' => 'min-h-9 px-3 text-xs',
        'md' => 'min-h-10 px-4 text-sm',
        'lg' => 'min-h-11 px-5 text-sm',
    ];
@endphp

<button type="{{ $type }}" {{ $attributes->class([
    'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50',
    $variants[$variant] ?? $variants['primary'],
    $sizes[$size] ?? $sizes['md'],
]) }}>
    {{ $slot }}
</button>
