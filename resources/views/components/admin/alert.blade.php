@props(['type' => 'info', 'title' => null])

@php
    $styles = [
        'error' => 'border-rose-200 bg-rose-50 text-rose-900',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'info' => 'border-sky-200 bg-sky-50 text-sky-900',
    ];
    $role = $type === 'error' ? 'alert' : 'status';
@endphp

<div {{ $attributes->class(['rounded-xl border px-4 py-3 text-sm', $styles[$type] ?? $styles['info']]) }} role="{{ $role }}">
    @if ($title)
        <p class="font-semibold">{{ $title }}</p>
    @endif
    <div @class(['mt-1' => $title])>{{ $slot }}</div>
</div>
