import Alpine from 'alpinejs';

const notificationModal = document.querySelector('[data-notification-modal]');
const notificationToastContainer = document.querySelector('[data-notification-toast-container]');
const notificationToastTemplate = document.querySelector('[data-notification-toast-template]');
const notificationToastIsDefault = notificationToastContainer?.dataset.notificationToastDefault === 'true';
const notificationQueue = [];
let activeNotification = null;
let notificationReturnFocus = null;
let notificationPreviousOverflow = '';
let notificationSessionActive = false;
let cartStockSyncPromise = null;

const notificationLabels = {
    success: 'Berhasil',
    error: 'Terjadi Kesalahan',
    warning: 'Perhatian',
    confirmation: 'Konfirmasi',
};

function getNotificationFocusableElements(dialog) {
    if (!dialog) return [];

    return Array.from(dialog.querySelectorAll(
        'button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
    )).filter(element => (
        !element.hidden
        && !element.closest('[hidden]')
        && !element.classList.contains('hidden')
        && element.getAttribute('aria-hidden') !== 'true'
        && element.getClientRects().length > 0
    ));
}

function showNextNotification() {
    if (!notificationModal || activeNotification || notificationQueue.length === 0) {
        return;
    }

    activeNotification = notificationQueue.shift();

    const dialog = notificationModal.querySelector('[data-notification-dialog]');
    const title = notificationModal.querySelector('[data-notification-title]');
    const message = notificationModal.querySelector('[data-notification-message]');
    const acceptButton = notificationModal.querySelector('[data-notification-accept]');
    const cancelButton = notificationModal.querySelector('[data-notification-cancel]');

    if (!dialog || !title || !message || !acceptButton || !cancelButton) {
        console.error('Struktur HTML modal notifikasi belum lengkap.');
        const failedNotification = activeNotification;
        activeNotification = null;
        failedNotification.resolve(false);
        showNextNotification();
        return;
    }

    if (!notificationSessionActive) {
        notificationSessionActive = true;
        notificationReturnFocus = document.activeElement;
        notificationPreviousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
    }

    const isConfirmation = activeNotification.type === 'confirmation';
    title.textContent = activeNotification.title || notificationLabels[activeNotification.type];
    message.textContent = activeNotification.message;
    acceptButton.textContent = activeNotification.confirmText
        || (isConfirmation ? 'Ya, lanjutkan' : 'Mengerti');
    cancelButton.textContent = activeNotification.cancelText || 'Batal';
    cancelButton.classList.toggle('hidden', !isConfirmation);
    cancelButton.hidden = !isConfirmation;
    dialog.setAttribute('role', isConfirmation ? 'alertdialog' : 'dialog');
    dialog.setAttribute('aria-modal', 'true');

    notificationModal.querySelectorAll('[data-notification-icon]').forEach(icon => {
        icon.hidden = icon.dataset.notificationIcon !== activeNotification.type;
    });

    notificationModal.hidden = false;
    notificationModal.setAttribute('aria-hidden', 'false');
    window.requestAnimationFrame(() => {
        const focusable = getNotificationFocusableElements(dialog);
        (isConfirmation && cancelButton.hidden === false ? cancelButton : acceptButton).focus();
        if (focusable.length === 0) dialog.setAttribute('tabindex', '-1');
    });
}

function finishNotification(accepted) {
    if (!activeNotification || !notificationModal) return;

    const completedNotification = activeNotification;
    activeNotification = null;
    notificationModal.hidden = true;
    notificationModal.setAttribute('aria-hidden', 'true');
    completedNotification.resolve(accepted);

    if (notificationQueue.length > 0) {
        showNextNotification();
        return;
    }

    document.body.style.overflow = notificationPreviousOverflow;
    notificationSessionActive = false;

    if (notificationReturnFocus instanceof HTMLElement && notificationReturnFocus.isConnected) {
        notificationReturnFocus.focus();
    }
    notificationReturnFocus = null;
}

function queueNotification(type, message, options = {}) {
    const normalizedType = Object.hasOwn(notificationLabels, type) ? type : 'warning';

    if (!notificationModal) {
        console.error('Komponen modal notifikasi tidak ditemukan pada halaman ini.');
        return Promise.resolve(false);
    }

    return new Promise(resolve => {
        notificationQueue.push({
            type: normalizedType,
            message: String(message ?? ''),
            title: options.title,
            confirmText: options.confirmText,
            cancelText: options.cancelText,
            resolve,
        });
        showNextNotification();
    });
}

function showToastNotification(type, message, options = {}) {
    if (!notificationToastContainer || !notificationToastTemplate) {
        console.error('Komponen toast notifikasi tidak ditemukan pada halaman ini.');
        return Promise.resolve(false);
    }

    const normalizedType = Object.hasOwn(notificationLabels, type) ? type : 'warning';
    const toast = notificationToastTemplate.content.firstElementChild?.cloneNode(true);

    if (!(toast instanceof HTMLElement)) {
        console.error('Template toast notifikasi belum lengkap.');
        return Promise.resolve(false);
    }

    toast.dataset.notificationType = normalizedType;
    toast.setAttribute('role', normalizedType === 'error' ? 'alert' : 'status');
    toast.querySelector('[data-notification-toast-title]').textContent = (
        options.title || notificationLabels[normalizedType]
    );
    toast.querySelector('[data-notification-toast-message]').textContent = String(message ?? '');
    toast.querySelectorAll('[data-notification-toast-icon]').forEach(icon => {
        icon.hidden = icon.dataset.notificationToastIcon !== normalizedType;
    });

    const dismissToast = () => {
        if (toast.classList.contains('is-leaving')) return;

        toast.classList.add('is-leaving');
        window.setTimeout(() => toast.remove(), 180);
    };

    toast.querySelector('[data-notification-toast-dismiss]').addEventListener('click', dismissToast);
    notificationToastContainer.append(toast);
    window.setTimeout(dismissToast, 1200);

    return Promise.resolve(true);
}

window.LactonaModal = {
    notify(message, type = 'success', options = {}) {
        if (notificationToastContainer && (options.toast ?? notificationToastIsDefault)) {
            return showToastNotification(type, message, options);
        }

        return queueNotification(type, message, options);
    },
    toast(message, type = 'success', options = {}) {
        if (notificationToastContainer) {
            return showToastNotification(type, message, options);
        }

        return queueNotification(type, message, options);
    },
    confirm(message, options = {}) {
        return queueNotification('confirmation', message, options);
    },
};

if (notificationModal) {
    notificationModal.addEventListener('click', event => {
        if (event.target === notificationModal && activeNotification?.type !== 'confirmation') {
            finishNotification(true);
        }

        const target = event.target instanceof Element ? event.target : null;
        if (target?.closest('[data-notification-accept]')) finishNotification(true);
        if (target?.closest('[data-notification-cancel]')) finishNotification(false);
    });

    notificationModal.addEventListener('keydown', event => {
        const dialog = notificationModal.querySelector('[data-notification-dialog]');
        if (!dialog || !activeNotification) return;

        if (event.key === 'Escape') {
            event.stopPropagation();
            // Konfirmasi tindakan hanya dapat ditutup melalui tombol yang terlihat.
            if (activeNotification.type !== 'confirmation') finishNotification(true);
            return;
        }

        if (event.key !== 'Tab') return;

        const focusableElements = getNotificationFocusableElements(dialog);
        if (focusableElements.length === 0) {
            event.preventDefault();
            dialog.focus();
            return;
        }

        const firstElement = focusableElements[0];
        const lastElement = focusableElements[focusableElements.length - 1];

        if (event.shiftKey && (document.activeElement === firstElement || !dialog.contains(document.activeElement))) {
            event.preventDefault();
            lastElement.focus();
        } else if (!event.shiftKey && (document.activeElement === lastElement || !dialog.contains(document.activeElement))) {
            event.preventDefault();
            firstElement.focus();
        }
    });

    document.addEventListener('submit', event => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;

        if (form.dataset.notificationConfirmed === 'true') {
            delete form.dataset.notificationConfirmed;
            return;
        }

        event.preventDefault();
        if (form.dataset.notificationPending === 'true') return;

        form.dataset.notificationPending = 'true';
        const submitter = event.submitter;

        window.LactonaModal.confirm(form.dataset.confirm, {
            title: form.dataset.confirmTitle || 'Konfirmasi',
            confirmText: form.dataset.confirmLabel || 'Ya, lanjutkan',
        }).then(confirmed => {
            delete form.dataset.notificationPending;
            if (!confirmed) return;

            form.dataset.notificationConfirmed = 'true';
            if (submitter instanceof HTMLElement && submitter.form === form) {
                form.requestSubmit(submitter);
            } else {
                form.requestSubmit();
            }
        }).catch(error => {
            delete form.dataset.notificationPending;
            console.error('Gagal menampilkan konfirmasi formulir:', error);
        });
    }, true);

    let initialNotifications = [];
    try {
        const initialNotificationElement = document.querySelector('[data-notification-initial]');
        const parsedNotifications = JSON.parse(initialNotificationElement?.textContent || '[]');
        if (Array.isArray(parsedNotifications)) initialNotifications = parsedNotifications;
    } catch (error) {
        console.error('Data notifikasi awal tidak valid:', error);
    }

    initialNotifications.forEach(notification => {
        if (notification && typeof notification.message !== 'undefined') {
            window.LactonaModal.notify(notification.message, notification.type || 'success');
        }
    });
}

window.Alpine = Alpine;

Alpine.store('cart', {
    items: [],
    isOpen: false,
    openedFrom: null,
    previousBodyPaddingRight: null,
    pendingRemoval: null,
    removalTrigger: null,
    whatsappNumber: document.body?.dataset.whatsappNumber ?? '',
    productsUrl: document.body?.dataset.cartProductsUrl ?? '',
    destinationsUrl: document.body?.dataset.cartShippingDestinationsUrl ?? '',
    shippingOriginsUrl: document.body?.dataset.cartShippingOriginsUrl ?? '',
    shippingEstimateUrl: document.body?.dataset.cartShippingEstimateUrl ?? '',
    voucherUrl: document.body?.dataset.cartVoucherUrl ?? '',
    voucherCode: '',
    voucherApplied: null,
    voucherLoading: false,
    voucherMessage: '',
    voucherError: '',
    addProductsOpen: false,
    addableProducts: [],
    productsLoaded: false,
    productsLoading: false,
    productsError: '',
    productSearch: '',
    destinationQuery: '',
    destinationResults: [],
    selectedDestination: null,
    destinationLoading: false,
    destinationSearchError: '',
    destinationSearchSequence: 0,
    shippingOrigins: [],
    shippingOriginsLoaded: false,
    shippingOriginsLoading: false,
    shippingOriginsError: '',
    selectedShippingOriginId: '',
    shippingRates: [],
    selectedShippingRateKey: '',
    shippingQuoteToken: '',
    shippingLoading: false,
    shippingError: '',
    shippingEstimateSequence: 0,

    init() {
        try {
            const savedItems = JSON.parse(
                window.localStorage.getItem('lactona-cart') || '[]'
            );

            if (Array.isArray(savedItems)) {
                this.items = savedItems
                    .filter(item => (
                        item
                        && typeof item.key === 'string'
                        && typeof item.name === 'string'
                        && Number.isFinite(Number(item.unitPrice))
                        && Number.isFinite(Number(item.quantity))
                    ))
                    .map(item => ({
                        ...item,
                        unitPrice: Math.max(0, Math.round(Number(item.unitPrice))),
                        quantity: Math.max(1, Math.floor(Number(item.quantity))),
                        stock: Number.isInteger(Number(item.stock))
                            && item.stock !== null
                            && item.stock !== ''
                            ? Math.max(0, Math.floor(Number(item.stock)))
                            : null,
                        stockMessage: '',
                    }));
            }

        } catch {
            this.items = [];
        }
    },

    get totalProducts() {
        return this.items.length;
    },

    get totalQuantity() {
        return this.items.reduce((total, item) => total + item.quantity, 0);
    },

    isVoucherEligible(item) {
        const eligibleItems = this.voucherApplied?.eligible_items || [];

        return eligibleItems.some(eligible => (
            String(eligible.product_id) === String(item.productId)
            && String(eligible.sku_id) === String(item.skuId)
        ));
    },

    displayUnitPrice(item) {
        // Produk yang masuk target voucher kembali memakai harga SKU asli.
        // Diskon produk hanya ditampilkan untuk item di luar target voucher.
        return this.isVoucherEligible(item)
            ? Math.max(0, Math.round(Number(item.originalPrice) || 0))
            : Math.max(0, Math.round(Number(item.unitPrice) || 0));
    },

    hasProductDiscount(item) {
        return !this.isVoucherEligible(item)
            && Boolean(item.discount)
            && this.displayUnitPrice(item) < Number(item.originalPrice || 0);
    },

    get subtotal() {
        return this.items.reduce(
            (total, item) => total + (this.displayUnitPrice(item) * item.quantity),
            0
        );
    },

    get selectedShippingRate() {
        return this.shippingRates.find(rate => rate.key === this.selectedShippingRateKey) || null;
    },

    get voucherDiscountAmount() {
        return Math.max(0, Math.round(Number(this.voucherApplied?.discount_amount) || 0));
    },

    get estimatedTotal() {
        return Math.max(0, this.subtotal - this.voucherDiscountAmount)
            + (Number(this.selectedShippingRate?.cost) || 0);
    },

    clearVoucherPreview(message = '') {
        this.voucherApplied = null;
        this.voucherMessage = message;
        this.voucherError = '';
    },

    async applyVoucher() {
        const code = String(this.voucherCode || '').trim().toUpperCase();
        this.voucherCode = code;
        this.voucherMessage = '';
        this.voucherError = '';

        if (!code) {
            this.voucherApplied = null;
            this.voucherError = 'Masukkan kode voucher terlebih dahulu.';
            return;
        }
        if (!this.items.length) {
            this.voucherError = 'Tambahkan produk ke keranjang terlebih dahulu.';
            return;
        }
        if (!this.voucherUrl) {
            this.voucherError = 'Layanan voucher belum tersedia. Hubungi admin.';
            return;
        }

        this.voucherLoading = true;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        try {
            const response = await fetch(this.voucherUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    voucher_code: code,
                    items: this.items.map(item => ({
                        productId: Number(item.productId),
                        skuId: Number(item.skuId),
                        quantity: Number(item.quantity),
                    })),
                }),
            });
            const result = await response.json();
            if (!response.ok || result.success === false) {
                const firstError = Object.values(result.errors || {}).flat().find(Boolean);
                throw new Error(firstError || result.message || 'Kode voucher tidak dapat digunakan.');
            }
            const discountAmount = Math.max(0, Math.round(Number(result.discount_amount) || 0));
            if (discountAmount <= 0) {
                throw new Error(result.message || 'Voucher tidak memberikan potongan untuk produk di keranjang.');
            }
            this.voucherApplied = {
                code: String(result.voucher_code || code),
                promotion_name: String(result.promotion_name || 'Voucher'),
                eligible_subtotal: Number(result.eligible_subtotal) || 0,
                eligible_items: Array.isArray(result.eligible_items) ? result.eligible_items : [],
                discount_amount: discountAmount,
            };
            this.voucherCode = this.voucherApplied.code;
            this.voucherMessage = 'Voucher berhasil digunakan.';
        } catch (error) {
            this.voucherApplied = null;
            this.voucherError = error.message || 'Voucher gagal diterapkan. Coba lagi.';
        } finally {
            this.voucherLoading = false;
        }
    },

    removeVoucher() {
        this.voucherCode = '';
        this.voucherApplied = null;
        this.voucherMessage = 'Voucher dilepas dari keranjang.';
        this.voucherError = '';
    },

    open() {
        this.openedFrom = document.activeElement;

        if (!this.isOpen) {
            this.previousBodyPaddingRight = document.body.style.paddingRight;

            const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;

            if (scrollbarWidth > 0) {
                const currentPaddingRight = Number.parseFloat(
                    window.getComputedStyle(document.body).paddingRight
                ) || 0;

                document.body.style.paddingRight = (currentPaddingRight + scrollbarWidth) + 'px';
            }
        }

        this.isOpen = true;
        this.refreshCartStocks();
        this.loadShippingOrigins();

        window.requestAnimationFrame(() => {
            document.getElementById('cart-drawer-panel')?.focus();
        });
    },

    close() {
        if (this.isOpen) {
            document.body.style.paddingRight = this.previousBodyPaddingRight ?? '';
            this.previousBodyPaddingRight = null;
        }

        this.isOpen = false;

        if (this.openedFrom instanceof HTMLElement && this.openedFrom.isConnected) {
            this.openedFrom.focus();
        }
    },

    async refreshCartStocks() {
        if (!this.items.length || !this.productsUrl) {
            return false;
        }

        if (cartStockSyncPromise) {
            return cartStockSyncPromise;
        }

        const syncRequest = (async () => {
            const response = await fetch(this.productsUrl, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Stok produk belum dapat diperbarui.');
            }

            const products = await response.json();

            if (!Array.isArray(products)) {
                throw new Error('Format stok produk tidak valid.');
            }

            const stockBySkuId = new Map();

            products.forEach(product => {
                (Array.isArray(product.skus) ? product.skus : []).forEach(sku => {
                    stockBySkuId.set(
                        String(sku.id),
                        Math.max(0, Math.floor(Number(sku.stock) || 0))
                    );
                });
            });

            let quantityWasAdjusted = false;

            this.items = this.items.map(item => {
                const stock = stockBySkuId.get(String(item.skuId)) ?? 0;
                const quantity = stock > 0
                    ? Math.min(item.quantity, stock)
                    : item.quantity;
                const stockMessage = quantity < item.quantity
                    ? 'Stok tersedia hanya ' + stock + '. Jumlah keranjang disesuaikan menjadi ' + stock + ' unit.'
                    : stock === 0
                        ? 'Stok produk ini sedang habis. Silakan hapus dari keranjang.'
                        : '';

                quantityWasAdjusted ||= quantity < item.quantity;

                return {
                    ...item,
                    stock,
                    quantity,
                    stockMessage,
                };
            });

            if (quantityWasAdjusted) {
                this.invalidateShippingEstimate();
                this.clearVoucherPreview('Stok produk berubah. Terapkan ulang voucher untuk memperbarui diskon.');
            }

            this.persist();

            return true;
        })().catch(error => {
            console.error('Refresh cart stock error:', error);

            return false;
        });

        cartStockSyncPromise = syncRequest;

        try {
            return await syncRequest;
        } finally {
            if (cartStockSyncPromise === syncRequest) {
                cartStockSyncPromise = null;
            }
        }
    },

    add(product) {
        const variants = Array.isArray(product.variants) ? product.variants : [];
        const variantKey = variants
            .map(variant => String(variant.typeId) + '-' + String(variant.variantId))
            .sort()
            .join('|');
        const key = String(product.productId) + ':' + variantKey;
        const existingItem = this.items.find(item => item.key === key);
        const stock = Number(product.stock);

        if (!Number.isInteger(stock) || stock < 0) {
            if (existingItem) {
                existingItem.stockMessage = this.stockLimitMessage(existingItem.name, null);
                this.persist();
            }

            return false;
        }

        if (stock === 0) {
            if (existingItem) {
                existingItem.stock = stock;
                existingItem.stockMessage = this.stockLimitMessage(existingItem.name, stock);
                this.persist();
            }

            return false;
        }

        if (existingItem) {
            existingItem.stock = stock;

            if (existingItem.quantity >= stock) {
                existingItem.stockMessage = this.stockLimitMessage(existingItem.name, stock);
                this.persist();

                return false;
            }

            existingItem.quantity += 1;
            existingItem.stockMessage = '';
            existingItem.originalPrice = Math.max(
                0,
                Math.round(Number(product.originalPrice ?? product.unitPrice) || 0)
            );
            existingItem.unitPrice = Math.max(
                0,
                Math.round(Number(product.unitPrice) || 0)
            );
            existingItem.discount = product.discount && Number(product.discount.value) > 0
                ? {
                    promotion_name: String(product.discount.promotion_name || ''),
                    description: String(product.discount.description || ''),
                    type: String(product.discount.type || ''),
                    value: Number(product.discount.value) || 0,
                }
                : null;
            existingItem.skuId = product.skuId ? Number(product.skuId) : existingItem.skuId;
            existingItem.sku = String(product.sku || existingItem.sku || '');
        } else {
            this.items.push({
                key,
                productId: String(product.productId),
                name: String(product.name),
                image: String(product.image || ''),
                originalPrice: Math.max(
                    0,
                    Math.round(Number(product.originalPrice ?? product.unitPrice) || 0)
                ),
                unitPrice: Math.max(0, Math.round(Number(product.unitPrice) || 0)),
                discount: product.discount && Number(product.discount.value) > 0
                    ? {
                        promotion_name: String(product.discount.promotion_name || ''),
                        description: String(product.discount.description || ''),
                        type: String(product.discount.type || ''),
                        value: Number(product.discount.value) || 0,
                    }
                    : null,
                skuId: product.skuId ? Number(product.skuId) : null,
                sku: String(product.sku || ''),
                stock,
                stockMessage: '',
                variants: variants.map(variant => ({
                    typeId: Number(variant.typeId),
                    variantId: Number(variant.variantId),
                    typeName: String(variant.typeName),
                    name: String(variant.name),
                })),

                variantLabel: variants.map(variant =>
                    String(variant.typeName) + ': ' + String(variant.name)
                ).join(' / '),
                quantity: 1,
            });
        }

        this.invalidateShippingEstimate();
        this.clearVoucherPreview('Keranjang berubah. Terapkan ulang voucher untuk memperbarui diskon.');
        this.persist();
        this.showAddedToast(product.name);

        return true;
    },

    showAddedToast(productName) {
        window.requestAnimationFrame(() => {
            window.LactonaModal?.toast(
                String(productName || 'Produk') + ' berhasil ditambahkan ke keranjang.',
                'success',
                {
                    title: 'Produk berhasil ditambahkan',
                }
            );
        });
    },

    async updateQuantity(key, amount) {
        let item = this.items.find(cartItem => cartItem.key === key);

        if (!item) {
            return;
        }

        if (amount > 0 && cartStockSyncPromise) {
            await cartStockSyncPromise;
            item = this.items.find(cartItem => cartItem.key === key);
        }

        if (!item) {
            return;
        }

        if (amount > 0 && !Number.isInteger(item.stock)) {
            await this.refreshCartStocks();
            item = this.items.find(cartItem => cartItem.key === key);
        }

        if (!item) {
            return;
        }

        if (amount > 0 && (!Number.isInteger(item.stock) || item.stock <= 0)) {
            item.stockMessage = this.stockLimitMessage(item.name, item.stock);
            this.persist();

            return;
        }

        if (amount > 0 && item.quantity + amount > item.stock) {
            item.stockMessage = this.stockLimitMessage(item.name, item.stock);
            this.persist();

            return;
        }

        if (item.quantity + amount <= 0) {
            this.remove(key);

            return;
        }

        item.quantity += amount;
        item.stockMessage = '';
        this.invalidateShippingEstimate();
        this.clearVoucherPreview('Jumlah produk berubah. Terapkan ulang voucher.');
        this.persist();
    },

    stockLimitMessage(productName, stock) {
        const hasKnownStock = Number.isInteger(stock) && stock >= 0;
        const isOutOfStock = hasKnownStock && stock === 0;
        return !hasKnownStock
            ? 'Stok ' + String(productName || 'produk') + ' belum dapat diperiksa. Coba lagi sebentar.'
            : isOutOfStock
                ? 'Stok produk ini sedang habis. Silakan hapus dari keranjang.'
                : 'Stok tersedia hanya ' + stock + '. Jumlah tidak dapat melebihi stok tersebut.';
    },

    remove(key) {
        const item = this.items.find(cartItem => cartItem.key === key);

        if (!item) {
            return;
        }

        this.removalTrigger = document.activeElement;
        this.pendingRemoval = {
            key: item.key,
            name: item.name,
        };

        window.requestAnimationFrame(() => {
            document.getElementById('cart-removal-cancel')?.focus();
        });
    },

    toggleProductPicker() {
        this.addProductsOpen = !this.addProductsOpen;

        if (this.addProductsOpen && !this.productsLoaded) {
            this.loadAddableProducts();
        }
    },

    invalidateShippingEstimate() {
        this.shippingEstimateSequence += 1;
        this.shippingRates = [];
        this.selectedShippingRateKey = '';
        this.shippingQuoteToken = '';
        this.shippingLoading = false;
        this.shippingError = '';
    },

    async loadShippingOrigins() {
        if (this.shippingOriginsLoaded || this.shippingOriginsLoading) {
            return;
        }

        this.shippingOriginsLoading = true;
        this.shippingOriginsError = '';

        try {
            const response = await fetch(this.shippingOriginsUrl, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Daftar lokasi pengiriman belum dapat dimuat.');
            }

            this.shippingOrigins = Array.isArray(result.origins)
                ? result.origins
                : [];

            const selectedOriginIsAvailable = this.shippingOrigins.some(
                origin => String(origin.id) === String(this.selectedShippingOriginId)
            );

            if (!selectedOriginIsAvailable) {
                const defaultOrigin = this.shippingOrigins.find(origin => origin.is_default)
                    || this.shippingOrigins[0];

                this.selectedShippingOriginId = defaultOrigin
                    ? String(defaultOrigin.id)
                    : '';
            }

            this.shippingOriginsLoaded = true;
        } catch (error) {
            this.shippingOriginsError = error.message || 'Daftar lokasi pengiriman gagal dimuat.';
        } finally {
            this.shippingOriginsLoading = false;
        }
    },

    selectShippingOrigin(originId) {
        this.selectedShippingOriginId = String(originId || '');
        this.invalidateShippingEstimate();
    },

    async searchDestinations() {
        const query = this.destinationQuery.trim();
        const searchSequence = ++this.destinationSearchSequence;

        this.destinationSearchError = '';
        this.destinationResults = [];
        this.selectedDestination = null;
        this.invalidateShippingEstimate();

        if (query.length < 3) {
            this.destinationLoading = false;

            return;
        }

        this.destinationLoading = true;

        try {
            const url = new URL(this.destinationsUrl, window.location.origin);
            url.searchParams.set('query', query);

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Pencarian wilayah belum dapat dilakukan.');
            }

            if (searchSequence === this.destinationSearchSequence) {
                this.destinationResults = Array.isArray(result.destinations)
                    ? result.destinations
                    : [];
            }
        } catch (error) {
            if (searchSequence === this.destinationSearchSequence) {
                this.destinationSearchError = error.message || 'Pencarian wilayah gagal. Coba lagi.';
            }
        } finally {
            if (searchSequence === this.destinationSearchSequence) {
                this.destinationLoading = false;
            }
        }
    },

    selectDestination(destination) {
        this.selectedDestination = destination;
        this.destinationQuery = String(destination.label || '');
        this.destinationResults = [];
        this.destinationSearchError = '';
        this.invalidateShippingEstimate();
    },

    selectShippingRate(rate) {
        this.selectedShippingRateKey = String(rate.key || '');
        this.shippingError = '';
    },

    async estimateShipping() {
        if (!this.selectedShippingOriginId) {
            this.shippingError = 'Pilih lokasi asal pengiriman terlebih dahulu.';

            return;
        }

        if (!this.selectedDestination) {
            this.shippingError = 'Pilih wilayah tujuan dari hasil pencarian terlebih dahulu.';

            return;
        }

        if (this.items.length === 0) {
            this.shippingError = 'Tambahkan produk ke keranjang terlebih dahulu.';

            return;
        }

        this.invalidateShippingEstimate();
        const estimateSequence = ++this.shippingEstimateSequence;
        this.shippingLoading = true;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const response = await fetch(this.shippingEstimateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    origin_id: Number(this.selectedShippingOriginId),
                    destination_id: Number(this.selectedDestination.id),
                    destination_label: String(this.selectedDestination.label || ''),
                    items: this.items.map(item => ({
                        product_id: Number(item.productId),
                        sku_id: Number(item.skuId),
                        quantity: Number(item.quantity),
                    })),
                }),
            });
            const result = await response.json();

            if (estimateSequence !== this.shippingEstimateSequence) {
                return;
            }

            if (!response.ok) {
                const firstValidationError = Object.values(result.errors || {})
                    .flat()
                    .find(Boolean);

                throw new Error(firstValidationError || result.message || 'Estimasi ongkir gagal dihitung.');
            }

            this.shippingQuoteToken = String(result.quote_token || '');
            this.shippingRates = Array.isArray(result.rates)
                ? [...result.rates].sort((left, right) => Number(left.cost) - Number(right.cost))
                : [];

            if (this.shippingRates.length > 0) {
                this.selectedShippingRateKey = String(this.shippingRates[0].key || '');
            } else {
                this.shippingError = 'Tidak ada layanan ekspedisi yang tersedia untuk wilayah tersebut.';
            }
        } catch (error) {
            if (estimateSequence === this.shippingEstimateSequence) {
                this.invalidateShippingEstimate();
                this.shippingError = error.message || 'Estimasi ongkir gagal dihitung. Coba lagi.';
            }
        } finally {
            if (estimateSequence === this.shippingEstimateSequence) {
                this.shippingLoading = false;
            }
        }
    },

    async loadAddableProducts() {
        if (this.productsLoading || this.productsLoaded) {
            return;
        }

        this.productsLoading = true;
        this.productsError = '';

        try {
            const response = await fetch(this.productsUrl, {
                headers: {
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(
                    'Product list request failed (' + response.status + ').'
                );
            }

            const products = await response.json();

            if (!Array.isArray(products)) {
                throw new Error('Format daftar produk tidak valid.');
            }

            this.addableProducts = products.map(product => {
                const rawSkus = Array.isArray(product.skus)
                    ? product.skus
                    : [];

                // Normalisasi options SKU menjadi:
                // {
                //     "1": "10",
                //     "2": "20"
                // }
                // Key = variantTypeId, value = variantId.
                const skus = rawSkus.map(sku => {
                    let options = {};

                    if (Array.isArray(sku.options)) {
                        options = sku.options.reduce((result, option) => {
                            const typeId = option?.variantTypeId
                                ?? option?.variant_type_id;

                            const variantId = option?.variantId
                                ?? option?.product_variant_id
                                ?? option?.variant_id;

                            if (typeId != null && variantId != null) {
                                result[String(typeId)] = String(variantId);
                            }

                            return result;
                        }, {});
                    } else if (
                        sku.options
                        && typeof sku.options === 'object'
                    ) {
                        Object.entries(sku.options).forEach(([typeId, value]) => {
                            if (value != null) {
                                options[String(typeId)] = String(
                                    typeof value === 'object'
                                        ? (value.variantId ?? value.variant_id ?? '')
                                        : value
                                );
                            }
                        });
                    }

                    return {
                        ...sku,
                        options,
                    };
                });

                // Prioritaskan SKU yang stoknya tersedia.
                const inStockSkus = skus.filter(
                    sku => Number(sku.stock) > 0
                );

                const candidates = inStockSkus.length > 0
                    ? inStockSkus
                    : skus;

                // Pilih SKU termurah sebagai pilihan awal.
                const cheapestSku = [...candidates].sort(
                    (a, b) => Number(a.price) - Number(b.price)
                )[0];

                // Pilihan varian awal mengikuti SKU termurah.
                // Tidak perlu normalisasi ulang karena options sudah dinormalisasi.
                const selectedVariants = {
                    ...(cheapestSku?.options || {}),
                };

                return {
                    ...product,
                    variantTypes: Array.isArray(product.variantTypes)
                        ? product.variantTypes
                        : [],
                    skus,
                    selectedVariants,
                    variantError: '',
                };
            });

            this.productsLoaded = true;
        } catch (error) {
            console.error('Load addable products error:', error);

            this.productsError = error.message
                || 'Produk belum dapat dimuat. Coba lagi.';

            this.productsLoaded = false;
        } finally {
            this.productsLoading = false;
        }
    },

    get filteredAddableProducts() {
        const search = String(this.productSearch || '').trim().toLowerCase();
        const productsInCart = new Set(
            this.items.map(item => String(item.productId))
        );

        return this.addableProducts.filter(product => {
            const name = String(product.name || '').toLowerCase();

            return (
                !productsInCart.has(String(product.id))
                && (!search || name.includes(search))
            );
        });
    },

    priceForProduct(product) {
        const variantTypes = Array.isArray(product.variantTypes)
            ? product.variantTypes
            : [];

        const selectedSku = (product.skus || []).find(sku => {
            if (Number(sku.stock) <= 0) {
                return false;
            }

            return variantTypes.every(type => {
                const selectedVariantId =
                    product.selectedVariants?.[String(type.id)];

                const skuVariantId =
                    sku.options?.[String(type.id)];

                return (
                    selectedVariantId != null
                    && skuVariantId != null
                    && String(skuVariantId) === String(selectedVariantId)
                );
            });
        });

        if (!selectedSku) {
            return Math.max(
                0,
                Math.round(Number(product.price) || 0)
            );
        }

        // Harga diskon sudah dihitung server berdasarkan SKU dan ukuran.
        const isVoucherPromotion =
            selectedSku.discount?.promotion_type === 'voucher';

        const finalPrice = isVoucherPromotion
            ? selectedSku.price
            : (
                selectedSku.discountedPrice
                ?? selectedSku.price
            );

        return Math.max(
            0,
            Math.round(Number(finalPrice) || 0)
        );
    },

    quickAddProduct(product) {
        const variantTypes = Array.isArray(product.variantTypes)
            ? product.variantTypes
            : [];

        const selectedVariantsMap = product.selectedVariants || {};

        // Pastikan semua jenis varian sudah dipilih.
        const missingType = variantTypes.find(type => {
            const selectedVariantId =
                selectedVariantsMap[String(type.id)];

            return (
                selectedVariantId == null
                || selectedVariantId === ''
            );
        });

        if (missingType) {
            product.variantError =
                'Pilih ' + missingType.name + ' terlebih dahulu.';

            return;
        }

        // Cari SKU berdasarkan seluruh kombinasi varian.
        const selectedSku = (product.skus || []).find(sku => {
            return variantTypes.every(type => {
                const selectedVariantId =
                    selectedVariantsMap[String(type.id)];

                const skuVariantId =
                    sku.options?.[String(type.id)];

                return (
                    skuVariantId != null
                    && String(skuVariantId) === String(selectedVariantId)
                );
            });
        });

        if (!selectedSku) {
            product.variantError =
                'Kombinasi varian yang dipilih tidak tersedia.';

            return;
        }

        // Periksa stok SKU yang ditemukan.
        if (Number(selectedSku.stock) <= 0) {
            product.variantError =
                'Stok untuk kombinasi ini sedang habis.';

            return;
        }

        // Ambil detail varian berdasarkan ID yang dipilih.
        const selectedVariants = [];

        for (const type of variantTypes) {
            const selectedVariantId =
                selectedVariantsMap[String(type.id)];

            const variants = Array.isArray(type.variants)
                ? type.variants
                : [];

            const variant = variants.find(option => (
                String(option.id) === String(selectedVariantId)
            ));

            if (!variant) {
                product.variantError =
                    'Varian ' + type.name + ' tidak tersedia.';

                return;
            }

            selectedVariants.push({
                typeId: Number(type.id),
                variantId: Number(variant.id),
                typeName: String(type.name),
                name: String(variant.name),
                price: Number(selectedSku.price) || 0,
                image: variant.image || null,
            });
        }

        const imageVariant = selectedVariants.find(
            variant => variant.image
        );

        // Voucher tidak otomatis diterapkan saat menambahkan produk.
        // Harga katalog menggunakan diskon produk jika tersedia.
        const isVoucherPromotion =
            selectedSku.discount?.promotion_type === 'voucher';

        const unitPrice = isVoucherPromotion
            ? selectedSku.price
            : (
                selectedSku.discountedPrice
                ?? selectedSku.price
            );

        this.add({
            productId: product.id,
            name: product.name,
            image: imageVariant?.image || product.image,
            skuId: selectedSku.id,
            sku: selectedSku.sku,
            stock: Number(selectedSku.stock),
            originalPrice: Number(selectedSku.price) || 0,
            unitPrice: Number(unitPrice) || 0,
            discount: isVoucherPromotion
                ? null
                : (selectedSku.discount || null),
            variants: selectedVariants,
        });

        product.variantError = '';
    },

    confirmRemoval() {
        if (!this.pendingRemoval) {
            return;
        }

        const removedProductName = this.pendingRemoval.name;

        this.items = this.items.filter(item => item.key !== this.pendingRemoval.key);
        this.invalidateShippingEstimate();
        this.clearVoucherPreview('Produk dihapus. Terapkan ulang voucher.');
        this.persist();
        this.pendingRemoval = null;
        this.removalTrigger = null;

        window.requestAnimationFrame(() => {
            document.getElementById('cart-drawer-panel')?.focus();
            window.LactonaModal?.toast(
                String(removedProductName || 'Produk') + ' berhasil dihapus dari keranjang.',
                'success',
                { title: 'Produk dihapus' }
            );
        });
    },

    cancelRemoval() {
        const trigger = this.removalTrigger;

        this.pendingRemoval = null;
        this.removalTrigger = null;

        window.requestAnimationFrame(() => {
            if (trigger instanceof HTMLElement && trigger.isConnected) {
                trigger.focus();
            }
        });
    },

    handleEscape() {
        if (this.pendingRemoval) {
            this.cancelRemoval();

            return;
        }

        this.close();
    },

    formatPrice(value) {
        return new Intl.NumberFormat('id-ID').format(
            Math.round(Number(value) || 0)
        );
    },

    discountLabel(discount) {
        if (!discount) {
            return '';
        }

        if (discount.promotion_name) {
            return discount.promotion_name;
        }

        if (discount.type === 'percentage') {
            return 'Diskon ' + this.formatPrice(discount.value) + '%';
        }

        if (discount.type === 'fixed') {
            return 'Diskon Rp ' + this.formatPrice(discount.value);
        }

        return 'Promo';
    },

    persist() {
        try {
            window.localStorage.setItem('lactona-cart', JSON.stringify(this.items));
        } catch {
            // Keep the current cart usable for this page even if storage is unavailable.
        }
    },

    nextOrderNumber() {
        const storageKey = 'lactona-order-counter';

        try {
            const storedOrderNumber = Number(window.localStorage.getItem(storageKey));
            const nextOrderNumber = (
                Number.isFinite(storedOrderNumber) && storedOrderNumber > 0
                    ? Math.floor(storedOrderNumber)
                    : 0
            ) + 1;

            window.localStorage.setItem(storageKey, String(nextOrderNumber));

            return nextOrderNumber;
        } catch {
            return Date.now();
        }
    },

    
    async sendToWhatsapp(form) {
        if (this.items.length === 0 || !form.reportValidity()) {
            return;
        }

        if (String(this.voucherCode || '').trim() && this.voucherApplied?.code !== String(this.voucherCode).trim().toUpperCase()) {
            await window.LactonaModal.notify(
                'Terapkan atau hapus kode voucher sebelum melanjutkan ke WhatsApp.',
                'warning'
            );
            return;
        }

        if (!this.selectedShippingOriginId) {
            await window.LactonaModal.notify(
                'Pilih lokasi asal pengiriman terlebih dahulu.',
                'warning'
            );
            return;
        }

        let adminNumber = this.whatsappNumber.replace(/\D/g, '');

        if (adminNumber.startsWith('0')) {
            adminNumber = '62' + adminNumber.slice(1);
        }

        if (!adminNumber) {
            await window.LactonaModal.notify(
                'Nomor WhatsApp admin belum tersedia.',
                'error'
            );
            return;
        }

        const formData = new FormData(form);

        // Buka tab terlebih dahulu agar tidak diblokir browser.
        const whatsappWindow = window.open('about:blank', '_blank');

        if (!whatsappWindow) {
            await window.LactonaModal.notify(
                'Browser memblokir tab WhatsApp. Izinkan pop-up untuk situs ini, lalu coba kembali.',
                'warning'
            );
            return;
        }

        whatsappWindow.opener = null;

        const csrfToken = document.querySelector(
            'meta[name="csrf-token"]'
        )?.content || '';

        const payload = {
            name: String(formData.get('name') || '').trim(),
            phone: String(formData.get('phone') || '').trim(),
            address: String(formData.get('address') || '').trim(),
            voucher_code: this.voucherApplied?.code || null,
            items: this.items.map(item => ({
                productId: Number(item.productId),
                skuId: Number(item.skuId),
                quantity: Number(item.quantity),
                variants: (Array.isArray(item.variants) ? item.variants : [])
                    .reduce((result, variant) => {
                        result[variant.typeId] = variant.variantId;
                        return result;
                    }, {}),
            })),
            shipping_origin_id: this.selectedShippingOriginId
                ? Number(this.selectedShippingOriginId)
                : null,
            shipping_quote_token: this.selectedShippingRate
                ? this.shippingQuoteToken
                : null,
            shipping_rate_key: this.selectedShippingRate
                ? this.selectedShippingRateKey
                : null,
        };

        try {
            const response = await fetch(document.body.dataset.checkoutUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                const firstValidationError = Object.values(result.errors || {})
                    .flat()
                    .find(Boolean);

                throw new Error(
                    firstValidationError || result.message || 'Pesanan gagal disimpan. Silakan coba kembali.'
                );
            }

            const itemDetails = (result.items || []).map(item => (
                '- ' + item.product_name
                + (item.variant_label ? ' - ' + item.variant_label : '')
                + ' (x' + item.quantity + ') = Rp'
                + this.formatPrice(item.subtotal)
            )).join('\n');
            const shippingDetails = result.shipping_service
                ? result.shipping_courier + ' ' + result.shipping_service
                    + ' (Rp ' + this.formatPrice(result.shipping_cost) + ')'
                    + (result.shipping_etd ? ', estimasi ' + result.shipping_etd + ' hari' : '')
                : 'Belum dihitung, akan dikonfirmasi Admin melalui WhatsApp';

            const message = [
                'Halo Admin Lactona Mart, saya ingin memesan barang:',
                '',
                '*Nomor Pesanan:* #' + result.order_number,
                '*Nama:* ' + payload.name,
                '*Nomor WhatsApp:* ' + payload.phone,
                '*Alamat:* ' + payload.address,
                ...(result.shipping_origin_name
                    ? ['*Dikirim dari:* ' + result.shipping_origin_name
                        + (result.shipping_origin_destination
                            ? ' (' + result.shipping_origin_destination + ')'
                            : '')]
                    : []),
                '',
                '*Rincian Pesanan:*',
                itemDetails,
                '',
                ...(result.voucher_code || payload.voucher_code
                    ? ['*Kode Voucher:* ' + (result.voucher_code || payload.voucher_code),
                        '*Diskon Voucher:* Rp ' + this.formatPrice(result.voucher_discount_amount ?? this.voucherDiscountAmount)]
                    : []),
                '*Subtotal Produk:* Rp ' + this.formatPrice(result.subtotal_amount),
                ...(result.shipping_destination
                    ? ['*Wilayah Tujuan Ongkir:* ' + result.shipping_destination]
                    : []),
                '*Estimasi Ongkir:* ' + shippingDetails,
                '*Total Pembayaran: Rp ' + this.formatPrice(result.total_amount) + '*',
                '',
                'Mohon info selanjutnya untuk proses pembayaran. Terima kasih.',
            ].join('\n');

            const whatsappUrl = 'https://wa.me/' + adminNumber
                + '?text=' + encodeURIComponent(message);

            whatsappWindow.location.href = whatsappUrl;

        } catch (error) {
            whatsappWindow.close();

            console.error('Checkout error:', error);

            await window.LactonaModal.notify(
                error.message || 'Terjadi kesalahan saat menyimpan pesanan.',
                'error'
            );
        }
    },
});

Alpine.start();

document.addEventListener('DOMContentLoaded', function () {
    const sidebar = document.getElementById('admin-sidebar');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');

    if (sidebar && sidebarToggle && sidebarOverlay) {
        function setSidebarOpen(isOpen) {
            sidebar.classList.toggle('translate-x-0', isOpen);
            sidebar.classList.toggle('-translate-x-full', !isOpen);
            sidebarOverlay.hidden = !isOpen;
            sidebarOverlay.classList.toggle('hidden', !isOpen);
            sidebarToggle.setAttribute('aria-expanded', String(isOpen));
            sidebarToggle.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
        }

        sidebarToggle.addEventListener('click', function () {
            setSidebarOpen(sidebarToggle.getAttribute('aria-expanded') !== 'true');
        });

        sidebarOverlay.addEventListener('click', function () {
            setSidebarOpen(false);
        });
    }

    const form = document.querySelector('[data-product-wizard]');

    if (!form) {
        return;
    }

    const steps = Array.from(form.querySelectorAll('[data-product-step]'));
    const indicators = Array.from(form.querySelectorAll('[data-step-indicator]'));
    const progressLine = form.querySelector('[data-step-progress]');
    const nutritionToggle = form.querySelector('[name="nutrition_facts_enabled"]');
    const nutritionFields = form.querySelector('#nutrition-fields-wrapper');
    let activeStep = Number(form.dataset.startStep) || 1;

    function showStep(stepNumber) {
        activeStep = stepNumber;

        steps.forEach(function (step) {
            const isActive = Number(step.dataset.productStep) === activeStep;

            step.hidden = !isActive;
            step.classList.toggle('hidden', !isActive);
        });

        indicators.forEach(function (indicator) {
            const stepNumber = Number(indicator.dataset.stepIndicator);
            const isActive = stepNumber === activeStep;
            const isReached = stepNumber <= activeStep;
            const marker = indicator.querySelector('[data-step-marker]');

            indicator.setAttribute('aria-current', isActive ? 'step' : 'false');
            indicator.classList.toggle('text-brand-dark', isReached);
            indicator.classList.toggle('text-gray-500', !isReached);

            if (marker) {
                marker.classList.toggle('bg-brand-dark', isReached);
                marker.classList.toggle('text-white', isReached);
                marker.classList.toggle('bg-gray-100', !isReached);
                marker.classList.toggle('text-gray-600', !isReached);
            }
        });

        if (progressLine) {
            progressLine.classList.toggle('bg-gray-200', activeStep <= 1);
            progressLine.classList.toggle('bg-brand-dark', activeStep > 1);
        }
    }

    form.querySelectorAll('[data-step-next]').forEach(function (button) {
        button.addEventListener('click', function () {
            const currentPanel = steps.find(function (step) {
                return Number(step.dataset.productStep) === activeStep;
            });

            const invalidControl = Array.from(
                currentPanel.querySelectorAll('input, select, textarea')
            ).find(function (control) {
                return !control.disabled && !control.checkValidity();
            });

            if (invalidControl) {
                invalidControl.reportValidity();

                return;
            }

            showStep(activeStep + 1);
        });
    });

    form.querySelectorAll('[data-step-previous]').forEach(function (button) {
        button.addEventListener('click', function () {
            showStep(activeStep - 1);
        });
    });

    if (nutritionToggle && nutritionFields) {
        nutritionToggle.addEventListener('change', function () {
            nutritionFields.disabled = !nutritionToggle.checked;
            nutritionFields.classList.toggle('opacity-50', !nutritionToggle.checked);
        });
    }

    showStep(activeStep);
});
