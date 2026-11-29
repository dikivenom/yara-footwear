<div class="bg-[#f5f5f5] min-h-screen flex items-center justify-center py-16">
    {{-- checkout-finish.blade.php --}}
    <div class="bg-white rounded-2xl border border-[#ece5df] shadow-sm p-10 max-w-md w-full mx-4 text-center">

        @if ($status === 'success')
            <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <img src="{{ asset('img/icon-check.svg') }}" alt="Checkmark" class="w-8 h-8">
            </div>
            <h1 class="text-2xl font-semibold text-[#2b2019] mb-2">Pembayaran Berhasil!</h1>
            <p class="text-sm text-[#9d8f84] mb-6">
                Terima kasih! Pesanan kamu sedang diproses. Kamu dapat melihat pembaruan status di halaman pesanan.
            </p>
        @elseif($status === 'pending')
            <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-clock text-2xl text-yellow-600"></i>
            </div>
            <h1 class="text-2xl font-semibold text-[#2b2019] mb-2">Menunggu Pembayaran</h1>
            <p class="text-sm text-[#9d8f84] mb-6">
                Pesanan kamu sudah dibuat. Selesaikan pembayaran sebelum batas waktu habis.
            </p>
        @else
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fa-solid fa-xmark text-2xl text-red-600"></i>
            </div>
            <h1 class="text-2xl font-semibold text-[#2b2019] mb-2">Pembayaran Gagal</h1>
            <p class="text-sm text-[#9d8f84] mb-6">
                Pembayaran tidak berhasil. Silakan coba lagi atau hubungi kami jika masalah berlanjut.
            </p>
        @endif

        <div class="flex flex-col gap-3">
            <a href="{{ route('account', ['tab' => 'pesanan']) }}"
                class="block w-full py-3 bg-[#c79375] text-white text-sm font-medium rounded-xl hover:bg-[#b57f62] transition">
                Lihat Pesanan Saya
            </a>
            <a href="{{ route('products.index') }}"
                class="block w-full py-3 border border-[#d9cbbf] text-sm font-medium text-[#4d3a2f] rounded-xl hover:bg-[#f7efe9] transition">
                Lanjut Belanja
            </a>
        </div>

    </div>
</div>
