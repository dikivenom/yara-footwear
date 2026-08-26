<div class="bg-white min-h-screen">
    <section class="w-[90%] md:w-[92%] max-w-7xl mx-auto py-10">

        {{-- Banner Sale --}}
        @if($banners->isNotEmpty())
        <div class="mb-8">
            @if($banners->count() === 1)
                <div class="rounded-2xl overflow-hidden">
                    <img src="{{ Storage::url($banners->first()->image) }}"
                        alt="{{ $banners->first()->title }}"
                        class="w-full object-cover max-h-[400px]">
                </div>
            @else
                <div x-data="{ active: 0, total: {{ $banners->count() }} }" class="relative rounded-2xl overflow-hidden">
                    @foreach($banners as $i => $banner)
                    <div x-show="active === {{ $i }}" class="w-full">
                        <img src="{{ Storage::url($banner->image) }}"
                            alt="{{ $banner->title }}"
                            class="w-full object-cover max-h-[400px]">
                    </div>
                    @endforeach

                    <button @click="active = (active - 1 + total) % total"
                        class="absolute left-3 top-1/2 -translate-y-1/2 bg-white/70 hover:bg-white rounded-full w-9 h-9 flex items-center justify-center shadow">
                        <i class="fa-solid fa-chevron-left text-[#4d3a2f]"></i>
                    </button>
                    <button @click="active = (active + 1) % total"
                        class="absolute right-3 top-1/2 -translate-y-1/2 bg-white/70 hover:bg-white rounded-full w-9 h-9 flex items-center justify-center shadow">
                        <i class="fa-solid fa-chevron-right text-[#4d3a2f]"></i>
                    </button>

                    <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5">
                        @foreach($banners as $i => $banner)
                        <button @click="active = {{ $i }}"
                            :class="active === {{ $i }} ? 'bg-white w-4' : 'bg-white/50 w-1.5'"
                            class="h-1.5 rounded-full transition-all duration-300">
                        </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        @endif

        <h1 class="font-cormorant text-center text-2xl mt-6 mb-8 md:text-3xl">
            Sale
        </h1>

        @if($products->isEmpty())
        <div class="flex flex-col items-center justify-center py-24 text-[#9d8f84]">
            <i class="fa-solid fa-tag text-4xl mb-3 text-[#d9cbbf]"></i>
            <p class="font-cormorant text-lg">Belum ada produk sale saat ini.</p>
        </div>
        @else
        <p class="text-sm text-[#9d8f84] mb-4">{{ $products->count() }} produk sale</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($products as $product)
            <x-card :product="$product" />
            @endforeach
        </div>
        @endif

    </section>
</div>