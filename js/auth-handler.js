/**
 * Professional Authentication Handler
 * Manages login, registration, and authentication state
 */

document.addEventListener('DOMContentLoaded', function() {
  const token = localStorage.getItem('studentHubToken') || localStorage.getItem('token');
  const currentPath = window.location.pathname.toLowerCase();
  const filename = currentPath.split('/').pop();
  
  // Protected pages that require login
  const protectedPages = [
    'dashboard.html',
    'feed.html',
    'profile.html',
    'chat.html',
    'notes.html',
    'jobs.html',
    'marketplace.html',
    'forum.html',
    'settings.html',
    'admin-dashboard.html'
  ];
  
  const isProtected = protectedPages.some(page => currentPath.includes(page));
  const isAuthPage = currentPath.includes('login') || currentPath.includes('register');

  // If logged in and on login/register, redirect to dashboard
  if (token && isAuthPage) {
    setTimeout(() => {
      window.location.href = '/dashboard.html';
    }, 100);
    return;
  }

  // If NOT logged in and on protected page, redirect to login
  if (!token && isProtected) {
    console.debug(`Protected page detected: ${filename} - Redirecting to login`);
    setTimeout(() => {
      window.location.href = '/login.html?redirect=' + encodeURIComponent(window.location.pathname);
    }, 100);
    return;
  }

  // Initialize forms
  handleAuthForms();

  // Update online status for logged-in users on protected pages
  if (token && isProtected) {
    updateOnlineStatus(true);
    window.addEventListener('beforeunload', () => updateOnlineStatus(false));
  }
});

async function updateOnlineStatus(isOnline) {
  if (!isLoggedIn()) return;
  try {
    await api.updateOnlineStatus(isOnline);
  } catch (error) {
    console.debug('Online status update skipped:', error.message);
  }
}

function handleAuthForms() {
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');

  if (loginForm) {
    loginForm.addEventListener('submit', handleLogin);
  }

  if (registerForm) {
    registerForm.addEventListener('submit', handleRegister);
  }
}

async function handleLogin(e) {
  e.preventDefault();

  const submitButton = e.target.querySelector('button[type="submit"]');
  if (submitButton?.disabled) return;

  const email = document.getElementById('email')?.value.trim();
  const password = document.getElementById('password')?.value;

  if (!email || !password) {
    showNotification('Please enter both email and password', 'error');
    return;
  }

  if (!validateEmail(email)) {
    showNotification('Please enter a valid email address', 'error');
    return;
  }

  if (password.length < 3) {
    showNotification('Password must be at least 3 characters', 'error');
    return;
  }

  try {
    showLoadingState(true, 'Logging in...');

    const response = await api.login(email, password);

    if (response && response.success) {
      if (response.data?.token) {
        api.setToken(response.data.token);
      }
      if (response.data?.user) {
        localStorage.setItem('currentUser', JSON.stringify(response.data.user));
        localStorage.setItem('user', JSON.stringify(response.data.user));
        localStorage.setItem('userId', response.data.user._id || response.data.user.id);
      }

      showNotification('Login successful! Redirecting...', 'success');

      setTimeout(() => {
        const redirect = new URLSearchParams(window.location.search).get('redirect');
        window.location.href = redirect || '/dashboard.html';
      }, 800);
    }
  } catch (error) {
    console.error('Login error:', error);
    let msg = 'Invalid email or password';
    if (error.message.includes('Network') || error.message.includes('fetch')) {
      msg = 'Network error. Using demo mode for testing.';
    }
    showNotification(msg, 'error');
  } finally {
    showLoadingState(false);
  }
}

async function handleRegister(e) {
  e.preventDefault();

  const submitButton = e.target.querySelector('button[type="submit"]');
  if (submitButton?.disabled) return;

  const name = document.getElementById('name')?.value.trim();
  const email = document.getElementById('email')?.value.trim();
  const password = document.getElementById('password')?.value;
  const confirmPassword = document.getElementById('confirmPassword')?.value;
  const university = document.getElementById('university')?.value.trim();
  const department = document.getElementById('department')?.value.trim();
  const yearOfStudy = document.getElementById('yearOfStudy')?.value;

  // Validation
  if (!name || !email || !password || !confirmPassword) {
    showNotification('Please fill in all required fields', 'error');
    return;
  }

  if (!validateEmail(email)) {
    showNotification('Please enter a valid email address', 'error');
    return;
  }

  if (password.length < 3) {
    showNotification('Password must be at least 3 characters', 'error');
    return;
  }

  if (password !== confirmPassword) {
    showNotification('Passwords do not match', 'error');
    return;
  }

  if (name.length < 3) {
    showNotification('Name must be at least 3 characters', 'error');
    return;
  }

  try {
    showLoadingState(true, 'Creating account...');

    const response = await api.register({
      name,
      email,
      password,
      university: university || 'Not specified',
      department: department || 'Not specified',
      year_of_study: yearOfStudy || 'Other'
    });

    if (response && response.success) {
      if (response.data?.token) {
        api.setToken(response.data.token);
      }
      if (response.data?.user) {
        localStorage.setItem('currentUser', JSON.stringify(response.data.user));
        localStorage.setItem('user', JSON.stringify(response.data.user));
        localStorage.setItem('userId', response.data.user._id || response.data.user.id);
      }

      showNotification('Account created successfully! Redirecting...', 'success');

      setTimeout(() => {
        window.location.href = '/dashboard.html';
      }, 800);
    }
  } catch (error) {
    console.error('Registration error:', error);
    let msg = error.message || 'Registration failed';
    if (msg.includes('already')) {
      msg = 'This email is already registered. Please login instead.';
    }
    if (error.message.includes('Network') || error.message.includes('fetch')) {
      msg = 'Network error. Using demo mode - you can still register!';
    }
    showNotification(msg, 'error');
  } finally {
    showLoadingState(false);
  }
}

// ============== UTILITY FUNCTIONS ==============

function isLoggedIn() {
  return !!(localStorage.getItem('studentHubToken') || localStorage.getItem('token'));
}

function getCurrentUser() {
  const userJSON = localStorage.getItem('currentUser') || localStorage.getItem('user');
  return userJSON ? JSON.parse(userJSON) : null;
}

function validateEmail(email) {
  const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return regex.test(email);
}

function logout() {
  api.clearToken();
  localStorage.removeItem('currentUser');
  localStorage.removeItem('user');
  localStorage.removeItem('userId');
  showNotification('Logged out successfully', 'success');
  setTimeout(() => {
    window.location.href = '/index.html';
  }, 500);
}

function showLoadingState(show, message = 'Loading...') {
  const allButtons = document.querySelectorAll('button[type="submit"]');
  allButtons.forEach(btn => {
    btn.disabled = show;
    if (show) {
      btn.setAttribute('data-original-text', btn.textContent);
      btn.textContent = message;
    } else {
      btn.textContent = btn.getAttribute('data-original-text') || 'Submit';
    }
  });
}

function showNotification(message, type = 'info') {
  // Remove existing notifications
  document.querySelectorAll('.notification').forEach(n => n.remove());

  const notification = document.createElement('div');
  notification.className = `notification notification-${type}`;
  notification.style.cssText = `
    position: fixed;
    top: 20px;
    right: 20px;
    padding: 16px 24px;
    border-radius: 8px;
    font-weight: 500;
    z-index: 9999;
    animation: slideIn 0.3s ease-out;
    backdrop-filter: blur(10px);
  `;

  if (type === 'success') {
    notification.style.background = 'rgba(34, 197, 94, 0.9)';
    notification.style.color = 'white';
  } else if (type === 'error') {
    notification.style.background = 'rgba(239, 68, 68, 0.9)';
    notification.style.color = 'white';
  } else {
    notification.style.background = 'rgba(59, 130, 246, 0.9)';
    notification.style.color = 'white';
  }

  notification.textContent = message;
  document.body.appendChild(notification);

  setTimeout(() => {
    notification.remove();
  }, 4000);
}

// Add animation style
const style = document.createElement('style');
style.textContent = `
  @keyframes slideIn {
    from {
      transform: translateX(400px);
      opacity: 0;
    }
    to {
      transform: translateX(0);
      opacity: 1;
    }
  }
`;
document.head.appendChild(style);
