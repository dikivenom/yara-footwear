<div class="bg-white min-h-screen">
    <section class="w-[90%] md:w-[92%] max-w-7xl mx-auto py-10">

        <h1 class="font-cormorant text-center text-2xl mt-6 mb-8 md:text-3xl">
            Semua Produk
        </h1>

        <div class="flex flex-col lg:flex-row gap-6">
            {{-- Mobile Filter Trigger --}}
            <div class="flex gap-2 mb-4 lg:hidden">
                <button type="button" wire:click="$set('showFilter', true)"
                    class="cursor-pointer flex-1 flex items-center justify-center gap-2 py-2.5 border border-[#d9cbbf] rounded-xl text-sm text-[#4d3a2f]">
                    <i class="fa-solid fa-sliders text-[#8a5c44]"></i>
                    Filter
                </button>
                <select wire:model.live="sortBy"
                    class="flex-1 py-2.5 px-3 border border-[#d9cbbf] rounded-xl text-sm text-[#4d3a2f] focus:outline-none focus:ring-2 focus:ring-[#c79375]">
                    <option value="latest">Terbaru</option>
                    <option value="price_asc">Harga Terendah</option>
                    <option value="price_desc">Harga Tertinggi</option>
                </select>
            </div>

            {{-- Mobile Filter Drawer --}}
            @if($showFilter)
            <div class="fixed inset-0 z-50 lg:hidden">
                {{-- Backdrop --}}
                <div class="absolute inset-0 bg-black/40" wire:click="$set('showFilter', false)">
                </div>

                {{-- Drawer --}}
                <div
                    class="absolute bottom-0 left-0 right-0 bg-white rounded-t-2xl max-h-[85vh] overflow-y-auto scrollbar-hide">
                    {{-- Header --}}
                    <div
                        class="sticky top-0 bg-white flex items-center justify-between px-4 py-3 border-b border-[#ece5df]">
                        <h2 class="font-semibold text-[#2b2019]">Filter</h2>
                        <button wire:click="$set('showFilter', false)" class="cursor-pointer text-[#9d8f84]">
                            <i class="fa-solid fa-xmark fa-lg"></i>
                        </button>
                    </div>

                    {{-- Filter Content --}}
                    <div class="p-4">
                        <x-filter-sidebar :showCategories="true" :categories="$categories" :sizes="$sizes"
                            :search="$search" :sizeIds="$sizeIds" :priceRange="$priceRange"
                            :selectedCategoryId="$selectedCategoryId" />
                    </div>

                    {{-- Apply Button --}}
                    <div class="sticky bottom-0 bg-white border-t border-[#ece5df] p-4">
                        <button wire:click="$set('showFilter', false)"
                            class="cursor-pointer w-full py-3 bg-[#c79375] text-white rounded-xl text-sm font-medium hover:bg-[#b57f62] transition">
                            Aplikasikan
                        </button>
                    </div>
                </div>
            </div>
            @endif

            <div class="flex flex-col lg:flex-row gap-6">
                {{-- Sidebar — desktop only --}}
                <aside class="hidden lg:block w-64 shrink-0">
                    <x-filter-sidebar :showCategories="true" :categories="$categories" :sizes="$sizes" :search="$search"
                        :sizeIds="$sizeIds" :priceRange="$priceRange" :selectedCategoryId="$selectedCategoryId" />
                </aside>

                {{-- PRODUCT AREA --}}
                <div class="flex-1">

                    {{-- Sort & Result Count --}}
                    <div class="flex items-center justify-between mb-4">
                        <p class="text-sm text-[#9d8f84]">
                            {{ $products->total() }} produk ditemukan
                        </p>
                        <select wire:model.live="sortBy"
                            class="cursor-pointer py-2 px-3 text-sm border border-[#e5ddd6] rounded-xl focus:outline-none focus:ring-2 focus:ring-[#c79375] text-[#4d3a2f]">
                            <option value="latest">Terbaru</option>
                            <option value="price_asc">Harga Terendah</option>
                            <option value="price_desc">Harga Tertinggi</option>
                        </select>
                    </div>

                    {{-- Product Grid --}}
                    @if ($products->isEmpty())
                    <div class="flex flex-col items-center justify-center py-24 text-[#9d8f84]">
                        <i class="fa-regular fa-face-sad-tear text-4xl mb-3"></i>
                        <p class="font-cormorant text-lg">Produk tidak ditemukan.</p>
                    </div>
                    @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @foreach ($products as $product)
                        <x-card :product="$product" />
                        @endforeach
                    </div>

                    <div class="mt-10">
                        {{ $products->links('components.pagination') }}
                    </div>
                    @endif

                </div>
            </div>

    </section>
</div>