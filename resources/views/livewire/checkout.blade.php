<div class="bg-[#f5f5f5] min-h-screen py-8">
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
                            @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Nomor Telepon</label>
                                <input wire:model="phone" type="tel"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-70"
                                    placeholder="08xxxxxxxxxx" />
                                @error('phone') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Email</label>
                                <input wire:model="email" type="email"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-70"
                                    placeholder="email@kamu.com" />
                                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Alamat Pengiriman --}}
                <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Alamat Pengiriman</h2>
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Alamat Lengkap</label>
                            <textarea wire:model="address" rows="2"
                                class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]"
                                placeholder="Jl. Contoh No. 123, RT/RW, Kelurahan, Kecamatan"></textarea>
                            @error('address') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Provinsi</label>
                                <select wire:model.live="provinceId"
                                    class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]">
                                    <option value="">Pilih Provinsi</option>
                                    @foreach($provinces as $province)
                                    <option value="{{ $province['id'] }}">{{ $province['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('provinceId') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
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
                                    @foreach($cities as $city)
                                    <option value="{{ $city['id'] }}">{{ $city['name'] }}</option>
                                    @endforeach
                                </select>
                                @error('cityId') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="w-full sm:w-1/2">
                            <label class="block text-xs font-medium text-[#4d3a2f] mb-1">Kode Pos</label>
                            <input wire:model="postCode" type="text"
                                class="w-full px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]"
                                placeholder="12345" maxlength="10" />
                            @error('postCode') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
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
                            @foreach(['jne' => 'JNE', 'jnt' => 'J&T', 'sicepat' => 'SiCepat', 'pos' => 'POS'] as $value
                            => $label)
                            <button type="button" wire:click="$set('courier', '{{ $value }}')"
                                class="cursor-pointer px-4 py-2 text-sm rounded-xl border transition
                                    {{ $courier === $value ? 'bg-[#c79375] text-white border-[#c79375]' : 'border-[#e5ddd6] text-[#4d3a2f] hover:border-[#c79375]' }}">
                                {{ $label }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pilihan layanan --}}
                    <div wire:loading wire:target="updatedCityId, updatedCourier" class="text-sm text-[#9d8f84]">
                        Menghitung ongkir...
                    </div>

                    <div wire:loading.remove wire:target="updatedCityId, updatedCourier">
                        @if(!$cityId)
                        <p class="text-sm text-[#9d8f84]">Pilih kota tujuan untuk melihat pilihan pengiriman.</p>
                        @elseif(empty($shippingCosts))
                        <p class="text-sm text-red-500">Layanan pengiriman tidak tersedia untuk kota ini.</p>
                        @else
                        <div class="space-y-2">
                            @foreach($shippingCosts as $shipping)
                            <button type="button"
                                wire:click="selectShipping({{ $shipping['cost'] }}, '{{ $shipping['service'] }}', '{{ $shipping['etd'] }}')"
                                class="cursor-pointer w-full flex items-center justify-between p-3 rounded-xl border transition text-left
                                    {{ $selectedService === $shipping['service'] ? 'border-[#c79375] bg-[#faf6f2]' : 'border-[#e5ddd6] hover:border-[#c79375]' }}">
                                <div>
                                    <p class="text-sm font-medium text-[#2b2019]">{{ strtoupper($courier) }} {{
                                        $shipping['service'] }}</p>
                                    <p class="text-xs text-[#9d8f84]">Estimasi pengiriman: {{ $shipping['etd'] }}</p>
                                </div>
                                <p class="text-sm font-semibold text-[#8a5c44]">
                                    Rp {{ number_format($shipping['cost'], 0, ',', '.') }}
                                </p>
                            </button>
                            @endforeach
                        </div>
                        @error('selectedShipping') <p class="text-red-500 text-xs mt-2">{{ $message }}</p> @enderror
                        @endif
                    </div>
                </div>

                {{-- Promo Code --}}
                <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Kode Promo</h2>

                    @if($promoApplied)
                    <div class="flex items-center justify-between p-3 bg-green-50 border border-green-200 rounded-xl">
                        <div>
                            <p class="text-sm font-medium text-green-700">{{ strtoupper($promoCode) }}</p>
                            <p class="text-xs text-green-600">{{ $promoMessage }}</p>
                        </div>
                        <button wire:click="removePromo" class="cursor-pointer text-red-400 hover:text-red-600 transition">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    @else
                    <form wire:submit="applyPromoCode" class="flex gap-2">
                        <input wire:model="promoCode" type="text"
                            class="flex-1 px-4 py-2.5 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] uppercase"
                            placeholder="Masukkan kode promo" />
                        <button type="submit"
                            class="px-4 py-2.5 bg-[#2b2019] text-white text-sm rounded-xl hover:bg-[#4d3a2f] transition">
                            Pakai
                        </button>
                    </form>
                    @if($promoMessage)
                    <p class="text-red-500 text-xs mt-2">{{ $promoMessage }}</p>
                    @endif
                    @endif
                </div>

            </div>

            {{-- RIGHT: Summary --}}
            <div class="lg:w-80 shrink-0">
                <div class="bg-white rounded-xl border border-[#ece5df] p-5 sticky top-4">
                    <h2 class="font-semibold text-[#2b2019] mb-4">Ringkasan Pesanan</h2>

                    {{-- Cart Items --}}
                    <div class="space-y-3 mb-4">
                        @foreach($cartItems as $item)
                        @php
                        $isDb = auth()->check();
                        $name = $isDb ? $item->productVariant->product->name : $item['product_name'];
                        $price = $isDb ? $item->productVariant->product->price : $item['price'];
                        $qty = $isDb ? $item->quantity : $item['quantity'];
                        $color = $isDb ? ($item->productVariant->color->name ?? '-') : $item['color'];
                        $size = $isDb ? ($item->productVariant->size->size ?? '-') : $item['size'];
                        $thumb = $isDb ? $item->productVariant->product->thumbnail_url
                        : (\Illuminate\Support\Str::startsWith($item['thumbnail'], ['http://', 'https://'])
                        ? $item['thumbnail']
                        : \Illuminate\Support\Facades\Storage::url($item['thumbnail']));
                        @endphp
                        <div class="flex gap-3">
                            <img src="{{ $thumb }}" alt="{{ $name }}"
                                class="w-14 h-14 object-cover rounded-lg border border-[#ece5df] shrink-0">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-medium text-[#2b2019] line-clamp-2">{{ $name }}</p>
                                <p class="text-xs text-[#9d8f84]">{{ $color }} · {{ $size }} · x{{ $qty }}</p>
                                <p class="text-xs font-semibold text-[#8a5c44] mt-0.5">
                                    Rp {{ number_format((int) $price * $qty, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="border-t border-[#ece5df] pt-4 space-y-2 text-sm text-[#4d3a2f]">
                        <div class="flex justify-between">
                            <span>Subtotal</span>
                            <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ongkir {{ $selectedService ? '('.strtoupper($courier).' '.$selectedService.')' :
                                '(Pilih di atas)' }}</span>
                            <span>{{ $selectedShipping !== null ? 'Rp '.number_format($selectedShipping, 0, ',', '.') :
                                'Belum dipilih' }}</span>
                        </div>
                        @if($discount > 0)
                        <div class="flex justify-between text-green-600">
                            <span>Diskon</span>
                            <span>- Rp {{ number_format($discount, 0, ',', '.') }}</span>
                        </div>
                        @endif
                    </div>

                    <div class="border-t border-[#ece5df] mt-3 pt-3 flex justify-between font-semibold text-[#2b2019]">
                        <span>Total</span>
                        <span>Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                    </div>

                    <button wire:click="processCheckout" {{ $selectedShipping ? '' : 'disabled' }}
                        wire:loading.attr="disabled"
                        class="mt-4 w-full py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span wire:loading.remove>{{ $selectedShipping ? 'Bayar Sekarang' : 'Pilih Pengiriman Dulu'
                            }}</span>
                        <span wire:loading>Memproses...</span>
                    </button>
                </div>
            </div>

        </div>
    </section>

    {{-- Midtrans Snap JS --}}
    <script src="{{ config('services.midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
        data-client-key="{{ config('services.midtrans.client_key') }}">
    </script>

    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-midtrans-snap', ({ token }) => {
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