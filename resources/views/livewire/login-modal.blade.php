<div>
    {{-- Login Modal --}}
    @if ($showLoginModal)
    <div class="fixed inset-0 z-999 flex items-end sm:items-center justify-center px-4">
        <div class="absolute inset-0 bg-black/50" wire:click="closeLogin"></div>
        <div class="relative bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md p-8" wire:click.stop>

            <button wire:click="closeLogin"
                class="cursor-pointer absolute top-4 right-4 text-[#9d8f84] hover:text-[#4d3a2f]">
                <i class="fa-solid fa-xmark fa-lg"></i>
            </button>

            <div class="text-center mb-8">
                <img src="{{ asset('img/yara-icon.png') }}" class="h-10 mx-auto mb-3" alt="Yara Logo">
                <h2 class="text-2xl font-cormorant font-semibold text-[#2b2019]">Masuk</h2>
                <p class="text-sm text-[#9d8f84] mt-1 font-bold">Selamat datang kembali</p>
            </div>

            <form wire:submit="login" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Email</label>
                    <input wire:model="loginEmail" type="email" placeholder="email@kamu.com"
                        class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-45" />
                    @error('loginEmail') <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Kata Sandi</label>
                    <input wire:model="loginPassword" type="password" placeholder="password"
                        class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-45" />
                    @error('loginPassword') <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled"
                    class="cursor-pointer w-full py-3 bg-[#c79375] text-white rounded-xl text-sm font-medium hover:bg-[#b57f62] transition disabled:opacity-70">
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading wire:target="login">Memproses...</span>
                </button>
            </form>

            <p class="text-center text-sm font-semibold text-[#9d8f84] mt-6">
                Belum punya akun?
                <button wire:click="switchToRegister" class="cursor-pointer font-semibold text-[#c79375] underline">
                    Daftar di sini
                </button>
            </p>
        </div>
    </div>
    @endif

    {{-- Register Modal --}}
    @if ($showRegisterModal)
    <div class="fixed inset-0 z-999 flex items-end sm:items-center justify-center px-4">
        <div class="absolute inset-0 bg-black/50" wire:click="closeRegister"></div>
        <div class="relative bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md p-8" wire:click.stop>

            <button wire:click="closeRegister"
                class="cursor-pointer absolute top-4 right-4 text-[#9d8f84] hover:text-[#4d3a2f]">
                <i class="fa-solid fa-xmark fa-lg"></i>
            </button>

            <div class="text-center mb-8">
                <img src="{{ asset('img/yara-icon.png') }}" class="h-10 mx-auto mb-3" alt="Yara Logo">
                <h2 class="text-2xl font-cormorant font-semibold text-[#2b2019]">Daftar</h2>
                <p class="text-sm text-[#9d8f84] mt-1 font-bold">Buat akun baru</p>
            </div>

            <form wire:submit="register" class="space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Nama Lengkap</label>
                    <input wire:model="registerName" type="text" placeholder="Masukkan nama lengkap kamu"
                        class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
                    @error('registerName') <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Email</label>
                    <input wire:model="registerEmail" type="email" placeholder="Masukkan email kamu"
                        class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
                    @error('registerEmail') <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Kata Sandi</label>
                    <input wire:model="registerPassword" type="password" placeholder="Minimal 8 karakter"
                        class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
                    @error('registerPassword') <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Konfirmasi Kata Sandi</label>
                    <input wire:model="registerPasswordConfirmation" type="password" placeholder="Ulangi kata sandi"
                        class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
                    @error('registerPasswordConfirmation') <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled"
                    class="cursor-pointer w-full py-3 bg-[#c79375] text-white rounded-xl text-sm font-medium hover:bg-[#b57f62] transition disabled:opacity-70">
                    <span wire:loading.remove wire:target="register">Buat Akun Baru</span>
                    <span wire:loading wire:target="register">Memproses...</span>
                </button>
            </form>

            <p class="text-center text-sm font-semibold text-[#9d8f84] mt-6">
                Sudah punya akun?
                <button wire:click="switchToLogin" class="cursor-pointer font-semibold text-[#c79375] hover:underline">
                    Login Di Sini
                </button>
            </p>
        </div>
    </div>
    @endif
</div>