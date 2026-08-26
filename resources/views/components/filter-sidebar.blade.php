@props([
'showCategories' => false,
'categories' => collect(),
'sizes' => collect(),
'search' => '',
'sizeIds' => [],
'priceRange' => '',
'selectedCategoryId' => null,
])

<aside class="w-full lg:w-64 shrink-0">

    {{-- Search --}}
    <div class="relative mb-6">
        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
            <i class="fa-solid fa-magnifying-glass text-[#9d8f84] text-sm"></i>
        </div>
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari produk..."
            class="w-full pl-9 pr-4 py-2.5 text-sm border border-[#e5ddd6] rounded-xl focus:outline-none focus:ring-2 focus:ring-[#c79375]" />
    </div>

    {{-- Filter Kategori — hanya tampil jika showCategories = true --}}
    @if ($showCategories)
    <div class="mb-6 border border-[#ece5df] rounded-xl p-4">
        <h3 class="font-cormorant font-semibold text-[#2b2019] mb-3">Kategori</h3>
        <div class="space-y-2">
            @foreach ($categories as $category)
            <button type="button" wire:click="setCategory({{ $category->id }})"
                class="flex items-center gap-2 w-full text-left group">
                <span
                    class="cursor-pointer w-4 h-4 rounded border-2 flex items-center justify-center shrink-0 transition
                    {{ $selectedCategoryId === $category->id ? 'bg-[#c79375] border-[#c79375]' : 'border-[#d9cbbf] group-hover:border-[#c79375]' }}">
                    @if ($selectedCategoryId === $category->id)
                    <svg class="w-2.5 h-2.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    @endif
                </span>
                <span class="text-sm text-[#4d3a2f] group-hover:text-[#c79375] transition
                    {{ $selectedCategoryId === $category->id ? 'font-semibold text-[#c79375]' : '' }}">
                    {{ $category->name }}
                </span>
            </button>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Filter Ukuran --}}
    <div class="mb-6 border border-[#ece5df] rounded-xl p-4">
        <h3 class="font-cormorant font-semibold text-[#2b2019] mb-3">Ukuran</h3>
        <div class="flex flex-wrap gap-2">
            @foreach ($sizes as $size)
            <label class="cursor-pointer">
                <input type="checkbox" wire:model.live="sizeIds" value="{{ $size->id }}" class="sr-only peer" />
                <span
                    class="inline-flex items-center justify-center min-w-10 px-2 py-1.5 text-xs border border-[#d9cbbf] rounded-lg text-[#4d3a2f] peer-checked:bg-[#8a5c44] peer-checked:text-white peer-checked:border-[#8a5c44] transition cursor-pointer">
                    {{ $size->size }}
                </span>
            </label>
            @endforeach
        </div>
    </div>

    {{-- Filter Harga --}}
    <div class="mb-6 border border-[#ece5df] rounded-xl p-4">
        <h3 class="font-cormorant font-semibold text-[#2b2019] mb-3">Harga</h3>
        <div class="space-y-2">
            @foreach ([
            '' => 'Semua Harga',
            'under_100' => 'Di bawah Rp 100.000',
            '100_300' => 'Rp 100.000 - 300.000',
            ] as $value => $label)
            <button type="button" wire:click="setPriceRange('{{ $value }}')"
                class="cursor-pointer flex items-center gap-2 w-full text-left group">
                <span
                    class="cursor-pointer w-4 h-4 rounded border-2 flex items-center justify-center shrink-0 transition
                    {{ $priceRange === $value ? 'bg-[#c79375] border-[#c79375]' : 'border-[#d9cbbf] group-hover:border-[#c79375]' }}">
                    @if ($priceRange === $value)
                    <svg class="w-2.5 h-2.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    @endif
                </span>
                <span class="text-sm text-[#4d3a2f] group-hover:text-[#c79375] transition
                    {{ $priceRange === $value ? 'font-semibold text-[#c79375]' : '' }}">
                    {{ $label }}
                </span>
            </button>
            @endforeach
        </div>
    </div>

    {{-- Reset Filter --}}
    @if($search || $selectedCategoryId || $sizeIds || $priceRange)
    <button
        wire:click="$set('search', ''); $set('selectedCategoryId', null); $set('sizeIds', []); $set('priceRange', '')"
        class="w-full py-2 text-sm text-[#8a5c44] border border-[#cfb29f] rounded-xl hover:bg-[#f7efe9] transition">
        Reset Filter
    </button>
    @endif

</aside>