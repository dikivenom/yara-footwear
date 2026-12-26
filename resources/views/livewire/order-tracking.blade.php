<div class="font-poppins bg-[#f5f5f5] min-h-screen py-8">
    {{-- order-tracking.blade.php --}}

    <section class="w-[90%] md:w-[80%] max-w-3xl mx-auto">

        {{-- Header --}}
        <div class="flex items-center gap-3 mb-6">
            <a href="{{ route('orders.show', $order->order_code) }}"
                class="text-[#9d8f84] hover:text-[#4d3a2f] transition">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-xl font-semibold text-[#2b2019]">Lacak Pesanan</h1>
                <p class="text-xs text-[#9d8f84]">{{ $order->order_code }}</p>
            </div>
        </div>

        @if ($isClosed)
            <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-600">
                Pesanan ini
                {{ $order->status === 'expired' ? 'kedaluwarsa karena pembayaran tidak diselesaikan' : 'dibatalkan' }}.
            </div>
        @endif

        @if ($order->shipping_problem)
            <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-800">
                <p class="font-semibold">Status pengiriman: {{ $order->shipping_status_label }}</p>
                <p class="mt-1">{{ $order->shipping_problem }}</p>
            </div>
        @endif

        {{-- Info pengiriman --}}
        <div class="bg-white rounded-xl border border-[#ece5df] p-5 mb-4">
            <h2 class="font-semibold text-[#2b2019] mb-4">Informasi Pengiriman</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-[#9d8f84]">Kurir</span>
                    <span class="text-[#4d3a2f]">
                        {{ $order->courier ? strtoupper($order->courier) . ' ' . $order->shipping_service : '-' }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-[#9d8f84]">Status Kurir</span>
                    <span class="text-[#4d3a2f]">{{ $order->shipping_status_label ?? 'Menunggu pemrosesan' }}</span>
                </div>
                <div class="flex justify-between items-center gap-3" x-data="{ copied: false }">
                    <span class="text-[#9d8f84]">Nomor Resi</span>
                    @if ($order->tracking_number)
                        <span class="inline-flex items-center gap-2">
                            <span class="font-semibold text-[#2b2019]">{{ $order->tracking_number }}</span>
                            <button type="button"
                                @click="navigator.clipboard.writeText('{{ $order->tracking_number }}'); copied = true; setTimeout(() => copied = false, 1500)"
                                class="cursor-pointer text-xs text-[#8a5c44] hover:underline">
                                <span x-show="!copied">Salin</span>
                                <span x-show="copied" x-cloak>Tersalin</span>
                            </button>
                        </span>
                    @else
                        <span class="text-[#9d8f84]">Belum tersedia</span>
                    @endif
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-[#9d8f84] shrink-0">Dikirim ke</span>
                    <span class="text-[#4d3a2f] text-right">
                        {{ $order->name }}, {{ $order->full_address }}
                    </span>
                </div>
            </div>

            {{-- Tombol Cek Resi (hanya tampil kalau ada nomor resi) --}}
            @if ($order->tracking_number)
                <div class="mt-4 pt-4 border-t border-[#ece5df]">
                    <div class="flex flex-wrap items-center gap-2">
                        <button wire:click="checkTracking" wire:loading.attr="disabled"
                            class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 bg-[#2b2019] text-white text-sm rounded-xl hover:bg-[#4d3a2f] transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <span wire:loading.remove wire:target="checkTracking">
                                <i class="fa-solid fa-magnifying-glass mr-1"></i>
                                Cek Status Pengiriman
                            </span>
                            <span wire:loading wire:target="checkTracking">
                                <i class="fa-solid fa-spinner fa-spin mr-1"></i>
                                Memuat...
                            </span>
                        </button>
                        @if ($order->biteship_tracking_url)
                            <a href="{{ $order->biteship_tracking_url }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 px-4 py-2 border border-[#e5ddd6] bg-white text-[#4d3a2f] text-sm rounded-xl hover:border-[#c79375] hover:bg-[#faf6f2] transition">
                                <i class="fa-solid fa-arrow-up-right-from-square text-xs"></i>
                                Lacak di Biteship
                            </a>
                        @endif
                    </div>
                    <p class="text-xs text-[#9d8f84] mt-2">Powered by <span class="font-medium">Biteship</span></p>
                </div>
            @endif
        </div>

        {{-- Hasil Cek Resi --}}
        @if ($trackingError)
            <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-sm text-red-600">
                <i class="fa-solid fa-circle-exclamation mr-1"></i>
                {{ $trackingError }}
            </div>
        @endif

        @if ($trackingData)
            <div class="bg-white rounded-xl border border-[#ece5df] p-5 mb-4">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-[#2b2019]">Status Pengiriman Real-Time</h2>
                    <span class="text-xs px-2 py-1 bg-[#f5ede7] text-[#8a5c44] rounded-full font-medium">
                        {{ $trackingData['status'] ?? '-' }}
                    </span>
                </div>

                {{-- Info kurir --}}
                @if (!empty($trackingData['courier']))
                    <div class="flex flex-wrap gap-4 text-sm text-[#4d3a2f] mb-4 p-3 bg-[#faf6f2] rounded-xl">
                        @if (!empty($trackingData['courier']['name']))
                            <div>
                                <span class="text-[#9d8f84] text-xs block">Kurir</span>
                                <span class="font-medium">{{ strtoupper($trackingData['courier']['name']) }}</span>
                            </div>
                        @endif
                        @if (!empty($trackingData['waybill_id']))
                            <div>
                                <span class="text-[#9d8f84] text-xs block">Nomor Resi</span>
                                <span class="font-medium font-mono">{{ $trackingData['waybill_id'] }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Riwayat tracking --}}
                @if (!empty($trackingData['history']))
                    <h3 class="text-sm font-semibold text-[#2b2019] mb-3">Riwayat Pengiriman</h3>
                    <ol class="relative space-y-0">
                        @foreach ($trackingData['history'] as $i => $event)
                            @php
                                $isFirst = $loop->first;
                                $isLast = $loop->last;
                            @endphp
                            <li class="relative flex gap-4 {{ $isLast ? '' : 'pb-5' }}">
                                {{-- Garis vertikal --}}
                                @unless ($isLast)
                                    <span class="absolute left-3.25 top-7 bottom-0 w-0.5 bg-[#e5ddd6]"></span>
                                @endunless

                                {{-- Dot --}}
                                @if (($event['status'] ?? '') === 'delivered')
                                    <span
                                        class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330]">
                                        <img src="{{ asset('img/icon-check-white.svg') }}" alt="Sudah sampai tujuan"
                                            class="h-4 w-4">
                                    </span>
                                @elseif (in_array($event['status'] ?? '', ['allocated', 'picking_up', 'picked', 'dropping_off', 'in_transit'], true))
                                    <span
                                        class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330]">
                                        <img src="{{ asset('img/icon-shipping.svg') }}" alt="Sedang dalam perjalanan"
                                            class="h-4 w-4">
                                    </span>
                                @elseif (in_array($event['status'] ?? '', ['confirmed', 'scheduled'], true))
                                    <span
                                        class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330]">
                                        <img src="{{ asset('img/icon-location.svg') }}" alt="Permintaan pengiriman"
                                            class="h-4 w-4">
                                    </span>
                                @elseif (($event['status'] ?? '') === 'on_hold')
                                    <span
                                        class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330]">
                                        <img src="{{ asset('img/icon-clock.svg') }}" alt="Pengiriman ditahan"
                                            class="h-4 w-4">
                                    </span>
                                @elseif ($isFirst)
                                    <span
                                        class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330]">
                                        <img src="{{ asset('img/icon-location.svg') }}" alt="Status pengiriman"
                                            class="h-4 w-4">
                                    </span>
                                @else
                                    <span
                                        class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#c79375] border-2 border-[#c79375]"></span>
                                @endif

                                <div class="flex-1 min-w-0 -mt-0.5">
                                    @if (!empty($event['updated_at']))
                                        <p class="text-xs text-[#9d8f84] mb-0.5">
                                            {{ \Carbon\Carbon::parse($event['updated_at'])->translatedFormat('d M') }}
                                        </p>
                                    @endif
                                    <p
                                        class="text-sm {{ $isFirst ? 'font-semibold text-[#2b2019]' : 'text-[#4d3a2f]' }}">
                                        {{ $event['title'] ?? 'Status Pengiriman' }}
                                    </p>
                                    <p class="text-sm font-semibold text-[#2b2019] mt-0.5">
                                        {{ $event['label'] ?? '-' }}
                                    </p>
                                    <p class="text-sm text-[#9d8f84] mt-0.5">
                                        {{ $event['note'] }}
                                    </p>
                                    @if (!empty($event['location']))
                                        <p class="text-xs text-[#9d8f84] mt-0.5">{{ $event['location'] }}</p>
                                    @endif
                                    @if (!empty($event['updated_at']))
                                        <p class="text-xs text-[#8a5c44] mt-0.5">
                                            {{ \Carbon\Carbon::parse($event['updated_at'])->translatedFormat('H:i') }}
                                            WIB
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="text-sm text-[#9d8f84]">Belum ada riwayat pengiriman.</p>
                @endif
            </div>
        @endif

        {{-- Timeline Status Pesanan --}}
        <div class="bg-white rounded-xl border border-[#ece5df] p-5 mb-4">
            <h2 class="font-semibold text-[#2b2019] mb-5">Status Pesanan</h2>

            <ol class="relative">
                @foreach ($steps as $step)
                    @php
                        $isLast = $loop->last;
                        $lineClass = $step['state'] === 'done' ? 'bg-[#353330]' : 'bg-[#e5ddd6]';
                        $stepIcon = match ($step['label']) {
                            'Pesanan Dibuat' => 'img/icon-box-check-white.svg',
                            'Pesanan Diproses' => 'img/icon-box-process-white.svg',
                            'Pembayaran Diterima' => 'img/icon-credit-card-check-white.svg',
                            'Dalam Penjemputan' => 'img/icon-shipping.svg',
                            'Dalam Pengiriman' => 'img/icon-shipping.svg',
                            'Pesanan Selesai' => 'img/icon-check-white.svg',
                            default => null,
                        };
                    @endphp
                    <li class="relative flex gap-4 {{ $isLast ? '' : 'pb-7' }}">
                        @unless ($isLast)
                            <span class="absolute left-3.25 top-7 bottom-0 w-0.5 {{ $lineClass }}"></span>
                        @endunless

                        {{-- Penanda --}}
                        @if ($step['state'] === 'cancelled')
                            <span style="background-color: #ef4444;"
                                class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-red-500 text-white">
                                <img src="{{ asset('img/icon-box-cancel.svg') }}" alt="{{ $step['label'] }}"
                                    class="h-4 w-4">
                            </span>
                        @elseif (in_array($step['state'], ['done', 'current'], true) && $stepIcon)
                            <span
                                class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330] text-white">
                                <img src="{{ asset($stepIcon) }}" alt="{{ $step['label'] }}" class="h-4 w-4">
                            </span>
                        @elseif ($step['state'] === 'done')
                            <span
                                class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#353330] text-white">
                                <i class="fa-solid fa-check text-xs"></i>
                            </span>
                        @elseif ($step['state'] === 'current')
                            <span
                                class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white border-2 border-[#c79375] ring-4 ring-[#f0dccf]">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#c79375]"></span>
                            </span>
                        @else
                            <span
                                class="relative z-10 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white border-2 border-[#e5ddd6]"></span>
                        @endif

                        <div class="flex-1 min-w-0 -mt-0.5">
                            <p
                                class="text-sm font-semibold {{ $step['state'] === 'cancelled' ? 'text-red-600' : ($step['state'] === 'upcoming' ? 'text-[#b9aaa2]' : 'text-[#2b2019]') }}">
                                {{ $step['label'] }}
                            </p>
                            <p
                                class="text-xs mt-0.5 {{ $step['state'] === 'upcoming' ? 'text-[#c9bdb5]' : 'text-[#9d8f84]' }}">
                                {{ $step['desc'] }}
                            </p>
                            @if ($step['at'])
                                <p class="text-xs text-[#8a5c44] mt-1">
                                    {{ $step['at']->translatedFormat('d F Y, H:i') }} WIB
                                </p>
                            @endif
                            @if ($step['state'] === 'current' && $order->shipping_status_label && $step['label'] !== 'Dalam Penjemputan')
                                <p
                                    class="inline-block mt-1.5 px-2 py-0.5 rounded-full bg-[#f5ede7] text-[#8a5c44] text-xs font-medium">
                                    Status: {{ $order->shipping_status_label }}
                                </p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- Item pesanan --}}
        <div class="bg-white rounded-xl border border-[#ece5df] p-5">
            <h2 class="font-semibold text-[#2b2019] mb-4">Item Pesanan</h2>
            <div class="space-y-4">
                @foreach ($order->orderDetails as $detail)
                    <div class="flex gap-3">
                        <img src="{{ $detail->product->thumbnail_url }}" alt="{{ $detail->product->name }}"
                            class="w-14 h-14 object-cover rounded-lg border border-[#ece5df] shrink-0">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-[#2b2019] line-clamp-2">{{ $detail->product->name }}
                            </p>
                            <p class="text-xs text-[#9d8f84] mt-0.5">
                                {{ $detail->productVariant->color->name ?? '-' }}
                                · {{ $detail->productVariant->size->size ?? '-' }}
                                · {{ $detail->quantity }} pcs
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </section>
</div>
