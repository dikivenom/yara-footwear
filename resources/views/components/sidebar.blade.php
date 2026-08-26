<!-- Backdrop overlay (mobile only) -->
<div id="sidebar-backdrop" class="hidden fixed inset-0 z-30 bg-black/40 lg:hidden transition-opacity duration-300">
</div>

<aside id="top-bar-sidebar"
    class="fixed top-0 left-0 z-40 w-64 h-screen transition-transform -translate-x-full lg:hidden" aria-label="Sidebar">

    <div class="h-full px-3 py-4 overflow-y-auto scrollbar-hide bg-neutral-primary-soft border-e border-default">
        <a href="/" class="flex items-center ps-2.5 mb-5">
            <img src="https://flowbite.com/docs/images/logo.svg" class="h-6 me-3" alt="Flowbite Logo" />
            <span class="self-center text-lg text-heading font-semibold whitespace-nowrap">Flowbite</span>
        </a>
        <ul class="space-y-2 font-medium font-cormorant">
            <li class="pt-5">
                <a href="/" class="flex items-center ps-2.5">
                    <img src="{{ asset('img/yara-icon.png') }}" class="h-4 me-3" alt="Yara Logo" />
                    <span class="self-center text-lg text-heading font-semibold whitespace-nowrap">Yara Footwear</span>
                </a>
            </li>
            <li>
                <hr class="h-px my-3 bg-neutral-quaternary border-0">
            </li>
            <li>
                <a href="/"
                    class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand group">
                    <span class="font-cormorant">Home</span>
                </a>
            </li>
            <li>
                <button type="button"
                    class="flex items-center w-full justify-between px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group"
                    aria-controls="dropdown-best-seller" data-collapse-toggle="dropdown-best-seller">
                    <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Best Seller</span>
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m19 9-7 7-7-7" />
                    </svg>
                </button>
                <ul id="dropdown-best-seller" class="hidden py-2 space-y-2">
                    @forelse (\App\Models\Product::where('is_best_seller', true)->limit(5)->get() as $product)
                    <li>
                        <a href="{{ route('products.show', $product->slug ?? $product->id) }}"
                            class="pl-10 flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand group">{{
                            $product->name }}</a>
                    </li>
                    @empty
                    <li>
                        <p class="pl-10 px-2 py-1.5 text-body">No best sellers available</p>
                    </li>
                    @endforelse
                </ul>
            </li>
            <li>
                <button type="button"
                    class="flex items-center w-full justify-between px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group"
                    aria-controls="dropdown-category" data-collapse-toggle="dropdown-category">
                    <span class="flex-1 ms-3 text-left rtl:text-right whitespace-nowrap">Category</span>
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m19 9-7 7-7-7" />
                    </svg>
                </button>
                <ul id="dropdown-category" class="hidden py-2 space-y-2">
                    @forelse (\App\Models\Category::all() as $category)
                    <li>
                        <a href="{{ route('categories.show', $category->slug) }}"
                            class="pl-10 flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-fg-brand group">{{
                            $category->name }}</a>
                    </li>
                    @empty
                    <li>
                        <p class="pl-10 px-2 py-1.5 text-body">No categories available</p>
                    </li>
                    @endforelse
                </ul>
            </li>

            <li>
                <a href="{{ route('products.index') }}"
                    class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group">
                    <span class="flex-1 ms-3 whitespace-nowrap">Products</span>
                </a>
            </li>
            <li>
                <a href="{{ route('sale') }}"
                    class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group">
                    <span class="flex-1 ms-3 whitespace-nowrap">Sale</span>
                </a>
            </li>

            @auth
            <li>
                <hr class="h-px my-3 bg-neutral-quaternary border-0">
            </li>
            <li>
                <a href="{{ route('account') }}"
                    class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group">
                    <span class="flex-1 ms-3 whitespace-nowrap">Akun Saya</span>
                </a>
            </li>
            <li>
                <a href="{{ route('cart') }}"
                    class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group">
                    <span class="flex-1 ms-3 whitespace-nowrap">Keranjang</span>
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="flex items-center w-full px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group text-left">
                        <span class="flex-1 ms-3 whitespace-nowrap">Sign Out</span>
                    </button>
                </form>
            </li>
            @else
            <li>
                <hr class="h-px my-3 bg-neutral-quaternary border-0">
            </li>
            <li>
                <a href="{{ route('account') }}"
                    class="flex items-center px-2 py-1.5 text-body rounded-base hover:bg-neutral-tertiary hover:text-amber-700 group">
                    <span class="flex-1 ms-3 whitespace-nowrap">Login</span>
                </a>
            </li>
            @endauth
        </ul>
    </div>
</aside>