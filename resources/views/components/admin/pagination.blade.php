@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4 border-t border-slate-200 px-4 py-3 sm:px-6" aria-label="Pagination">
        <p class="text-sm text-slate-600">Showing <span class="font-medium">{{ $paginator->firstItem() }}</span> to <span class="font-medium">{{ $paginator->lastItem() }}</span> of <span class="font-medium">{{ $paginator->total() }}</span> results</p>
        <div>{{ $paginator->onEachSide(1)->links() }}</div>
    </nav>
@endif
