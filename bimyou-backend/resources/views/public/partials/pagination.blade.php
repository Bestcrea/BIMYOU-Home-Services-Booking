@if ($paginator->hasPages())
    <nav class="mt-8 flex items-center justify-between gap-3" aria-label="{{ __('Page navigation') }}">
        @if ($paginator->onFirstPage())
            <span class="btn btn-sm btn-outline pointer-events-none opacity-50" aria-disabled="true">{{ __('Previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-sm btn-outline">{{ __('Previous') }}</a>
        @endif

        <span class="text-sm text-bimyon-muted">{{ __('Page :current of :last', ['current' => $paginator->currentPage(), 'last' => $paginator->lastPage()]) }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-sm btn-outline">{{ __('Next') }}</a>
        @else
            <span class="btn btn-sm btn-outline pointer-events-none opacity-50" aria-disabled="true">{{ __('Next') }}</span>
        @endif
    </nav>
@endif
