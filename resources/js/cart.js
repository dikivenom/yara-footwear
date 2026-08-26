const CART_KEY = 'yara_cart';

// ─── Getter & Setter ───────────────────────────────────────

export function getLocalCart() {
    try {
        return JSON.parse(localStorage.getItem(CART_KEY)) || {};
    } catch {
        return {};
    }
}

export function saveLocalCart(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
}

export function clearLocalCart() {
    localStorage.removeItem(CART_KEY);
}

export function getLocalCartCount() {
    return Object.values(getLocalCart())
        .reduce((sum, item) => sum + (item.quantity || 0), 0);
}

// ─── Item Management ───────────────────────────────────────

export function addToLocalCart(item, quantity) {
    const cart = getLocalCart();
    const key  = 'variant_' + item.variant_id;

    if (cart[key]) {
        cart[key].quantity = Math.min(cart[key].quantity + quantity, 99);
    } else {
        cart[key] = { ...item, quantity };
    }

    saveLocalCart(cart);
    dispatchCountUpdate();
}

export function removeFromLocalCart(variantId) {
    const cart = getLocalCart();
    delete cart['variant_' + variantId];
    saveLocalCart(cart);
    dispatchCountUpdate();
}

export function updateLocalCartQuantity(variantId, quantity) {
    const cart = getLocalCart();
    const key  = 'variant_' + variantId;

    if (quantity <= 0) {
        delete cart[key];
    } else if (cart[key]) {
        cart[key].quantity = Math.min(quantity, 99);
    }

    saveLocalCart(cart);
    dispatchCountUpdate();
}

// ─── Sync ke Database ──────────────────────────────────────

export async function syncCartToDatabase(csrfToken) {
    const items = Object.values(getLocalCart());

    if (items.length === 0) {
        clearLocalCart();
        dispatchCountUpdate();
        return { status: 'skip' };
    }

    try {
        const response = await fetch('/cart/sync', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({ items }),
        });

        const data = await response.json();

        if (response.ok) {
            clearLocalCart();
            dispatchCountUpdate();
        }

        return data;
    } catch (error) {
        console.error('[Cart] Sync error:', error);
        return { status: 'error' };
    }
}

// ─── Event Helper ──────────────────────────────────────────

export function dispatchCountUpdate() {
    window.dispatchEvent(new CustomEvent('local-cart-updated', {
        detail: { count: getLocalCartCount() }
    }));
}