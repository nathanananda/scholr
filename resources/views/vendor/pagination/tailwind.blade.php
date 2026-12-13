{{-- Paginasi Scholr: pengganti tampilan bawaan Laravel, memakai token warna design.md. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>

        <ul class="flex flex-wrap items-center gap-1">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="inline-flex size-11 items-center justify-center rounded-control text-muted opacity-50" aria-disabled="true" aria-label="Sebelumnya">
                        <x-icon name="chevron_left" />
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"
                        class="inline-flex size-11 items-center justify-center rounded-control text-ink hover:bg-subtle">
                        <x-icon name="chevron_left" />
                    </a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="inline-flex size-11 items-center justify-center text-sm text-muted">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                    class="inline-flex size-11 items-center justify-center rounded-control bg-primary text-sm font-semibold tabular-nums text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}"
                                    class="inline-flex size-11 items-center justify-center rounded-control text-sm tabular-nums text-ink hover:bg-subtle">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya"
                        class="inline-flex size-11 items-center justify-center rounded-control text-ink hover:bg-subtle">
                        <x-icon name="chevron_right" />
                    </a>
                @else
                    <span class="inline-flex size-11 items-center justify-center rounded-control text-muted opacity-50" aria-disabled="true" aria-label="Berikutnya">
                        <x-icon name="chevron_right" />
                    </span>
                @endif
            </li>
        </ul>
    </nav>
@endif
