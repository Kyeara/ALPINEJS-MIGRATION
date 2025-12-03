<?php
require_once 'config/config.php';
requireLogin();

$user_role = $_SESSION['role'];
$is_super_admin = isSuperAdmin();
$is_admin = isAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - POS System</title>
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
          <span class="text-brown-light"><?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</span>
          <a href="pos.php" class="hover:text-brown-light transition-colors">
            <i class="fas fa-cash-register mr-2"></i>POS
          </a>
          <?php if ($is_super_admin): ?>
          <a href="users.php" class="hover:text-brown-light transition-colors">
            <i class="fas fa-users mr-2"></i>User Management
          </a>
          <?php endif; ?>
          <a href="products.php" class="hover:text-brown-light transition-colors">
            <i class="fas fa-box mr-2"></i>Products
          </a>
          <a href="reports.php" class="hover:text-brown-light transition-colors">
            <i class="fas fa-chart-line mr-2"></i>Reports
          </a>
          <button onclick="logout()" class="hover:text-brown-light transition-colors">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
          </button>
        </div>
      </div>
    </div>
  </nav>

  <!-- Dashboard Content -->
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-brown-dark">Dashboard</h1>
      <p class="text-brown-light mt-2">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</p>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-brown-light text-sm">Total Orders Today</p>
            <p id="todayOrders" class="text-3xl font-bold text-brown-dark mt-2">-</p>
          </div>
          <div class="bg-brown/10 p-4 rounded-full">
            <i class="fas fa-shopping-cart text-brown text-2xl"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-brown-light text-sm">Sales Today (PHP)</p>
            <p id="todaySales" class="text-3xl font-bold text-brown-dark mt-2">-</p>
          </div>
          <div class="bg-brown/10 p-4 rounded-full">
            <i class="fas fa-peso-sign text-brown text-2xl"></i>
          </div>
        </div>
      </div>

      <div class="bg-white rounded-lg shadow-md p-6">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-brown-light text-sm">Total Products</p>
            <p id="totalProducts" class="text-3xl font-bold text-brown-dark mt-2">-</p>
          </div>
          <div class="bg-brown/10 p-4 rounded-full">
            <i class="fas fa-box text-brown text-2xl"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
      <a href="pos.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow text-center">
        <i class="fas fa-cash-register text-brown text-4xl mb-4"></i>
        <h3 class="text-lg font-semibold text-brown-dark">Point of Sale</h3>
        <p class="text-brown-light text-sm mt-2">Process orders</p>
      </a>

      <a href="products.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow text-center">
        <i class="fas fa-box text-brown text-4xl mb-4"></i>
        <h3 class="text-lg font-semibold text-brown-dark">Products</h3>
        <p class="text-brown-light text-sm mt-2">Manage menu items</p>
      </a>

      <a href="reports.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow text-center">
        <i class="fas fa-chart-line text-brown text-4xl mb-4"></i>
        <h3 class="text-lg font-semibold text-brown-dark">Reports</h3>
        <p class="text-brown-light text-sm mt-2">View transactions</p>
      </a>

      <?php if ($is_super_admin): ?>
      <a href="users.php" class="bg-white rounded-lg shadow-md p-6 hover:shadow-lg transition-shadow text-center">
        <i class="fas fa-users text-brown text-4xl mb-4"></i>
        <h3 class="text-lg font-semibold text-brown-dark">Users</h3>
        <p class="text-brown-light text-sm mt-2">Manage admins</p>
      </a>
      <?php endif; ?>
    </div>
  </div>

  <script>
    async function loadDashboardStats() {
      try {
        // Load today's stats
        const today = new Date().toISOString().split('T')[0];
        const response = await fetch(`api.php?action=reports_transactions&date_start=${today}&date_end=${today}`);
        const data = await response.json();
        
        if (data.success) {
          document.getElementById('todayOrders').textContent = data.transactions.length || 0;
          document.getElementById('todaySales').textContent = '₱' + (data.total_sum || '0.00');
        }

        // Load total products
        const productsResponse = await fetch('api.php?action=products_list');
        const productsData = await productsResponse.json();
        
        if (productsData.success) {
          document.getElementById('totalProducts').textContent = productsData.products.length || 0;
        }
      } catch (error) {
        console.error('Error loading dashboard stats:', error);
      }
    }

    async function logout() {
      try {
        await fetch('api.php?action=logout');
        window.location.href = 'login.php';
      } catch (error) {
        console.error('Error logging out:', error);
        window.location.href = 'login.php';
      }
    }

    // Load stats on page load
    loadDashboardStats();
  </script>
</body>
</html>

