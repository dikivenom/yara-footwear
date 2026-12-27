    <div class="bg-[#f5f5f5] min-h-screen py-8">
        {{-- order-detail.blade.php --}}
        <section class="w-[90%] md:w-[80%] max-w-5xl mx-auto">

            {{-- Header --}}
            <div class="flex items-center gap-3 mb-6">
                <a href="{{ route('account', ['tab' => 'pesanan']) }}"
                    class="text-[#9d8f84] hover:text-[#4d3a2f] transition">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                <h1 class="text-xl font-semibold text-[#2b2019]">Detail Pesanan</h1>
            </div>

            @error('pay')
                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-600">
                    {{ $message }}
                </div>
            @enderror

            <div class="flex flex-col lg:flex-row gap-6">

                {{-- LEFT --}}
                <div class="flex-1 space-y-4">

                    {{-- Order Info --}}
                    <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="font-semibold text-[#2b2019]">Informasi Pesanan</h2>
                            @php
                                $statusColor = match ($order->status) {
                                    'pending' => 'bg-[#fff7cc] text-[#a16207]',
                                    'processing' => 'bg-blue-100 text-blue-700',
                                    'shipped' => 'bg-purple-100 text-purple-700',
                                    'completed' => 'bg-green-100 text-green-700',
                                    'cancelled' => 'bg-red-100 text-red-700',
                                    'expired' => 'bg-red-100 text-red-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                                $paymentColor = match ($order->payment_status) {
                                    'pending' => 'bg-[#fff7cc] text-[#a16207]',
                                    'paid' => 'bg-green-100 text-green-700',
                                    'failed' => 'bg-red-100 text-red-700',
                                    'expired' => 'bg-red-100 text-red-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp

                        </div>

                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Nomor Order</span>
                                <span class="font-semibold text-[#2b2019]">{{ $order->order_code }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Tanggal Order</span>
                                <span class="text-[#4d3a2f]">{{ $order->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Status Pesanan</span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $statusColor }}">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Status Pembayaran</span>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $paymentColor }}">
                                    {{ ucfirst($order->payment_status) }}
                                </span>
                            </div>
                            @if ($order->payment_type)
                                <div class="flex justify-between">
                                    <span class="text-[#9d8f84]">Metode Pembayaran</span>
                                    <span class="text-[#4d3a2f]">{{ strtoupper($order->payment_type) }}</span>
                                </div>
                            @endif
                            @if ($order->paid_at)
                                <div class="flex justify-between">
                                    <span class="text-[#9d8f84]">Dibayar Pada</span>
                                    <span class="text-[#4d3a2f]">{{ $order->paid_at->format('d M Y, H:i') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Shipping Info --}}
                    <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                        <h2 class="font-semibold text-[#2b2019] mb-4">Informasi Pengiriman</h2>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Nama</span>
                                <span class="text-[#4d3a2f]">{{ $order->name }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Email</span>
                                <span class="text-[#4d3a2f]">{{ $order->email }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#9d8f84]">Telepon</span>
                                <span class="text-[#4d3a2f]">{{ $order->phone }}</span>
                            </div>
                            <div class="flex justify-between gap-4">
                                <span class="text-[#9d8f84] shrink-0">Alamat</span>
                                <span class="text-[#4d3a2f] text-right">
                                    {{ $order->full_address }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Order Items --}}
                    <div class="bg-white rounded-xl border border-[#ece5df] p-5">
                        <h2 class="font-semibold text-[#2b2019] mb-4">Item Pesanan</h2>
                        <div class="space-y-4">
                            @foreach ($order->orderDetails as $detail)
                                <div class="flex gap-3">
                                    <img src="{{ $detail->product->thumbnail_url }}"
                                        alt="{{ $detail->product->name }}"
                                        class="w-16 h-16 object-cover rounded-lg border border-[#ece5df] shrink-0">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-[#2b2019] line-clamp-2">
                                            {{ $detail->product->name }}
                                        </p>
                                        <p class="text-xs text-[#9d8f84] mt-0.5">
                                            {{ $detail->productVariant->color->name ?? '-' }}
                                            · {{ $detail->productVariant->size->size ?? '-' }}
                                            · x{{ $detail->quantity }}
                                        </p>
                                        <p class="text-sm font-semibold text-[#8a5c44] mt-1">
                                            Rp {{ number_format($detail->price, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <p class="text-sm font-semibold text-[#2b2019]">
                                            Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                        </p>
                                    </div>
                                </div>
                                @if (!$loop->last)
                                    <div class="border-t border-[#ece5df]"></div>
                                @endif
                            @endforeach
                        </div>
                    </div>

                </div>

                {{-- RIGHT: Summary & Payment --}}
                <div class="lg:w-80 shrink-0">
                    <div class="bg-white rounded-xl border border-[#ece5df] p-5 sticky top-4 space-y-4">

                        {{-- Ringkasan Harga --}}
                        <div>
                            <h2 class="font-semibold text-[#2b2019] mb-3">Ringkasan Pembayaran</h2>
                            <div class="space-y-2 text-sm text-[#4d3a2f]">
                                <div class="flex justify-between">
                                    <span>Subtotal</span>
                                    <span>Rp {{ number_format($order->subtotal, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span>Ongkir</span>
                                    <span>Rp {{ number_format($order->delivery_fee, 0, ',', '.') }}</span>
                                </div>
                                {{-- @if ($order->discount > 0)
                                    <div class="flex justify-between text-green-600">
                                        <span>Diskon</span>
                                        <span>- Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
                                    </div>
                                @endif --}}
                                @if ($order->discount > 0)
                                    <div class="flex justify-between text-green-600">
                                        <span>
                                            Diskon Voucher
                                            @if ($order->promoCode?->code)
                                                ({{ $order->promoCode->code }})
                                            @endif
                                        </span>
                                        <span>- Rp {{ number_format($order->discount, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                            <div
                                class="border-t border-[#ece5df] mt-3 pt-3 flex justify-between font-semibold text-[#2b2019]">
                                <span>Total</span>
                                <span>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        {{-- Tombol Bayar --}}
                        @if ($canPay)
                            <div class="border-t border-[#ece5df] pt-4">
                                <button id="pay-order-button" type="button"
                                    class="w-full py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition">
                                    Bayar Sekarang
                                </button>
                                <p class="text-center text-xs text-[#9d8f84] mt-2">
                                    Total yang harus dibayar:
                                    <span class="font-semibold text-[#2b2019]">
                                        Rp {{ number_format($order->grand_total, 0, ',', '.') }}
                                    </span>
                                </p>
                                @if ($order->expires_at)
                                    <p class="text-center text-xs text-[#9d8f84] mt-1">
                                        Bayar sebelum
                                        {{ $order->expires_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }}
                                        WIB
                                    </p>
                                    <button wire:click="openCancelModal" wire:loading.attr="disabled"
                                        class="w-full cursor-pointer border border-[#d9cbbf] rounded-xl mt-3 py-2 text-sm text-[#9d8f84] hover:text-red-500 transition disabled:opacity-50">
                                        Batalkan Pesanan
                                    </button>
                                @endif
                            </div>
                        @elseif($order->payment_status === 'paid')
                            <div class="border-t border-[#ece5df] pt-4 text-center">
                                <div
                                    class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-2">
                                    <img src="{{ asset('img/icon-check.svg') }}" alt="" class="w-6 h-6">
                                </div>
                                <p class="text-sm font-medium text-green-700">Pembayaran Berhasil</p>
                                <p class="text-xs text-[#9d8f84] mt-1">
                                    @if ($order->status === \App\Models\Order::STATUS_COMPLETED)
                                        Pesanan sudah sampai dan selesai
                                    @elseif ($order->status === \App\Models\Order::STATUS_SHIPPED)
                                        Pesanan sedang dalam pengiriman
                                    @elseif ($order->status === \App\Models\Order::STATUS_CANCELLED)
                                        Pesanan dibatalkan
                                    @elseif ($order->status === \App\Models\Order::STATUS_EXPIRED)
                                        Pesanan kedaluwarsa
                                    @else
                                        Pesanan sedang diproses
                                    @endif
                                </p>
                            </div>
                        @elseif (in_array($order->status, ['expired', 'cancelled'], true))
                            <div class="border-t border-[#ece5df] pt-4 text-center space-y-3">
                                <p class="text-sm font-medium text-red-600">
                                    {{ $order->status === 'expired' ? 'Pesanan kedaluwarsa' : 'Pesanan dibatalkan' }}
                                </p>
                                <p class="text-xs text-[#9d8f84]">
                                    {{ $order->status === 'expired' ? 'Pembayaran tidak selesai tepat waktu, jadi stok sudah dilepas.' : 'Stok sudah dilepas.' }}
                                    Kamu bisa memesan lagi.
                                </p>
                                <button wire:click="reorder" wire:loading.attr="disabled"
                                    class="w-full py-3 bg-[#353330] text-white text-sm font-medium rounded-xl hover:bg-[#4a4742] transition disabled:opacity-50">
                                    Pesan Lagi
                                </button>
                            </div>
                        @else
                            <div class="border-t border-[#ece5df] pt-4 text-center">
                                <p class="text-sm text-[#9d8f84]">
                                    Status: <span
                                        class="font-medium text-[#4d3a2f]">{{ ucfirst($order->payment_status) }}</span>
                                </p>
                            </div>
                        @endif
                        <a href="{{ route('orders.track', $order->order_code) }}"
                            class="block w-full py-3 border border-[#d9cbbf] text-center text-sm font-medium text-[#4d3a2f] rounded-xl hover:bg-[#f7efe9] transition">
                            Lacak Pesanan
                        </a>
                    </div>
                </div>

            </div>
        </section>

        @if ($showCancelModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true"
                aria-labelledby="cancel-order-title" wire:keydown.escape.window="closeCancelModal">
                <button type="button" wire:click="closeCancelModal" aria-label="Tutup dialog"
                    class="absolute inset-0 bg-[#2b2019]/55 backdrop-blur-sm"></button>

                <div class="relative w-full max-w-md rounded-2xl border border-[#ece5df] bg-[#fffdfb] p-6 shadow-2xl">
                    <div
                        class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#f7efe9] text-[#b57f62]">
                        <img src="{{ asset('img/icon-warning-circle.svg') }}" alt="" class="w-10 h-10">
                    </div>
                    <h2 id="cancel-order-title" class="text-center text-lg font-semibold text-[#2b2019]">
                        Batalkan pesanan?
                    </h2>
                    <p class="mt-2 text-center text-sm leading-6 text-[#7d7068]">
                        Pembayaran akan dihentikan dan stok pesanan dilepas. Kamu perlu memesan ulang jika berubah
                        pikiran.
                    </p>

                    <div class="mt-6 grid grid-cols-2 gap-3">
                        <button type="button" wire:click="closeCancelModal"
                            class="rounded-xl border cursor-pointer border-[#d9cbbf] px-4 py-3 text-sm font-medium text-[#4d3a2f] transition hover:bg-[#f7efe9]">
                            Kembali
                        </button>
                        <button type="button" wire:click="cancel" wire:loading.attr="disabled" wire:target="cancel"
                            class="rounded-xl bg-[#b56b5d] px-4 py-3 text-sm font-medium text-white transition hover:bg-[#9f594d] disabled:cursor-wait disabled:opacity-60">
                            <span wire:loading.remove wire:target="cancel" class="cursor-pointer">Ya, batalkan</span>
                            <span wire:loading wire:target="cancel">Memproses...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Midtrans Snap --}}
        <script
            src="{{ config('midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}" data-navigate-once></script>
        <script>
            const payOrderButton = document.getElementById('pay-order-button');
            if (window.__onPayOrder && payOrderButton) {
                payOrderButton.removeEventListener('click', window.__onPayOrder);
            }

            window.__onPayOrder = () => {
                snap.pay(@js($snapToken), {
                    onSuccess: () => window.location.reload(),
                    onPending: () => window.location.reload(),
                    onError: () => window.location.reload(),
                    onClose: () => {},
                });
            };

            payOrderButton?.addEventListener('click', window.__onPayOrder);
        </script>
    </div>
