<div class="font-poppins bg-[#f5f5f5] min-h-screen py-8">
    {{-- checkout.blade.php --}}
    <section class="w-[90%] md:w-[80%] max-w-5xl mx-auto">

        <h1 class="text-2xl font-semibold text-[#2b2019] mb-6">Checkout</h1>

        @if ($errors->any())
            <div data-checkout-error role="alert"
                class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-600">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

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
                                class="w-full px-4 py-2.5 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] {{ $errors->has('name') ? 'border-red-400 bg-red-50/30' : 'border-[#e5ddd6]' }}"
                                placeholder="Nama lengkap penerima" />
                            @error('name')
                                <p data-field-error class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Nomor
                                    Telepon</label>
                                <input wire:model="phone" type="tel"
                                    class="w-full px-4 py-2.5 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-70 {{ $errors->has('phone') ? 'border-red-400 bg-red-50/30' : 'border-[#e5ddd6]' }}"
                                    placeholder="08xxxxxxxxxx" />
                                @error('phone')
                                    <p data-field-error class="text-red-500 text-xs mt-1">{{ $message }}</p>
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
                                class="w-full px-4 py-2.5 border rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] {{ $errors->has('address') ? 'border-red-400 bg-red-50/30' : 'border-[#e5ddd6]' }}"
                                placeholder="Jl. Contoh No. 123, RT/RW, Kelurahan, Kecamatan"></textarea>
                            @error('address')
                                <p data-field-error class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Area tujuan --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            {{-- 1. Provinsi --}}
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Provinsi</label>
                                <select wire:model.live="provinceName"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]">
                                    <option value="">Pilih Provinsi</option>
                                    @foreach ($provinces as $province)
                                        <option value="{{ $province }}">{{ $province }}</option>
                                    @endforeach
                                </select>
                                @error('provinceName')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- 2. Kode Pos --}}
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">
                                    Kode Pos
                                    <span wire:loading wire:target="postalQuery, provinceName"
                                        class="text-[#9d8f84] font-normal">(Mencari...)</span>
                                </label>
                                <input wire:model.live.debounce.500ms="postalQuery" type="text" inputmode="numeric"
                                    maxlength="5" @disabled(!$provinceName)
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] disabled:bg-gray-50 disabled:cursor-not-allowed"
                                    placeholder="{{ $provinceName ? '5 digit kode pos' : 'Pilih provinsi dulu' }}" />
                                @error('postalQuery')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                                @error('postCode')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- 3. Kota / Kabupaten --}}
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Kota / Kabupaten</label>
                                <input wire:model.live.debounce.500ms="regencyName" type="text" autocomplete="off"
                                    @disabled(!$provinceName)
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] disabled:bg-gray-50 disabled:cursor-not-allowed"
                                    placeholder="Kota / Kabupaten" />
                            </div>

                            {{-- 4. Kecamatan + daftar saran --}}
                            <div class="relative">
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">
                                    Kecamatan
                                    <span wire:loading wire:target="districtName, regencyName"
                                        class="text-[#9d8f84] font-normal">(Mencari...)</span>
                                </label>
                                <input wire:model.live.debounce.500ms="districtName" type="text" autocomplete="off"
                                    @disabled(!$provinceName)
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] disabled:bg-gray-50 disabled:cursor-not-allowed"
                                    placeholder="Kecamatan" />

                                @if (!$cityId && !empty($areaResults))
                                    <ul
                                        class="absolute z-20 left-0 right-0 mt-1 max-h-60 overflow-y-auto rounded-xl border border-[#e5ddd6] bg-white shadow-md divide-y divide-[#f3ede8]">
                                        @foreach ($areaResults as $area)
                                            <li wire:key="area-result-{{ $area['id'] }}">
                                                <button type="button" x-on:mousedown.prevent
                                                    wire:click="selectArea('{{ $area['id'] }}')"
                                                    class="w-full px-4 py-2.5 text-left hover:bg-[#faf6f2] cursor-pointer">
                                                    <p class="text-sm text-[#2b2019]">
                                                        {{ $area['administrative_division_level_3_name'] ?? $area['name'] }}
                                                    </p>
                                                    <p class="text-xs text-[#9d8f84]">
                                                        {{ $area['administrative_division_level_2_name'] ?? '' }}
                                                        @if ($zip = $area['postal_code'] ?? ($area['postal_codes'][0] ?? null))
                                                            · {{ $zip }}
                                                        @endif
                                                    </p>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                @error('districtName')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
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
        'gojek' => 'img/logo-gojek.svg',
    ] as $value => $logo)
                                <button type="button" wire:click="$set('courier', '{{ $value }}')"
                                    class="cursor-pointer flex items-center justify-center h-14 w-24 px-3 py-2 rounded-xl border transition bg-white
        {{ $courier === $value ? 'border-[#c79375] ring-2 ring-[#e6c5b4]' : 'border-[#e5ddd6] hover:border-[#c79375]' }}">
                                    <img src="{{ asset($logo) }}" alt="{{ strtoupper($value) }}"
                                        class="max-h-8 max-w-full object-contain">
                                </button>
                            @endforeach
                        </div>
                        <p class="text-xs text-[#9d8f84] mt-2">Didukung oleh <span class="font-medium">Biteship</span> —
                            ongkir real-time.</p>
                    </div>

                    {{-- Pin Lokasi (wajib untuk kurir on-demand seperti Gojek) --}}
                    @if ($courier === 'gojek')
                        <div class="mb-4 p-3.5 rounded-xl border border-[#ece5df] bg-[#faf6f2]">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <div>
                                    <p class="text-xs font-medium text-[#2b2019]">Titik Lokasi Tujuan (Wajib untuk Gojek)</p>
                                    <p class="text-[11px] text-[#9d8f84]">
                                        @if ($destinationLat && $destinationLng)
                                            Koordinat terpilih: {{ $destinationLat }}, {{ $destinationLng }}
                                        @else
                                            Klik di peta atau gunakan GPS untuk menentukan titik pengantaran.
                                        @endif
                                    </p>
                                </div>
                                <button type="button" onclick="window.__useCurrentLocation && window.__useCurrentLocation()"
                                    class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#2b2019] text-white text-xs hover:bg-[#4d3a2f] transition">
                                    <i class="fa-solid fa-location-crosshairs"></i>
                                    Gunakan Lokasi Saya
                                </button>
                            </div>
                            <div wire:ignore id="gojek-map"
                                data-lat="{{ $destinationLat ?? config('biteship.default_origin.latitude', -6.5971) }}"
                                data-lng="{{ $destinationLng ?? config('biteship.default_origin.longitude', 106.806) }}"
                                class="w-full h-52 rounded-xl border border-[#e5ddd6] z-0"></div>
                            <p id="gojek-map-status" class="text-[11px] text-[#8a5c44] mt-1.5 hidden"></p>
                        </div>
                    @endif

                    {{-- Pilihan layanan --}}
                    <div wire:loading
                        wire:target="selectArea, postalQuery, provinceName, districtName, regencyName, courier, $set"
                        class="text-sm text-[#9d8f84]">
                        Menghitung ongkir...
                    </div>

                    <div wire:loading.remove
                        wire:target="selectArea, postalQuery, provinceName, districtName, regencyName, courier, $set">
                        @if (!$cityId)
                            <p class="text-sm text-[#9d8f84]">Pilih kecamatan tujuan terlebih dahulu untuk
                                melihat pilihan pengiriman.</p>
                        @elseif(empty($shippingCosts))
                            @error('selectedShipping')
                                <p class="text-sm text-red-500">{{ $message }}</p>
                            @else
                                <p class="text-sm text-red-500">Layanan pengiriman tidak tersedia untuk kota ini.
                                </p>
                            @enderror
                        @else
                            <div class="space-y-2">
                                @foreach ($shippingCosts as $shipping)
                                    <button type="button"
                                        wire:click="selectShipping({{ Js::from($shipping['service']) }})"
                                        class="cursor-pointer w-full flex items-center justify-between p-3 rounded-xl border transition text-left
                                            {{ $selectedService === $shipping['service'] ? 'border-[#c79375] bg-[#faf6f2]' : 'border-[#e5ddd6] hover:border-[#c79375]' }}">
                                        <div>
                                            <p class="text-sm font-medium text-[#2b2019]">
                                                {{ strtoupper($courier) }}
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
                        @error('promoCode')
                            <p data-promo-error class="text-[#DE2C52] text-xs mt-2">{{ $message }}</p>
                        @enderror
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
                                @if ($itemDiscountTotal > 0)
                                    <div class="{{ $discountRowClass }}">
                                        <span class="inline-flex items-center gap-1">
                                            Diskon Sale
                                            <img src="{{ asset('img/icon-sale.svg') }}" alt=""
                                                class="w-4 h-4">
                                        </span>
                                        <span class="whitespace-nowrap">- Rp
                                            {{ number_format($itemDiscountTotal, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if ($promoApplied && $productDiscount > 0)
                                    <div class="{{ $discountRowClass }}">
                                        <span class="inline-flex items-center gap-1">
                                            Diskon Voucher
                                            <img src="{{ asset('img/icon-sale.svg') }}" alt=""
                                                class="w-4 h-4">
                                        </span>
                                        <span class="whitespace-nowrap">- Rp
                                            {{ number_format($productDiscount, 0, ',', '.') }}</span>
                                    </div>
                                @endif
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
                                                Kamu hemat Rp
                                                {{ number_format($selectedShipping, 0, ',', '.') }}
                                                dari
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
                                                <span>- Rp
                                                    {{ number_format($shippingDiscount, 0, ',', '.') }}</span>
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
                    @if ($errors->any())
                        <p
                            class="text-xs text-red-600 bg-red-50 border border-red-200 rounded-xl px-3 py-2 text-center">
                            Ada data yang belum lengkap atau tidak valid. Periksa ulang.
                        </p>
                    @endif
                    <button wire:click="processCheckout"
                        {{ $selectedShipping && !$isProcessingCheckout ? '' : 'disabled' }}
                        wire:loading.attr="disabled"
                        class="w-full cursor-pointer py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition disabled:opacity-50 disabled:cursor-not-allowed">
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
        src="{{ config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('midtrans.client_key') }}" data-navigate-once></script>

    <script>
        window.__onSnap && window.removeEventListener('open-midtrans-snap', window.__onSnap);

        window.__onSnap = function(event) {
            const token = event.detail?.token;
            const orderId = event.detail?.order_id;
            if (!token || !orderId) return;

            if (typeof snap === 'undefined') {
                alert('Pembayaran belum siap. Muat ulang halaman lalu coba lagi.');
                return;
            }

            // snap.js hanya dimuat sekali (data-navigate-once). Kalau popup sebelumnya masih
            // dianggap terbuka (mis. pindah halaman lewat wire:navigate), snap.pay() berikutnya
            // diam saja. Tutup dulu supaya statusnya bersih.
            try { snap.hide(); } catch (e) {}

            const finish = (result) => {
                const finishedOrderId = result?.order_id ?? orderId;
                window.location.href = '{{ route('checkout.finish') }}?order_id=' + encodeURIComponent(
                    finishedOrderId);
            };

            snap.pay(token, {
                onSuccess: finish,
                onPending: finish,
                onError: finish,
                onClose: function() {}
            });
        };

        window.addEventListener('open-midtrans-snap', window.__onSnap);

        // Tutup popup Snap sebelum pindah halaman, supaya tidak "menggantung" di snap.js.
        if (!window.__snapNavHook) {
            window.__snapNavHook = true;
            document.addEventListener('livewire:navigating', () => {
                try { window.snap && window.snap.hide(); } catch (e) {}
            });
        }

        // Auto-scroll dan fokus ke field error pertama saat validasi checkout gagal
        (function() {
            const scrollToFirstError = () => {
                requestAnimationFrame(() => {
                    const fieldError = document.querySelector('[data-field-error]');
                    const promoError = document.querySelector('[data-promo-error]');
                    const bannerError = document.querySelector('[data-checkout-error]');
                    const target = promoError ?? fieldError ?? bannerError;
                    if (!target) return;

                    const wrapper = fieldError?.parentElement;
                    const input = wrapper?.querySelector('input, textarea, select');

                    (input ?? target).scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                    if (input && !input.disabled && !input.readOnly) {
                        input.focus({
                            preventScroll: true
                        });
                    }
                });
            };

            window.removeEventListener('checkout-error', window.__onCheckoutError);
            window.__onCheckoutError = scrollToFirstError;
            window.addEventListener('checkout-error', window.__onCheckoutError);

            const registerHook = () => {
                if (window.__checkoutErrorHookRegistered) return;
                window.__checkoutErrorHookRegistered = true;

                Livewire.hook('commit', ({
                    commit,
                    succeed
                }) => {
                    const isCheckoutSubmit = commit.calls?.some(c => c.method === 'processCheckout');
                    if (!isCheckoutSubmit) return;

                    succeed(() => {
                        scrollToFirstError();
                    });
                });
            };

            if (window.Livewire) {
                registerHook();
            } else {
                document.addEventListener('livewire:init', registerHook);
            }
        })();

        // Peta Leaflet untuk pilih titik koordinat Gojek
        (function () {
            let mapInstance = null;
            let markerInstance = null;

            const ensureLeaflet = (cb) => {
                if (window.L) return cb();

                if (!document.getElementById('leaflet-css')) {
                    const link = document.createElement('link');
                    link.id = 'leaflet-css';
                    link.rel = 'stylesheet';
                    link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                    document.head.appendChild(link);
                }

                if (!document.getElementById('leaflet-js')) {
                    const script = document.createElement('script');
                    script.id = 'leaflet-js';
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.onload = cb;
                    document.body.appendChild(script);
                }
            };

            const setPoint = (lat, lng, updateLivewire = true) => {
                if (markerInstance) {
                    markerInstance.setLatLng([lat, lng]);
                }
                if (mapInstance) {
                    mapInstance.setView([lat, lng], 15);
                }
                if (updateLivewire) {
                    const el = document.getElementById('gojek-map');
                    const compEl = el?.closest('[wire\\:id]');
                    if (compEl && window.Livewire) {
                        window.Livewire.find(compEl.getAttribute('wire:id'))
                            ?.call('setDestinationCoordinate', lat, lng);
                    }
                }
            };

            const initMap = () => {
                const container = document.getElementById('gojek-map');
                if (!container || container.dataset.initialized === '1') return;

                ensureLeaflet(() => {
                    if (container.dataset.initialized === '1') return;
                    container.dataset.initialized = '1';

                    const startLat = parseFloat(container.dataset.lat) || -6.5971;
                    const startLng = parseFloat(container.dataset.lng) || 106.806;

                    mapInstance = L.map(container).setView([startLat, startLng], 14);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap'
                    }).addTo(mapInstance);

                    markerInstance = L.marker([startLat, startLng], { draggable: true }).addTo(mapInstance);

                    markerInstance.on('dragend', (e) => {
                        const pos = e.target.getLatLng();
                        setPoint(pos.lat, pos.lng);
                    });

                    mapInstance.on('click', (e) => {
                        setPoint(e.latlng.lat, e.latlng.lng);
                    });
                });
            };

            window.__useCurrentLocation = () => {
                const statusEl = document.getElementById('gojek-map-status');
                if (!navigator.geolocation) {
                    if (statusEl) {
                        statusEl.textContent = 'Browser tidak mendukung GPS.';
                        statusEl.classList.remove('hidden');
                    }
                    return;
                }
                if (statusEl) {
                    statusEl.textContent = 'Mengambil lokasi GPS...';
                    statusEl.classList.remove('hidden');
                }
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        if (statusEl) statusEl.classList.add('hidden');
                        setPoint(pos.coords.latitude, pos.coords.longitude);
                    },
                    () => {
                        if (statusEl) {
                            statusEl.textContent = 'Gagal mengambil lokasi GPS. Klik langsung di peta.';
                            statusEl.classList.remove('hidden');
                        }
                    },
                    { enableHighAccuracy: true, timeout: 10000 }
                );
            };

            document.addEventListener('livewire:init', () => {
                initMap();
                Livewire.hook('morph.updated', () => {
                    requestAnimationFrame(initMap);
                });
            });
            if (window.Livewire) {
                initMap();
            }
        })();
    </script>
</div>