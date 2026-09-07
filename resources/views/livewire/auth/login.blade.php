<div>
    <div class="text-center mb-8">
        <img src="{{ asset('img/yara-icon.png') }}" class="h-10 mx-auto mb-3" alt="Yara Logo">

        @if (!str_contains($redirectTo, 'checkout'))
            <h2 class="text-2xl font-cormorant font-semibold text-[#2b2019]">
                Login
            </h2>
        @endif

        @if (str_contains($redirectTo, 'checkout'))
            <p class="text-sm font-poppins text-[#8a5c44] mt-4 font-medium">
                Silakan login untuk melanjutkan pembelian
            </p>
        @endif
    </div>

    <div class="space-y-4">
        <div>
            <label class="block text-sm text-[#4d3a2f] mb-1.5">Email</label>
            <input wire:model="email" type="email" placeholder="emailkamu@gmail.com"
                class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]" />
            @error('email')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm text-[#4d3a2f] mb-1.5">Kata Sandi</label>
            <input wire:model="password" type="password" placeholder="••••••••"
                class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375]" />
            @error('password')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>
        <button wire:click="login" wire:loading.attr="disabled"
            class="cursor-pointer w-full py-3 bg-[#353330] text-white rounded-xl text-sm font-medium hover:bg-[#504e4a] transition disabled:opacity-70">
            <span wire:loading.remove wire:target="login">Masuk</span>
            <span wire:loading wire:target="login">Memproses...</span>
        </button>
    </div>

    <p class="text-center text-sm text-[#9d8f84] mt-6">
        Belum punya akun?
        <button wire:click="switchToRegister" class="cursor-pointer text-[#353330] hover:underline">
            Daftar di sini
        </button>
    </p>
</div>
