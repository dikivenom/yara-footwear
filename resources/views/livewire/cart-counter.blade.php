<div class="relative">
    <a href="{{ route('cart') }}"
        class="flex h-8 w-8 items-center justify-center text-white/80 hover:text-white transition-colors rounded-full">
        <i class="fa-solid fa-cart-shopping fa-lg"></i>
    </a>

    @if ($count > 0)
    <span
        class="absolute -top-1 -right-1 flex items-center justify-center min-w-4.5 h-4.5 px-1 text-2xs font-bold leading-none text-white bg-[#c79375] rounded-full border-2 border-[#3e2d23]">
        {{ $count > 99 ? '99+' : $count }}
    </span>
    @endif
</div>