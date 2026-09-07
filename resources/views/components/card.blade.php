<a href="{{ route('products.show', $product->slug ?? $product->id) }}" class="group">
    <div class="bg-white border border-[#ece5df] rounded-md overflow-hidden hover:shadow-md transition">

        <div class="relative aspect-4/5 overflow-hidden bg-[#f2ece6]">
           @if ($product->is_sale && $product->sale_price)
                        <div class="absolute top-2 right-2 z-10 flex items-center gap-1.5">
                            <span class="bg-red-600 font-poppins text-white text-sm font-bold px-3 py-1.5 rounded-md">
                                {{ $product->discount_percentage }}%
                            </span>
                            <span class="bg-[#2b2019] font-poppins text-white text-sm font-bold px-3 py-1.5 rounded-md">
                                SALE
                            </span>
                        </div>
                    @endif

            <img class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}">
        </div>

        <div class="p-3">
            <p class="text-xs font-poppins text-[#353330] uppercase tracking-wide">
                {{ $product->category->name ?? '' }}
            </p>
            <h3 class="font-poppins font-semibold line-clamp-2 mt-1 text-[#2b2019]">
                {{ $product->name }}
            </h3>

            @if ($product->is_sale && $product->sale_price)
                <p class="text-xs font-poppins text-[#9d8f84] line-through mt-1">
                    Rp {{ number_format((int) $product->price, 0, ',', '.') }}
                </p>
                <p class="text-sm font-poppins font-semibold mt-0.5 text-[#2b2019]">
                    Rp {{ number_format((int) $product->sale_price, 0, ',', '.') }}
                </p>
            @else
                <p class="text-sm font-poppins mt-1 text-[#353330]">
                    Rp {{ number_format((int) $product->price, 0, ',', '.') }}
                </p>
            @endif
        </div>
    </div>
</a>
