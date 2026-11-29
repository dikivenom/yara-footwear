<div class="bg-[#f5f5f5] min-h-screen font-poppins py-8">
    {{-- cart.blade.php --}}
    <section class="w-[90%] md:w-[80%] max-w-5xl mx-auto">

        <h1 class="text-2xl font-semibold text-[#2b2019] mb-6">
            Keranjang Belanja
            <span class="text-sm font-normal text-[#9d8f84]">({{ $count }} item)</span>
        </h1>

        @if ($cartItems->isEmpty())
            <div class="bg-white rounded-xl border border-[#ece5df] p-12 text-center ">
                <div class="flex items-center justify-center">
                    <img src="{{ asset('img/icon-shopping-bag.png') }}" alt="Akun" class="w-16 h-16">
                </div>
                <p class="font-medium text-[#4d3a2f] mt-4">Keranjang kamu masih kosong</p>
                <p class="text-sm text-[#786a60] mt-1 mb-6">Yuk mulai belanja produk favorit kamu!</p>
                <a href="{{ route('products.index') }}"
                    class="inline-block px-6 py-3 bg-[#353330] text-white text-sm font-medium rounded-xl hover:bg-[#5b4639] transition">
                    Mulai Belanja
                </a>
            </div>
        @else
            <div class="flex flex-col lg:flex-row gap-6">

                {{-- Items --}}
                <div class="flex-1 space-y-3">
                    @foreach ($cartItems as $item)
                        @php
                            $isDb = !is_array($item);

                            $variantId = $isDb ? $item->product_variant_id : $item['variant_id'];

                            $product = $isDb ? $item->productVariant->product ?? null : null;

                            $productName = $isDb ? $product->name ?? '-' : $item['product_name'];
                            $productSlug = $isDb ? $product->slug ?? $product->id : $item['product_slug'];
                            $regularPrice = $isDb ? $product->price ?? 0 : $item['price'];
                            $isSale = $isDb ? $product->is_sale ?? false : !empty($item['is_sale']);
                            $salePrice = $isDb ? $product->sale_price ?? null : $item['sale_price'] ?? null;
                            $price = $isSale && $salePrice ? (int) $salePrice : (int) $regularPrice;
                            $qty = $isDb ? $item->quantity : $item['quantity'];
                            $color = $isDb ? $item->productVariant->color->name ?? '-' : $item['color'];
                            $size = $isDb ? $item->productVariant->size->size ?? '-' : $item['size'];
                            $colorId = $isDb ? $item->productVariant->color_id ?? null : null;

                            $colorImage =
                                $isDb && $product ? $product->productImages->firstWhere('color_id', $colorId) : null;

                            $thumbnail = $isDb
                                ? ($colorImage
                                    ? \Illuminate\Support\Facades\Storage::url($colorImage->image)
                                    : $product->thumbnail_url ?? 'https://picsum.photos/300/300')
                                : (\Illuminate\Support\Str::startsWith($item['thumbnail'], ['http://', 'https://'])
                                    ? $item['thumbnail']
                                    : \Illuminate\Support\Facades\Storage::url($item['thumbnail']));
                        @endphp
                        <div class="bg-white rounded-xl border border-[#ece5df] p-4">
                            <div class="flex gap-3">
                                <a href="{{ route('products.show', $productSlug) }}" class="shrink-0">
                                    <img src="{{ $thumbnail }}" alt="{{ $productName }}"
                                        class="w-20 h-20 object-cover rounded-lg border border-[#ece5df]">
                                </a>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between items-start gap-2">
                                        <a href="{{ route('products.show', $productSlug) }}"
                                            class="font-semibold text-[#2b2019] text-sm leading-snug line-clamp-2">
                                            {{ $productName }}
                                        </a>
                                        <p class="text-sm font-semibold text-[#2b2019] shrink-0">
                                            Rp {{ number_format($price * $qty, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <p class="text-xs text-[#9d8f84] mt-1">
                                        {{ $color }} · {{ $size }}
                                    </p>
                                    <p class="text-sm font-medium text-[#8a5c44] mt-0.5">
                                        Rp {{ number_format($price, 0, ',', '.') }}
                                        @if ($price !== (int) $regularPrice)
                                            <span class="ml-1 text-xs font-normal text-[#9d8f84] line-through">
                                                Rp {{ number_format($regularPrice, 0, ',', '.') }}
                                            </span>
                                        @endif
                                    </p>

                                    <div class="flex items-center justify-between mt-3">
                                        <div
                                            class="flex items-center border border-[#e0d3c7] rounded-xl overflow-hidden">
                                            <button
                                                wire:click="updateQuantity({{ $variantId }}, {{ $qty - 1 }})"
                                                class="w-9 h-9 flex items-center justify-center text-[#5b4639] hover:bg-[#f7f1eb] transition text-lg cursor-pointer">−</button>
                                            <span
                                                class="w-8 text-center text-sm font-medium text-[#3c2d22]">{{ $qty }}</span>
                                            <button
                                                wire:click="updateQuantity({{ $variantId }}, {{ $qty + 1 }})"
                                                class="w-9 h-9 flex items-center justify-center text-[#5b4639] hover:bg-[#f7f1eb] transition text-lg cursor-pointer">+</button>
                                        </div>
                                        <button wire:click="deleteItem({{ $variantId }})"
                                            class="text-[#9d8f84] hover:text-red-500 transition p-1.5 cursor-pointer">
                                            <img src="{{ asset('img/icon-trash.svg') }}" alt=""
                                                class="w-5 h-5">
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Summary --}}
                <div class="lg:w-80 shrink-0">
                    <div class="bg-white rounded-xl border border-[#ece5df] p-5 sticky top-4">
                        <h2 class="font-semibold text-[#2b2019] mb-4">Ringkasan Pesanan</h2>
                        <div class="space-y-2 text-sm text-[#4d3a2f]">
                            <div class="flex justify-between">
                                <span>Subtotal ({{ $count }} item)</span>
                                <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-[#9d8f84]">
                                <span>Ongkir</span>
                                <span>Dihitung saat checkout</span>
                            </div>
                        </div>
                        <div class="border-t border-[#ece5df] my-4"></div>
                        <div class="flex justify-between font-semibold text-[#2b2019]">
                            <span>Total</span>
                            <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                        <div class="mt-4 space-y-2">
                            @auth
                                <button wire:click="goToCheckout"
                                    class="block w-full py-3 bg-[#353330] text-white text-sm font-medium rounded-xl text-center hover:bg-[#5b4639] transition cursor-pointer">
                                    Lanjut ke Checkout
                                </button>
                            @else
                                <button
                                    onclick="Livewire.dispatch('show-login-modal', { redirectTo: '{{ route('checkout') }}' })"
                                    class="w-full py-3 bg-[#353330] text-white text-sm font-medium rounded-xl text-center hover:bg-[#5b4639] transition cursor-pointer">
                                    Login untuk Checkout
                                </button>
                            @endauth

                            <a href="https://wa.me/YOUR_NUMBER" target="_blank"
                                class="flex items-center justify-center gap-2 w-full py-3 border border-[#d9cbbf] text-sm font-medium text-[#4d3a2f] rounded-xl hover:bg-[#f7efe9] transition cursor-pointer">
                                <i class="fa-brands fa-whatsapp text-green-500"></i>
                                Pesan via WhatsApp
                            </a>
                        </div>

                        {{-- Trust Badges --}}
                        <div class="mt-6 pt-6 border-t border-[#ece5df] space-y-3">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 flex items-center justify-center bg-[#faf6f2] rounded-lg shrink-0">
                                    <img src="{{ asset('img/icon-lock.svg') }}" alt="" class="w-6 h-6">
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-[#2b2019]">Pembayaran Aman</p>
                                    <p class="text-xs text-[#9d8f84]">Transaksi aman dengan sistem pembayaran
                                        terverifikasi</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-10 h-10 flex items-center justify-center bg-[#faf6f2] rounded-lg shrink-0">
                                    <img src="{{ asset('img/icon-shield.svg') }}" alt="" class="w-6 h-6">
                                </div>
                                <div>
                                    <p class="text-xs font-semibold text-[#2b2019]">Perlindungan Privasi</p>
                                    <p class="text-xs text-[#9d8f84]">Informasi pelanggan dijaga dengan standar keamanan
                                        tinggi</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        @endif

    </section>
</div>
