<div>
    <!-- HOMEPAGE BANNERS -->
    <section class="bg-white">

        <!-- Carousel Homepage Banners -->
        <div id="hs-carousel-hero" class="relative"
            data-hs-carousel='{"loadingClasses": "opacity-0", "dotsItemClasses": "hs-carousel-active:bg-primary-active hs-carousel-active:border-primary-active size-3 border border-line-4 rounded-full cursor-pointer", "isAutoPlay": true, "isInfiniteLoop": true}'>
            <div class="hs-carousel relative w-full overflow-hidden aspect-2/1" style="aspect-ratio: 2/1;">
                <!-- Carousel Body Homepage Banners -->
                <div
                    class="hs-carousel-body flex flex-nowrap absolute top-0 bottom-0 inset-s-0 transition-transform duration-700 opacity-0">
                    @forelse ($heroCarousels as $carousel)
                    <div class="hs-carousel-slide">
                        <div class="flex justify-center h-full bg-surface">
                            @if ($carousel->link)
                            <a href="{{ $carousel->link }}" class="block w-full h-full">
                                <img class="w-full h-full object-cover" src="{{ Storage::url($carousel->image) }}"
                                    alt="Banner">
                            </a>
                            @else
                            <img class="w-full h-full object-cover" src="{{ Storage::url($carousel->image) }}"
                                alt="Banner">
                            @endif
                        </div>
                    </div>
                    @empty
                    <div class="hs-carousel-slide">
                        <div class="flex justify-center h-full bg-surface">
                            <img class="w-full h-full object-cover" src="https://picsum.photos/1200/600">
                        </div>
                    </div>
                    @endforelse
                </div>
                <!-- END HOMEPAGE BANNERS -->
            </div>

            <!-- Arrows -->
            {{-- <button type="button"
                class="hs-carousel-prev hs-carousel-disabled:opacity-50 hs-carousel-disabled:cursor-default absolute top-1/2 inset-s-2 inline-flex justify-center items-center size-10 bg-layer text-layer-foreground rounded-full shadow-2xs hover:bg-layer-hover -translate-y-1/2 focus:outline-hidden">
                <span class="text-2xl" aria-hidden="true">
                    <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6" />
                    </svg>
                </span>
                <span class="sr-only">Previous</span>
            </button>
            <button type="button"
                class="hs-carousel-next hs-carousel-disabled:opacity-50 hs-carousel-disabled:cursor-default absolute top-1/2 inset-e-2 inline-flex justify-center items-center size-10 bg-layer text-layer-foreground rounded-full shadow-2xs hover:bg-layer-hover -translate-y-1/2 focus:outline-hidden">
                <span class="sr-only">Next</span>
                <span class="text-2xl" aria-hidden="true">
                    <svg class="shrink-0 size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round">
                        <path d="m9 18 6-6-6-6" />
                    </svg>
                </span>
            </button> --}}
            <!-- End Arrows -->

            {{-- <div class="hs-carousel-pagination flex justify-center absolute bottom-3 inset-s-0 inset-e-0 gap-x-2">
            </div>
            --}}
            <!-- End Pagination -->
        </div>
        <!-- End Carousel -->
    </section>



{{-- KOLEKSI --}}
<section id="koleksi" class="mt-8 w-[95%] md:w-[80%] mx-auto">
    <h1 class="font-cormorant text-center text-2xl mt-14 mb-10 md:text-3xl">Koleksi</h1>

    <div class="relative px-2 md:px-6">
        <div id="hs-carousel-koleksi" class="relative w-full flex items-center gap-x-2 md:gap-x-4"
            data-hs-carousel='{"loadingClasses": "opacity-0", "isDraggable": true, "slidesQty": {"xs": 1.7, "sm": 5}}'>

            <button type="button"
                class="hs-carousel-prev hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10">
                <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                    <path fill="white"
                        d="m11.29 12l3.54-3.54a1 1 0 0 0 0-1.41a1 1 0 0 0-1.42 0l-4.24 4.24a1 1 0 0 0 0 1.42L13.41 17a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29a1 1 0 0 0 0-1.41Z" />
                </svg>
            </button>

            <div class="hs-carousel relative w-full min-h-72 overflow-hidden pb-14">
                <div class="hs-carousel-body flex flex-nowrap relative gap-x-3 transition-transform duration-700 opacity-0">
                    @forelse ($products as $product)
                    <div class="hs-carousel-slide h-full">
                        @include('components.carousel-card', ['product' => $product])
                    </div>
                    @empty
                    <div class="hs-carousel-slide h-full">
                        <div class="bg-white border border-gray-100 rounded-xl overflow-hidden shadow-sm">
                            <div class="aspect-3/4 bg-gray-50 flex items-center justify-center text-gray-400 text-sm">
                                Belum ada produk</div>
                            <div class="px-3 py-2.5">
                                <h3 class="text-sm font-cormorant text-gray-400 truncate">Kosong</h3>
                            </div>
                        </div>
                    </div>
                    @endforelse
                </div>
            </div>

            <button type="button"
                class="hs-carousel-next hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10">
                <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                    <path fill="white"
                        d="m14.83 11.29l-4.24-4.24a1 1 0 0 0-1.42 0a1 1 0 0 0 0 1.41L12.71 12l-3.54 3.54a1 1 0 0 0 0 1.41a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29l4.24-4.24a1 1 0 0 0 0-1.42" />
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

<div class="w-full overflow-hidden rounded-xl shadow-sm aspect-3/1 lg:aspect-21/4">
    <img
        src="{{ $bestSellerBanner->image_url }}"
        alt="{{ $bestSellerBanner->title ?? 'Banner' }}"
        class="w-full h-full object-cover">
</div>
    @if($bestSellerBanner->link)
    </a>
    @endif
</div>
@endif
{{-- END BANNER BEST SELLER --}}

    {{-- BEST SELLERS --}}
    <section id="best-seller" class="mt-8 w-[95%] md:w-[80%] mx-auto ">
        <h1 class="font-cormorant text-center text-2xl mt-14 mb-10 md:text-3xl">Best Sellers</h1>

        @if($bestSellers->isEmpty())
        <p class="text-center text-sm text-[#9d8f84]">Belum ada produk best seller.</p>
        @else
        <div class="relative px-2 md:px-6">
            <div id="hs-carousel-best-seller" class="relative w-full flex items-center gap-x-2 md:gap-x-4"
                data-hs-carousel='{"loadingClasses": "opacity-0","isDraggable": true, "slidesQty": {"xs": 1.5, "sm": 5}}'>

                <button type="button"
                    class="hs-carousel-prev hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10">
                    <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
                        <path fill="white"
                            d="m11.29 12l3.54-3.54a1 1 0 0 0 0-1.41a1 1 0 0 0-1.42 0l-4.24 4.24a1 1 0 0 0 0 1.42L13.41 17a1 1 0 0 0 .71.29a1 1 0 0 0 .71-.29a1 1 0 0 0 0-1.41Z" />
                    </svg>
                </button>

                <div class="hs-carousel relative w-full min-h-72 overflow-hidden pb-14">
                    <div
                        class="hs-carousel-body flex flex-nowrap relative gap-x-3 transition-transform duration-700 opacity-0">
                        @foreach ($bestSellers as $product)
                        <div class="hs-carousel-slide h-full">
                            @include('components.carousel-card', ['product' => $product])
                        </div>
                        @endforeach
                    </div>
                </div>

                <button type="button"
                    class="hs-carousel-next hs-carousel-disabled:opacity-30 shrink-0 hidden md:flex items-center justify-center w-9 h-9 bg-[#e2cbb8] hover:brightness-95 rounded-full shadow-sm transition z-10">
                    <svg xmlns="http://www.w3.org/2000/svg" width="1.5em" height="1.5em" viewBox="0 0 24 24">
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