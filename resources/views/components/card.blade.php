<a href="{{ route('products.show', $product->slug ?? $product->id) }}" class="group">
    <div class="bg-white border border-[#ece5df] rounded-md overflow-hidden hover:shadow-md transition">
        @php
            $thumbnail = $product->thumbnail
                ? (\Illuminate\Support\Str::startsWith($product->thumbnail, ['http://', 'https://'])
                    ? $product->thumbnail
                    : \Illuminate\Support\Facades\Storage::url($product->thumbnail))
                : ($product->productImages->isNotEmpty()
                    ? \Illuminate\Support\Facades\Storage::url($product->productImages->first()->image)
                    : 'https://picsum.photos/300/600');
        @endphp

        <div class="aspect-4/5 overflow-hidden bg-[#f2ece6]">
            <img class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                src="{{ $thumbnail }}" alt="{{ $product->name }}">
        </div>

        <div class="p-3">
            <p class="text-xs text-[#9d8f84] uppercase tracking-wide">
                {{ $product->category->name ?? '' }}
            </p>
            <h3 class="font-cormorant font-semibold line-clamp-2 mt-1 text-[#2b2019]">
                {{ $product->name }}
            </h3>
            <p class="text-sm font-cormorant mt-1 text-[#8a5c44]">
                Rp {{ number_format((int) $product->price, 0, ',', '.') }}
            </p>
        </div>
    </div>
</a>