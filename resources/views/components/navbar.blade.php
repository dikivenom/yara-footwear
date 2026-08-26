<nav class="sticky top-0 z-50 w-full border-b border-default bg-neutral-primary-soft">
    <div class="px-3 py-3 lg:px-5 lg:pl-3">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center justify-start gap-2 rtl:justify-end">
                <button data-drawer-target="top-bar-sidebar" data-drawer-toggle="top-bar-sidebar"
                    aria-controls="top-bar-sidebar" type="button"
                    class="cursor-pointer lg:hidden text-heading bg-transparent box-border border border-transparent hover:bg-neutral-secondary-medium focus:ring-4 focus:ring-neutral-tertiary font-medium leading-5 rounded-base text-sm p-2 focus:outline-none">
                    <span class="sr-only">Open sidebar</span>
                    <svg class="w-6 h-6" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                            d="M5 7h14M5 12h14M5 17h10" />
                    </svg>
                </button>

                <a href="/" class="flex items-center ps-2.5">
                    <img src="{{ asset('img/yara-icon.png') }}" class="hidden sm:block h-6 me-3" alt="Yara Logo" />
                    <span class="hidden self-center text-lg text-heading font-semibold whitespace-nowrap">Yara
                        Footwear</span>
                </a>
            </div>

            <ul class="font-cormorant hidden lg:flex items-center gap-6 text-body font-medium">
                <li>
                    <a href="/"
                        class=" block px-3 py-1.5 rounded-base hover:bg-neutral-tertiary hover:text-amber-700">Home</a>
                </li>
                <li>
                    <button id="bestSellerDropdown" data-dropdown-toggle="dropdownNavbarBestSeller"
                        class="cursor-pointer flex items-center justify-between w-full py-2 px-3 rounded font-medium text-body md:w-auto hover:bg-neutral-tertiary md:hover:bg-transparent md:border-0 md:hover:text-amber-700 md:p-0">
                        Best Seller
                        <svg class="w-4 h-4 ms-1.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <!-- Dropdown menu -->
                    <div id="dropdownNavbarBestSeller"
                        class="z-10 hidden bg-neutral-primary-medium border border-default-medium rounded-base shadow-lg w-44">
                        <ul class="p-2 text-sm text-body font-medium" aria-labelledby="bestSellerDropdown">
                            @forelse (\App\Models\Product::where('is_best_seller', true)->limit(5)->get() as $product)
                            <li>
                                <a href="{{ route('products.show', $product->slug ?? $product->id) }}"
                                    class="inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded-base">{{
                                    $product->name }}</a>
                            </li>
                            @empty
                            <li>
                                <p class="p-2 text-body">No best sellers available</p>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </li>
                <li>
                    <button id="categoryDropdown" data-dropdown-toggle="dropdownNavbarCategory"
                        class="cursor-pointer flex items-center justify-between w-full py-2 px-3 rounded font-medium text-body md:w-auto hover:bg-neutral-tertiary md:hover:bg-transparent md:border-0 md:hover:text-amber-700 md:p-0">
                        Category
                        <svg class="w-4 h-4 ms-1.5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24"
                            height="24" fill="none" viewBox="0 0 24 24">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="m19 9-7 7-7-7" />
                        </svg>
                    </button>
                    <!-- Dropdown menu -->
                    <div id="dropdownNavbarCategory"
                        class="z-10 hidden bg-neutral-primary-medium border border-default-medium rounded-base shadow-lg w-44">
                        <ul class="p-2 text-sm text-body font-medium" aria-labelledby="categoryDropdown">
                            @forelse (\App\Models\Category::all() as $category)
                            <li>
                                <a href="{{ route('categories.show', $category->slug) }}"
                                    class="inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded-base">{{
                                    $category->name }}</a>
                            </li>
                            @empty
                            <li>
                                <p class="p-2 text-body">No categories available</p>
                            </li>
                            @endforelse
                        </ul>
                    </div>
                </li>
                <li>
                    <a href="{{ route('products.index') }}"
                        class=" block px-3 py-1.5 rounded-base hover:bg-neutral-tertiary hover:text-amber-700">Products</a>
                </li>
                <li>
                    <a href="{{ route('sale') }}"
                        class=" block px-3 py-1.5 rounded-base hover:bg-neutral-tertiary hover:text-amber-700">Sale</a>
                </li>
            </ul>

            <div class="flex items-center gap-2">

                <form class="hidden md:block max-w-md">
                    <label for="search" class="block mb-2.5 text-sm font-medium text-heading sr-only ">Search</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 inset-s-0 flex items-center ps-3 pointer-events-none">
                            <svg class="w-4 h-4 text-body" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                                width="24" height="24" fill="none" viewBox="0 0 24 24">
                                <path stroke="currentColor" stroke-linecap="round" stroke-width="2"
                                    d="m21 21-3.5-3.5M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                            </svg>
                        </div>
                        <input type="search" id="search"
                            class="block w-full p-2.5 ps-9 bg-neutral-secondary-medium border border-default-medium text-heading text-sm rounded-base focus:ring-brand focus:border-brand shadow-xs placeholder:text-body"
                            placeholder="Search" />
                    </div>
                </form>

                <!-- Mobile Search Icon -->
                <button type="button"
                    class="cursor-pointer md:hidden text-heading bg-transparent box-border border border-transparent hover:bg-neutral-secondary-medium focus:ring-4 focus:ring-neutral-tertiary font-medium leading-5 rounded-base text-sm p-2 focus:outline-none">
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        fill="none" viewBox="0 0 24 24">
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
                        class="cursor-pointer flex h-8 w-8 items-center justify-center hover:bg-neutral-secondary-medium transition rounded-full"
                        data-dropdown-toggle="dropdown-user">
                        <i class="fa-solid fa-user fa-lg"></i>
                    </button>
                </div>
                <div class="z-50 hidden bg-neutral-primary-medium border border-default-medium rounded-base shadow-lg w-44"
                    id="dropdown-user">
                    <div class="px-4 py-3 border-b border-default-medium">
                        <p class="text-sm font-medium text-heading truncate">{{ auth()->user()->name }}</p>
                        <p class="text-sm text-body truncate">{{ auth()->user()->email }}</p>
                    </div>
                    <ul class="p-2 text-sm text-body font-medium">
                        <li>
                            <a href="{{ route('account') }}"
                                class="cursor-pointer inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded">
                                Akun Saya
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('cart') }}"
                                class="cursor-pointer inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded">
                                Keranjang
                            </a>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}" id="logout-form">
                                @csrf
                                <button type="button" onclick="handleLogout()"
                                    class=" cursor-pointer inline-flex items-center w-full p-2 hover:bg-neutral-tertiary-medium hover:text-heading rounded text-left">
                                    Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                @else
                {{-- Belum login: langsung ke halaman account --}}
                <a href="{{ route('account') }}"
                    class="flex h-8 w-8 items-center justify-center hover:bg-neutral-secondary-medium transition rounded-full">
                    <i class="fa-solid fa-user fa-lg"></i>
                </a>
                @endauth
            </div>
        </div>
    </div>
    </div>


    <script>
        function handleLogout() {
    // Case 3: Hapus localStorage sebelum logout (AC-8, AC-9)
    localStorage.removeItem('yara_cart');
    window.dispatchEvent(new CustomEvent('local-cart-updated', { detail: { count: 0 } }));
    document.getElementById('logout-form').submit();
}
    </script>
</nav>