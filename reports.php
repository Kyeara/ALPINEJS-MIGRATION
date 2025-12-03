<?php
require_once 'config/config.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports - POS System</title>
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
    <div class="mb-6">
      <h1 class="text-3xl font-bold text-brown-dark mb-4">Transaction Reports</h1>
      
      <!-- Date Filter -->
      <div class="bg-white rounded-lg shadow-md p-6 mb-6">
        <h2 class="text-xl font-semibold text-brown-dark mb-4">Filter by Date</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Start Date</label>
            <input type="date" id="dateStart" class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
          <div>
            <label class="block text-brown-dark mb-2 font-medium">End Date</label>
            <input type="date" id="dateEnd" class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
          <div class="flex items-end gap-2">
            <button onclick="filterTransactions()" class="flex-1 bg-brown text-white py-2 px-4 rounded-lg hover:bg-brown-dark transition-colors">
              <i class="fas fa-filter mr-2"></i>Filter
            </button>
            <button onclick="clearFilter()" class="bg-gray-200 text-gray-800 py-2 px-4 rounded-lg hover:bg-gray-300 transition-colors">
              <i class="fas fa-times mr-2"></i>Clear
            </button>
            <button onclick="exportPDF()" class="bg-green-600 text-white py-2 px-4 rounded-lg hover:bg-green-700 transition-colors">
              <i class="fas fa-file-pdf mr-2"></i>PDF
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Transactions Table -->
    <div class="bg-white rounded-lg shadow-md overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-brown text-white">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Order Number</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Cashier</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Items</th>
              <th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Total Amount (PHP)</th>
            </tr>
          </thead>
          <tbody id="transactionsTable" class="bg-white divide-y divide-gray-200">
            <tr>
              <td colspan="5" class="px-6 py-4 text-center text-brown-light">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Loading transactions...</p>
              </td>
            </tr>
          </tbody>
          <tfoot id="totalRow" class="bg-brown/10">
          </tfoot>
        </table>
      </div>
    </div>

    <div class="mt-6 text-center text-brown-light">
      <p id="transactionCount">Total Transactions: 0</p>
    </div>
  </div>

  <script>
    async function loadTransactions(dateStart = '', dateEnd = '') {
      try {
        let url = 'api.php?action=reports_transactions';
        const params = new URLSearchParams();
        
        if (dateStart) params.append('date_start', dateStart);
        if (dateEnd) params.append('date_end', dateEnd);
        
        url = 'api.php?action=reports_transactions&' + params.toString();
        
        const response = await fetch(url);
        const data = await response.json();
        
        if (data.success) {
          renderTransactions(data.transactions, data.total_sum);
          document.getElementById('transactionCount').textContent = `Total Transactions: ${data.transaction_count}`;
        }
      } catch (error) {
        console.error('Error loading transactions:', error);
      }
    }

    function renderTransactions(transactions, totalSum) {
      const tbody = document.getElementById('transactionsTable');
      const totalRow = document.getElementById('totalRow');
      
      if (transactions.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="5" class="px-6 py-4 text-center text-brown-light">
              No transactions found
            </td>
          </tr>
        `;
        totalRow.innerHTML = '';
        return;
      }
      
      tbody.innerHTML = transactions.map(transaction => {
        const date = new Date(transaction.date_added);
        return `
          <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-brown-dark">${transaction.order_number}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${date.toLocaleDateString()} ${date.toLocaleTimeString()}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${transaction.cashier_name || transaction.cashier_username}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${transaction.item_count}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-brown-dark text-right">₱${parseFloat(transaction.total_amount).toFixed(2)}</td>
          </tr>
        `;
      }).join('');
      
      totalRow.innerHTML = `
        <tr>
          <td colspan="4" class="px-6 py-4 text-right text-sm font-bold text-brown-dark">TOTAL:</td>
          <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-brown-dark text-right">₱${parseFloat(totalSum).toFixed(2)}</td>
        </tr>
      `;
    }

    function filterTransactions() {
      const dateStart = document.getElementById('dateStart').value;
      const dateEnd = document.getElementById('dateEnd').value;
      loadTransactions(dateStart, dateEnd);
    }

    function clearFilter() {
      document.getElementById('dateStart').value = '';
      document.getElementById('dateEnd').value = '';
      loadTransactions();
    }

    function exportPDF() {
      const dateStart = document.getElementById('dateStart').value;
      const dateEnd = document.getElementById('dateEnd').value;
      
      let url = 'reports_pdf.php';
      const params = new URLSearchParams();
      
      if (dateStart) params.append('date_start', dateStart);
      if (dateEnd) params.append('date_end', dateEnd);
      
      if (params.toString()) {
        url += '?' + params.toString();
      }
      
      // Open PDF in new window for printing
      window.open(url, '_blank');
    }

    async function logout() {
      try {
        await fetch('api.php?action=logout');
        window.location.href = 'login.php';
      } catch (error) {
        window.location.href = 'login.php';
      }
    }

    // Load transactions on page load
    loadTransactions();
  </script>
</body>
</html>

