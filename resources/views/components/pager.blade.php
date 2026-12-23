@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 py-2" aria-label="Pagination">
        @if ($paginator->previousPageUrl())
            <x-button :href="$paginator->previousPageUrl()" variant="secondary" size="sm" icon="chevron-left">Newer</x-button>
        @else <span></span> @endif
        @if ($paginator->hasMorePages())
            <x-button :href="$paginator->nextPageUrl()" variant="secondary" size="sm">Older<x-icon name="chevron-right" size="w-4 h-4" /></x-button>
        @endif
    </nav>
@endif
