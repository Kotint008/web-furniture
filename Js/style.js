document.addEventListener('DOMContentLoaded', function() {
    const tabs = document.querySelectorAll('.tab');
    const sections = document.querySelectorAll('.section');
    
    // Function to switch tabs
    function switchTab(targetTab) {
        tabs.forEach(t => t.classList.remove('active'));
        sections.forEach(sec => sec.classList.remove('active'));
        
        targetTab.classList.add('active');
        document.getElementById(targetTab.dataset.target).classList.add('active');
    }
    
    // Check URL for room parameter
    const urlParams = new URLSearchParams(window.location.search);
    const roomParam = urlParams.get('room');
    
    // If room parameter exists, activate Rooms tab by default
    if (roomParam) {
        const roomsTab = document.querySelector('.tab[data-target="rooms"]');
        if (roomsTab) {
            switchTab(roomsTab);
        }
    } else {
        // Default to first tab if no room parameter
        const defaultTab = document.querySelector('.tab.active') || tabs[0];
        if (defaultTab) {
            switchTab(defaultTab);
        }
    }
    
    // Tab click event listeners
    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            switchTab(tab);
        });
    });
});

// Enhanced Cart Management System
class CartManager {
  constructor() {
    this.initializeCart();
    this.setupEventListeners();
  }

  initializeCart() {
    // Initialize cart count on page load
    this.updateCartCount();
    
    // Add CSS for loading states
    this.injectStyles();
  }

  injectStyles() {
    const style = document.createElement('style');
    style.textContent = `
      .loading-state {
        position: relative;
        pointer-events: none;
      }
      .loading-state::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 20px;
        height: 20px;
        margin: -10px 0 0 -10px;
        border: 2px solid rgba(255,255,255,0.3);
        border-radius: 50%;
        border-top-color: #fff;
        animation: spin 1s ease-in-out infinite;
      }
      @keyframes spin {
        to { transform: rotate(360deg); }
      }
      .cart-error {
        animation: shake 0.5s;
        background-color: #ffebee !important;
      }
      @keyframes shake {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-5px); }
        40%, 80% { transform: translateX(5px); }
      }
    `;
    document.head.appendChild(style);
  }

  setupEventListeners() {
    // Add to cart buttons
    document.addEventListener('click', (e) => {
      if (e.target.closest('.add-to-cart')) {
        const button = e.target.closest('.add-to-cart');
        const productId = button.getAttribute('data-id');
        this.addToCart(productId, button);
      }
      
      // Cart page event listeners
      if (e.target.closest('.quantity-btn')) {
        this.handleQuantityChange(e.target.closest('.quantity-btn'));
      }
      
      if (e.target.closest('.remove-btn')) {
        this.removeItem(e.target.closest('.remove-btn'));
      }
    });
  }

  async addToCart(productId, button) {
    const originalContent = button.innerHTML;
    
    try {
      // Visual feedback
      button.classList.add('loading-state');
      button.disabled = true;
      
      // Attempt the request with retry logic
      const response = await this.retryableFetch('cart_handler.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&action=add`
      }, 2); // Retry up to 2 times
      
      const data = await response.json();
      
      if (!response.ok || !data.success) {
        throw new Error(data.message || 'Failed to add item to cart');
      }
      
      // Success state
      button.classList.remove('loading-state');
      button.innerHTML = '<i class="fas fa-check"></i> Added';
      button.classList.add('added');
      
      // Update cart count
      this.updateCartCount(data.itemCount);
      
      // Show success notification
      this.showToast('Item added to cart', 'success');
      
      // Revert button after delay
      setTimeout(() => {
        button.innerHTML = originalContent;
        button.classList.remove('added');
        button.disabled = false;
      }, 2000);
      
    } catch (error) {
      console.error('Cart Error:', error);
      button.classList.remove('loading-state');
      button.innerHTML = originalContent;
      button.disabled = false;
      
      // Visual error feedback
      button.classList.add('cart-error');
      setTimeout(() => button.classList.remove('cart-error'), 500);
      
      // Show appropriate error message
      const errorMessage = this.getUserFriendlyError(error);
      this.showToast(errorMessage, 'error');
      
      // Redirect to login if unauthorized
      if (error.message.includes('login') || error.message.includes('authenticated')) {
        setTimeout(() => {
          window.location.href = `login.php?redirect=${encodeURIComponent(window.location.href)}`;
        }, 1500);
      }
    }
  }

  async retryableFetch(url, options, retries = 2, delay = 1000) {
    try {
      const response = await fetch(url, options);
      
      // If not successful but not auth error, throw to trigger retry
      if (!response.ok && response.status !== 401 && response.status !== 403) {
        throw new Error(`HTTP error! status: ${response.status}`);
      }
      
      return response;
    } catch (error) {
      if (retries > 0) {
        await new Promise(res => setTimeout(res, delay));
        return this.retryableFetch(url, options, retries - 1, delay * 2);
      }
      throw error;
    }
  }

  getUserFriendlyError(error) {
    if (error.message.includes('network') || error.message.includes('NetworkError')) {
      return 'Network issue. Please check your connection and try again.';
    }
    if (error.message.includes('login') || error.message.includes('authenticated')) {
      return 'Please login to add items to your cart';
    }
    return error.message || 'Something went wrong. Please try again.';
  }

  async updateCartCount() {
    try {
      const response = await fetch('get_cart_count.php');
      const data = await response.json();
      
      if (data.success) {
        const count = data.itemCount || 0;
        document.querySelectorAll('.cart-count').forEach(el => {
          el.textContent = count;
          el.style.display = count > 0 ? 'inline-block' : 'none';
        });
      }
    } catch (error) {
      console.error('Error updating cart count:', error);
    }
  }

  showToast(message, type = 'success') {
    // Remove existing toasts
    document.querySelectorAll('.lux-toast').forEach(toast => toast.remove());
    
    const toast = document.createElement('div');
    toast.className = `lux-toast lux-toast-${type}`;
    toast.innerHTML = `
      <div class="lux-toast-icon">
        ${type === 'success' ? '<i class="fas fa-check-circle"></i>' : ''}
        ${type === 'error' ? '<i class="fas fa-exclamation-circle"></i>' : ''}
        ${type === 'warning' ? '<i class="fas fa-exclamation-triangle"></i>' : ''}
      </div>
      <div class="lux-toast-message">${message}</div>
      <button class="lux-toast-close"><i class="fas fa-times"></i></button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto-remove after delay
    const timer = setTimeout(() => {
      toast.classList.add('lux-toast-exit');
      setTimeout(() => toast.remove(), 300);
    }, 5000);
    
    // Manual close
    toast.querySelector('.lux-toast-close').addEventListener('click', () => {
      clearTimeout(timer);
      toast.classList.add('lux-toast-exit');
      setTimeout(() => toast.remove(), 300);
    });
    
    // Animate in
    setTimeout(() => toast.classList.add('lux-toast-enter'), 10);
  }

  // Cart page specific methods
  async handleQuantityChange(button) {
    const row = button.closest('.cart-item');
    const productId = row.getAttribute('data-product-id');
    const input = row.querySelector('input');
    let quantity = parseInt(input.value);
    
    if (button.classList.contains('minus')) {
      quantity = Math.max(1, quantity - 1);
    } else {
      const max = parseInt(input.getAttribute('max'));
      quantity = Math.min(max, quantity + 1);
      if (quantity === max) {
        this.showToast(`Maximum available quantity is ${max}`, 'warning');
      }
    }
    
    input.value = quantity;
    await this.updateCartItem(productId, quantity, row);
  }

  async updateCartItem(productId, quantity, row) {
    try {
      row.classList.add('loading-state');
      
      const response = await fetch('cart_handler.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}&action=update`
      });
      
      const data = await response.json();
      
      if (!data.success) {
        throw new Error(data.message || 'Failed to update quantity');
      }
      
      // Update UI
      const price = parseFloat(row.querySelector('.price').textContent.replace('$', ''));
      row.querySelector('.item-total').textContent = `$${(price * quantity).toFixed(2)}`;
      this.updateCartCount();
      this.updateCartTotals();
      
      this.showToast('Quantity updated', 'success');
      
    } catch (error) {
      console.error('Update Error:', error);
      this.showToast(this.getUserFriendlyError(error), 'error');
      // Revert to previous value
      input.value = previousQuantity;
    } finally {
      row.classList.remove('loading-state');
    }
  }

  async removeItem(button) {
    const row = button.closest('.cart-item');
    const productId = row.getAttribute('data-product-id');
    
    try {
      row.classList.add('loading-state');
      
      const response = await fetch('cart_handler.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&action=remove`
      });
      
      const data = await response.json();
      
      if (!data.success) {
        throw new Error(data.message || 'Failed to remove item');
      }
      
      // Animate removal
      row.style.opacity = '0';
      setTimeout(() => {
        row.remove();
        this.updateCartCount();
        this.updateCartTotals();
        
        if (document.querySelectorAll('.cart-item').length === 0) {
          location.reload(); // Show empty cart state
        }
      }, 300);
      
      this.showToast('Item removed from cart', 'success');
      
    } catch (error) {
      console.error('Remove Error:', error);
      row.classList.remove('loading-state');
      this.showToast(this.getUserFriendlyError(error), 'error');
    }
  }

  updateCartTotals() {
    let subtotal = 0;
    document.querySelectorAll('.cart-item').forEach(row => {
      const price = parseFloat(row.querySelector('.price').textContent.replace('$', ''));
      const quantity = parseInt(row.querySelector('input').value);
      subtotal += price * quantity;
    });
    
    const tax = subtotal * 0.1; // 10% tax
    const total = subtotal + tax;
    
    document.querySelector('.summary-row:nth-child(1) span:last-child').textContent = `$${subtotal.toFixed(2)}`;
    document.querySelector('.summary-row:nth-child(2) span:last-child').textContent = `$${tax.toFixed(2)}`;
    document.querySelector('.summary-row.total span:last-child').textContent = `$${total.toFixed(2)}`;
  }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
  window.cartManager = new CartManager();
});


// show_product_Content

        // Toggle wishlist button
        document.querySelectorAll('.wishlist-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                this.classList.toggle('active');
                this.innerHTML = this.classList.contains('active') ?
                    '<i class="fas fa-heart"></i>' : '<i class="far fa-heart"></i>';

                // Add animation
                if (this.classList.contains('active')) {
                    this.style.transform = 'scale(1.3)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1)';
                    }, 300);
                }

                // Send AJAX request to update wishlist
                updateWishlist(productId, this.classList.contains('active'));
            });
        });

        // Add to cart functionality
        document.querySelectorAll('.add-to-cart').forEach(btn => {
            btn.addEventListener('click', function () {
                const productId = this.getAttribute('data-id');
                this.innerHTML = '<i class="fas fa-check"></i> Added';

                // Send AJAX request to add to cart
                addToCart(productId);

                setTimeout(() => {
                    this.innerHTML = '<i class="fas fa-shopping-bag"></i> Add to Cart';
                }, 2000);
            });
        });

        // Quick view functionality
        document.querySelectorAll('.quick-view').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                const productId = this.getAttribute('data-id');
                loadQuickView(productId);
            });
        });

        // Sort products
        document.getElementById('sortProducts').addEventListener('change', function () {
            sortProducts(this.value);
        });

        // Smooth scroll for hero arrow
        document.querySelector('.scroll-down').addEventListener('click', function () {
            window.scrollTo({
                top: document.querySelector('.container').offsetTop,
                behavior: 'smooth'
            });
        });

        // Newsletter form submission
        document.getElementById('newsletterForm').addEventListener('submit', function (e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            subscribeNewsletter(email);
        });

        // AJAX functions
        function updateWishlist(productId, isAdding) {
            fetch('wishlist_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&action=${isAdding ? 'add' : 'remove'}`
            })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Error updating wishlist');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function addToCart(productId) {
            fetch('cart_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `product_id=${productId}&action=add`
            })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        alert(data.message || 'Error adding to cart');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function loadQuickView(productId) {
            fetch(`quick_view.php?product_id=${productId}`)
                .then(response => response.text())
                .then(html => {
                    const modal = document.getElementById('quickViewModal');
                    modal.innerHTML = html;
                    modal.style.display = 'block';

                    // Add close functionality
                    const closeBtn = document.createElement('button');
                    closeBtn.innerHTML = '&times;';
                    closeBtn.style.position = 'absolute';
                    closeBtn.style.top = '20px';
                    closeBtn.style.right = '20px';
                    closeBtn.style.fontSize = '2rem';
                    closeBtn.style.background = 'none';
                    closeBtn.style.border = 'none';
                    closeBtn.style.color = 'white';
                    closeBtn.style.cursor = 'pointer';
                    closeBtn.addEventListener('click', () => {
                        modal.style.display = 'none';
                    });
                    modal.appendChild(closeBtn);
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function sortProducts(sortBy) {
            fetch(`sort_products.php?sort_by=${sortBy}`)
                .then(response => response.json())
                .then(products => {
                    const container = document.getElementById('productsContainer');
                    container.innerHTML = '';

                    if (products.length === 0) {
                        container.innerHTML = '<div class="empty-state"><p>No products match your criteria.</p></div>';
                        return;
                    }

                    products.forEach(product => {
                        container.innerHTML += `
                        <div class="product-card" data-category="${product.category_name.toLowerCase()}">
                            ${product.stock_quantity < 5 ? '<div class="product-badge">Low Stock</div>' : ''}
                            <div class="product-media">
                                <img src="../${product.image_url}" alt="${product.name}" class="product-image">
                                <div class="product-hover">
                                    <button class="quick-view" data-id="${product.product_id}">
                                        Quick View
                                    </button>
                                </div>
                            </div>
                            <div class="product-info">
                                <div class="product-category">${product.category_name}</div>
                                <h3 class="product-name">${product.name}</h3>
                                <div class="product-price">
                                    <span class="current-price">$${product.price.toFixed(2)}</span>
                                </div>
                                <div class="product-description">
                                    ${product.description.substring(0, 100)}...
                                </div>
                                <div class="product-details">
                                    Room: ${product.room_types}<br>
                                    Stock: ${product.stock_quantity}
                                </div>
                                <div class="product-actions">
                                    <button class="wishlist-btn" data-id="${product.product_id}">
                                        <i class="far fa-heart"></i>
                                    </button>
                                    <button class="add-to-cart" data-id="${product.product_id}">
                                        <i class="fas fa-shopping-bag"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                    });

                    // Reattach event listeners to new elements
                    document.querySelectorAll('.wishlist-btn').forEach(btn => {
                        btn.addEventListener('click', function () {
                            const productId = this.getAttribute('data-id');
                            this.classList.toggle('active');
                            this.innerHTML = this.classList.contains('active') ?
                                '<i class="fas fa-heart"></i>' : '<i class="far fa-heart"></i>';
                            updateWishlist(productId, this.classList.contains('active'));
                        });
                    });

                    document.querySelectorAll('.add-to-cart').forEach(btn => {
                        btn.addEventListener('click', function () {
                            const productId = this.getAttribute('data-id');
                            this.innerHTML = '<i class="fas fa-check"></i> Added';
                            addToCart(productId);
                            setTimeout(() => {
                                this.innerHTML = '<i class="fas fa-shopping-bag"></i> Add to Cart';
                            }, 2000);
                        });
                    });

                    document.querySelectorAll('.quick-view').forEach(btn => {
                        btn.addEventListener('click', function (e) {
                            e.stopPropagation();
                            const productId = this.getAttribute('data-id');
                            loadQuickView(productId);
                        });
                    });
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        function subscribeNewsletter(email) {
            fetch('newsletter_handler.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `email=${encodeURIComponent(email)}`
            })
                .then(response => response.json())
                .then(data => {
                    alert(data.message || (data.success ? 'Thank you for subscribing!' : 'Subscription failed'));
                    if (data.success) {
                        document.getElementById('newsletterForm').reset();
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
        }

        //Show Product list
        // Sort products functionality
        document.getElementById('sortProducts').addEventListener('change', function () {
            const sortBy = this.value;
            sortProducts(sortBy);
        });

        function sortProducts(sortBy) {
            const productsContainer = document.getElementById('productsContainer');
            const productCards = Array.from(productsContainer.getElementsByClassName('product-card'));

            productCards.sort((a, b) => {
                // Get the relevant data from each product card
                const priceA = parseFloat(a.querySelector('.current-price').textContent.replace('$', ''));
                const priceB = parseFloat(b.querySelector('.current-price').textContent.replace('$', ''));
                const categoryA = a.querySelector('.product-category').textContent.toLowerCase();
                const categoryB = b.querySelector('.product-category').textContent.toLowerCase();
                const nameA = a.querySelector('.product-name').textContent;
                const nameB = b.querySelector('.product-name').textContent;

                switch (sortBy) {
                    case 'price-low':
                        return priceA - priceB;
                    case 'price-high':
                        return priceB - priceA;
                    case 'newest':
                        // Assuming newer products have higher IDs (as per your original query)
                        const idA = parseInt(a.querySelector('.quick-view').getAttribute('data-id'));
                        const idB = parseInt(b.querySelector('.quick-view').getAttribute('data-id'));
                        return idB - idA;
                    case 'category':
                        if (categoryA < categoryB) return -1;
                        if (categoryA > categoryB) return 1;
                        return 0;
                    case 'featured':
                    default:
                        // Featured could be based on some criteria like is_featured flag
                        // For now, we'll keep the original order (as loaded from server)
                        return 0;
                }
            });

            // Clear the container
            productsContainer.innerHTML = '';

            // Re-append sorted products
            productCards.forEach(card => {
                productsContainer.appendChild(card);
            });

            // Update the results count (in case any filtering was applied)
            document.querySelector('.results-count').textContent = `Showing ${productCards.length} products`;
        }

        ///Add to cart 

        

        