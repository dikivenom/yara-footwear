<div class="bg-[#f5f5f5] min-h-screen py-8">
    <section class="w-[90%] md:w-[80%] max-w-5xl mx-auto">

        @auth
        {{-- User login: render via Livewire --}}
        <h1 class="text-2xl font-semibold text-[#2b2019] mb-6">
            Keranjang Belanja
            <span class="text-sm font-normal text-[#9d8f84]">({{ $count }} item)</span>
        </h1>

        @if ($cartItems->isEmpty())
        <div class="bg-white rounded-xl border border-[#ece5df] p-12 text-center">
            <i class="fa-solid fa-bag-shopping text-5xl text-[#d9cbbf] mb-4"></i>
            <p class="font-medium text-[#4d3a2f] mt-4">Keranjang kamu masih kosong </p>
            <p class="text-sm text-[#9d8f84] mt-1 mb-6 font-medium">Yuk mulai belanja produk favorit kamu!</p>
            <a href="{{ route('products.index') }}"
                class="inline-block px-6 py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition">
                Mulai Belanja
            </a>
        </div>
        @else
        {{-- Cart items untuk user login --}}
        <div class="flex flex-col lg:flex-row gap-6">
            <div class="flex-1 space-y-3">
                @foreach ($cartItems as $item)
                <div class="bg-white rounded-xl border border-[#ece5df] p-4">
                    <div class="flex gap-3">
                        <a href="{{ route('products.show', $item->productVariant->product->slug) }}" class="shrink-0">
                            <img src="{{ $item->productVariant->product->thumbnail ? '/storage/' . $item->productVariant->product->thumbnail : 'https://picsum.photos/200' }}"
                                alt="{{ $item->productVariant->product->name }}"
                                class="w-20 h-20 object-cover rounded-lg border border-[#ece5df]">
                        </a>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-start gap-2">
                                <a href="{{ route('products.show', $item->productVariant->product->slug) }}"
                                    class="font-semibold text-[#2b2019] text-sm leading-snug line-clamp-2">
                                    {{ $item->productVariant->product->name }}
                                </a>
                                <p class="text-sm font-semibold text-[#2b2019] shrink-0">
                                    Rp {{ number_format($item->productVariant->product->price * $item->quantity, 0, ',',
                                    '.') }}
                                </p>
                            </div>
                            <p class="text-xs text-[#9d8f84] mt-1">
                                {{ $item->productVariant->color->name ?? '-' }} · {{ $item->productVariant->size->size
                                ?? '-' }}
                            </p>
                            <p class="text-sm font-medium text-[#8a5c44] mt-0.5">
                                Rp {{ number_format($item->productVariant->product->price, 0, ',', '.') }}
                            </p>

                            <div class="flex items-center justify-between mt-3">
                                <div class="flex items-center border border-[#e0d3c7] rounded-xl overflow-hidden">
                                    <button
                                        wire:click="updateQuantity({{ $item->product_variant_id }}, {{ $item->quantity - 1 }})"
                                        class="w-9 h-9 flex items-center justify-center text-[#5b4639] hover:bg-[#f7f1eb] transition text-lg cursor-pointer">−</button>
                                    <span class="w-8 text-center text-sm font-medium text-[#3c2d22]">{{ $item->quantity
                                        }}</span>
                                    <button
                                        wire:click="updateQuantity({{ $item->product_variant_id }}, {{ $item->quantity + 1 }})"
                                        class="w-9 h-9 flex items-center justify-center text-[#5b4639] hover:bg-[#f7f1eb] transition text-lg cursor-pointer">+</button>
                                </div>
                                <button wire:click="deleteItem({{ $item->product_variant_id }})"
                                    class="text-[#9d8f84] hover:text-red-500 transition p-1.5 cursor-pointer">
                                    <i class="fa-regular fa-trash-can"></i>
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
                        <a href="{{ route('checkout') }}"
                            class="block w-full py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl text-center hover:bg-[#b57f62] transition cursor-pointer">
                            Lanjut ke Checkout
                        </a>
                        <a href="https://wa.me/YOUR_NUMBER" target="_blank"
                            class="flex items-center justify-center gap-2 w-full py-3 border border-[#d9cbbf] text-sm font-medium text-[#4d3a2f] rounded-xl hover:bg-[#f7efe9] transition cursor-pointer">
                            <i class="fa-brands fa-whatsapp text-green-500"></i>
                            Pesan via WhatsApp
                        </a>
                    </div>

                    {{-- Trust Badges --}}
                    <div class="mt-6 pt-6 border-t border-[#ece5df] space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 flex items-center justify-center bg-[#faf6f2] rounded-lg shrink-0">
                                <i class="fa-solid fa-lock text-[#c79375] text-lg"></i>
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-[#2b2019]">Pembayaran Aman</p>
                                <p class="text-xs text-[#9d8f84]">Transaksi aman dengan sistem pembayaran terverifikasi
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 flex items-center justify-center bg-[#faf6f2] rounded-lg shrink-0">
                                <i class="fa-solid fa-shield text-[#c79375] text-lg"></i>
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

        @else
        {{-- Guest: render dari localStorage via Alpine.js --}}
        <div x-data="guestCart()" x-init="init()">
            <h1 class="text-2xl font-semibold text-[#2b2019] mb-6">
                Keranjang Belanja
                <span class="text-sm font-normal text-[#9d8f84]">(<span x-text="totalCount()"></span> item)</span>
            </h1>

            <template x-if="items.length === 0">
                <div class="bg-white rounded-xl border border-[#ece5df] p-12 text-center">
                    <i class="fa-solid fa-bag-shopping text-5xl text-[#d9cbbf] mb-4"></i>
                    <p class="font-medium text-[#4d3a2f] mt-4">Keranjang kamu masih kosong</p>
                    <p class="text-sm text-[#9d8f84] mt-1 mb-6">Yuk mulai belanja produk favorit kamu!</p>
                    <a href="{{ route('products.index') }}"
                        class="inline-block px-6 py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition">
                        Mulai Belanja
                    </a>
                </div>
            </template>

            <template x-if="items.length > 0">
                <div class="flex flex-col lg:flex-row gap-6">
                    {{-- Items --}}
                    <div class="flex-1 space-y-3">
                        <template x-for="item in items" :key="item.variant_id">
                            <div class="bg-white rounded-xl border border-[#ece5df] p-4">
                                <div class="flex gap-3">
                                    <a :href="'/produk/' + item.product_slug" class="shrink-0">
                                        <img :src="item.thumbnail ? '/storage/' + item.thumbnail : 'https://picsum.photos/200'"
                                            :alt="item.product_name"
                                            class="w-20 h-20 object-cover rounded-lg border border-[#ece5df]">
                                    </a>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex justify-between items-start gap-2">
                                            <a :href="'/produk/' + item.product_slug"
                                                class="font-semibold text-[#2b2019] text-sm leading-snug line-clamp-2">
                                                <span x-text="item.product_name"></span>
                                            </a>
                                            <p class="text-sm font-semibold text-[#2b2019] shrink-0"
                                                x-text="'Rp ' + formatPrice(item.price * item.quantity)"></p>
                                        </div>
                                        <p class="text-xs text-[#9d8f84] mt-1" x-text="item.color + ' · ' + item.size">
                                        </p>
                                        <p class="text-sm font-medium text-[#8a5c44] mt-0.5"
                                            x-text="'Rp ' + formatPrice(item.price)"></p>

                                        <div class="flex items-center justify-between mt-3">
                                            <div
                                                class="flex items-center border border-[#e0d3c7] rounded-xl overflow-hidden">
                                                <button @click="updateQty(item, item.quantity - 1)"
                                                    class="w-9 h-9 flex items-center justify-center text-[#5b4639] hover:bg-[#f7f1eb] transition text-lg cursor-pointer">−</button>
                                                <span class="w-8 text-center text-sm font-medium text-[#3c2d22]"
                                                    x-text="item.quantity"></span>
                                                <button @click="updateQty(item, item.quantity + 1)"
                                                    class="w-9 h-9 flex items-center justify-center text-[#5b4639] hover:bg-[#f7f1eb] transition text-lg cursor-pointer">+</button>
                                            </div>
                                            <button @click="removeItem(item)"
                                                class="text-[#9d8f84] hover:text-red-500 transition p-1.5 cursor-pointer">
                                                <i class="fa-regular fa-trash-can"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Summary --}}
                    <div class="lg:w-80 shrink-0">
                        <div class="bg-white rounded-xl border border-[#ece5df] p-5 sticky top-4">
                            <h2 class="font-semibold text-[#2b2019] mb-4">Ringkasan Pesanan</h2>
                            <div class="space-y-2 text-sm text-[#4d3a2f]">
                                <div class="flex justify-between">
                                    <span x-text="'Subtotal (' + totalCount() + ' item)'"></span>
                                    <span x-text="'Rp ' + formatPrice(subtotal())"></span>
                                </div>
                                <div class="flex justify-between text-[#9d8f84]">
                                    <span>Ongkir</span>
                                    <span>Dihitung saat checkout</span>
                                </div>
                            </div>
                            <div class="border-t border-[#ece5df] my-4"></div>
                            <div class="flex justify-between font-semibold text-[#2b2019]">
                                <span>Total</span>
                                <span x-text="'Rp ' + formatPrice(subtotal())"></span>
                            </div>
                            {{-- Ganti bagian summary guest di cart.blade.php --}}
                            <div class="mt-4 space-y-2">
                                <button
                                    onclick="Livewire.dispatch('open-wishlist-modal', { productId: 0, redirectTo: '{{ route('checkout') }}', context: 'checkout' })"
                                    class="w-full py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl text-center hover:bg-[#b57f62] transition cursor-pointer">
                                    Login untuk Checkout
                                </button>
                                <a href="https://wa.me/YOUR_NUMBER" target="_blank"
                                    class="flex items-center justify-center gap-2 w-full py-3 border border-[#d9cbbf] text-sm font-medium text-[#4d3a2f] rounded-xl hover:bg-[#f7efe9] transition cursor-pointer">
                                    <i class="fa-brands fa-whatsapp text-green-500"></i>
                                    Pesan via WhatsApp
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
        @endauth

    </section>
</div>

<script>
function guestCart() {
    return {
        items: [],

        init() {
            this.loadCart();

            window.addEventListener('local-cart-updated', () => {
                this.loadCart();
            });
        },

        loadCart() {
            const cart = window.getLocalCart ? window.getLocalCart() : {};
            this.items = Object.values(cart);
        },

        updateQty(item, newQty) {

            if (newQty <= 0) {
                this.removeItem(item);
                return;
            }

            const cart = window.getLocalCart();
            const key = 'variant_' + item.variant_id;

            if (cart[key]) {

                cart[key].quantity = Math.min(newQty, 99);

                window.saveLocalCart(cart);

                this.loadCart();

                Livewire.dispatch('local-cart-count-updated', {
                    count: this.totalCount()
                });

                window.dispatchEvent(new CustomEvent('local-cart-updated'));
            }
        },

        removeItem(item) {

            const cart = window.getLocalCart();

            delete cart['variant_' + item.variant_id];

            window.saveLocalCart(cart);

            this.loadCart();

            Livewire.dispatch('local-cart-count-updated', {
                count: this.totalCount()
            });

            window.dispatchEvent(new CustomEvent('local-cart-updated'));
        },

        totalCount() {
            return this.items.reduce((sum, item) => {
                return sum + (item.quantity || 0);
            }, 0);
        },

        subtotal() {
            return this.items.reduce((sum, item) => {
                return sum + ((item.price || 0) * (item.quantity || 0));
            }, 0);
        },

        formatPrice(amount) {
            return new Intl.NumberFormat('id-ID').format(amount);
        }
    }
}
</script>

@script
<script>
$wire.$watch('shouldSyncCart', async (value) => {

    if (!value) return;

    const cart = window.getLocalCart();
    const items = Object.values(cart);

    // Tidak ada cart guest
    if (items.length === 0) {

        await $wire.$set('shouldSyncCart', false);

        window.location.href = "{{ route('checkout') }}";
        return;
    }

    try {

        const response = await fetch("{{ route('cart.sync') }}", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-CSRF-TOKEN": document
                    .querySelector('meta[name="csrf-token"]')
                    .content,
            },
            body: JSON.stringify({
                items: items
            }),
        });

        const result = await response.json();

        if (
            response.ok &&
            (
                result.status === "ok" ||
                result.status === "skip"
            )
        ) {

            // Hapus guest cart
            localStorage.removeItem("yara_cart");

            // Update badge navbar
            Livewire.dispatch("local-cart-count-updated", {
                count: 0
            });

            // Refresh Alpine
            window.dispatchEvent(new CustomEvent("local-cart-updated"));

            // Reset trigger
            await $wire.$set("shouldSyncCart", false);

            // Redirect checkout
            window.location.href = "{{ route('checkout') }}";

            return;
        }

        console.error(result);

        await $wire.$set("shouldSyncCart", false);

    } catch (error) {

        console.error("Cart Sync Error:", error);

        await $wire.$set("shouldSyncCart", false);

        alert("Terjadi kesalahan saat sinkronisasi keranjang.");
    }

});
</script>
@endscript