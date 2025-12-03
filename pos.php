<?php
require_once 'config/config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Point of Sale - POS System</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&family=Noto+Sans+KR:wght@700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            brown: {
              light: '#8B6B4D',
              DEFAULT: '#361f10',
              dark: '#1a110b'
            }
          },
          fontFamily: {
            inter: ['Inter', 'sans-serif'],
            noto: ['Noto Sans KR', 'sans-serif']
          }
        }
      }
    }
  </script>
</head>
<body class="font-inter leading-relaxed bg-gray-50 min-h-screen">
  <!-- Navigation -->
  <nav class="bg-brown text-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex justify-between items-center h-16">
        <div class="flex items-center space-x-4">
          <img src="assets/img/logo.jpg" alt="Logo" class="h-12 w-auto">
          <span class="text-xl font-bold">POS System</span>
        </div>
        <div class="flex items-center space-x-6">
          <a href="dashboard.php" class="hover:text-brown-light transition-colors">
            <i class="fas fa-home mr-2"></i>Dashboard
          </a>
          <span class="text-brown-light"><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
          <a href="login.php" onclick="event.preventDefault(); logout()" class="hover:text-brown-light transition-colors">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
      <!-- Products Section -->
      <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
          <h2 class="text-2xl font-bold text-brown-dark mb-4">Available Products</h2>
          <div id="productsList" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="text-center text-brown-light">
              <i class="fas fa-spinner fa-spin text-4xl mb-2"></i>
              <p>Loading products...</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Cart Section -->
      <div class="lg:sticky lg:top-8 lg:h-[calc(100vh-100px)]">
        <div class="bg-white rounded-lg shadow-md p-6">
          <h2 class="text-2xl font-bold text-brown-dark mb-6">Order Cart</h2>
          
          <div id="cartItems" class="space-y-4 max-h-[calc(100vh-350px)] overflow-y-auto mb-6">
            <p class="text-center text-brown-light">Cart is empty</p>
          </div>
          
          <div class="border-t border-brown/20 pt-4">
            <div class="flex justify-between items-center mb-4">
              <span class="text-xl font-semibold text-brown">Subtotal:</span>
              <span id="subtotal" class="text-xl font-bold text-brown">₱0.00</span>
            </div>
            <div class="flex justify-between items-center mb-6">
              <span class="text-xl font-semibold text-brown">Total:</span>
              <span id="total" class="text-2xl font-bold text-brown">₱0.00</span>
            </div>
            <div class="flex gap-4">
              <button onclick="clearCart()" class="flex-1 bg-brown/20 text-brown font-semibold py-3 px-6 rounded-xl hover:bg-brown/30 transition-colors">
                Clear
              </button>
              <button onclick="checkout()" class="flex-1 bg-brown text-white font-semibold py-3 px-6 rounded-xl hover:bg-brown-dark transition-colors">
                Checkout
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    let products = [];
    let cart = [];

    async function loadProducts() {
      try {
        const response = await fetch('api.php?action=products_list');
        const data = await response.json();
        
        if (data.success) {
          products = data.products;
          renderProducts();
        }
      } catch (error) {
        console.error('Error loading products:', error);
      }
    }

    function renderProducts() {
      const container = document.getElementById('productsList');
      
      if (products.length === 0) {
        container.innerHTML = '<p class="text-brown-light col-span-2 text-center">No products available</p>';
        return;
      }

      container.innerHTML = products.map(product => `
        <div class="bg-gray-50 rounded-lg p-4 hover:shadow-lg transition-shadow">
          ${product.image_path ? `<img src="${product.image_path}" alt="${product.name}" class="w-full h-32 object-cover rounded-lg mb-2">` : '<div class="w-full h-32 bg-gray-200 rounded-lg mb-2 flex items-center justify-center"><i class="fas fa-image text-gray-400 text-3xl"></i></div>'}
          <h3 class="font-semibold text-brown-dark">${product.name}</h3>
          <p class="text-brown-light text-sm">₱${parseFloat(product.price).toFixed(2)}</p>
          <button onclick="addToCart(${product.id}, '${product.name.replace(/'/g, "\\'")}', ${product.price})" class="mt-2 w-full bg-brown text-white py-2 px-4 rounded-lg hover:bg-brown-dark transition-colors">
            Add to Cart
          </button>
        </div>
      `).join('');
    }

    function addToCart(productId, productName, price) {
      const existingItem = cart.find(item => item.product_id === productId);
      
      if (existingItem) {
        existingItem.quantity += 1;
      } else {
        cart.push({
          product_id: productId,
          name: productName,
          price: parseFloat(price),
          quantity: 1
        });
      }
      
      updateCartDisplay();
    }

    function removeFromCart(index) {
      cart.splice(index, 1);
      updateCartDisplay();
    }

    function updateQuantity(index, newQuantity) {
      if (newQuantity > 0) {
        cart[index].quantity = newQuantity;
      } else {
        removeFromCart(index);
      }
      updateCartDisplay();
    }

    function clearCart() {
      cart = [];
      updateCartDisplay();
    }

    function updateCartDisplay() {
      const container = document.getElementById('cartItems');
      const subtotalEl = document.getElementById('subtotal');
      const totalEl = document.getElementById('total');
      
      if (cart.length === 0) {
        container.innerHTML = '<p class="text-center text-brown-light">Cart is empty</p>';
        subtotalEl.textContent = '₱0.00';
        totalEl.textContent = '₱0.00';
        return;
      }
      
      container.innerHTML = cart.map((item, index) => {
        const itemTotal = item.price * item.quantity;
        return `
          <div class="flex justify-between items-center p-4 bg-brown/5 rounded-lg">
            <div>
              <h4 class="font-semibold text-brown">${item.name}</h4>
              <p class="text-sm text-brown-light">₱${item.price.toFixed(2)} × ${item.quantity}</p>
            </div>
            <div class="flex items-center gap-3">
              <span class="font-bold text-brown">₱${itemTotal.toFixed(2)}</span>
              <div class="flex items-center gap-2">
                <button onclick="updateQuantity(${index}, ${item.quantity - 1})" class="w-6 h-6 flex items-center justify-center bg-brown/10 text-brown rounded hover:bg-brown/20">-</button>
                <span class="w-8 text-center">${item.quantity}</span>
                <button onclick="updateQuantity(${index}, ${item.quantity + 1})" class="w-6 h-6 flex items-center justify-center bg-brown/10 text-brown rounded hover:bg-brown/20">+</button>
              </div>
              <button onclick="removeFromCart(${index})" class="text-red-500 hover:text-red-700">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </div>
        `;
      }).join('');
      
      const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
      subtotalEl.textContent = '₱' + subtotal.toFixed(2);
      totalEl.textContent = '₱' + subtotal.toFixed(2);
    }

    async function checkout() {
      if (cart.length === 0) {
        alert('Please add items to your cart before checking out.');
        return;
      }
      
      try {
        const response = await fetch('api.php?action=orders_create', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ action: 'orders_create', items: cart })
        });
        
        const data = await response.json();
        
        if (data.success) {
          alert('Order created successfully! Order Number: ' + data.order_number);
          clearCart();
        } else {
          alert('Error: ' + (data.message || 'Failed to create order'));
        }
      } catch (error) {
        console.error('Error during checkout:', error);
        alert('An error occurred. Please try again.');
      }
    }

    async function logout() {
      try {
        await fetch('api.php?action=logout');
        window.location.href = 'login.php';
      } catch (error) {
        window.location.href = 'login.php';
      }
    }

    // Load products on page load
    loadProducts();
  </script>
</body>
</html>

