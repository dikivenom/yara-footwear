<footer class="bg-[#353330] mt-16">

    <div class="max-w-7xl mx-auto px-6 py-12 font-poppins">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-8">
            <!-- Kolom 1: Info Brand -->
            <div>
                <h3 class="font-poppins font-bold text-xl text-white mb-4">Yara Footwear</h3>
                <p class="text-sm text-white/60 mb-4">Koleksi sepatu premium untuk gaya hidup modern Anda</p>
                <div class="text-sm text-white/70 space-y-3">
                    <p class="flex items-center gap-2">
                       <img src="{{ asset('img/icon-envelope.svg') }}" class="w-4 h-4" alt="Email">
                        hello@yarafootwear.com
                    </p>
                    <p class="flex items-center gap-2">
                        <img src="{{ asset('img/icon-phone.svg') }}" class="w-4 h-4" alt="Phone">
                        +62 812-3456-7890
                    </p>
                    <p class="flex items-center gap-2">
                       <img src="{{ asset('img/icon-location.svg') }}" class="w-4 h-4" alt="Location">
                        Jakarta, Indonesia
                    </p>
                    <div class="mt-3 pt-3 border-t border-white/10">
                        <p class="flex items-center gap-2 text-xs text-white/50">
                          <img src="{{ asset('img/icon-clock.svg') }}" class="w-4 h-4" alt="Clock">
                            Senin - Sabtu: 09:00 - 22:00 WIB
                        </p>
                    </div>
                </div>
            </div>

            <!-- Kolom 2: Beli di Marketplace -->
            <div>
                <h4 class="font-semibold text-sm tracking-wider text-white mb-4">BELI DI MARKETPLACE</h4>
                <ul class="space-y-3 text-sm text-white/70">
                    <li class="flex items-center gap-2">
                        <img src="{{ asset('img/logo-shopee.svg') }}" class="w-5 h-5" alt="Shopee">

                        <a href="#" class="hover:text-white transition-colors">Shopee</a>
                    </li>
                    <li class="flex items-center gap-2">
                        <img src="{{ asset('img/logo-tokopedia.svg') }}" class="w-5 h-5" alt="Tokopedia">
                        <a href="#" class="hover:text-white transition-colors">Tokopedia</a>
                    </li>
                    <li class="flex items-center gap-2">
                        <img src="{{ asset('img/logo-tiktok.svg') }}" class="w-5 h-5" alt="Tiktok">
                        <a href="#" class="hover:text-white transition-colors">TikTok Shop</a>
                    </li>
                </ul>
            </div>

            <!-- Kolom 3: Follow Us -->
            <div>
                <h4 class="font-semibold text-sm tracking-wider text-white mb-4">IKUTI KAMI</h4>
                <div class="flex gap-3 flex-wrap">
                    {{-- <a href="#"
                            class="w-11 h-11 rounded-full bg-white/10 flex items-center justify-center text-white/70 hover:bg-[#c79375] hover:text-white transition-colors">
                            <i class="fab fa-youtube text-lg"></i>
                        </a> --}}
                    <a href="#"
                        class="w-11 h-11 rounded-full bg-white/10 flex items-center justify-center text-white/70 hover:bg-[#c79375] hover:text-white transition-colors">
                        <img src="{{ asset('img/logo-instagram.svg') }}" class="w-6 h-6" alt="Instagram">
                    </a>
                    <a href="#"
                        class="w-11 h-11 rounded-full bg-white/10 flex items-center justify-center text-white/70 hover:bg-[#c79375] hover:text-white transition-colors">
                        <img src="{{ asset('img/logo-facebook.svg') }}" class="w-6 h-6" alt="Facebook">

                    </a>
                    <a href="#"
                        class="w-11 h-11 rounded-full bg-white/10 flex items-center justify-center text-white/70 hover:bg-[#c79375] hover:text-white transition-colors">
                        <img src="{{ asset('img/logo-tiktok.svg') }}" class="w-5 h-5" alt="Tiktok">

                    </a>
                </div>
            </div>

            <!-- Kolom 4: Informasi -->
            <div>
                <h4 class="font-semibold text-sm tracking-wider text-white mb-4">INFORMASI</h4>
                <ul class="space-y-2 text-sm text-white/70">
                    <li><a href="#" class="hover:text-white transition-colors flex items-center gap-2"><i
                                class="fas fa-chevron-right text-[#c79375] w-4"></i>Kebijakan Privasi</a></li>
                    <li><a href="#" class="hover:text-white transition-colors flex items-center gap-2"><i
                                class="fas fa-chevron-right text-[#c79375] w-4"></i>Syarat & Ketentuan</a></li>
                    <li><a href="#" class="hover:text-white transition-colors flex items-center gap-2"><i
                                class="fas fa-chevron-right text-[#c79375] w-4"></i>Tentang Kami</a></li>
                    <li><a href="#" class="hover:text-white transition-colors flex items-center gap-2"><i
                                class="fas fa-chevron-right text-[#c79375] w-4"></i>Hubungi Kami</a></li>
                    <li><a href="#" class="hover:text-white transition-colors flex items-center gap-2"><i
                                class="fas fa-chevron-right text-[#c79375] w-4"></i>Program Grosir</a></li>
                </ul>
            </div>
        </div>

        <!-- Copyright -->
        <div class="border-t border-white/10 pt-6 text-center text-sm text-white/50">
            <p>Copyright © {{ date('Y') }} Yara Footwear. All rights reserved.</p>
        </div>
    </div>

</footer>
