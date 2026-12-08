@props(['caption' => null])

<div class="overflow-x-auto">
    <table {{ $attributes->class(['min-w-full divide-y divide-slate-200 text-left text-sm']) }}>
        @if ($caption)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif
        {{ $slot }}
    </table>
</div>
