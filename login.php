<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - POS System</title>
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
<body class="font-inter leading-relaxed bg-gradient-to-br from-brown-light/10 to-brown-dark/20 min-h-screen flex items-center justify-center">
  <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md">
    <div class="text-center mb-8">
      <img src="assets/img/logo.jpg" alt="Logo" class="h-24 w-auto mx-auto mb-4">
      <h1 class="text-3xl font-bold text-brown-dark mb-2">POS System</h1>
      <p class="text-brown-light">Samgyupiee Restaurant</p>
    </div>

    <form id="loginForm" class="space-y-6">
      <div>
        <label class="block text-brown-dark mb-2 font-medium" for="username">Username</label>
        <input 
          type="text" 
          id="username" 
          name="username" 
          required
          class="w-full px-4 py-3 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown focus:border-transparent"
          placeholder="Enter your username"
        >
      </div>

      <div>
        <label class="block text-brown-dark mb-2 font-medium" for="password">Password</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          required
          class="w-full px-4 py-3 rounded-lg border border-brown/20 focus:outline-none focus:ring-2 focus:ring-brown focus:border-transparent"
          placeholder="Enter your password"
        >
      </div>

      <div id="errorMessage" class="hidden bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"></div>

      <button 
        type="submit" 
        class="w-full bg-brown text-white py-3 px-6 rounded-lg hover:bg-brown-dark transition-colors duration-300 font-semibold shadow-lg"
      >
        <i class="fas fa-sign-in-alt mr-2"></i>Login
      </button>
    </form>
  </div>

  <script>
    document.getElementById('loginForm').addEventListener('submit', async function(e) {
      e.preventDefault();
      
      const username = document.getElementById('username').value;
      const password = document.getElementById('password').value;
      const errorDiv = document.getElementById('errorMessage');
      const submitBtn = e.target.querySelector('button[type="submit"]');
      
      errorDiv.classList.add('hidden');
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Logging in...';
      
      try {
        const response = await fetch('api.php?action=login', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({ username, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
          window.location.href = 'dashboard.php';
        } else {
          errorDiv.textContent = data.message || 'Login failed';
          errorDiv.classList.remove('hidden');
        }
      } catch (error) {
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('hidden');
      } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-sign-in-alt mr-2"></i>Login';
      }
    });
  </script>
</body>
</html>

