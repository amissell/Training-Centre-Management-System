@props(['id', 'title', 'description' => null])

<dialog id="{{ $id }}" {{ $attributes->class(['w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50']) }} aria-labelledby="{{ $id }}-title" @if ($description) aria-describedby="{{ $id }}-description" @endif>
    <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
        <div>
            <h2 class="text-lg font-semibold" id="{{ $id }}-title">{{ $title }}</h2>
            @if ($description)
                <p class="mt-1 text-sm text-slate-500" id="{{ $id }}-description">{{ $description }}</p>
            @endif
        </div>
        <button type="button" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Close dialog" data-modal-close>
            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div class="px-6 py-5">{{ $slot }}</div>
    @if (isset($footer))
        <footer class="flex justify-end gap-3 border-t border-slate-100 px-6 py-4">{{ $footer }}</footer>
    @endif
</dialog>
