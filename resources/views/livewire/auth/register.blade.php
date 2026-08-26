<div>
    <div class="text-center mb-8">
        <img src="{{ asset('img/yara-icon.png') }}" class="h-10 mx-auto mb-3" alt="Yara Logo">
        <h2 class="text-2xl font-cormorant font-semibold text-[#2b2019]">Daftar</h2>
        <p class="text-sm text-[#9d8f84] mt-1 font-bold">Buat akun baru</p>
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
            <input wire:model="password" type="password" placeholder="Minimal 8 karakter"
                class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
            @error('password')
                <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="block text-sm font-semibold text-[#4d3a2f] mb-1.5">Konfirmasi Kata Sandi</label>
            <input wire:model="passwordConfirmation" type="password" placeholder="Ulangi kata sandi"
                class="w-full px-4 py-3 border border-[#e5ddd6] rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-[#c79375] placeholder:opacity-30" />
            @error('passwordConfirmation')
                <p class="text-red-500 text-xs font-semibold mt-1">{{ $message }}</p>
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
            Masuk di sini
        </button>
    </p>
</div>