<div x-data="{
        show: false,
        message: '',
        showLink: false,
        timer: null,
        open(detail) {
            this.message = detail.message ?? '';
            this.showLink = detail.showLink ?? false;
            this.show = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.show = false, 3500);
        }
    }"
    x-on:wishlist-toast.window="open($event.detail)"
    x-show="show" x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0 translate-y-2"
    x-transition:enter-end="opacity-100 translate-y-0"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    role="status" aria-live="polite"
    class="fixed bottom-5 right-5 z-[60] flex items-center gap-3 rounded-xl border border-[#ece5df] bg-white px-4 py-3 shadow-lg font-poppins">

    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#EB94B7] text-white">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor">
            <path d="M4.45067 13.9082L11.4033 20.4395C11.6428 20.6644 11.7625 20.7769 11.9037 20.8046C11.9673 20.8171 12.0327 20.8171 12.0963 20.8046C12.2375 20.7769 12.3572 20.6644 12.5967 20.4395L19.5493 13.9082C21.5055 12.0706 21.743 9.0466 20.0978 6.92607L19.7885 6.52734C17.8203 3.99058 13.8696 4.41601 12.4867 7.31365C12.2913 7.72296 11.7087 7.72296 11.5133 7.31365C10.1304 4.41601 6.17972 3.99058 4.21154 6.52735L3.90219 6.92607C2.25695 9.0466 2.4945 12.0706 4.45067 13.9082Z"/>
        </svg>
    </span>

    <p class="text-sm text-[#2b2019]" x-text="message"></p>

   <a x-show="showLink" href="{{ route('account', ['tab' => 'wishlist']) }}" wire:navigate
        class="text-sm font-semibold text-[#8a5c44] hover:underline whitespace-nowrap">
        Cek
    </a>

    <button type="button" x-on:click="show = false" aria-label="Tutup"
        class="text-[#9d8f84] hover:text-[#4d3a2f] cursor-pointer text-lg leading-none">&times;</button>
</div>