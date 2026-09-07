<div>
    <!-- HOMEPAGE BANNERS -->
    <section class="bg-white">

        <!-- Carousel Homepage Banners -->
        <div id="hero-carousel" class="relative w-full" data-carousel="slide">
            <!-- Carousel wrapper -->
            <div class="relative w-full overflow-hidden aspect-9/13 md:aspect-21/5">

                @forelse ($homepageBanner as $index => $carousel)
                    <div class="{{ $index === 0 ? '' : 'hidden' }} duration-700 ease-in-out" data-carousel-item>
                        @if ($carousel->link)
                            <a href="{{ $carousel->link }}" class="block absolute inset-0">
                                {{-- Mobile --}}
                                <img src="{{ $carousel->image_mobile_url }}" alt="Banner"
                                    class="md:hidden absolute block w-full h-full object-cover top-0 left-0">
                                {{-- Desktop --}}
                                <img src="{{ $carousel->image_desktop_url }}" alt="Banner"
                                    class="hidden md:block absolute w-full h-full object-cover top-0 left-0">
                            </a>
                        @else
                            <img src="{{ $carousel->image_mobile_url }}" alt="Banner"
                                class="md:hidden absolute block w-full h-full object-cover top-0 left-0">
                            <img src="{{ $carousel->image_desktop_url }}" alt="Banner"
                                class="hidden md:block absolute w-full h-full object-cover top-0 left-0">
                        @endif
                    </div>
                @empty
                    <div class="duration-700 ease-in-out" data-carousel-item>
                        <div class="absolute inset-0 flex items-center justify-center bg-gray-100">
                            <svg class="w-20 h-20 text-gray-300" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l2.409 2.409m-9.5 2.75h15.75a2.25 2.25 0 002.25-2.25V6.75a2.25 2.25 0 00-2.25-2.25H4.5a2.25 2.25 0 00-2.25 2.25v8.75a2.25 2.25 0 002.25 2.25z" />
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16.5 8.25h.008v.008H16.5V8.25z" />
                            </svg>
                        </div>
                    </div>
                @endforelse

            </div>

            {{-- Slider indicators --}}
            @if ($homepageBanner->count() > 1)
                <div class="absolute z-30 flex -translate-x-1/2 bottom-5 left-1/2 space-x-3 rtl:space-x-reverse">
                    @foreach ($homepageBanner as $index => $carousel)
                        <button type="button" class="w-3 h-3 rounded-full {{ $index === 0 ? 'bg-white' : 'bg-white' }}"
                            aria-current="{{ $index === 0 ? 'true' : 'false' }}" aria-label="Slide {{ $index + 1 }}"
                            data-carousel-slide-to="{{ $index }}"></button>
                    @endforeach
                </div>

                {{-- Slider controls --}}
                <button type="button"
                    class="absolute top-0 inset-s-0 z-30 flex items-center justify-center h-full px-4 cursor-pointer "
                    data-carousel-prev>
                    <span
                        class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/80 group-hover:bg-white/60  ">
                        <svg class="w-5 h-5 text-[#353330] rtl:rotate-180" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                            viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m15 19-7-7 7-7" />
                        </svg>
                        <span class="sr-only">Previous</span>
                    </span>
                </button>
                <button type="button"
                    class="absolute top-0 inset-e-0 z-30 flex items-center justify-center h-full px-4 cursor-pointer group focus:outline-none"
                    data-carousel-next>
                    <span
                        class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/80 group-hover:bg-white/60 ">
                        <svg class="w-5 h-5 text-[#353330] rtl:rotate-180" aria-hidden="true"
                            xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                            viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m9 5 7 7-7 7" />
                        </svg>
                        <span class="sr-only">Next</span>
                    </span>
                </button>
            @endif
        </div>
        <!-- END Homepage Banners -->

        {{-- KOLEKSI --}}
        <section id="koleksi" class="mt-8 w-[88%] md:w-[97%] lg:w-[85%] mx-auto">

            <h1 class="font-cormorant text-center font-bold text-2xl mt-14 mb-10 md:text-3xl lg:text-4xl">
                Koleksi
            </h1>

            <div name="parent-koleksi"
                class="relative flex flex-col gap-y-6 px-2 md:flex-row md:gap-y-0 md:gap-x-6 md:px-6 items-start md:items-center justify-center">

                {{-- BANNER KOLEKSI --}}
                <div class="aspect-square w-full md:w-1/3 shrink-0 bg-gray-100 rounded-xl overflow-hidden">
                    @if ($collectionBanner && $collectionBanner->image)
                        @if ($collectionBanner->link)
                            <a href="{{ $collectionBanner->link }}" class="block w-full h-full">
                        @endif

                        <img src="{{ Storage::url($collectionBanner->image) }}" alt="Koleksi"
                            class="w-full h-full object-cover" loading="lazy">

                        @if ($collectionBanner->link)
                            </a>
                        @endif
                    @else
                        {{-- Placeholder saat belum ada gambar --}}
                        <div class="w-full h-full flex flex-col items-center justify-center text-gray-300">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 mb-2" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                            </svg>
                            <span class="text-xs font-medium">Belum ada gambar</span>
                        </div>
                    @endif
                </div>
                {{-- END BANNER KOLEKSI --}}

                {{-- CAROUSEL KOLEKSI --}}
                <div id="hs-carousel-koleksi"
                    class="relative w-full md:flex-1 md:min-w-0 flex items-center gap-x-1 md:gap-x-2"
                    data-hs-carousel='{"loadingClasses":"opacity-0","isDraggable":true,"slidesQty":{"xs":2,"sm":4,"md":3,"lg":3}}'>

                    {{-- PREVIOUS --}}
                    <button type="button"
                        class="hs-carousel-prev hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-8 h-8 bg-[#EB94B7] hover:brightness-95 rounded-full shadow-sm transition z-10">
                        <svg xmlns="http://www.w3.org/2000/svg" width="1.4em" height="1.4em" viewBox="0 0 24 24">
                            <path fill="white"
                                d="m11.29 12l3.54-3.54a1 1 0 0 0 0-1.41a1 1 0 0 0-1.42 0l-4.24 4.24a1 1 0 0 0 0 1.42L13.41 17a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29a1 1 0 0 0 0-1.41Z" />
                        </svg>
                    </button>

                    {{-- VIEWPORT --}}
                    <div class="hs-carousel relative w-full overflow-hidden">

                        <div
                            class="hs-carousel-body flex flex-nowrap relative gap-x-3 transition-transform duration-700 opacity-0">

                            @forelse ($products as $product)
                                <div class="hs-carousel-slide h-full min-w-0">

                                    @include('components.carousel-card', ['product' => $product])

                                </div>

                            @empty

                                <div class="hs-carousel-slide h-full min-w-0">

                                    <div class="bg-white border border-gray-100 rounded-xl overflow-hidden shadow-sm">

                                        <div
                                            class="aspect-3/4 bg-gray-50 flex items-center justify-center text-gray-400 text-sm">
                                            Belum ada produk
                                        </div>

                                        <div class="px-3 py-2.5">
                                            <h3 class="text-sm font-cormorant text-gray-400 truncate">
                                                Kosong
                                            </h3>
                                        </div>

                                    </div>

                                </div>
                            @endforelse

                        </div>

                    </div>

                    {{-- NEXT --}}
                    <button type="button"
                        class="hs-carousel-next hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-8 h-8 bg-[#EB94B7] hover:brightness-95 rounded-full shadow-sm transition z-10">
                        <svg xmlns="http://www.w3.org/2000/svg" width="1.4em" height="1.4em" viewBox="0 0 24 24">
                            <path fill="white"
                                d="m14.83 11.29l-4.24-4.24a1 1 0 0 0-1.42 0a1 1 0 0 0 0 1.41L12.71 12l-3.54 3.54a1 1 0 0 0 0 1.41a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29l4.24-4.24a1 1 0 0 0 0-1.42" />
                        </svg>
                    </button>
                    {{-- END CAROUSEL KOLEKSI --}}

                </div>

            </div>

        </section>
        {{-- END KOLEKSI --}}


        {{-- BEST SELLERS --}}

        <section id="best-seller" class="mt-10 w-full mx-auto ">

            <h1 class="font-cormorant font-bold text-center text-2xl md:text-3xl lg:text-4xl">
                Best Sellers
            </h1>


            {{-- BANNER BEST SELLER --}}
            <div name="parent-best-seller" class="relative flex flex-col gap-y-6 mt-8 md:mt-10">
                @if (isset($bestSellerBanner) && $bestSellerBanner)

                    <div class="w-full ">

                        @if ($bestSellerBanner->link)
                            <a href="{{ $bestSellerBanner->link }}" class="block">
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 overflow-hidden">

                            <div class="aspect-video overflow-hidden">
                                <img src="{{ $bestSellerBanner->image_left_url }}" alt="Banner Kiri"
                                    class="w-full h-full object-cover">
                            </div>

                            <div class="aspect-video overflow-hidden">
                                <img src="{{ $bestSellerBanner->image_right_url }}" alt="Banner Kanan"
                                    class="w-full h-full object-cover">
                            </div>

                        </div>

                        @if ($bestSellerBanner->link)
                            </a>
                        @endif

                    </div>

                @endif

                {{-- END BANNER BEST SELLER --}}

                @if ($bestSellers->isEmpty())

                    <p class="text-center text-sm text-[#9d8f84]">
                        Belum ada produk best seller.
                    </p>
                @else
                    <div class="relative">

                        <div id="hs-carousel-best-seller"
                            class="relative w-full flex items-center justify-center gap-x-2 md:gap-x-6 lg:px-8"
                            data-hs-carousel='{"loadingClasses":"opacity-0","isDraggable":true,"isAutoHeight":true,"slidesQty":{"xs":2,"sm":4,"md":3,"lg":6}}'>

                            {{-- PREVIOUS --}}
                            <button type="button"
                                class="hs-carousel-prev hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#EB94B7] hover:brightness-95 rounded-full shadow-sm transition z-10"
                                aria-label="Produk sebelumnya">

                                <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em"
                                    viewBox="0 0 24 24">
                                    <path fill="white"
                                        d="m11.29 12l3.54-3.54a1 1 0 0 0 0-1.41a1 1 0 0 0-1.42 0l-4.24 4.24a1 1 0 0 0 0 1.42L13.41 17a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29a1 1 0 0 0 0-1.41Z" />
                                </svg>

                            </button>

                            {{-- CAROUSEL VIEWPORT --}}
                            <div class="hs-carousel relative w-full overflow-hidden">

                                <div
                                    class="hs-carousel-body flex flex-nowrap relative gap-x-3 transition-transform duration-700 opacity-0">

                                    @foreach ($bestSellers as $product)
                                        {{-- SLIDE --}}
                                        <div class="hs-carousel-slide h-full min-w-0">

                                            @include('components.carousel-card', ['product' => $product])

                                        </div>
                                    @endforeach

                                </div>

                            </div>

                            {{-- NEXT --}}
                            <button type="button"
                                class="hs-carousel-next hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#EB94B7] hover:brightness-95 rounded-full shadow-sm transition z-10"
                                aria-label="Produk berikutnya">

                                <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em"
                                    viewBox="0 0 24 24">
                                    <path fill="white"
                                        d="m14.83 11.29l-4.24-4.24a1 1 0 0 0-1.42 0a1 1 0 0 0 0 1.41L12.71 12l-3.54 3.54a1 1 0 0 0 0 1.41a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29l4.24-4.24a1 1 0 0 0 0-1.42" />
                                </svg>

                            </button>

                        </div>

                    </div>

                @endif
        </section>

        {{-- END BEST SELLERS --}}


        {{-- Kategori --}}
        <div id="kategori" class="w-[95%] mx-auto mt-16">
            <h1 class="text-2xl font-cormorant font-bold mb-10 text-center md:text-3xl lg:text-4xl">Categories</h1>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @forelse ($categories as $category)
                    <div class="relative group overflow-hidden">
                        <a href="{{ route('categories.show', $category->slug) }}">
                            <img class="w-full aspect-square object-cover group-hover:scale-105 transition duration-300"
                                src="{{ $category->icon_url }}" alt="{{ $category->name }}">
                            <div
                                class="absolute inset-0 bg-black/30 flex items-center justify-center group-hover:bg-black/40 transition">
                                <span
                                    class="text-white font-cormorant text-lg md:text-4xl font-semibold text-center px-2">
                                    {{ $category->name }}
                                </span>
                            </div>
                        </a>
                    </div>
                @empty
                    <p class="col-span-4 text-center text-sm text-gray-500">Belum ada kategori</p>
                @endforelse
            </div>
        </div>
        {{-- End Kategori --}}


        <!-- TENTANG -->
        <section id="tentang" class="py-16 md:py-24 bg-white overflow-hidden">

            <div class="max-w-6xl mx-auto px-6">

                <div class="grid md:grid-cols-2 gap-10 md:gap-16 items-center">

                    {{-- LEFT: Image --}}
                    <div class="relative">
                        <div class="absolute -left-4 top-0 h-full w-1 bg-[#EB94B7] hidden md:block"></div>
                        <div class="pl-0 md:pl-6">
                            <p class="text-xs uppercase tracking-widest text-[#c79375] font-semibold mb-2">
                                Yara Footwear
                            </p>
                            <p class="text-xs uppercase tracking-widest text-gray-400 mb-6">
                                — Tentang Kami
                            </p>
                            <div class="aspect-square rounded-xl overflow-hidden bg-gray-100">
                                <img src="{{ asset('img/home-yara-4.jpg') }}" alt="Tentang Yara Footwear"
                                    class="w-full h-full object-cover">
                            </div>
                        </div>
                    </div>
                    {{-- END LEFT --}}

                    {{-- RIGHT: Content --}}
                    <div>
                        <h2 class="font-cormorant text-3xl md:text-4xl lg:text-5xl text-[#2b2019] leading-tight mb-5">
                            Kenyamanan dalam <span class="font-bold text-[#EB94B7]">Setiap Langkah</span>
                        </h2>

                        <p class="text-sm font-semibold text-[#353330] mb-4">
                            Sepatu wanita dengan desain elegan dan bahan berkualitas.
                        </p>

                        <p class="text-gray-500 leading-relaxed mb-8">
                            Yara Footwear hadir untuk memberikan kenyamanan dalam setiap langkah.
                            Kami menghadirkan sepatu wanita dengan desain elegan dan bahan
                            berkualitas yang cocok untuk aktivitas sehari-hari maupun acara spesial.
                        </p>

                        <ul class="space-y-3 mb-8">
                            <li class="flex items-center gap-3 text-sm text-[#4d3a2f]">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#faf6f2] text-[#EB94B7]">
                                    <img src="img/icon-check.svg" alt="Icon Check" class="w-5">
                                </span>
                                Kenyamanan dalam setiap langkah
                            </li>
                            <li class="flex items-center gap-3 text-sm text-[#4d3a2f]">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#faf6f2] text-[#EB94B7]">
                                    <img src="img/icon-check.svg" alt="Icon Check" class="w-5">

                                </span>
                                Desain elegan dan modern
                            </li>
                            <li class="flex items-center gap-3 text-sm text-[#4d3a2f]">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#faf6f2] text-[#EB94B7]">
                                    <img src="img/icon-check.svg" alt="Icon Check" class="w-5">

                                </span>
                                Harga yang tetap terjangkau
                            </li>
                        </ul>

                        <a href="{{ route('products.index') }}"
                            class="inline-flex items-center gap-2 px-6 py-3 bg-[#353330] text-white text-sm font-medium rounded-md hover:bg-[#4a4742] transition-colors">
                            Lihat Koleksi
                            <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em"
                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6" />
                            </svg>
                        </a>
                    </div>
                    {{-- END RIGHT --}}

                </div>

            </div>

        </section>


        <!-- KONTAK -->
        <section id="kontak" class="py-16 md:py-24 bg-[#faf6f2]">

            <div class="max-w-2xl mx-auto text-center px-6">

                <p class="text-xs uppercase tracking-widest text-[#EB94B7] font-semibold mb-3">
                    Ada Pertanyaan?
                </p>

                <h2 class="font-cormorant text-3xl md:text-4xl text-[#2b2019] mb-4">
                    Hubungi <span class="font-bold text-[#EB94B7]">Kami</span>
                </h2>

                <p class="text-gray-500 leading-relaxed mb-8">
                    Hubungi kami melalui WhatsApp untuk informasi produk, ketersediaan stok,
                    atau bantuan seputar pesanan Anda.
                </p>

                <a href="https://wa.me/6281234567890" target="_blank"
                    class="inline-flex items-center gap-2 px-6 py-3 bg-[#353330] text-white text-sm font-medium rounded-md hover:bg-[#4a4742] transition-colors">
                    <i class="fa-brands fa-whatsapp text-lg"></i>
                    Hubungi Kami
                </a>

            </div>

        </section>

</div>
