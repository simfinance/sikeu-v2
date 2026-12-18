@if ($paginator->hasPages())
    @php
        $base = 'inline-flex h-7 min-w-7 items-center justify-center rounded-md px-2 text-xs font-medium tabular-nums transition-colors';
    @endphp

    <nav role="navigation" aria-label="Navigasi halaman"
         class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-2.5">
        <p class="text-xs text-slate-500">
            Menampilkan
            <span class="font-medium text-slate-700 tabular-nums">{{ $paginator->firstItem() }}</span>
            &ndash;
            <span class="font-medium text-slate-700 tabular-nums">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-medium text-slate-700 tabular-nums">{{ $paginator->total() }}</span>
            data
        </p>

        <ul class="flex items-center gap-1">
            {{-- Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <li>
                    <span class="{{ $base }} cursor-not-allowed text-slate-300" aria-disabled="true" aria-label="Halaman sebelumnya">
                        {{ svg('heroicon-o-chevron-left', 'size-4') }}
                    </span>
                </li>
            @else
                <li>
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                       class="{{ $base }} text-slate-600 hover:bg-slate-100">
                        {{ svg('heroicon-o-chevron-left', 'size-4') }}
                    </a>
                </li>
            @endif

            {{-- Nomor halaman --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="{{ $base }} text-slate-400">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $base }} bg-brand-600 text-white shadow-xs">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Ke halaman {{ $page }}"
                                   class="{{ $base }} text-slate-600 hover:bg-slate-100">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            {{-- Berikutnya --}}
            @if ($paginator->hasMorePages())
                <li>
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                       class="{{ $base }} text-slate-600 hover:bg-slate-100">
                        {{ svg('heroicon-o-chevron-right', 'size-4') }}
                    </a>
                </li>
            @else
                <li>
                    <span class="{{ $base }} cursor-not-allowed text-slate-300" aria-disabled="true" aria-label="Halaman berikutnya">
                        {{ svg('heroicon-o-chevron-right', 'size-4') }}
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif