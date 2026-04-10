// Test script for authentication endpoints
// Using built-in fetch (Node.js 18+)

async function testAuth() {
  try {
    // Test registration
    console.log('Testing registration...');
    const registerResponse = await fetch('http://localhost:5000/api/auth/register', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        name: 'Test User 2',
        email: 'test2@example.com',
        password: 'password123',
        university: 'Test University',
        department: 'Computer Science',
        yearOfStudy: 'Junior'
      })
    });

    const registerData = await registerResponse.json();
    console.log('Registration response:', registerData);

    // Test login
    console.log('Testing login...');
    const loginResponse = await fetch('http://localhost:5000/api/auth/login', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        email: 'test2@example.com',
        password: 'password123'
      })
    });

    const loginData = await loginResponse.json();
    console.log('Login response:', loginData);

  } catch (error) {
    console.error('Error:', error);
  }
}

testAuth();