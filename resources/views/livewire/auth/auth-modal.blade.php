<div>
    {{-- Login Modal --}}
    {{-- @if($showLogin)
    <div class="fixed inset-0 z-999 flex items-end sm:items-center justify-center px-8">
        <div class="absolute inset-0 bg-black/50" wire:click="close"></div>
        <div class="relative bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md"
            wire:click.stop>

            <button wire:click="close"
                class="cursor-pointer absolute top-4 right-4 text-[#9d8f84] hover:text-[#4d3a2f] transition">
                <i class="fa-solid fa-xmark fa-lg"></i>
            </button>

            <div class="px-8 py-8">
                @livewire('auth.login', ['redirectTo' => $redirectTo], key('modal-login'))
            </div>

        </div>
    </div>
    @endif --}}

{{-- LOGIN MODAL --}}
@if ($showLogin)
<div class="fixed inset-0 z-50 flex items-center justify-center px-4">
    <div class="absolute inset-0 bg-black/40 " wire:click="close"></div>
    <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-md p-8">
        <button wire:click="close"
            class="cursor-pointer absolute top-4 right-4 text-[#9d8f84] hover:text-[#4d3a2f]">
            <i class="fa-solid fa-xmark fa-lg"></i>
        </button>
        @livewire('auth.login', ['redirectTo' => $redirectTo], key('login-' . $redirectTo))
    </div>
</div>
@endif

    {{-- Register Modal --}}
@if($showRegister)
<div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center px-4">
    <div class="absolute inset-0 bg-black/50 cursor-pointer" wire:click="close"></div>
    <div class="relative bg-white rounded-t-2xl sm:rounded-2xl shadow-xl w-full sm:max-w-md p-8"
        wire:click.stop>

        <button wire:click="close"
            class="cursor-pointer absolute top-4 right-4 text-[#9d8f84] hover:text-[#4d3a2f] transition">
            <i class="fa-solid fa-xmark fa-lg"></i>
        </button>

        @livewire('auth.register', ['redirectTo' => $redirectTo], key('modal-register'))

    </div>
</div>
@endif
</div>