<div class="bg-[#f5f5f5] min-h-screen py-8">
{{-- account.blade.php --}}
    <section class="w-[90%] md:w-[80%] max-w-5xl mx-auto">

        <h1 class="text-2xl font-semibold text-[#2b2019] mb-6">Akun Saya</h1>

        {{-- Login Banner --}}
        @guest
            <div class="bg-white rounded-xl border border-[#ece5df] p-5 mb-6">
                <div class="mb-4">
                    <p class="font-semibold text-[#2b2019]">Jadilah Member dan Nikmati Keuntungan Eksklusif</p>
                    <p class="text-sm text-[#9d8f84] mt-1">
                        Sebagai member Yara Footwear, nikmati manfaat eksklusif dan diskon.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button wire:click="$dispatch('show-login-modal', { redirectTo: '{{ route('account') }}' })"
                        class="cursor-pointer flex-1 py-2.5 text-sm border border-[#d9cbbf] rounded-xl text-[#4d3a2f] hover:bg-[#f7efe9] transition">
                        Login
                    </button>
                    <button wire:click="$dispatch('show-register-modal', { redirectTo: '{{ route('account') }}' })"
                        class="cursor-pointer flex-1 py-2.5 text-sm bg-[#353330] text-white rounded-xl hover:bg-[#504e4a] transition">
                        Daftar
                    </button>
                </div>
            </div>
        @endguest

        {{-- Tabs --}}
        @auth
            <div class="bg-white rounded-xl border border-[#ece5df] overflow-hidden">

                {{-- User Info --}}
                <div class="px-6 py-4 border-b border-[#ece5df] flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-full bg-[#353330] flex items-center justify-center text-white font-semibold">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>
                    <div>
                        <p class="font-medium text-[#2b2019] text-sm">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-[#9d8f84]">{{ auth()->user()->email }}</p>
                    </div>
                </div>

                {{-- Tab Header --}}
                <div class="grid grid-cols-2 border-b border-[#ece5df]">
                    <button wire:click="$set('activeTab', 'pesanan')"
                        class="py-4 text-sm font-medium transition border-b-2
                        {{ $activeTab === 'pesanan' ? 'border-[#2b2019] text-[#2b2019]' : 'border-transparent text-[#9d8f84] hover:text-[#4d3a2f]' }}">
                        Pesanan
                    </button>
                    <button wire:click="$set('activeTab', 'wishlist')"
                        class="py-4 text-sm font-medium transition border-b-2
                        {{ $activeTab === 'wishlist' ? 'border-[#2b2019] text-[#2b2019]' : 'border-transparent text-[#9d8f84] hover:text-[#4d3a2f]' }}">
                        Wishlist
                    </button>
                </div>

                {{-- Tab Content --}}
                <div class="p-6">
                    @if ($activeTab === 'pesanan')
                        <div class="flex items-center justify-between mb-4">
                            <p class="text-sm font-medium text-[#2b2019]">
                                Order Saya ({{ $orders->count() }})
                            </p>
                            <select wire:model.live="orderStatus"
                                class="text-sm border border-[#e5ddd6] rounded-xl px-3 py-2 text-[#4d3a2f] focus:outline-none focus:ring-2 focus:ring-[#c79375]">
                                <option value="">Semua status</option>
                                <option value="pending">Menunggu Pembayaran</option>
                                <option value="processing">Diproses</option>
                                <option value="shipped">Dikirim</option>
                                <option value="completed">Selesai</option>
                                <option value="cancelled">Dibatalkan</option>
                            </select>
                        </div>

                        @if ($orders->isEmpty())
                            <div class="flex flex-col items-center justify-center py-16 text-[#9d8f84]">
                                <svg class="w-16 h-16 mb-4 text-[#d9cbbf]" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                        d="M20 7H4a2 2 0 00-2 2v10a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1"
                                        d="M16 7V5a2 2 0 00-2-2h-4a2 2 0 00-2 2v2" />
                                </svg>
                                <p class="font-medium text-[#4d3a2f]">Tidak ada pesanan</p>
                                <p class="text-sm mt-1">Silakan buat pesanan untuk melihatnya disini.</p>
                                <a href="{{ route('products.index') }}"
                                    class="mt-4 px-5 py-2 text-sm bg-[#c79375] text-white rounded-xl hover:bg-[#b57f62] transition">
                                    Mulai Belanja
                                </a>
                            </div>
                        @else
                            <div class="space-y-3">
                                @foreach ($orders as $order)
                                    <a href="{{ route('orders.show', $order->order_code) }}"
                                        class="block border border-[#ece5df] rounded-xl p-4 hover:border-[#c79375] hover:shadow-sm transition">
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-sm font-semibold text-[#2b2019]">{{ $order->order_code }}</p>
                                            <span
                                                class="text-xs px-2 py-1 rounded-full
                                                {{ in_array($order->status, ['paid', 'completed'], true)
                                                    ? 'bg-green-100 text-green-700'
                                                    : (in_array($order->status, ['expired', 'cancelled'], true)
                                                        ? 'bg-red-100 text-red-700'
                                                        : (in_array($order->status, ['processing', 'shipped'], true)
                                                            ? 'bg-blue-100 text-blue-700'
                                                            : 'bg-[#fff7cc] text-[#a16207]')) }}">
                                                {{ ucfirst($order->status) }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-[#9d8f84]">{{ $order->created_at->format('d M Y') }}</p>
                                        <p class="text-sm font-medium text-[#8a5c44] mt-1">
                                            Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                                        </p>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    @elseif ($activeTab === 'wishlist')
                        @if ($wishlists->isEmpty())
                            <div class="flex flex-col items-center justify-center py-16 text-[#9d8f84]">
                                <i class="fa-regular fa-heart text-5xl text-[#d9cbbf] mb-4"></i>
                                <p class="font-medium text-[#4d3a2f]">Wishlist masih kosong</p>
                                <p class="text-sm mt-1">Simpan produk favoritmu di sini.</p>
                                <a href="{{ route('products.index') }}"
                                    class="mt-4 px-5 py-2 text-sm bg-[#c79375] text-white rounded-xl hover:bg-[#b57f62] transition">
                                    Lihat Produk
                                </a>
                            </div>
                        @else
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                                @foreach ($wishlists as $wishlist)
                                    <x-card :product="$wishlist->product" />
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>

            </div>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button type="submit" class="text-sm text-[#9d8f84] hover:text-red-500 transition">
                    Sign Out
                </button>
            </form>
        @endauth

    </section>
</div>
