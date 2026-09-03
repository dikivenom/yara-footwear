<div>
<!-- HOMEPAGE BANNERS -->
<section class="bg-white">

<!-- Carousel Homepage Banners -->
<div id="hero-carousel" class="relative w-full" data-carousel="slide">
    <!-- Carousel wrapper -->
    <div class="relative w-full overflow-hidden aspect-9/13 md:aspect-21/5">

        @forelse ($heroCarousels as $index => $carousel)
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
            <img src="https://picsum.photos/900/1300" alt="Banner"
                class="md:hidden absolute block w-full h-full object-cover top-0 left-0">
            <img src="https://picsum.photos/1200/300" alt="Banner"
                class="hidden md:block absolute w-full h-full object-cover top-0 left-0">
        </div>
        @endforelse

    </div>

    {{-- Slider indicators --}}
    @if($heroCarousels->count() > 1)
    <div class="absolute z-30 flex -translate-x-1/2 bottom-5 left-1/2 space-x-3 rtl:space-x-reverse">
        @foreach ($heroCarousels as $index => $carousel)
        <button type="button" class="w-3 h-3 rounded-full {{ $index === 0 ? 'bg-white' : 'bg-white/50' }}"
            aria-current="{{ $index === 0 ? 'true' : 'false' }}"
            aria-label="Slide {{ $index + 1 }}"
            data-carousel-slide-to="{{ $index }}"></button>
        @endforeach
    </div>

    {{-- Slider controls --}}
    <button type="button" class="absolute top-0 start-0 z-30 flex items-center justify-center h-full px-4 cursor-pointer group focus:outline-none" data-carousel-prev>
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/30 group-hover:bg-white/50 group-focus:ring-4 group-focus:ring-white group-focus:outline-none">
            <svg class="w-5 h-5 text-white rtl:rotate-180" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m15 19-7-7 7-7"/>
            </svg>
            <span class="sr-only">Previous</span>
        </span>
    </button>
    <button type="button" class="absolute top-0 end-0 z-30 flex items-center justify-center h-full px-4 cursor-pointer group focus:outline-none" data-carousel-next>
        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/30 group-hover:bg-white/50 group-focus:ring-4 group-focus:ring-white group-focus:outline-none">
            <svg class="w-5 h-5 text-white rtl:rotate-180" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24">
                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7"/>
            </svg>
            <span class="sr-only">Next</span>
        </span>
    </button>
    @endif
</div>
<!-- END Homepage Banners -->   


{{-- KOLEKSI --}}

<section id="koleksi" class="mt-8 w-[88%] md:w-[97%] mx-auto">

    <h1 class="font-cormorant text-center text-2xl mt-14 mb-10 md:text-3xl">
        Koleksi
    </h1>

    <div name="parent-koleksi" class="relative px-2 md:px-6 md:flex md:gap-6 items-start md:items-center justify-center">

        {{-- BANNER --}}
        <div name="banner-koleksi" class="aspect-square w-full md:w-1/3 shrink-0 bg-red-600 rounded-xl overflow-hidden mb-6 md:mb-0">
        </div>

        {{-- CAROUSEL --}}
        <div
            id="hs-carousel-koleksi"
            class="relative w-full md:flex-1 md:min-w-0 flex items-center gap-x-1 md:gap-x-2"
            data-hs-carousel='{"loadingClasses":"opacity-0","isDraggable":true,"slidesQty":{"xs":2,"sm":4,"md":3,"lg":3}}'
        >

            {{-- PREVIOUS --}}
            <button
                type="button"
                class="hs-carousel-prev hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-8 h-8 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="1.4em" height="1.4em" viewBox="0 0 24 24">
                    <path
                        fill="white"
                        d="m11.29 12l3.54-3.54a1 1 0 0 0 0-1.41a1 1 0 0 0-1.42 0l-4.24 4.24a1 1 0 0 0 0 1.42L13.41 17a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29a1 1 0 0 0 0-1.41Z"
                    />
                </svg>
            </button>

            {{-- VIEWPORT --}}
            <div class="hs-carousel relative w-full overflow-hidden">

                <div class="hs-carousel-body flex flex-nowrap relative gap-x-3 transition-transform duration-700 opacity-0">

                    @forelse ($products as $product)

                        <div class="hs-carousel-slide h-full min-w-0">

                            @include('components.carousel-card', ['product' => $product])

                        </div>

                    @empty

                        <div class="hs-carousel-slide h-full min-w-0">

                            <div class="bg-white border border-gray-100 rounded-xl overflow-hidden shadow-sm">

                                <div class="aspect-3/4 bg-gray-50 flex items-center justify-center text-gray-400 text-sm">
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
            <button
                type="button"
                class="hs-carousel-next hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-8 h-8 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="1.4em" height="1.4em" viewBox="0 0 24 24">
                    <path
                        fill="white"
                        d="m14.83 11.29l-4.24-4.24a1 1 0 0 0-1.42 0a1 1 0 0 0 0 1.41L12.71 12l-3.54 3.54a1 1 0 0 0 0 1.41a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29l4.24-4.24a1 1 0 0 0 0-1.42"
                    />
                </svg>
            </button>

        </div>

    </div>

</section>

{{-- END KOLEKSI --}}

{{-- BANNER BEST SELLER --}}
@if(isset($bestSellerBanner) && $bestSellerBanner)
<div class="w-[95%] md:w-[85%] lg:w-[80%] mx-auto mt-10">
    @if($bestSellerBanner->link)
    <a href="{{ $bestSellerBanner->link }}" class="block">
    @endif

    <div class="grid grid-cols-2 gap-1 md:gap-2 overflow-hidden rounded-xl shadow-sm">
        <div class="aspect-square overflow-hidden">
            <img src="{{ $bestSellerBanner->image_left_url }}" alt="Banner Kiri" class="w-full h-full object-cover">
        </div>
        <div class="aspect-square overflow-hidden">
            <img src="{{ $bestSellerBanner->image_right_url }}" alt="Banner Kanan" class="w-full h-full object-cover">
        </div>
    </div>

    @if($bestSellerBanner->link)
    </a>
    @endif
</div>
@endif
{{-- END BANNER BEST SELLER --}}

{{-- BEST SELLERS --}}

<section id="best-seller" class="mt-8 w-[95%] md:w-[98%] mx-auto">

    <h1 class="font-cormorant text-center text-2xl mt-14 mb-10 md:text-3xl">
        Best Sellers
    </h1>

    @if($bestSellers->isEmpty())

        <p class="text-center text-sm text-[#9d8f84]">
            Belum ada produk best seller.
        </p>

    @else

        <div class="relative px-2 md:px-6">

            <div id="hs-carousel-best-seller" class="relative w-full flex items-center gap-x-2 md:gap-x-4"
                data-hs-carousel='{"loadingClasses":"opacity-0","isDraggable":true,"isAutoHeight":true,"slidesQty":{"xs":2,"sm":4,"md":3,"lg":6}}'>

                {{-- PREVIOUS --}}
                <button type="button" class="hs-carousel-prev hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10" aria-label="Produk sebelumnya">

                    <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                        <path fill="white" d="m11.29 12l3.54-3.54a1 1 0 0 0 0-1.41a1 1 0 0 0-1.42 0l-4.24 4.24a1 1 0 0 0 0 1.42L13.41 17a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29a1 1 0 0 0 0-1.41Z" />
                    </svg>

                </button>

                {{-- CAROUSEL VIEWPORT --}}
                <div class="hs-carousel relative w-full overflow-hidden">

                    <div class="hs-carousel-body flex flex-nowrap relative gap-x-3 transition-transform duration-700 opacity-0">

                        @foreach ($bestSellers as $product)

                            {{-- SLIDE --}}
                            <div class="hs-carousel-slide h-full min-w-0">

                                @include('components.carousel-card', ['product' => $product])

                            </div>

                        @endforeach

                    </div>

                </div>

                {{-- NEXT --}}
                <button type="button" class="hs-carousel-next hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10" aria-label="Produk berikutnya">

                    <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                        <path fill="white" d="m14.83 11.29l-4.24-4.24a1 1 0 0 0-1.42 0a1 1 0 0 0 0 1.41L12.71 12l-3.54 3.54a1 1 0 0 0 0 1.41a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29l4.24-4.24a1 1 0 0 0 0-1.42" />
                    </svg>

                </button>

            </div>

        </div>

    @endif

</section>

{{-- END BEST SELLERS --}}


    {{-- Kategori --}}
    <div id="kategori" class="w-[95%] mx-auto mt-16">
        <h1 class="text-2xl font-cormorant font-bold mb-4 text-center">Categories</h1>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @forelse ($categories as $category)
            <div class="relative group overflow-hidden">
                <a href="{{ route('categories.show', $category->slug) }}">
                    <img class="w-full aspect-square object-cover group-hover:scale-105 transition duration-300"
                        src="{{ $category->icon_url }}" alt="{{ $category->name }}">
                    <div
                        class="absolute inset-0 bg-black/30 flex items-center justify-center group-hover:bg-black/40 transition">
                        <span class="text-white font-cormorant text-lg md:text-4xl font-semibold text-center px-2">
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

    <section id="tentang" class="py-16">

        <div class="max-w-4xl mx-auto text-center px-6">

            <h2 class="text-2xl font-semibold mb-6">
                Tentang Kami
            </h2>

            <p class="text-gray-600">
                Yara Footwear hadir untuk memberikan kenyamanan dalam setiap langkah.
                Kami menghadirkan sepatu wanita dengan desain elegan dan bahan
                berkualitas yang cocok untuk aktivitas sehari-hari maupun acara spesial.
            </p>

        </div>

    </section>


    <!-- VISI MISI -->

    <section class="py-16 bg-white">

        <div class="max-w-6xl mx-auto px-6 grid md:grid-cols-3 gap-8 text-center">

            <div class="p-6 bg-gray-100 rounded">
                Kenyamanan dalam setiap langkah
            </div>

            <div class="p-6 bg-gray-100 rounded">
                Desain elegan dan modern
            </div>

            <div class="p-6 bg-gray-100 rounded">
                Harga yang tetap terjangkau
            </div>

        </div>

    </section>


    <!-- KONTAK -->

    <section id="kontak" class="py-16">

        <div class="max-w-4xl mx-auto text-center">

            <h2 class="text-2xl font-semibold mb-4">
                Kontak
            </h2>

            <p class="text-gray-600">
                Hubungi kami melalui WhatsApp untuk informasi produk.
            </p>

            <button class="mt-6 px-6 py-3 bg-green-500 text-white rounded">
                Hubungi Kami
            </button>

        </div>

    </section>

</div>