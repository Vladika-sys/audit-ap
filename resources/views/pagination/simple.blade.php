@if ($paginator->hasPages())
    <nav class="flex items-center justify-between">
        <div class="text-sm text-gray-600">
            Showing {{ $paginator->firstItem() }} to {{ $paginator->lastItem() }} of {{ $paginator->total() }} results
        </div>
        <div class="flex gap-2">
            @if ($paginator->onFirstPage())
                <span class="px-4 py-2 border border-border text-sm opacity-40">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">
                    Previous
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="px-4 py-2 border border-border text-sm hover:opacity-60">
                    Next
                </a>
            @else
                <span class="px-4 py-2 border border-border text-sm opacity-40">Next</span>
            @endif
        </div>
    </nav>
@endif
