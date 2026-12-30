@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-4 border-t border-slate-200 px-4 py-3 sm:px-6" aria-label="Pagination">
        <p class="text-sm text-slate-600">Affichage de <span class="font-medium">{{ $paginator->firstItem() }}</span> à <span class="font-medium">{{ $paginator->lastItem() }}</span> sur <span class="font-medium">{{ $paginator->total() }}</span> résultats</p>
        <div>{{ $paginator->onEachSide(1)->links() }}</div>
    </nav>
@endif
