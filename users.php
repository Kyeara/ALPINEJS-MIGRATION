<?php
require_once 'config/config.php';
requireSuperAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management - POS System</title>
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
          <span class="text-brown-light"><?php echo htmlspecialchars($_SESSION['full_name']); ?> (Super Admin)</span>
          <a href="login.php" onclick="event.preventDefault(); logout()" class="hover:text-brown-light transition-colors">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
          </a>
        </div>
      </div>
    </div>
  </nav>

  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="flex justify-between items-center mb-6">
      <h1 class="text-3xl font-bold text-brown-dark">User Management</h1>
      <button onclick="openAddUserModal()" class="bg-brown text-white px-6 py-3 rounded-lg hover:bg-brown-dark transition-colors">
        <i class="fas fa-user-plus mr-2"></i>Create Admin Account
      </button>
    </div>

    <div class="bg-white rounded-lg shadow-md overflow-hidden">
      <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
          <thead class="bg-brown text-white">
            <tr>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">ID</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Username</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Full Name</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Role</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Date Added</th>
              <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody id="usersTable" class="bg-white divide-y divide-gray-200">
            <tr>
              <td colspan="7" class="px-6 py-4 text-center text-brown-light">
                <i class="fas fa-spinner fa-spin text-2xl mb-2"></i>
                <p>Loading users...</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add User Modal -->
  <div id="addUserModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
    <div class="bg-white rounded-lg p-8 max-w-md w-full mx-4">
      <h2 class="text-2xl font-bold text-brown-dark mb-6">Create Admin Account</h2>
      
      <form id="addUserForm">
        <div class="space-y-4">
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Username</label>
            <input type="text" name="username" required minlength="3" class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
          
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Full Name</label>
            <input type="text" name="full_name" required class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
          
          <div>
            <label class="block text-brown-dark mb-2 font-medium">Password</label>
            <input type="password" name="password" required minlength="6" class="w-full px-4 py-2 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown">
          </div>
        </div>
        
        <div id="errorMessage" class="hidden mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"></div>
        
        <div class="flex gap-4 mt-6">
          <button type="button" onclick="closeAddUserModal()" class="flex-1 bg-gray-200 text-gray-800 py-2 px-4 rounded-lg hover:bg-gray-300 transition-colors">
            Cancel
          </button>
          <button type="submit" class="flex-1 bg-brown text-white py-2 px-4 rounded-lg hover:bg-brown-dark transition-colors">
            Create Admin
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    let users = [];

    async function loadUsers() {
      try {
        const response = await fetch('api.php?action=users_list');
        const data = await response.json();
        
        if (data.success) {
          users = data.users;
          renderUsers();
        }
      } catch (error) {
        console.error('Error loading users:', error);
      }
    }

    function renderUsers() {
      const tbody = document.getElementById('usersTable');
      
      if (users.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="7" class="px-6 py-4 text-center text-brown-light">
              No admin accounts found
            </td>
          </tr>
        `;
        return;
      }
      
      tbody.innerHTML = users.map(user => {
        const date = new Date(user.date_added);
        const statusBadge = user.status === 'active' 
          ? '<span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">Active</span>'
          : '<span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs font-semibold">Suspended</span>';
        
        const actionButton = user.status === 'active'
          ? `<button onclick="suspendUser(${user.id}, 'suspended')" class="bg-yellow-500 text-white px-4 py-2 rounded-lg hover:bg-yellow-600 transition-colors text-sm">
               <i class="fas fa-ban mr-1"></i>Suspend
             </button>`
          : `<button onclick="suspendUser(${user.id}, 'active')" class="bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition-colors text-sm">
               <i class="fas fa-check mr-1"></i>Activate
             </button>`;
        
        return `
          <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${user.id}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-brown-dark">${user.username}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${user.full_name}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${user.role}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm">${statusBadge}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-brown-light">${date.toLocaleDateString()}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm">${actionButton}</td>
          </tr>
        `;
      }).join('');
    }

    function openAddUserModal() {
      document.getElementById('addUserModal').classList.remove('hidden');
      document.getElementById('addUserForm').reset();
      document.getElementById('errorMessage').classList.add('hidden');
    }

    function closeAddUserModal() {
      document.getElementById('addUserModal').classList.add('hidden');
    }

    document.getElementById('addUserForm').addEventListener('submit', async function(e) {
      e.preventDefault();
      
      const formData = new FormData(this);
      const data = {
        username: formData.get('username'),
        full_name: formData.get('full_name'),
        password: formData.get('password')
      };
      
      const errorDiv = document.getElementById('errorMessage');
      const submitBtn = this.querySelector('button[type="submit"]');
      
      errorDiv.classList.add('hidden');
      submitBtn.disabled = true;
      submitBtn.textContent = 'Creating...';
      
      try {
        const response = await fetch('api.php?action=users_create', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ action: 'users_create', ...data })
        });
        
        const result = await response.json();
        
        if (result.success) {
          closeAddUserModal();
          loadUsers();
        } else {
          errorDiv.textContent = result.message || 'Failed to create admin account';
          errorDiv.classList.remove('hidden');
        }
      } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Create Admin';
      }
    });

    async function suspendUser(userId, status) {
      const action = status === 'suspended' ? 'suspend' : 'activate';
      if (!confirm(`Are you sure you want to ${action} this account?`)) {
        return;
      }
      
      try {
        const response = await fetch('api.php?action=users_suspend', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ action: 'users_suspend', user_id: userId, status: status })
        });
        
        const data = await response.json();
        
        if (data.success) {
          loadUsers();
        } else {
          alert('Error: ' + (data.message || 'Failed to update user status'));
        }
      } catch (error) {
        console.error('Error suspending user:', error);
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
    document.getElementById('addUserModal').addEventListener('click', function(e) {
      if (e.target === this) {
        closeAddUserModal();
      }
    });

    // Load users on page load
    loadUsers();
  </script>
</body>
</html>

