<input type="checkbox" id="sidebar-toggle" class="hidden peer" />

<nav class="sticky top-0 z-50 w-full bg-[#353330]">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center justify-start gap-2 rtl:justify-end">
                <label for="sidebar-toggle"
                    class="cursor-pointer lg:hidden text-white/80 bg-transparent box-border border border-transparent hover:text-white font-medium leading-5 rounded-md text-sm p-2 focus:outline-none transition-colors">
                    <span class="sr-only">Toggle sidebar</span>
                    <svg class="w-6 h-6 [#sidebar-toggle:checked~nav_&]:hidden" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                        viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                            d="M5 7h14M5 12h14M5 17h10" />
                    </svg>
                    <svg class="w-6 h-6 hidden [#sidebar-toggle:checked~nav_&]:block" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none"
                        viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M6 18 18 6m0 12L6 6" />
                    </svg>
                </label>

                <a href="/" class="flex items-center ps-2.5">
                    <img src="{{ asset('img/yara-icon-white.png') }}" class="hidden sm:block h-6 me-3" alt="Yara Logo" />
                    <span class="hidden self-center text-lg text-white font-semibold whitespace-nowrap">Yara
                        Footwear</span>
                </a>
            </div>

            <ul class="font-cormorant hidden text-lg lg:flex items-center gap-8 text-white/80 font-bold">
                <li>
                    <a href="/"
                        class="relative py-1.5 text-white/80 hover:text-white transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#EB94B7] after:transition-all hover:after:w-full">
                        Home
                    </a>
                </li>
                <li class="relative">
                    <button id="bestSellerDropdown" data-dropdown-toggle="dropdownNavbarBestSeller"
                        class="cursor-pointer flex items-center gap-1.5 py-1.5 text-white/80 hover:text-white transition-colors">
                        Best Seller
                        <svg class="w-3.5 h-3.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <!-- Dropdown menu -->
                    <div id="dropdownNavbarBestSeller"
                        class="z-10 hidden bg-white border border-[#ece5df] rounded-xl shadow-lg w-48 mt-2">
                        <ul class="p-2 text-sm text-[#4d3a2f] font-medium" aria-labelledby="bestSellerDropdown">
                            @forelse (\App\Models\Product::where('is_best_seller', true)->limit(5)->get() as $product)
                                <li>
                                    <a href="{{ route('products.show', $product->slug ?? $product->id) }}"
                                        class="block w-full px-3 py-2 rounded-lg text-[#4d3a2f] hover:bg-[#faf6f2] hover:text-[#2b2019] transition-colors">{{ $product->name }}</a>
                                </li>
                            @empty
                                <li>
                                    <p class="px-3 py-2 text-[#9d8f84]">No best sellers available</p>
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </li>
                <li class="relative">
                    <button id="categoryDropdown" data-dropdown-toggle="dropdownNavbarCategory"
                        class="cursor-pointer flex items-center gap-1.5 py-1.5 text-white/80 hover:text-white transition-colors">
                        Category
                        <svg class="w-3.5 h-3.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <!-- Dropdown menu -->
                    <div id="dropdownNavbarCategory"
                        class="z-10 hidden bg-white border border-[#ece5df] rounded-xl shadow-lg w-48 mt-2">
                        <ul class="p-2 text-sm text-[#4d3a2f] font-medium" aria-labelledby="categoryDropdown">
                            @forelse (\App\Models\Category::all() as $category)
                                <li>
                                    <a href="{{ route('categories.show', $category->slug) }}"
                                        class="block w-full px-3 py-2 rounded-lg text-[#4d3a2f] hover:bg-[#faf6f2] hover:text-[#2b2019] transition-colors">{{ $category->name }}</a>
                                </li>
                            @empty
                                <li>
                                    <p class="px-3 py-2 text-[#9d8f84]">No categories available</p>
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </li>
                <li>
                    <a href="{{ route('products.index') }}"
                        class="relative py-1.5 text-white/80 hover:text-white transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#EB94B7] after:transition-all hover:after:w-full">
                        Products
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale') }}"
                        class="relative py-1.5 text-white/80 hover:text-white transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#EB94B7] after:transition-all hover:after:w-full">
                        Sale
                    </a>
                </li>
            </ul>

            <div class="flex items-center gap-1">

                {{-- Desktop Search Trigger --}}
                <button type="button" onclick="Livewire.dispatch('open-search-modal')"
                    class="hidden md:flex items-center gap-2 px-3 py-2 lg:w-60 lg:px-4 bg-white/10 rounded-md text-white/50 hover:text-white/80 hover:bg-white/15 transition-colors text-sm">

                    <svg class="w-4 h-4 shrink-0" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                        height="24" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                            d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                    </svg>

                    <span>Search</span>
                </button>


                {{-- Mobile Search Icon --}}
                <button type="button" onclick="Livewire.dispatch('open-search-modal')"
                    class="cursor-pointer md:hidden text-white/80 bg-transparent box-border border border-transparent hover:text-white font-medium leading-5 rounded-lg text-sm p-2 focus:outline-none transition-colors">
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                        height="24" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                            d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                    </svg>
                </button>

                {{-- Cart Button --}}
                @livewire('cart-counter')

                <!-- User Account Button -->
                @auth
                    {{-- Sudah login: tampil dropdown --}}
                    <div class="relative" x-data="{ open: false }"
                        x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
                        <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open"
                            aria-haspopup="true" aria-label="Menu akun"
                            class="cursor-pointer flex h-7 w-7 items-center justify-center rounded-full text-white/80 hover:text-white transition-colors">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M6 8C6 4.68629 8.68629 2 12 2C15.3137 2 18 4.68629 18 8C18 11.3137 15.3137 14 12 14C8.68629 14 6 11.3137 6 8Z"
                                    fill="white" />
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M5.43094 16.9025C7.05587 16.2213 9.2233 16 12 16C14.771 16 16.9351 16.2204 18.5586 16.8981C20.3012 17.6255 21.3708 18.8613 21.941 20.6587C22.1528 21.3267 21.6518 22 20.9592 22H3.03459C2.34482 22 1.84679 21.3297 2.0569 20.6654C2.62537 18.8681 3.69119 17.6318 5.43094 16.9025Z"
                                    fill="white" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity.duration.100ms
                            class="absolute right-0 top-full mt-2 z-50 bg-white border border-[#ece5df] rounded-xl shadow-lg w-48">
                            <div class="px-4 py-3 border-b border-[#ece5df]">
                            <p class="text-sm font-medium text-[#2b2019] truncate">{{ auth()->user()->name }}</p>
                            <p class="text-sm text-[#9d8f84] truncate">{{ auth()->user()->email }}</p>
                        </div>
                        <ul class="p-2 text-sm text-[#4d3a2f] font-medium">
                            <li>
                                <a href="{{ route('account') }}"
                                    class="cursor-pointer block w-full px-3 py-2 rounded-lg hover:bg-[#faf6f2] hover:text-[#2b2019] transition-colors">
                                    Akun Saya
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('cart') }}"
                                    class="cursor-pointer block w-full px-3 py-2 rounded-lg hover:bg-[#faf6f2] hover:text-[#2b2019] transition-colors">
                                    Keranjang
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('account', ['tab' => 'pesanan']) }}"
                                    class="cursor-pointer block w-full px-3 py-2 rounded-lg hover:bg-[#faf6f2] hover:text-[#2b2019] transition-colors">
                                    Pesanan Saya
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('account', ['tab' => 'wishlist']) }}"
                                    class="cursor-pointer block w-full px-3 py-2 rounded-lg hover:bg-[#faf6f2] hover:text-[#2b2019] transition-colors">
                                    Wishlist
                                </a>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" id="logout-form">
                                    @csrf
                                    <button type="submit"
                                        class="cursor-pointer block w-full px-3 py-2 rounded-lg text-left hover:bg-[#faf6f2] hover:text-red-500 transition-colors">
                                        Sign Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                        </div>
                    </div>
                @else
                    {{-- Belum login: langsung ke halaman account --}}
                    <a href="{{ route('account') }}"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-white/80 hover:text-white transition-colors">
                        <img src="{{ asset('img/icon-user.png') }}" alt="Akun" class="w-6 h-6">
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>