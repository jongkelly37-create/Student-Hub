/**
 * VALIDATION TEST SUITE
 * Run this to verify your Student Hub setup
 */

console.log('='.repeat(60));
console.log('🧪 Student Hub Validation Test Suite');
console.log('='.repeat(60));

const tests = {
  passed: 0,
  failed: 0,
  results: []
};

function logTest(name, passed, message = '') {
  const status = passed ? '✅ PASS' : '❌ FAIL';
  const msg = `${status} | ${name}`;
  console.log(msg + (message ? ` - ${message}` : ''));
  
  if (passed) {
    tests.passed++;
  } else {
    tests.failed++;
  }
  
  tests.results.push({ name, passed, message });
}

// Test 1: API Service Available
logTest(
  'API Service Available',
  typeof window.api !== 'undefined' && typeof window.APIService !== 'undefined',
  window.api?.demoMode ? '(Demo Mode)' : '(Backend Mode)'
);

// Test 2: Local Storage Available
const storageTest = (() => {
  try {
    localStorage.setItem('__test__', 'test');
    localStorage.removeItem('__test__');
    return true;
  } catch (e) {
    return false;
  }
})();
logTest('Browser Storage Available', storageTest, storageTest ? 'OK' : 'localStorage blocked');

// Test 3: Auth Handler Loaded
logTest(
  'Auth Handler Loaded',
  typeof isLoggedIn === 'function' && typeof validateEmail === 'function',
  'Auth functions available'
);

// Test 4: Current User Check
const currentUser = (() => {
  try {
    const user = localStorage.getItem('currentUser') || localStorage.getItem('user');
    return user ? JSON.parse(user) : null;
  } catch {
    return null;
  }
})();

logTest(
  'User Session',
  currentUser !== null,
  currentUser ? `Logged in as: ${currentUser.name || 'Unknown'}` : 'No active session'
);

// Test 5: Auth Token
const token = localStorage.getItem('studentHubToken') || localStorage.getItem('token');
logTest(
  'Authentication Token',
  token !== null && token.length > 0,
  token ? `Token exists (${token.substring(0, 15)}...)` : 'No token found'
);

// Test 6: API Base URL
logTest(
  'API Configuration',
  window.api?.baseURL !== undefined,
  `Base URL: ${window.api?.baseURL || 'Demo Mode'}`
);

// Test 7: Demo Mode Check
logTest(
  'Demo Mode Status',
  true,
  window.api?.demoMode ? '🔵 DEMO MODE (No Backend)' : '🟢 PRODUCTION MODE (Backend Connected)'
);

// Test 8: Email Validation
const emailTest = validateEmail('test@example.com');
logTest(
  'Email Validation Function',
  emailTest === true,
  'Email regex working'
);

// Test 9: Form Elements
const hasLoginForm = document.getElementById('loginForm') !== null;
const hasRegisterForm = document.getElementById('registerForm') !== null;
const elementStatus = `Login: ${hasLoginForm ? '✓' : '✗'} | Register: ${hasRegisterForm ? '✓' : '✗'}`;
logTest(
  'Form Elements Present',
  hasLoginForm || hasRegisterForm,
  elementStatus
);

// Test 10: Network Test (if backend available)
(async () => {
  try {
    const response = await fetch('http://localhost:8000/api/health', { 
      method: 'GET',
      timeout: 1000
    }).catch(() => null);
    
    const backendAvailable = response && response.ok;
    logTest(
      'Backend Connectivity',
      backendAvailable,
      backendAvailable ? 'Backend reachable at localhost:8000' : 'Backend not reachable'
    );
  } catch (error) {
    logTest(
      'Backend Connectivity',
      false,
      'Backend check failed (this is OK in demo mode)'
    );
  }

  // Test 11: Database Connection (if backend available)
  try {
    const response = await fetch('http://localhost:8000/api/health');
    const data = await response.json();
    const dbConnected = data?.data?.database === 'connected' || data?.data?.status === 'OK';
    logTest(
      'Database Connection',
      dbConnected,
      dbConnected ? 'Database is connected' : 'Database status unknown'
    );
  } catch (error) {
    logTest(
      'Database Connection',
      false,
      'Could not verify (try demo mode first)'
    );
  }

  // Print Summary
  printSummary();
})();

function printSummary() {
  setTimeout(() => {
    console.log('\n' + '='.repeat(60));
    console.log('📊 TEST SUMMARY');
    console.log('='.repeat(60));
    console.log(`✅ Passed: ${tests.passed}`);
    console.log(`❌ Failed: ${tests.failed}`);
    console.log(`⏱️  Total: ${tests.passed + tests.failed}`);
    
    if (tests.failed === 0) {
      console.log('\n🎉 All tests passed! Your setup is ready!');
      console.log('\nWhat to do next:');
      console.log('1. Go to http://localhost:5501');
      console.log('2. Click "Register" or "Sign Up"');
      console.log('3. Create an account');
      console.log('4. Login and explore!');
    } else {
      console.log('\n⚠️  Some tests failed. See details above.');
      console.log('\nTroubleshooting:');
      console.log('• Make sure PHP backend is running: php -S localhost:8000');
      console.log('• Make sure MySQL is running');
      console.log('• Check php-backend/config/Database.php is correct');
      console.log('• Try demo mode first: Just open index.html in browser');
    }
    
    console.log('='.repeat(60) + '\n');
    
    // Show in UI if possible
    showTestResults();
  }, 1000);
}

function showTestResults() {
  // Create a test results panel on the page
  if (document.body) {
    const panel = document.createElement('div');
    panel.id = 'test-results-panel';
    panel.style.cssText = `
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      padding: 16px;
      max-width: 300px;
      font-family: monospace;
      font-size: 12px;
      max-height: 300px;
      overflow-y: auto;
      z-index: 9999;
    `;

    let html = '<strong style="display: block; margin-bottom: 8px; font-size: 14px;">🧪 System Status</strong>';
    
    tests.results.forEach(test => {
      const icon = test.passed ? '✅' : '❌';
      html += `<div style="margin: 4px 0; color: ${test.passed ? '#22c55e' : '#ef4444'};">${icon} ${test.name}</div>`;
    });
    
    html += `<div style="margin-top: 12px; padding-top: 12px; border-top: 1px solid #e0e0e0; font-weight: bold;">Pass: ${tests.passed}/${tests.passed + tests.failed}</div>`;
    
    html += '<button onclick="document.getElementById(\'test-results-panel\').remove()" style="margin-top: 8px; width: 100%; padding: 6px; background: #667eea; color: white; border: none; border-radius: 4px; cursor: pointer;">Close</button>';

    panel.innerHTML = html;
    document.body.appendChild(panel);
  }
}

// Export for use in other scripts
window.validationTests = tests;
