@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi Halaman"
        class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-4 border-t border-[#ece5df] font-poppins">

        {{-- Info jumlah data --}}
        <p class="text-xs text-[#9d8f84]">
            Menampilkan
            <span class="font-medium text-[#4d3a2f]">{{ $paginator->firstItem() }}</span>
            –
            <span class="font-medium text-[#4d3a2f]">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-medium text-[#4d3a2f]">{{ $paginator->total() }}</span>
            produk
        </p>

        {{-- Tombol halaman --}}
        <div class="inline-flex items-center gap-1.5">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Previous"
                    class="inline-flex items-center justify-center h-9 px-3 rounded-xl border border-[#ece5df] bg-[#faf6f2] text-xs text-[#c9bdb5] cursor-not-allowed select-none">
                    <i class="fa-solid fa-chevron-left text-[10px] mr-1.5"></i>
                    Previous
                </span>
            @else
                <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled" rel="prev" aria-label="Previous"
                    class="cursor-pointer inline-flex items-center justify-center h-9 px-3 rounded-xl border border-[#e5ddd6] bg-white text-xs font-medium text-[#4d3a2f] hover:border-[#c79375] hover:bg-[#faf6f2] transition">
                    <i class="fa-solid fa-chevron-left text-[10px] mr-1.5"></i>
                    Previous
                </button>
            @endif

            {{-- Nomor halaman --}}
            <div class="hidden sm:inline-flex items-center gap-1">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex items-center justify-center w-9 h-9 text-xs text-[#9d8f84] select-none">
                            {{ $element }}
                        </span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                    class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-[#2b2019] text-white text-xs font-semibold shadow-xs">
                                    {{ $page }}
                                </span>
                            @else
                                <button type="button"
                                    wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                    wire:loading.attr="disabled"
                                    class="cursor-pointer inline-flex items-center justify-center w-9 h-9 rounded-xl border border-[#e5ddd6] bg-white text-xs font-medium text-[#4d3a2f] hover:border-[#c79375] hover:bg-[#faf6f2] transition">
                                    {{ $page }}
                                </button>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Indikator halaman ringkas di mobile --}}
            <span class="sm:hidden text-xs text-[#4d3a2f] px-2 font-medium">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled" rel="next" aria-label="Next"
                    class="cursor-pointer inline-flex items-center justify-center h-9 px-3 rounded-xl border border-[#e5ddd6] bg-white text-xs font-medium text-[#4d3a2f] hover:border-[#c79375] hover:bg-[#faf6f2] transition">
                    Next
                    <i class="fa-solid fa-chevron-right text-[10px] ml-1.5"></i>
                </button>
            @else
                <span aria-disabled="true" aria-label="Next"
                    class="inline-flex items-center justify-center h-9 px-3 rounded-xl border border-[#ece5df] bg-[#faf6f2] text-xs text-[#c9bdb5] cursor-not-allowed select-none">
                    Next
                    <i class="fa-solid fa-chevron-right text-[10px] ml-1.5"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
