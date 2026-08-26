<div>
    {{-- WISHLIST LOGIN PROMPT MODAL --}}
    @if ($showWishlistModal)
    <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center px-4">
        <div class="absolute inset-0 bg-black/40" wire:click="$set('showWishlistModal', false)"></div>
        <div class="relative bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md p-6"
            wire:click.stop>

            {{-- Close --}}
            <button wire:click="$set('showWishlistModal', false)"
                class="absolute top-4 right-4 text-[#9d8f84] hover:text-[#4d3a2f] cursor-pointer transition">
                <i class="fa-solid fa-xmark fa-lg"></i>
            </button>

            {{-- Header --}}
            <div class="mb-6 pr-6">
                <h2 class="text-xl font-semibold text-[#2b2019] leading-snug">
                    Bergabunglah sebagai Member untuk Menyimpan Wishlist.
                </h2>
                <p class="text-sm text-[#9d8f84] mt-3">
                    Buat akun untuk menjadi anggota kami dan simpan produk favoritmu dengan mudah.
                </p>
            </div>

            {{-- Buttons --}}
            <div class="space-y-3">
                <button
                    wire:click="$set('showWishlistModal', false); $dispatch('show-register-modal')"
                    class="w-full py-3 bg-[#c79375] text-white rounded-xl text-sm font-medium hover:bg-[#b57f62] cursor-pointer transition">
                    Buat Akun Baru
                </button>
                <button
                    wire:click="$set('showWishlistModal', false); $dispatch('show-login-modal')"
                    class="w-full py-3 border border-[#d9cbbf] text-[#4d3a2f] rounded-xl text-sm font-medium hover:bg-[#f7efe9] cursor-pointer transition">
                    Masuk
                </button>
            </div>

        </div>
    </div>
    @endif
</div>