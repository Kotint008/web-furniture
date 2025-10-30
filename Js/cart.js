document.addEventListener('DOMContentLoaded', function() {
    // Initialize cart count from localStorage
    updateCartCount();
    
    // Set up event listeners for all add-to-cart buttons
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.dataset.productId;
            const quantity = 1; // Default quantity, can be changed if you have quantity selectors
            
            addToCart(productId, quantity);
        });
    });
});

function addToCart(productId, quantity) {
    fetch('../Page/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.login_required) {
            window.location.href = `../Page/login.php?return_to=${encodeURIComponent(window.location.pathname)}`;
            return;
        }

        if (data.success) {
            // Update cart count in UI
            updateCartCount(data.count);
            
            // Show success message
            showToast('Product added to cart');
            
            // Add visual feedback
            const cartIcon = document.querySelector('.cart-link');
            cartIcon.classList.add('animate-bounce');
            setTimeout(() => {
                cartIcon.classList.remove('animate-bounce');
            }, 1000);
        } else {
            showToast(data.message || 'Failed to add to cart', 'error');
        }
    })
    .catch(error => {
        showToast('An error occurred while adding to cart', 'error');
        console.error('Error:', error);
    });
}

function updateCartCount(count = null) {
    if (count !== null) {
        localStorage.setItem('cart_count', count);
    } else {
        count = localStorage.getItem('cart_count') || 0;
    }
    
    document.querySelectorAll('.cart-count').forEach(element => {
        element.textContent = count;
    });
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}