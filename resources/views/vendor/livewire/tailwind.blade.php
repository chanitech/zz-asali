@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoView = ($scrollTo !== false)
        ? "(\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()"
        : '';

    $pageName = $paginator->getPageName();
    $step = 'inline-flex h-11 min-w-11 items-center justify-center rounded-full px-3 text-sm font-semibold transition-colors';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
            <p class="text-sm text-bark-700">
                Showing <span class="font-semibold">{{ $paginator->firstItem() }}</span>&ndash;<span class="font-semibold">{{ $paginator->lastItem() }}</span>
                of <span class="font-semibold">{{ $paginator->total() }}</span>
            </p>

            <ul class="flex items-center gap-1">
                <li>
                    @if ($paginator->onFirstPage())
                        <span class="{{ $step }} text-bark-400" aria-disabled="true">Previous</span>
                    @else
                        <button type="button" wire:click="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoView }}" wire:loading.attr="disabled" rel="prev"
                                class="{{ $step }} bg-white text-bark-800 ring-1 ring-inset ring-bark-200 hover:bg-cream-100">Previous</button>
                    @endif
                </li>

                <li class="px-3 text-sm text-bark-700 sm:hidden" aria-hidden="true">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</li>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="hidden sm:block" aria-hidden="true"><span class="px-1 text-bark-600">&hellip;</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="hidden sm:block"><span aria-current="page" class="{{ $step }} bg-bark-800 text-white">{{ $page }}</span></li>
                            @else
                                <li class="hidden sm:block">
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" x-on:click="{{ $scrollIntoView }}" aria-label="Go to page {{ $page }}"
                                            class="{{ $step }} text-bark-800 hover:bg-bark-100">{{ $page }}</button>
                                </li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                <li>
                    @if ($paginator->hasMorePages())
                        <button type="button" wire:click="nextPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoView }}" wire:loading.attr="disabled" rel="next"
                                class="{{ $step }} bg-white text-bark-800 ring-1 ring-inset ring-bark-200 hover:bg-cream-100">Next</button>
                    @else
                        <span class="{{ $step }} text-bark-400" aria-disabled="true">Next</span>
                    @endif
                </li>
            </ul>
        </nav>
    @endif
</div>
