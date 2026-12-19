import "./bootstrap";
import { initFlowbite } from "flowbite";
import "preline";

// ─── Preline Init ─────────────────────────────────────────

function initPrelineComponents() {
    if (
        window.HSStaticMethods &&
        typeof window.HSStaticMethods.autoInit === "function"
    ) {
        window.HSStaticMethods.autoInit();
    }
}

// Flowbite sudah init sendiri saat halaman pertama dimuat penuh.
// Init ulang hanya setelah wire:navigate, supaya elemen baru dapat dropdown-nya
// dan instance tidak ganda.
let firstNavigated = true;

document.addEventListener("livewire:navigated", () => {
    initPrelineComponents();

    if (firstNavigated) {
        firstNavigated = false;
        return;
    }

    initFlowbite();
});

document.addEventListener("livewire:updated", () => initPrelineComponents());
document.addEventListener("livewire:init", () => initPrelineComponents());