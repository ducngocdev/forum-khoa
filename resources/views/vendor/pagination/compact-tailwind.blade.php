@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Phân trang">
        <ul class="flex flex-nowrap items-center justify-center gap-0.5 overflow-x-auto whitespace-nowrap">
            @if ($paginator->onFirstPage())
                <li><span aria-disabled="true" class="inline-flex h-6 w-6 items-center justify-center rounded border text-gray-400">&lsaquo;</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước" class="inline-flex h-6 w-6 items-center justify-center rounded border hover:bg-gray-50">&lsaquo;</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span aria-disabled="true" class="inline-flex h-6 min-w-6 items-center justify-center px-1 text-gray-500">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span aria-current="page" class="inline-flex h-6 min-w-6 items-center justify-center rounded border border-blue-600 bg-blue-600 px-0 text-sm font-semibold text-white">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}" aria-label="Đến trang {{ $page }}" class="inline-flex h-6 min-w-6 items-center justify-center rounded border px-0 text-sm hover:bg-gray-50">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang tiếp theo" class="inline-flex h-6 w-6 items-center justify-center rounded border hover:bg-gray-50">&rsaquo;</a></li>
            @else
                <li><span aria-disabled="true" class="inline-flex h-6 w-6 items-center justify-center rounded border text-gray-400">&rsaquo;</span></li>
            @endif
        </ul>
    </nav>
@endif
