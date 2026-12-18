export function registerCartStore(Alpine) {
    Alpine.store('cart', {
        items: [],
        isOpen: false,
        initialized: false,
        checkingAvailability: false,
        availabilityChecked: false,
        availabilityNotice: '',
        // null | 'network' (offline, 5xx, 429) | 'session' (419) | 'invalid' (422)
        availabilityError: null,
        // The customer chose to continue although the pre-check failed. The server
        // re-validates products, options and prices when the order is created.
        availabilityUnverified: false,
        // Lines the server says can no longer be bought. They stay in the cart, marked,
        // until the customer explicitly confirms their removal.
        unavailableItems: [],
        _availabilityPromise: null,

        init() {
            if (this.initialized) return;

            try {
                const stored = JSON.parse(localStorage.getItem('bm_cart') || '[]');
                this.items = Array.isArray(stored) ? stored : [];
            } catch {
                this.items = [];
            }

            this.initialized = true;
            this.refreshAvailability();

            // Recheck an overnight cart when its tab becomes visible.
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) this.refreshAvailability();
            });
        },

        save() {
            localStorage.setItem('bm_cart', JSON.stringify(this.items));
        },

        async requestAvailability(productIds, items = []) {
            const response = await fetch('/api/cart/availability', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({
                    product_ids: productIds,
                    cart_items: items.map(item => ({
                        product_id: Number(item.product_id),
                        quantity: Number(item.quantity || 1),
                        options: item.options || [],
                        box_gels: (item.box_gels || []).map(gel => ({ id: gel.id })),
                    })),
                }),
            });

            if (!response.ok) {
                const error = new Error('Availability check failed');
                error.status = response.status;
                throw error;
            }

            return response.json();
        },

        availabilityErrorKind(error) {
            if (error?.status === 419) return 'session';
            if (error?.status === 422) return 'invalid';
            return 'network';
        },

        // Transient failures (offline, 5xx, 429) get two silent retries before the
        // customer sees anything. 419 and 422 never succeed by repeating the request.
        async requestAvailabilityWithRetry(productIds, items) {
            const delays = [800, 2000];

            for (let attempt = 0; ; attempt++) {
                try {
                    return await this.requestAvailability(productIds, items);
                } catch (error) {
                    if (this.availabilityErrorKind(error) !== 'network' || attempt >= delays.length) throw error;
                    await new Promise(resolve => setTimeout(resolve, delays[attempt]));
                }
            }
        },

        isUnavailable(itemId) {
            return this.unavailableItems.some(entry => entry.id === itemId);
        },

        // The customer has seen the list and confirmed: drop those lines, keep the rest.
        async confirmRemoveUnavailable() {
            const ids = new Set(this.unavailableItems.map(entry => entry.id));
            const names = [...new Set(this.unavailableItems.map(entry => entry.name).filter(Boolean))];
            this.items = this.items.filter(item => !ids.has(item.id));
            this.unavailableItems = [];
            this.save();
            const result = await this.refreshAvailability();
            if (result.ok && !result.removed) {
                this.availabilityNotice = this.items.length
                    ? 'Articles retirés du panier : ' + names.join(', ') + '. Vous pouvez continuer votre commande.'
                    : '';
            }
        },

        // Explicit "continue anyway" for transient failures only.
        proceedUnverified() {
            if (this.availabilityError !== 'network') return false;
            this.availabilityUnverified = true;
            this.availabilityChecked = true;
            this.availabilityNotice = '';
            return true;
        },

        async refreshAvailability() {
            if (this._availabilityPromise) return this._availabilityPromise;
            if (!this.items.length) {
                this.availabilityChecked = true;
                return { ok: true, removed: false };
            }

            this.checkingAvailability = true;
            this.availabilityChecked = false;
            this._availabilityPromise = (async () => {
                try {
                    const snapshot = this.items.filter(item => Number.isInteger(Number(item.product_id)) && Number(item.product_id) > 0);
                    const ids = [...new Set(snapshot.map(item => Number(item.product_id)))];
                    const data = await this.requestAvailabilityWithRetry(ids, snapshot);
                    if (this.availabilityError) this.availabilityNotice = '';
                    this.availabilityError = null;
                    this.availabilityUnverified = false;
                    const prices = new Map(snapshot.map((item, index) => [item.id, data.cart_prices?.[index]]));
                    const invalidBoxes = new Set((data.invalid_box_indexes || []).map(index => snapshot[index]?.id));
                    const reasons = new Map((data.unavailable || []).map(entry => [entry.index, entry.reason]));
                    const unavailable = [];

                    this.items.forEach(item => {
                        const index = snapshot.findIndex(entry => entry.id === item.id);
                        const id = Number(item.product_id);
                        const reason = index === -1 || !Number.isInteger(id) || id < 1
                            ? 'product_off'
                            : (invalidBoxes.has(item.id) ? 'box_changed' : reasons.get(index));
                        if (reason) unavailable.push({
                            id: item.id,
                            name: item.name,
                            url: item.url,
                            image: item.image,
                            options: (item.options || []).map(option => option.display).filter(Boolean).join(', '),
                            reason,
                        });
                    });

                    this.unavailableItems = unavailable;
                    const removed = unavailable;
                    if (removed.length) this.availabilityNotice = '';

                    let changed = false;
                    const updated = this.items.map(item => {
                        const price = prices.get(item.id);
                        const gels = data.box_gels?.[snapshot.findIndex(entry => entry.id === item.id)];
                        const gelsChanged = gels && JSON.stringify(gels) !== JSON.stringify(item.box_gels);
                        if (price == null || (Number(price) === Number(item.unit_price) && !gelsChanged)) return item;
                        changed = true;
                        return { ...item, unit_price: Number(price), ...(gels ? {box_gels: gels} : {}) };
                    });

                    if (changed) {
                        this.items = updated;
                        this.save();
                        if (!removed.length) this.availabilityNotice = data.prices_message;
                    }

                    // Checkout stays closed while the customer has not confirmed what is removed.
                    this.availabilityChecked = removed.length === 0;
                    return { ok: true, removed: removed.length > 0, changed };
                } catch (error) {
                    const kind = this.availabilityErrorKind(error);
                    this.availabilityError = kind;
                    this.availabilityNotice = 'Impossible de vérifier la disponibilité du panier.';
                    // A customer who already chose to continue is not blocked again by a
                    // transient failure, but a cart the server rejects can never be unverified.
                    if (kind !== 'network') this.availabilityUnverified = false;
                    this.availabilityChecked = this.availabilityUnverified;
                    return { ok: false, removed: false, unverified: this.availabilityUnverified };
                } finally {
                    this.checkingAvailability = false;
                    this._availabilityPromise = null;
                }
            })();

            return this._availabilityPromise;
        },

        get buyableItems() {
            return this.items.filter(item => !this.isUnavailable(item.id));
        },

        get count() {
            return this.buyableItems.reduce((total, item) => total + Number(item.quantity || 1), 0);
        },

        get totalPrice() {
            return this.buyableItems.reduce((total, item) => total + Number(item.unit_price || 0) * Number(item.quantity || 1), 0);
        },

        async addItem(product, selections = {}, quantity = 1, gels = []) {
            const options = Object.values(selections).filter(Boolean).sort((a, b) => String(a.id).localeCompare(String(b.id)));
            let unitPrice;
            let boxGels = [];

            try {
                const data = await this.requestAvailability([Number(product.id)], [{
                    product_id: product.id, quantity, options, box_gels: gels,
                }]);
                if (!(data.available_ids || []).map(Number).includes(Number(product.id))) {
                    this.availabilityNotice = 'Ce produit est temporairement indisponible.';
                    this.isOpen = true;
                    return false;
                }
                if ((data.unavailable || []).some(entry => entry.index === 0)) {
                    this.availabilityNotice = 'Cette option n’est plus disponible. Choisissez-en une autre.';
                    this.isOpen = true;
                    return false;
                }
                if ((data.invalid_box_indexes || []).includes(0)) {
                    this.availabilityNotice = data.box_message;
                    this.isOpen = true;
                    return false;
                }
                boxGels = data.box_gels?.[0] || [];
                if (data.cart_prices?.[0] == null) throw new Error('Price check failed');
                unitPrice = Number(data.cart_prices[0]);
            } catch {
                this.availabilityNotice = 'Impossible de vérifier la disponibilité du produit. Réessayez.';
                this.isOpen = true;
                return false;
            }

            const signature = options.map(option => `${option.id}:${option.key}`).join('|');
            const gelSignature = boxGels.length ? `|gels:${boxGels.map(gel => gel.id).join(',')}` : '';
            const itemId = `${product.id}|${signature || 'default'}${gelSignature}`;
            const existing = this.items.find(item => item.id === itemId);
            if (existing) {
                existing.unit_price = unitPrice;
                existing.quantity += Number(quantity || 1);
            } else {
                this.items.push({
                    id: itemId,
                    product_id: product.id,
                    name: product.name,
                    url: product.url,
                    image: product.image,
                    unit_price: unitPrice,
                    options,
                    ...(boxGels.length ? {box_gels: boxGels} : {}),
                    quantity: Number(quantity || 1),
                });
            }

            this.availabilityNotice = '';
            this.availabilityChecked = true;
            this.save();
            this.isOpen = true;
            return true;
        },

        removeItem(itemId) {
            const hadUnavailable = this.unavailableItems.length > 0;
            this.items = this.items.filter(item => item.id !== itemId);
            this.unavailableItems = this.unavailableItems.filter(entry => entry.id !== itemId);
            this.save();
            // Removing the last unavailable line by hand reopens checkout.
            if (hadUnavailable && !this.unavailableItems.length) this.refreshAvailability();
        },

        updateQuantity(itemId, quantity) {
            const nextQuantity = Number(quantity);
            if (nextQuantity <= 0) return this.removeItem(itemId);
            const item = this.items.find(item => item.id === itemId);
            if (item) {
                item.quantity = nextQuantity;
                this.save();
            }
        },

        clearCart() {
            this.items = [];
            this.availabilityError = null;
            this.availabilityUnverified = false;
            this.unavailableItems = [];
            this.availabilityNotice = '';
            this.availabilityChecked = true;
            this.save();
        },

        toggle() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) this.refreshAvailability();
        },

        close() {
            this.isOpen = false;
        },
    });

    Alpine.store('cart').init();
}
