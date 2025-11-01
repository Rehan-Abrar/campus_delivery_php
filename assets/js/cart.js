// Campus Delivery System - Cart Management
// Add/remove cart items and update totals dynamically

document.addEventListener('DOMContentLoaded', function() {
    
    // Update cart total
    function updateCartTotal() {
        let total = 0;
        const cartItems = document.querySelectorAll('.cart-item');
        
        cartItems.forEach(item => {
            const price = parseFloat(item.dataset.price);
            const quantity = parseInt(item.querySelector('.quantity-input').value);
            const subtotal = price * quantity;
            
            item.querySelector('.item-subtotal').textContent = '$' + subtotal.toFixed(2);
            total += subtotal;
        });
        
        document.querySelector('#cart-total').textContent = '$' + total.toFixed(2);
        // Update final total (including delivery fee). Delivery fee is $2.00 by default
        const deliveryFee = 2.00;
        const finalEl = document.querySelector('#cart-final-total');
        if (finalEl) {
            finalEl.textContent = '$' + (total + deliveryFee).toFixed(2);
        }
    }
    
    // Quantity change handlers
    const quantityInputs = document.querySelectorAll('.quantity-input');
    quantityInputs.forEach(input => {
        input.addEventListener('change', function() {
            if (this.value < 1) this.value = 1;
            updateCartTotal();
            updateCartItem(this.dataset.productId, this.value);
        });
    });
    
    // Increase quantity
    const increaseButtons = document.querySelectorAll('.btn-increase');
    increaseButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.closest('.cart-item').querySelector('.quantity-input');
            input.value = parseInt(input.value) + 1;
            input.dispatchEvent(new Event('change'));
        });
    });
    
    // Decrease quantity
    const decreaseButtons = document.querySelectorAll('.btn-decrease');
    decreaseButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const input = this.closest('.cart-item').querySelector('.quantity-input');
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
                input.dispatchEvent(new Event('change'));
            }
        });
    });
    
    // Remove item from cart
    const removeButtons = document.querySelectorAll('.btn-remove-item');
    removeButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            if (confirm('Remove this item from cart?')) {
                const productId = this.dataset.productId;
                removeFromCart(productId);
            }
        });
    });
    
    // Add to cart functionality
    const addToCartButtons = document.querySelectorAll('.btn-add-to-cart');
    addToCartButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const productName = this.dataset.productName;
            const productPrice = this.dataset.productPrice;
            const vendorId = this.dataset.vendorId;
            
            addToCart(productId, productName, productPrice, vendorId);
        });
    });
    
    // AJAX function to add item to cart
    function addToCart(productId, productName, productPrice, vendorId) {
        fetch('/campus_delivery_php/customer/add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&vendor_id=${vendorId}&quantity=1`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Added to cart successfully!', 'success');
                updateCartCount();
            } else {
                showToast(data.message || 'Failed to add to cart', 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred', 'danger');
        });
    }
    
    // AJAX function to update cart item
    function updateCartItem(productId, quantity) {
        fetch('/campus_delivery_php/customer/update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}&quantity=${quantity}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartCount();
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // AJAX function to remove from cart
    function removeFromCart(productId) {
        fetch('/campus_delivery_php/customer/remove_from_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `product_id=${productId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Update cart count in navbar
    function updateCartCount() {
        fetch('/campus_delivery_php/customer/get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.cart-count-badge');
            if (badge) {
                badge.textContent = data.count;
                if (data.count > 0) {
                    badge.style.display = 'inline-block';
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
    
    // Initial cart total calculation
    if (document.querySelector('#cart-total')) {
        updateCartTotal();
    }
    
});
 
