<nav class="sticky top-0 z-50 w-full bg-[#353330]">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center justify-start gap-2 rtl:justify-end">
                <button data-drawer-target="top-bar-sidebar" data-drawer-toggle="top-bar-sidebar"
                    aria-controls="top-bar-sidebar" type="button"
                    class="cursor-pointer lg:hidden text-white/80 bg-transparent box-border border border-transparent hover:text-white font-medium leading-5 rounded-lg text-sm p-2 focus:outline-none transition-colors">
                    <span class="sr-only">Open sidebar</span>
                    <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                        height="24" fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                            d="M5 7h14M5 12h14M5 17h10" />
                    </svg>
                </button>

                <a href="/" class="flex items-center ps-2.5">
                    <img src="{{ asset('img/yara-icon.png') }}" class="hidden sm:block h-6 me-3" alt="Yara Logo" />
                    <span class="hidden self-center text-lg text-white font-semibold whitespace-nowrap">Yara
                        Footwear</span>
                </a>
            </div>

            <ul class="font-cormorant hidden lg:flex items-center gap-8 text-white/80 font-medium">
                <li>
                    <a href="/"
                        class="relative py-1.5 text-white/80 hover:text-white transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#c79375] after:transition-all hover:after:w-full">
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
                        class="relative py-1.5 text-white/80 hover:text-white transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#c79375] after:transition-all hover:after:w-full">
                        Products
                    </a>
                </li>
                <li>
                    <a href="{{ route('sale') }}"
                        class="relative py-1.5 text-white/80 hover:text-white transition-colors after:absolute after:left-0 after:-bottom-0.5 after:h-px after:w-0 after:bg-[#c79375] after:transition-all hover:after:w-full">
                        Sale
                    </a>
                </li>
            </ul>

            <div class="flex items-center gap-1">

                <form class="hidden md:block max-w-md">
                    <label for="search" class="block mb-2.5 text-sm font-medium text-white sr-only">Search</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 inset-s-0 flex items-center ps-3 pointer-events-none">
                            <svg class="w-4 h-4 text-white/50" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                                    d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                            </svg>
                        </div>
                        <input type="search" id="search"
                            class="block w-full p-2.5 ps-9 bg-white/10 border border-transparent text-white text-sm rounded-lg focus:ring-1 focus:ring-[#c79375] focus:border-[#c79375] focus:bg-white/15 transition-colors placeholder:text-white/50"
                            placeholder="Search" />
                    </div>
                </form>

                <!-- Mobile Search Icon -->
                <button type="button"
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
                    <div class="relative">
                        <button type="button"
                            class="cursor-pointer flex h-8 w-8 items-center justify-center text-white/80 hover:text-white transition-colors rounded-full"
                            data-dropdown-toggle="dropdown-user">
                            <i class="fa-solid fa-user fa-lg"></i>
                        </button>
                    </div>
                    <div class="z-50 hidden bg-white border border-[#ece5df] rounded-xl shadow-lg w-48"
                        id="dropdown-user">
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
                @else
                    {{-- Belum login: langsung ke halaman account --}}
                    <a href="{{ route('account') }}"
                        class="flex h-8 w-8 items-center justify-center text-white/80 hover:text-white transition-colors rounded-full">
                        <i class="fa-solid fa-user fa-lg"></i>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</nav>