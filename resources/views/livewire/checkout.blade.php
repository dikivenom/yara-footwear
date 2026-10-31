<div class="font-poppins bg-[#f5f5f5] min-h-screen py-8">
    <section class="w-[90%] md:w-[80%] max-w-5xl mx-auto">

        <h1 class="text-2xl font-semibold text-[#2b2019] mb-6">Checkout</h1>

        @error('checkout')
            <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-600">
                {{ $message }}
            </div>
        @enderror

        <div class="flex flex-col lg:flex-row gap-6">

            {{-- LEFT: Form --}}
            <div class="flex-1 space-y-4">

                {{-- Info Penerima --}}
                <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Informasi Penerima</h2>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Nama Lengkap</label>
                            <input wire:model="name" type="text"
                                class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]"
                                placeholder="Nama lengkap penerima" />
                            @error('name')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Nomor Telepon</label>
                                <input wire:model="phone" type="tel"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-70"
                                    placeholder="08xxxxxxxxxx" />
                                @error('phone')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Email</label>
                                <input wire:model="email" type="email" readonly disabled
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm bg-gray-50 text-[#8a7a6f] cursor-not-allowed"
                                    placeholder="email@kamu.com" />
                                @error('email')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Alamat Pengiriman</h2>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Alamat Lengkap</label>
                            <textarea wire:model="address" rows="2"
                                class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]"
                                placeholder="Jl. Contoh No. 123, RT/RW, Kelurahan, Kecamatan"></textarea>
                            @error('address')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Kode Pos dipindah ke sini, di atas Provinsi/Kota --}}
                        <div class="w-full sm:w-1/2">
                            <label class="block text-xs font-medium text-[#4d3a2f] mb-1">
                                Kode Pos
                                <span wire:loading wire:target="updatedPostCode"
                                    class="text-[#9d8f84] font-normal">(Mencari...)</span>
                            </label>
                            <input wire:model.live.debounce.500ms="postCode" type="text"
                                class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]"
                                placeholder="Masukkan kode pos dulu" maxlength="10" />
                            @error('postCode')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                            <p class="text-xs text-[#9d8f84] mt-1">Provinsi & Kota akan terisi otomatis.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Provinsi</label>
                                <select wire:model.live="provinceId"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]">
                                    <option value="">Pilih Provinsi</option>
                                    @foreach ($provinces as $province)
                                        <option value="{{ $province['id'] }}">{{ $province['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('provinceId')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">
                                    Kota / Kabupaten
                                    <span wire:loading wire:target="updatedProvinceId"
                                        class="text-[#9d8f84] font-normal">(Loading...)</span>
                                </label>
                                <select wire:model.live="cityId" wire:loading.attr="disabled"
                                    wire:target="updatedProvinceId"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] {{ empty($provinceId) ? 'opacity-50 cursor-not-allowed bg-gray-50' : '' }}"
                                    {{ empty($provinceId) ? 'disabled' : '' }}>
                                    <option value="">Pilih Kota / Kabupaten</option>
                                    @foreach ($cities as $city)
                                        <option value="{{ $city['id'] }}">{{ $city['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('cityId')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Pengiriman --}}
                <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Pengiriman</h2>

                    {{-- Pilih kurir --}}
                    <div class="mb-4">
                        <label class="block text-xs font-medium text-[#4d3a2f] mb-2">Kurir</label>
                        <div class="flex flex-wrap gap-2">
                                            @foreach ([
                        'jne' => 'img/logo-jne.png',
                        'jnt' => 'img/logo-jnt-2.png',
                        'sicepat' => 'img/logo-sicepat.svg',
                        'pos' => 'img/logo-pos-indonesia.png',
                    ] as $value => $logo)
                                <button type="button" wire:click="$set('courier', '{{ $value }}')"
                                    class="cursor-pointer flex items-center justify-center h-14 w-24 px-3 py-2 rounded-xl border transition bg-white
                                    {{ $courier === $value ? 'border-[#c79375] ring-2 ring-[#e6c5b4]' : 'border-[#e5ddd6] hover:border-[#c79375]' }}">
                                    <img src="{{ asset($logo) }}" alt="{{ strtoupper($value) }}"
                                        class="max-h-8 max-w-full object-contain">
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pilihan layanan --}}
                    <div wire:loading wire:target="updatedCityId, updatedCourier" class="text-sm text-[#9d8f84]">
                        Menghitung ongkir...
                    </div>

                    <div wire:loading.remove wire:target="updatedCityId, updatedCourier">
                        @if (!$cityId)
                            <p class="text-sm text-[#9d8f84]">Pilih kota tujuan untuk melihat pilihan pengiriman.</p>
                        @elseif(empty($shippingCosts))
                            <p class="text-sm text-red-500">Layanan pengiriman tidak tersedia untuk kota ini.</p>
                        @else
                            <div class="space-y-2">
                                @foreach ($shippingCosts as $shipping)
                                    <button type="button"
                                        wire:click="selectShipping({{ $shipping['cost'] }}, '{{ $shipping['service'] }}', '{{ $shipping['etd'] }}')"
                                        class="cursor-pointer w-full flex items-center justify-between p-3 rounded-xl border transition text-left
                                    {{ $selectedService === $shipping['service'] ? 'border-[#c79375] bg-[#faf6f2]' : 'border-[#e5ddd6] hover:border-[#c79375]' }}">
                                        <div>
                                            <p class="text-sm font-medium text-[#2b2019]">{{ strtoupper($courier) }}
                                                {{ $shipping['service'] }}</p>
                                            <p class="text-xs text-[#9d8f84]">Estimasi pengiriman:
                                                {{ $this->formatEtd($shipping['etd']) }}</p>
                                        </div>
                                        <p class="text-sm font-semibold text-[#8a5c44]">
                                            Rp {{ number_format($shipping['cost'], 0, ',', '.') }}
                                        </p>
                                    </button>
                                @endforeach
                            </div>
                            @error('selectedShipping')
                                <p class="text-red-500 text-xs mt-2">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>

                {{-- Promo Code --}}
                <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Kode Promo</h2>

                    @if ($promoApplied)
                        <div
                            class="flex items-center justify-between p-3 bg-green-50 border border-green-200 rounded-xl">
                            <div>
                                <p class="text-sm font-medium text-green-700">{{ strtoupper($promoCode) }}</p>
                                <p class="text-xs text-green-600">{{ $promoMessage }}</p>
                            </div>
                            <button wire:click="removePromo"
                                class="cursor-pointer text-red-400 hover:text-red-600 transition">
                                <img src="img/icon-x-mark.svg" alt="" class="w-5 h-5">

                            </button>
                        </div>
                    @else
                        <form wire:submit="applyPromoCode" class="flex flex-col gap-y-5 sm:flex-row sm:gap-2">
                            <input wire:model="promoCode" type="text"
                                class="flex-1 px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] uppercase"
                                placeholder="Masukkan kode promo" />

                            <button type="submit"
                                class="px-4 py-2.5 bg-[#2b2019] text-white text-sm rounded-xl hover:bg-[#4d3a2f] transition">
                                Pakai
                            </button>
                        </form>
                        @if ($promoMessage)
                            <p class="text-[#DE2C52] text-xs mt-2">{{ $promoMessage }}</p>
                        @endif
                    @endif
                </div>

            </div>

            {{-- RIGHT: Summary --}}
            <div class="lg:w-80 shrink-0">
                <div class="lg:sticky lg:top-4 space-y-4">

                    <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                        <h2 class="font-semibold text-[#2b2019] mb-4">Ringkasan Pesanan</h2>

                        {{-- Cart Items --}}
                        <div class="space-y-3 mb-4">
                            @foreach ($cartItems as $item)
                                <div class="flex gap-3">
                                    <img src="{{ $item['thumbnail'] }}" alt="{{ $item['product_name'] }}"
                                        class="w-14 h-14 object-cover rounded-lg border border-[#ece5df] shrink-0">

                                    <div class="flex-1 min-w-0">
                                        <p class="text-lg font-medium text-[#2b2019] line-clamp-2">
                                            {{ $item['product_name'] }}
                                        </p>

                                        <div
                                            class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-[#61442f]">
                                            <span>{{ $item['color'] }}</span>
                                            <span class="text-[#b9aaa2]">•</span>
                                            <span>Size {{ $item['size'] }}</span>
                                            <span class="text-[#b9aaa2]">•</span>
                                            <span>{{ $item['qty'] }} pcs</span>
                                        </div>

                                        {{-- Harga per item: harga asli dicoret kalau sedang sale --}}
                                        <div class="flex items-center gap-2 mt-1">
                                            @if ($item['is_sale'] && $item['sale_price'])
                                                <span class="text-xs text-[#b9aaa2] line-through">
                                                    Rp {{ number_format($item['price'], 0, ',', '.') }}
                                                </span>
                                            @endif
                                            <span class="text-sm font-medium text-[#8a5c44]">
                                                Rp {{ number_format($item['effective_price'], 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- RINCIAN HARGA --}}
                        <div class="mt-2">
                            <h3 class="font-bold text-[#2b2019] text-lg mb-3">Rincian Harga</h3>

                            @php
                                $discountRowClass =
                                    'flex justify-between text-sm text-[#DE2C52] bg-[#f5f5f5] rounded-xl py-2 px-3 -mx-3 border border-dashed border-[#DE2C52]';
                            @endphp

                            <div class="border border-[#ece5df] rounded-2xl p-4 space-y-3">
                                <div class="flex justify-between text-sm text-[#4d3a2f]">
                                    <span>Total Harga ({{ $totalQty }} pcs)</span>
                                    <span>Rp {{ number_format($originalTotal, 0, ',', '.') }}</span>
                                </div>
                                @if ($selectedShipping !== null)
                                    @if ($isFreeShipping)
                                        <div class="flex justify-between text-sm">
                                            <span class="text-[#4d3a2f]">Ongkos Kirim</span>
                                            <span class="inline-flex items-center gap-2">
                                                <span class="text-xs text-[#b9aaa2] line-through">
                                                    Rp {{ number_format($selectedShipping, 0, ',', '.') }}
                                                </span>
                                                <span class="font-semibold text-[#DE2C52]">GRATIS</span>
                                            </span>
                                        </div>

                                        <div
                                            class="flex items-center gap-1.5 bg-[#f5f5f5] rounded-xl py-2 px-3 -mx-3 border border-dashed border-[#DE2C52]">
                                            <img src="{{ asset('img/icon-sale.svg') }}" alt=""
                                                class="w-3.5 h-3.5">
                                            <p class="text-xs text-[#DE2C52]">
                                                Kamu hemat Rp {{ number_format($selectedShipping, 0, ',', '.') }} dari
                                                voucher <span
                                                    class="font-semibold">{{ strtoupper($promoCode) }}</span>
                                            </p>
                                        </div>
                                    @else
                                        <div class="flex justify-between text-sm text-[#4d3a2f]">
                                            <span>Ongkos Kirim</span>
                                            <span>Rp {{ number_format($selectedShipping, 0, ',', '.') }}</span>
                                        </div>

                                        @if ($promoApplied && $shippingDiscount > 0)
                                            <div class="{{ $discountRowClass }}">
                                                <span class="inline-flex items-center gap-1">
                                                    Diskon Ongkir
                                                    <img src="{{ asset('img/icon-sale.svg') }}" alt=""
                                                        class="w-4 h-4">
                                                </span>
                                                <span>- Rp {{ number_format($shippingDiscount, 0, ',', '.') }}</span>
                                            </div>

                                            {{-- Info transparan: subsidi ongkir dibatasi, sisanya tetap ditagih --}}
                                            @if ($shippingDiscount < $selectedShipping)
                                                <p class="text-xs text-[#9d8f84] -mt-1">
                                                    Gratis ongkir hingga Rp
                                                    {{ number_format($shippingDiscount, 0, ',', '.') }}.
                                                </p>
                                            @endif
                                        @endif
                                    @endif
                                @endif

                                <div
                                    class="border-t border-[#ece5df] pt-3 flex justify-between font-bold text-[#2b2019]">
                                    <span>Total Tagihan</span>
                                    <span>Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="border-t border-dashed border-[#e0d3c7] my-5"></div>

                        <div class="flex font-poppins items-center justify-center gap-2 text-sm">
                            <img src="img/icon-shield.svg" alt="" class="w-5 h-5">
                            <span>Pembayaran aman dan terenkripsi.</span>
                        </div>
                        <div class="flex items-center justify-center gap-2 mt-2">
                            <span class="text-sm text">Powered by</span>

                            <div class="h-8 w-24 overflow-hidden flex items-center justify-center">
                                <img src="{{ asset('img/logo-midtrans.svg') }}" alt="Logo Midtrans"
                                    class="w-full h-auto">
                            </div>
                        </div>
                    </div>
                    <button wire:click="processCheckout"
                        {{ $selectedShipping && !$isProcessingCheckout ? '' : 'disabled' }}
                        wire:loading.attr="disabled"
                        class="w-full py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span
                            wire:loading.remove>{{ $selectedShipping ? 'Bayar Sekarang' : 'Pilih Pengiriman Dulu' }}</span>
                        <span wire:loading>Memproses...</span>
                    </button>

                </div>
            </div>

        </div>
    </section>

    {{-- Midtrans Snap JS --}}
    <script
        src="{{ config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}"></script>

    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-midtrans-snap', ({
                token
            }) => {
                snap.pay(token, {
                    onSuccess: function(result) {
                        window.location.href = '{{ route('checkout.finish') }}?status=success';
                    },
                    onPending: function(result) {
                        window.location.href = '{{ route('checkout.finish') }}?status=pending';
                    },
                    onError: function(result) {
                        window.location.href = '{{ route('checkout.finish') }}?status=error';
                    },
                    onClose: function() {
                        // User tutup popup tanpa bayar
                    }
                });
            });
        });
    </script>
</div>
