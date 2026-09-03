<!-- Backdrop overlay (mobile only) -->
<div id="sidebar-backdrop" class="hidden fixed inset-0 z-30 bg-black/40 lg:hidden transition-opacity duration-300">
</div>

<aside id="top-bar-sidebar"
    class="fixed top-0 left-0 z-40 w-64 h-screen transition-transform -translate-x-full lg:hidden" aria-label="Sidebar">

    <div class="h-full px-3 py-4 overflow-y-auto scrollbar-hide bg-[#353330] border-e border-[#4d3a2f]">
        <a href="/" class="flex items-center ps-2.5 mb-5">
            <img src="{{ asset('img/yara-icon.png') }}" class="h-6 me-3" alt="Yara Logo" />
            <span class="self-center text-lg text-white font-semibold whitespace-nowrap">Yara Footwear</span>
        </a>

        <ul class="space-y-2 font-medium font-cormorant">
            <li>
                <a href="/"
                    class="flex items-center px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">
                    <span class="font-cormorant">Home</span>
                </a>
            </li>
            <li>
                <button type="button"
                    class="cursor-pointer flex items-center w-full justify-between px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group"
                    aria-controls="dropdown-best-seller" data-collapse-toggle="dropdown-best-seller">
                    <span class="flex-1 text-left rtl:text-right whitespace-nowrap">Best Seller</span>
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m19 9-7 7-7-7" />
                    </svg>
                </button>
                <ul id="dropdown-best-seller" class="hidden py-2 space-y-1">
                    @forelse (\App\Models\Product::where('is_best_seller', true)->limit(5)->get() as $product)
                    <li>
                        <a href="{{ route('products.show', $product->slug ?? $product->id) }}"
                            class="pl-8 flex items-center px-2 py-1.5 text-sm text-white/70 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">{{
                            $product->name }}</a>
                    </li>
                    @empty
                    <li>
                        <p class="pl-8 px-2 py-1.5 text-sm text-white/50">No best sellers available</p>
                    </li>
                    @endforelse
                </ul>
            </li>
            <li>
                <button type="button"
                    class="cursor-pointer flex items-center w-full justify-between px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group"
                    aria-controls="dropdown-category" data-collapse-toggle="dropdown-category">
                    <span class="flex-1 text-left rtl:text-right whitespace-nowrap">Category</span>
                    <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                        fill="none" viewBox="0 0 24 24">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="m19 9-7 7-7-7" />
                    </svg>
                </button>
                <ul id="dropdown-category" class="hidden py-2 space-y-1">
                    @forelse (\App\Models\Category::all() as $category)
                    <li>
                        <a href="{{ route('categories.show', $category->slug) }}"
                            class="pl-8 flex items-center px-2 py-1.5 text-sm text-white/70 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">{{
                            $category->name }}</a>
                    </li>
                    @empty
                    <li>
                        <p class="pl-8 px-2 py-1.5 text-sm text-white/50">No categories available</p>
                    </li>
                    @endforelse
                </ul>
            </li>

            <li>
                <a href="{{ route('products.index') }}"
                    class="flex items-center px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">
                    <span class="whitespace-nowrap">Products</span>
                </a>
            </li>
            <li>
                <a href="{{ route('sale') }}"
                    class="flex items-center px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">
                    <span class="whitespace-nowrap">Sale</span>
                </a>
            </li>

            @auth
            <li>
                <hr class="h-px my-3 border-0 bg-white/10">
            </li>
            <li>
                <a href="{{ route('account') }}"
                    class="flex items-center px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">
                    <span class="whitespace-nowrap">Akun Saya</span>
                </a>
            </li>
            <li>
                <a href="{{ route('cart') }}"
                    class="flex items-center px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">
                    <span class="whitespace-nowrap">Keranjang</span>
                </a>
            </li>
            <li>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="cursor-pointer flex items-center w-full px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-red-300 transition-colors group text-left">
                        <span class="whitespace-nowrap">Sign Out</span>
                    </button>
                </form>
            </li>
            @else
            <li>
                <hr class="h-px my-3 border-0 bg-white/10">
            </li>
            <li>
                <a href="{{ route('account') }}"
                    class="flex items-center px-2 py-1.5 text-white/80 rounded-lg hover:bg-white/10 hover:text-white transition-colors group">
                    <span class="whitespace-nowrap">Login</span>
                </a>
            </li>
            @endauth
        </ul>
    </div>
</aside>