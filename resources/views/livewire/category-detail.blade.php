<div class="bg-white min-h-screen">
    <section class="w-[90%] md:w-[92%] max-w-7xl mx-auto py-10">

        {{-- Category Header --}}
        <div class="mb-8">
            <p class="text-xs tracking-wider uppercase text-[#9d8f84]">Category</p>
            <h1 class="mt-2 text-3xl lg:text-4xl font-poppins font-semibold text-[#2b2019]">
                {{ $category->name }}
            </h1>
        </div>

        <div class="flex flex-col lg:flex-row gap-6">

            {{-- SIDEBAR FILTER COMPONENT --}}
            <x-filter-sidebar :sizes="$sizes" :search="$search" :sizeIds="$sizeIds" :priceRange="$priceRange" />

            {{-- PRODUCT AREA --}}
            <div class="flex-1">

                {{-- Result Count --}}
                <div class="flex items-center justify-between mb-4">
                    <p class="text-sm text-[#9d8f84]">
                        {{ $products->total() }} produk ditemukan
                    </p>
                </div>

                {{-- Product Grid --}}
                @if ($products->isEmpty())
                <div class="flex flex-col items-center justify-center py-24 text-[#9d8f84]">
                    <i class="fa-solid fa-inbox text-4xl mb-3"></i>
                    <p class="font-cormorant text-lg">Belum ada produk di kategori ini.</p>
                </div>
                @else
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    @foreach ($products as $product)
                    <x-card :product="$product" />
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $products->links() }}
                </div>
                @endif

            </div>
        </div>

    </section>
</div>