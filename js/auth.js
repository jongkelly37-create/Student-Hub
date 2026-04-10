// auth.js - Authentication related functionality

document.addEventListener('DOMContentLoaded', function() {
    // Login form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const email = this.querySelector('input[type="email"]').value;
            const password = this.querySelector('input[type="password"]').value;
            
            if (!validateEmail(email)) {
                showMessage('Please enter a valid email');
                return;
            }
            
            if (!validatePassword(password)) {
                showMessage('Password must be at least 6 characters');
                return;
            }
            
            // Simulate login (replace with actual API call)
            showMessage('Login successful!');
            window.location.href = 'dashboard.html';
        });
    }
    
    // Register form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const username = this.querySelector('input[placeholder="Username"]').value;
            const email = this.querySelector('input[type="email"]').value;
            const password = this.querySelector('input[type="password"]').value;
            const school = this.querySelector('input[placeholder="School"]').value;
            const department = this.querySelector('input[placeholder="Department"]').value;
            
            if (!username || !email || !password || !school || !department) {
                showMessage('Please fill in all fields');
                return;
            }
            
            if (!validateEmail(email)) {
                showMessage('Please enter a valid email');
                return;
            }
            
            if (!validatePassword(password)) {
                showMessage('Password must be at least 6 characters');
                return;
            }
            
            // Simulate registration (replace with actual API call)
            showMessage('Registration successful!');
            window.location.href = 'login.html';
        });
    }
});