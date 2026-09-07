<div>
    <div class="text-center mb-8">
        <img src="{{ asset('img/yara-icon.png') }}" class="h-10 mx-auto mb-3" alt="Yara Logo">
        <h2 class="text-2xl font-cormorant font-semibold text-[#2b2019]">Register</h2>
    </div>

    <form class="space-y-4" wire:submit="register">
        <div>
            <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Nama Lengkap</label>
            <input wire:model="name" type="text" placeholder="Masukkan nama lengkap kamu"
                class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
            @error('name')
                <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Email</label>
            <input wire:model="email" type="email" placeholder="Masukkan email kamu"
                class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
            @error('email')
                <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Kata Sandi</label>
            <div class="relative" x-data="{ show: false }">
                <input wire:model="password" :type="show ? 'text' : 'password'" placeholder="Minimal 8 karakter"
                    class="w-full px-4 py-3 pr-11 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />

                <button type="button" @click="show = !show"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 cursor-pointer text-[#9d8f84] hover:text-[#4d3a2f] transition-colors">
                    <svg x-show="!show" class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="show" x-cloak class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                        <line x1="2" x2="22" y1="2" y2="22" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Konfirmasi Kata Sandi</label>
            <div class="relative" x-data="{ show: false }">
                <input wire:model="passwordConfirmation" :type="show ? 'text' : 'password'" placeholder="Ulangi kata sandi"
                    class="w-full px-4 py-3 pr-11 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />

                <button type="button" @click="show = !show"
                    class="absolute inset-y-0 right-0 flex items-center pr-3.5 cursor-pointer text-[#9d8f84] hover:text-[#4d3a2f] transition-colors">
                    <svg x-show="!show" class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                        <circle cx="12" cy="12" r="3" />
                    </svg>
                    <svg x-show="show" x-cloak class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.88 9.88a3 3 0 1 0 4.24 4.24" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61" />
                        <line x1="2" x2="22" y1="2" y2="22" />
                    </svg>
                </button>
            </div>
            @error('passwordConfirmation')
                <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" wire:loading.attr="disabled"
            class="cursor-pointer w-full py-3 bg-[#353330] text-white rounded-xl text-sm font-medium hover:bg-[#504e4a] transition disabled:opacity-70">
            <span wire:loading.remove wire:target="register">Buat Akun Baru</span>
            <span wire:loading wire:target="register">Memproses...</span>
        </button>
    </form>

    <p class="text-center text-sm text-[#9d8f84] mt-6">
        Sudah punya akun?
        <button wire:click="switchToLogin" class="cursor-pointer text-[#353330] hover:underline">
            Masuk di sini
        </button>
    </p>
</div>