<?php
require_once 'config/config.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Products - POS System</title>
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
          <a href="pos.php" class="hover:text-brown-light transition-colors">
            <i class="fas fa-cash-register mr-2"></i>POS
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
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-3xl font-bold text-brown-dark">Products Management</h1>
      <button onclick="openAddProductModal()" class="bg-brown text-white px-6 py-3 rounded-lg hover:bg-brown-dark transition-colors">
        <i class="fas fa-plus mr-2"></i>Add Product
      </button>
    </div>

    <div id="productsList" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
      <div class="text-center text-brown-light col-span-full">
        <i class="fas fa-spinner fa-spin text-4xl mb-2"></i>
        <p>Loading products...</p>
      </div>
    </div>
  </div>

  <!-- Add Product Modal -->
  <div id="addProductModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
      <h2 class="text-2xl font-bold text-brown-dark mb-6">Add New Product</h2>
      
      <form id="addProductForm" enctype="multipart/form-data">
        <div class="space-y-4">
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Product Name</label>
            <input type="text" name="name" required class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
          
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Price (PHP)</label>
            <input type="number" name="price" step="0.01" min="0" required class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
          
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Product Image</label>
            <input type="file" name="image" accept="image/*" class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
        </div>
        
        <div id="errorMessage" class="hidden mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"></div>
        
        <div class="flex gap-4 mt-6">
          <button type="button" onclick="closeAddProductModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 px-4 rounded-lg hover:bg-gray-300 transition-colors">
            Cancel
          </button>
          <button type="submit" class="flex-1 bg-brown text-white py-2 px-4 rounded-lg hover:bg-brown-dark transition-colors">
            Add Product
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    let products = [];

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
        container.innerHTML = '<p class="text-brown-light col-span-full text-center">No products available. Add your first product!</p>';
        return;
      }

      container.innerHTML = products.map(product => `
        <div class="bg-white rounded-lg shadow-md p-6">
          ${product.image_path ? `<img src="${product.image_path}" alt="${product.name}" class="w-full h-48 object-cover rounded-lg mb-4">` : '<div class="w-full h-48 bg-gray-200 rounded-lg mb-4 flex items-center justify-center"><i class="fas fa-image text-gray-400 text-4xl"></i></div>'}
          <h3 class="text-xl font-semibold text-brown-dark mb-2">${product.name}</h3>
          <p class="text-brown-light mb-2">₱${parseFloat(product.price).toFixed(2)}</p>
          <p class="text-sm text-brown-light mb-2">Added by: ${product.added_by_name || product.added_by}</p>
          <p class="text-sm text-brown-light mb-4">${new Date(product.date_added).toLocaleDateString()}</p>
          <button onclick="deleteProduct(${product.id})" class="w-full bg-red-500 text-white py-2 px-4 rounded-lg hover:bg-red-600 transition-colors">
            <i class="fas fa-trash mr-2"></i>Delete
          </button>
        </div>
      `).join('');
    }

    function openAddProductModal() {
      document.getElementById('addProductModal').classList.remove('hidden');
      document.getElementById('addProductForm').reset();
      document.getElementById('errorMessage').classList.add('hidden');
    }

    function closeAddProductModal() {
      document.getElementById('addProductModal').classList.add('hidden');
    }

    document.getElementById('addProductForm').addEventListener('submit', async function(e) {
      e.preventDefault();
      
      const formData = new FormData(this);
      const errorDiv = document.getElementById('errorMessage');
      const submitBtn = this.querySelector('button[type="submit"]');
      
      errorDiv.classList.add('hidden');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Adding...';
      
      try {
        const response = await fetch('api.php?action=products_create', {
          method: 'POST',
          body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
          closeAddProductModal();
          loadProducts();
        } else {
          errorDiv.textContent = data.message || 'Failed to add product';
          errorDiv.classList.remove('hidden');
        }
      } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Add Product';
      }
    });

    async function deleteProduct(productId) {
      if (!confirm('Are you sure you want to delete this product?')) {
        return;
      }
      
      try {
        const response = await fetch('api.php?action=products_delete', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ action: 'products_delete', product_id: productId })
        });
        
        const data = await response.json();
        
        if (data.success) {
          loadProducts();
        } else {
          alert('Error: ' + (data.message || 'Failed to delete product'));
        }
      } catch (error) {
        console.error('Error deleting product:', error);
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

    // Close modal on outside click
    document.getElementById('addProductModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeAddProductModal();
      }
    });

    // Load products on page load
    loadProducts();
  </script>
</body>
</html>

