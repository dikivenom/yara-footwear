<div class="bg-white min-h-screen mt-3 md:mt-5">
    <section class="w-full max-w-5xl mx-auto px-4 lg:px-6">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-7">
                <div class="bg-white overflow-hidden border border-[#ece5df] shadow-sm rounded-lg">
                    <div class="aspect-square bg-[#f2ece6]">
                        <img src="{{ $selectedImage ?: 'https://picsum.photos/900/1200' }}" alt="{{ $product->name }}"
                            class="w-full h-full object-cover">
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-4 sm:grid-cols-6 gap-3">
                    @foreach ($galleryImages as $image)
                        <button type="button" wire:click="setImage({{ Js::from($image) }})"
                            class="aspect-square rounded-md overflow-hidden border transition {{ $selectedImage === $image ? 'border-[#b26b4d] ring-2 ring-[#e6c5b4]' : 'border-[#e5ddd6] hover:border-[#cf9b84]' }}">
                            <img src="{{ $image }}" alt="Thumbnail {{ $loop->iteration }}"
                                class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 bg-white rounded-2xl border border-[#ece5df] p-6 lg:p-8 shadow-sm">
                <p class="text-xs tracking-wider uppercase text-[#9d8f84]">
                    {{ $product->category->name ?? 'Collection' }}</p>
                <h1 class="mt-2 text-2xl lg:text-3xl font-poppins font-semibold text-[#2b2019]">{{ $product->name }}
                </h1>

                @php
                    $regularPrice = (int) $product->price;
                    $onSale = $product->is_sale
                        && $product->sale_price
                        && (int) $product->sale_price < $regularPrice;
                    $salePrice = $onSale ? (int) $product->sale_price : null;
                    $discountPercent = $onSale ? (int) round((1 - $salePrice / $regularPrice) * 100) : 0;
                @endphp
                <div class="mt-4 flex items-center justify-between">
                    <div>
                        @if ($onSale)
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-2xl font-semibold text-[#DE2C52]">
                                    Rp {{ number_format($salePrice, 0, ',', '.') }}
                                </span>
                                <span class="text-base text-[#b9aaa2] line-through">
                                    Rp {{ number_format($regularPrice, 0, ',', '.') }}
                                </span>
                                @if ($discountPercent > 0)
                                    <span class="px-2 py-0.5 rounded-md bg-[#DE2C52] text-white text-xs font-semibold">
                                        -{{ $discountPercent }}%
                                    </span>
                                @endif
                            </div>
                        @else
                            <div class="text-2xl font-semibold text-[#2d1f16]">
                                Rp {{ number_format($regularPrice, 0, ',', '.') }}
                            </div>
                        @endif
                    </div>
                    {{-- Ganti tombol statis dengan component: --}}
                    @livewire('wishlist-button', ['productId' => $product->id], key('wishlist-' . $product->id))
                </div>

                <!-- Stock Status -->
                <div class="mt-3 flex items-center gap-2 text-xs">
                    @php
                        $currentStock = $this->currentStock();
                    @endphp
                    @if ($currentStock > 0)
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full bg-green-100 text-green-800 font-medium">
                            Stok Tersedia {{ $currentStock }}
                        </span>
                    @elseif(!$selectedColorId || !$selectedSizeId)
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full bg-gray-100 text-gray-600 font-medium">
                            Pilih Warna & Ukuran
                        </span>
                    @else
                        <span
                            class="inline-flex items-center px-3 py-1 rounded-full bg-red-100 text-red-800 font-medium">
                            Stok Habis
                        </span>
                    @endif
                </div>

                <div class="mt-6">
                    <h2 class="text-sm font-semibold text-[#3e2d23] mb-3">Warna</h2>
                    <div class="flex flex-wrap gap-3">
                        @foreach ($colors as $color)
                            @php
                        $enabled = $this->isColorAvailable($color->id);
                                $colorImage = $product->productImages->firstWhere('color_id', $color->id)?->image;
                            @endphp
                            <button type="button" wire:click="selectColor({{ $color->id }})"
                                @disabled(!$enabled)
                                class="cursor-pointer flex flex-col items-center gap-1 group {{ !$enabled ? 'opacity-40 cursor-not-allowed' : '' }}">
                                <div
                                    class="w-16 h-16 rounded-xl overflow-hidden border-2 transition
                    {{ $selectedColorId === $color->id
                        ? 'border-[#b26b4d] ring-2 ring-[#e6c5b4]'
                        : 'border-transparent group-hover:border-[#cf9b84]' }}">
                                    @if ($colorImage)
                                        <img src="{{ Storage::url($colorImage) }}" alt="{{ $color->name }}"
                                            class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full bg-[#f2ece6] flex items-center justify-center">
                                            <span
                                                class="text-xs text-[#9d8f84] text-center px-1">{{ $color->name }}</span>
                                        </div>
                                    @endif
                                </div>
                                <span
                                    class=" cursor-pointer text-xs text-center leading-tight max-w-16
                    {{ $selectedColorId === $color->id ? 'font-semibold text-[#b26b4d]' : 'text-[#4d3a2f]' }}
                    {{ !$enabled ? 'text-[#b0a09a]' : '' }}">
                                    {{ $color->name }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6">
                    <h2 class="text-sm font-semibold text-[#3e2d23] mb-3">Ukuran</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($sizes as $size)
                            @php $enabled = $this->isSizeAvailable($size->id); @endphp
                            <button type="button" wire:click="selectSize({{ $size->id }})"
                                @disabled(!$enabled)
                                class="cursor-pointer min-w-14 px-3 py-2 font-bold rounded-xl text-sm border transition {{ $selectedSizeId === $size->id ? 'bg-[#353330] text-white' : 'bg-white text-[#4d3a2f] border-[#d9cbbf]' }} {{ !$enabled ? 'opacity-40 cursor-not-allowed' : 'hover:border-[#2f241e]' }}">
                                {{ $size->size }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="mt-6 flex items-center gap-3">
                    <p class="text-sm opacity-65">Jumlah </p>
                    <div class="inline-flex items-center border border-[#e0d3c7] rounded-xl overflow-hidden">
                        <button type="button" wire:click="decreaseQty"
                            class="cursor-pointer px-3 py-2 text-[#5b4639] hover:bg-[#f7f1eb]">-</button>
                        <span class="px-4 py-2 text-sm text-[#3c2d22]">{{ $quantity }}</span>
                        <button type="button" wire:click="increaseQty"
                            class="cursor-pointer px-3 py-2 text-[#5b4639] hover:bg-[#f7f1eb]">+</button>
                    </div>
                </div>


                <div
                    class="fixed bottom-0 left-0 right-0 lg:relative lg:mt-6 bg-white border-t border-[#ece5df] p-4 lg:border-t-0 lg:p-0 z-40 shadow-lg lg:shadow-none">
                    {{-- Desktop buttons --}}
                    <div class="hidden lg:flex lg:flex-col lg:gap-3">
                        <button type="button"
                            class="w-full rounded-xl border border-[#cfb29f] py-3 text-sm font-medium text-[#8a5c44] hover:bg-[#f7efe9] transition cursor-pointer">
                            {{ $selectedColorId && $selectedSizeId && $this->currentStock() > 0
                                ? 'Beli via WhatsApp'
                                : 'Tanya via WhatsApp' }}
                        </button>

                        @if ($selectedColorId && $selectedSizeId && $this->currentStock() > 0)
                            <button type="button" wire:click="addToCart"
                                class="w-full rounded-xl bg-[#353330] py-3 text-sm font-medium text-white hover:bg-[#4a4742] transition cursor-pointer">
                                Tambah Ke Keranjang
                            </button>
                               @error('addToCart')
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror

                            <button type="button" wire:click="buyNow"
                                class="w-full rounded-xl bg-[#353330] py-3 text-sm font-medium text-white hover:bg-[#4a4742] transition cursor-pointer">
                                Beli Langsung
                            </button>
                            @error('buyNow')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        @else
                            <button type="button" disabled
                                class="w-full rounded-xl bg-red-100 py-3 text-sm font-medium text-red-500 cursor-not-allowed">
                                Stok Habis
                            </button>
                        @endif
                    </div>

                    {{-- Mobile buttons --}}
                    <div class="flex items-center gap-2 lg:hidden">
                        <button type="button"
                            class="shrink-0 w-12 h-12 rounded-xl border border-[#cfb29f] flex items-center justify-center hover:bg-[#f7efe9] transition cursor-pointer"
                            title="{{ $selectedColorId && $selectedSizeId && $this->currentStock() > 0 ? 'Beli via WhatsApp' : 'Tanya via WhatsApp' }}">
                            <i class="fa-brands fa-whatsapp fa-lg text-[#8a5c44]"></i>
                        </button>

                        @if ($selectedColorId && $selectedSizeId && $this->currentStock() > 0)
                            <button type="button" wire:click="buyNow"
                                class="flex-1 h-12 rounded-xl border border-[#cfb29f] text-sm font-medium text-[#8a5c44] hover:bg-[#f7efe9] transition cursor-pointer">
                                Beli Langsung
                            </button>
                            @error('buyNow')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                            <button type="button" wire:click="addToCart"
                                class="flex-1 h-12 rounded-xl bg-[#353330] text-sm font-medium text-white hover:bg-[#4a4742] transition cursor-pointer">
                                + Keranjang
                            </button>
                             @error('addToCart')
        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
    @enderror
                        @else
                            <button type="button" disabled
                                class="flex-1 h-12 rounded-xl bg-red-100 text-sm font-medium text-red-500 cursor-not-allowed">
                                Stok Habis
                            </button>
                        @endif
                    </div>

                </div>

                <!-- Spacer for mobile to prevent content being covered by floating bar -->
                <div class="h-16 lg:hidden"></div>
            </div>
        </div>

        <!-- Deskripsi Produk - Separate Section -->
        <div class="font-poppins mt-8 border border-[#ece5df] shadow-sm rounded-lg px-3.5 pt-6 pb-4">
            <h3 class="text-lg font-semibold text-[#3e2d23] mb-2">Deskripsi</h3>
            <div class="text-sm leading-relaxed text-[#645447] prose prose-sm max-w-none">
                {!! $product->description !!}
            </div>
        </div>
    </section>
</div>