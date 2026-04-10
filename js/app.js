// app.js - Main application logic

document.addEventListener('DOMContentLoaded', function() {
    // Common functionality for all pages
    
    // Mobile menu toggle
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const navMenu = document.getElementById('navMenu');
    
    if (mobileMenuToggle && navMenu) {
        mobileMenuToggle.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', function(event) {
            if (!mobileMenuToggle.contains(event.target) && !navMenu.contains(event.target)) {
                navMenu.classList.remove('active');
            }
        });
    }
    
    // Search functionality
    const searchInput = document.querySelector('input[placeholder*="Search"]');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            // Implement search logic here
    // Search functionality (for development/debugging only)
    // console.log('Searching for:', this.value);
        });
    }
    
    // Navigation highlighting
    const currentPage = window.location.pathname.split('/').pop();
    const navLinks = document.querySelectorAll('nav a');
    navLinks.forEach(link => {
        if (link.getAttribute('href') === currentPage) {
            link.style.fontWeight = 'bold';
        }
    });

    // Show admin menu item if logged in as admin
    const userJson = localStorage.getItem('currentUser');
    const user = userJson ? JSON.parse(userJson) : null;
    if (user && user.role === 'admin') {
        const nav = document.querySelector('nav ul');
        if (nav && !document.querySelector('.admin-nav-link')) {
            const adminItem = document.createElement('li');
            adminItem.className = 'admin-nav-link';
            adminItem.innerHTML = '<a href="admin-dashboard.html">Admin Panel</a>';
            nav.insertBefore(adminItem, nav.firstChild);
        }
    }

    const logoutLink = document.getElementById('logoutLink');
    if (logoutLink) {
        logoutLink.addEventListener('click', () => {
            api.clearToken();
            localStorage.removeItem('currentUser');
            window.location.href = 'login.html';
        });
    }
});

// Utility functions
function showMessage(message, type = 'info') {
    // Simple alert for now, can be enhanced with toast notifications
    alert(message);
}

function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}