import "./bootstrap";
import "flowbite";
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

document.addEventListener('livewire:navigated', () => {
    initPrelineComponents();
    
    if (window.Flowbite) {
        window.Flowbite.initDropdowns?.();
    }
});
document.addEventListener("livewire:updated", () => initPrelineComponents());
document.addEventListener("livewire:init", () => initPrelineComponents());

