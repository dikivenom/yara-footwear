<div class="relative group w-full min-w-0">
{{-- carousel-card.blade.php --}}
    <a href="{{ route('products.show', $product->slug ?? $product->id) }}" class="block w-full">

        <div class="w-full min-w-0 bg-white rounded-xl hover:shadow-md transition-shadow duration-300">

            <div class="overflow-hidden rounded-t-[9px]">

                <div class="relative w-full aspect-4/5 bg-gray-50 overflow-hidden">
                    @if ($product->is_sale && $product->sale_price)
                        <div class="absolute top-2 right-2 z-10 flex items-center gap-1.5">
                            <span class="bg-red-600 font-poppins text-white text-sm font-bold px-1 py-1 sm:px-3 sm:py-1.5 rounded-md">
                                {{ $product->discount_percentage }}%
                            </span>
                            <span class="bg-[#2b2019] font-poppins text-white text-sm font-bold px-1 py-1 sm:px-3 sm:py-1.5 rounded-md">
                                SALE
                            </span>
                        </div>
                    @endif
                    <img class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-500"
                        src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" loading="lazy">

                </div>

            </div>

            <div class="px-3 pt-2 pb-4 flex flex-col gap-1 bg-white rounded-b-[9px]">

                <p class="text-xs font-poppins text-[#353330] uppercase tracking-wide">
                    {{ $product->category->name ?? '' }}
                </p>

                <h3 class="text-sm font-poppins font-semibold text-gray-800 truncate">
                    {{ $product->name }}
                </h3>

                @if ($product->is_sale && $product->sale_price)
                    <p class="text-xs font-medium font-poppins text-gray-400 line-through">
                        Rp {{ number_format((int) $product->price, 0, ',', '.') }}
                    </p>
                    <p class="text-sm font-poppins text-gray-900 font-semibold">
                        Rp {{ number_format((int) $product->sale_price, 0, ',', '.') }}
                    </p>
                @else
                    <p class="text-sm font-poppins text-gray-900 font-medium">
                        Rp {{ number_format((int) $product->price, 0, ',', '.') }}
                    </p>
                @endif

            </div>

        </div>

    </a>

    <div class="cursor-pointer absolute bottom-18 right-2 z-10">
        @livewire('wishlist-button', ['productId' => $product->id], key('wishlist-' . $product->id))
    </div>

</div>
