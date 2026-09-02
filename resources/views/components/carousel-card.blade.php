<div class="relative group w-full min-w-0">

    <a href="{{ route('products.show', $product->slug ?? $product->id) }}" class="block w-full">

        <div class="w-full min-w-0 bg-white rounded-xl hover:shadow-md transition-shadow duration-300">

            <div class="overflow-hidden rounded-t-[9px]">

                <div class="relative w-full aspect-4/5 bg-gray-50 overflow-hidden">

                    <img
                        class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500"
                        src="{{ $product->thumbnail_url }}"
                        alt="{{ $product->name }}"
                        loading="lazy"
                    >

                </div>

            </div>

            <div class="px-3 pt-2 pb-4 flex flex-col gap-1 bg-white rounded-b-[9px]">

                <h3 class="text-sm font-cormorant font-semibold text-gray-800 truncate">
                    {{ $product->name }}
                </h3>

                <p class="text-sm font-cormorant text-gray-900 font-medium">
                    Rp {{ number_format((int) $product->price, 0, ',', '.') }}
                </p>

            </div>

        </div>

    </a>

    <div class="cursor-pointer absolute bottom-18 right-2 z-10">
        @livewire('wishlist-button', ['productId' => $product->id], key('wishlist-'.$product->id))
    </div>

</div>