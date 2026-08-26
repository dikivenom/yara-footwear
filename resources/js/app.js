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

document.addEventListener("livewire:navigated", () => initPrelineComponents());
document.addEventListener("livewire:updated", () => initPrelineComponents());
document.addEventListener("livewire:init", () => initPrelineComponents());

// ─── Local Cart (Guest) ───────────────────────────────────

const CART_KEY = "yara_cart";

window.getLocalCart = function () {
    try {
        return JSON.parse(localStorage.getItem(CART_KEY)) || {};
    } catch {
        return {};
    }
};

window.saveLocalCart = function (cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
};

window.getLocalCartCount = function () {
    const cart = window.getLocalCart();
    return Object.values(cart).reduce(
        (sum, item) => sum + (item.quantity || 0),
        0
    );
};

// ─── Livewire Events ──────────────────────────────────────

document.addEventListener("livewire:initialized", () => {

    // Initial count dari localStorage saat halaman load
    setTimeout(() => {
        const count = window.getLocalCartCount();
        if (count > 0) {
            Livewire.dispatch("local-cart-count-updated", { count });
        }
    }, 300);

    // Guest tambah ke cart → simpan di localStorage + update counter
    Livewire.on("add-to-local-cart", ({ item, quantity }) => {
        const cart = window.getLocalCart();
        const key  = "variant_" + item.variant_id;

        if (cart[key]) {
            cart[key].quantity = Math.min(cart[key].quantity + quantity, 99);
        } else {
            cart[key] = { ...item, quantity };
        }

        window.saveLocalCart(cart);

        const count = window.getLocalCartCount();

        setTimeout(() => {
            Livewire.dispatch("local-cart-count-updated", { count });
        }, 100);

        window.dispatchEvent(
            new CustomEvent("local-cart-updated", { detail: { count } })
        );
    });

    // Setelah login/register berhasil — sync cart ke DB lalu redirect
    Livewire.on("auth-login-success", async ({ redirectTo }) => {
        const cart  = window.getLocalCart();
        const items = Object.values(cart);

        if (items.length > 0) {
            try {
                await fetch("/cart/sync", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content,
                    },
                    body: JSON.stringify({ items }),
                });
            } catch (e) {
                console.error("[Cart] Sync error:", e);
            }
        }

        // Selalu hapus localStorage setelah login
        localStorage.removeItem(CART_KEY);
        window.dispatchEvent(
            new CustomEvent("local-cart-updated", { detail: { count: 0 } })
        );

        window.location.href = redirectTo;
    });

    // Logout — hapus localStorage
    Livewire.on("clear-local-cart", () => {
        localStorage.removeItem(CART_KEY);
        window.dispatchEvent(
            new CustomEvent("local-cart-updated", { detail: { count: 0 } })
        );
    });

});