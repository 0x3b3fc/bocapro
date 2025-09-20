import './bootstrap';
import Alpine from 'alpinejs';

// Alpine.js setup
window.Alpine = Alpine;

// Global Toast Notification System
window.showToast = function(message, type = 'success') {
    const notification = document.createElement('div');

    // Improved styling with better colors and animations
    const bgColor = type === 'success' ? 'bg-green-600' : 'bg-red-600';
    notification.className = `fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg z-50 text-white font-medium transform transition-all duration-300 ease-in-out translate-x-full ${bgColor}`;

    // Add icon based on type
    const icon = type === 'success'
        ? `<svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>`
        : `<svg class="w-5 h-5 inline mr-2" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>`;

    notification.innerHTML = icon + message;
    document.body.appendChild(notification);

    // Trigger slide-in animation
    setTimeout(() => {
        notification.classList.remove('translate-x-full');
    }, 100);

    // Auto-hide after 4 seconds with slide-out animation
    setTimeout(() => {
        notification.classList.add('translate-x-full');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, 4000);
};

// Global cart data for navigation
window.globalCartData = function() {
    return {
        totalItems: 0,

        init() {
            this.loadCartCount();

            // Listen for cart updates from other components
            window.addEventListener('cart-updated', (event) => {
                this.totalItems = event.detail.totalItems;
            });
        },

        loadCartCount() {
            fetch('/api/cart')
                .then(response => response.json())
                .then(data => {
                    this.totalItems = data.items ? data.items.reduce((total, item) => total + parseInt(item.quantity), 0) : 0;
                })
                .catch(error => console.error('Error loading cart count:', error));
        }
    }
};

// Shopping cart Alpine component
window.cartData = function() {
    return {
        items: [],
        isOpen: false,

        init() {
            this.loadCart();
        },

        loadCart() {
            fetch('/api/cart')
                .then(response => response.json())
                .then(data => {
                    this.items = data.items || [];

                    // Update global cart count
                    window.dispatchEvent(new CustomEvent('cart-updated', {
                        detail: {
                            items: this.items,
                            totalItems: this.totalItems
                        }
                    }));
                })
                .catch(error => console.error('Error loading cart:', error));
        },

        addToCart(productId, quantity = 1) {
            fetch('/api/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: quantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.loadCart();
                    this.showNotification('Product added to cart!');
                }
            })
            .catch(error => console.error('Error adding to cart:', error));
        },

        updateQuantity(itemId, quantity) {
            if (quantity <= 0) {
                this.removeItem(itemId);
                return;
            }

            fetch('/api/cart/update', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    item_id: itemId,
                    quantity: quantity
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.loadCart();
                }
            })
            .catch(error => console.error('Error updating cart:', error));
        },

        removeItem(itemId) {
            fetch(`/api/cart/remove/${itemId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.loadCart();
                    this.showNotification('Item removed from cart');
                }
            })
            .catch(error => console.error('Error removing item:', error));
        },

        get totalItems() {
            return this.items.reduce((total, item) => total + item.quantity, 0);
        },

        get subtotal() {
            return this.items.reduce((total, item) => total + (item.price * item.quantity), 0);
        },

        showNotification(message) {
            // Call the global notification system
            window.showToast(message, 'success');
        }
    }
};

// Product Show Page Alpine component
window.productShow = function(productId, productName) {
    return {
        quantity: 1,
        loading: false,

        addToCart() {
            this.loading = true;

            fetch('/api/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: parseInt(this.quantity)
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update global cart count
                    window.dispatchEvent(new CustomEvent('cart-updated', {
                        detail: {
                            totalItems: data.cart?.total_items || 0
                        }
                    }));

                    // Show success notification
                    this.showNotification('Product added to cart!', 'success');
                } else {
                    this.showNotification(data.message || 'Failed to add product to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error adding to cart:', error);
                this.showNotification('Error adding product to cart', 'error');
            })
            .finally(() => {
                this.loading = false;
            });
        },

        showNotification(message, type = 'success') {
            // Call the global notification system
            window.showToast(message, type);
        }
    }
};

// Product Card Alpine component
window.productCard = function(productId, productName) {
    return {
        loading: false,

        addToCart() {
            this.loading = true;

            fetch('/api/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    product_id: productId,
                    quantity: 1
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update global cart count
                    window.dispatchEvent(new CustomEvent('cart-updated', {
                        detail: {
                            totalItems: data.cart?.total_items || 0
                        }
                    }));

                    // Show success notification
                    this.showNotification(productName + ' added to cart!', 'success');
                } else {
                    this.showNotification(data.message || 'Failed to add product to cart', 'error');
                }
            })
            .catch(error => {
                console.error('Error adding to cart:', error);
                this.showNotification('Error adding product to cart', 'error');
            })
            .finally(() => {
                this.loading = false;
            });
        },

        showNotification(message, type = 'success') {
            // Call the global notification system
            window.showToast(message, type);
        }
    }
};

// Cart Manager Alpine component for cart page
window.cartManager = function(initialItems = []) {
    return {
        cartItems: initialItems,
        loading: false,
        promoCode: '',
        notification: {
            show: false,
            type: 'success',
            message: ''
        },

        async init() {
            // Load cart data from API
            await this.loadCartData();

            // Update global cart count when cart changes
            this.$watch('cartItems', () => {
                window.dispatchEvent(new CustomEvent('cart-updated', {
                    detail: {
                        items: this.cartItems,
                        totalItems: this.totalItems
                    }
                }));
            });
        },

        async loadCartData() {
            try {
                const response = await fetch('/api/cart');
                const data = await response.json();

                if (data.success) {
                    this.cartItems = data.items;
                }
            } catch (error) {
                console.error('Error loading cart data:', error);
            }
        },

        get totalItems() {
            return this.cartItems.reduce((total, item) => total + parseInt(item.quantity), 0);
        },

        get subtotal() {
            return this.cartItems.reduce((total, item) => {
                return total + (parseFloat(item.product.price) * parseInt(item.quantity));
            }, 0);
        },

        get tax() {
            return this.subtotal * 0.08;
        },

        get total() {
            return this.subtotal + this.tax;
        },

        async updateQuantity(itemId, newQuantity) {
            if (newQuantity < 1) return;

            this.loading = true;

            try {
                const formData = new FormData();
                formData.append('item_id', itemId);
                formData.append('quantity', newQuantity);
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
                formData.append('_method', 'PUT');

                const response = await fetch('/cart/update', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    // Update the specific item
                    const itemIndex = this.cartItems.findIndex(item => item.id === itemId);
                    if (itemIndex !== -1) {
                        this.cartItems[itemIndex].quantity = newQuantity;
                    }
                    this.showNotification('Cart updated successfully!', 'success');
                } else {
                    this.showNotification(data.message || 'Failed to update cart', 'error');
                }
            } catch (error) {
                console.error('Error updating cart:', error);
                this.showNotification('Error updating cart. Please try again.', 'error');
            } finally {
                this.loading = false;
            }
        },

        async removeItem(itemId) {
            if (!confirm('Are you sure you want to remove this item from your cart?')) return;

            this.loading = true;

            try {
                const formData = new FormData();
                formData.append('item_id', itemId);
                formData.append('_token', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
                formData.append('_method', 'DELETE');

                const response = await fetch('/cart/remove', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const data = await response.json();

                if (data.success) {
                    // Remove the item from the cart
                    this.cartItems = this.cartItems.filter(item => item.id !== itemId);
                    this.showNotification('Item removed from cart!', 'success');
                } else {
                    this.showNotification(data.message || 'Failed to remove item', 'error');
                }
            } catch (error) {
                console.error('Error removing item:', error);
                this.showNotification('Error removing item. Please try again.', 'error');
            } finally {
                this.loading = false;
            }
        },

        applyPromoCode() {
            if (!this.promoCode.trim()) return;

            // Placeholder for promo code functionality
            this.showNotification('Promo code functionality will be implemented soon!', 'error');
        },

        showNotification(message, type = 'success') {
            // Call the global notification system
            window.showToast(message, type);
        }
    }
};

// Product search Alpine component
window.productSearch = function() {
    return {
        query: '',
        results: [],
        loading: false,

        search() {
            if (this.query.length < 2) {
                this.results = [];
                return;
            }

            this.loading = true;

            fetch(`/api/products/search?q=${encodeURIComponent(this.query)}`)
                .then(response => response.json())
                .then(data => {
                    this.results = data.products || [];
                    this.loading = false;
                })
                .catch(error => {
                    console.error('Error searching products:', error);
                    this.loading = false;
                });
        }
    }
};

// Start Alpine
Alpine.start();
