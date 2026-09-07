<div>
    @if ($showModal)
    <div class="fixed inset-0 z-999 flex items-start justify-center sm:px-4 sm:pt-20"
        x-data
        x-on:keydown.escape.window="$wire.close()">

        <div class="absolute inset-0 bg-black/50 hidden sm:block" wire:click="close"></div>

        <div class="relative bg-white sm:rounded-2xl shadow-xl w-screen sm:w-full h-screen sm:h-auto sm:max-w-3xl overflow-hidden flex flex-col"
            wire:click.stop>

            {{-- Search Input --}}
            <div class="flex items-center gap-3 px-4 sm:px-5 py-4 border-b border-[#ece5df] shrink-0">
                <svg class="w-5 h-5 text-[#9d8f84] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                </svg>
                <input
                    type="search"
                    wire:model.live.debounce.400ms="query"
                    x-init="$el.focus()"
                    placeholder="Cari produk..."
                    maxlength="100"
                    class="flex-1 min-w-0 text-lg outline-none border-0 placeholder:text-[#9d8f84]"
                    autocomplete="off">
                <button wire:click="close" class="text-[#9d8f84] hover:text-[#4d3a2f] shrink-0">
                    <i class="fa-solid fa-xmark fa-lg"></i>
                </button>
            </div>

            {{-- Loading indicator --}}
            <div wire:loading wire:target="query" class="px-4 sm:px-5 py-3 text-sm text-[#9d8f84] shrink-0">
                Mencari...
            </div>

            {{-- Results --}}
            <div wire:loading.remove wire:target="query" class="flex-1 overflow-y-auto overflow-x-hidden sm:max-h-[70vh]">

                @if (strlen(trim($query)) < 2)
                    <p class="px-4 sm:px-5 py-8 text-center text-sm text-[#9d8f84]">
                        Ketik minimal 2 huruf untuk mencari produk.
                    </p>
                @elseif ($results->isEmpty())
                    <p class="px-4 sm:px-5 py-8 text-center text-sm text-[#9d8f84]">
                        Tidak ada produk ditemukan untuk "{{ $query }}".
                    </p>
                @else
                    <div class="p-4 sm:p-5">
                        <p class="text-xs font-semibold text-[#9d8f84] uppercase tracking-wide mb-3">Produk</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
                            @foreach ($results as $product)
                            <a href="{{ route('products.show', $product->slug ?? $product->id) }}"
                                wire:click="close"
                                class="group block min-w-0">
                                <div class="aspect-square rounded-xl overflow-hidden bg-[#f2ece6] mb-2">
                                    <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                </div>
                                <p class="text-sm text-[#2b2019] line-clamp-2 leading-snug">{{ $product->name }}</p>
                                <p class="text-sm font-semibold text-[#8a5c44] mt-1">
                                    Rp {{ number_format((int) $product->price, 0, ',', '.') }}
                                </p>
                            </a>
                            @endforeach
                        </div>

                        <a href="{{ route('products.index', ['search' => $query]) }}"
                            class="block text-center mt-5 text-sm text-[#c79375] hover:underline">
                            Lihat semua hasil untuk "{{ $query }}"
                        </a>
                    </div>
                @endif

            </div>

        </div>
    </div>
    @endif