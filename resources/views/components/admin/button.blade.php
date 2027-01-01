@props(['variant' => 'primary', 'type' => 'submit', 'size' => 'md'])

@php
    $variants = [
        'primary' => 'border border-transparent bg-brand-600 text-white shadow-sm hover:bg-brand-700 focus-visible:outline-brand-600',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 shadow-sm hover:bg-slate-50 focus-visible:outline-brand-600',
        'on-brand' => 'border border-white bg-white text-brand-900 shadow-sm hover:bg-brand-50 focus-visible:outline-white',
        'on-brand-soft' => 'border border-brand-300/40 bg-brand-800/60 text-white hover:bg-brand-700 focus-visible:outline-white',
        'danger' => 'border border-transparent bg-rose-600 text-white shadow-sm hover:bg-rose-700 focus-visible:outline-rose-600',
        'ghost' => 'border border-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-brand-600',
    ];
    $sizes = [
        'sm' => 'min-h-9 px-3 text-xs',
        'md' => 'min-h-10 px-4 text-sm',
        'lg' => 'min-h-11 px-5 text-sm',
    ];
    $inlineStyles = [
        'primary' => 'background-color: #184d9b; border-color: #184d9b; color: #ffffff;',
        'on-brand' => 'background-color: #ffffff; border-color: #ffffff; color: #12315f;',
        'on-brand-soft' => 'background-color: rgba(21, 58, 114, 0.82); border-color: rgba(169, 190, 227, 0.4); color: #ffffff;',
    ];
@endphp

<button type="{{ $type }}" style="{{ $inlineStyles[$variant] ?? '' }}" {{ $attributes->class([
    'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50',
    $variants[$variant] ?? $variants['primary'],
    $sizes[$size] ?? $sizes['md'],
]) }}>
    {{ $slot }}
</button>
