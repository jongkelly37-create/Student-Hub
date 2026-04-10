// Test script for complete authentication flow
async function testAuthFlow() {
  try {
    console.log('Testing registration...');

    // Test registration
    const registerResponse = await fetch('http://localhost:5000/api/auth/register', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({
        name: 'Test User Auth',
        email: 'testauth@example.com',
        password: 'password123',
        educationLevel: 'University',
        school: 'Test University',
        department: 'Computer Science',
        yearOfStudy: 'Junior'
      })
    });

    const registerData = await registerResponse.json();
    console.log('Registration response:', registerData);

    if (registerData.success && registerData.token) {
      console.log('✅ Registration successful with token');

      // Test login with the same credentials
      console.log('Testing login...');
      const loginResponse = await fetch('http://localhost:5000/api/auth/login', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          email: 'testauth@example.com',
          password: 'password123'
        })
      });

      const loginData = await loginResponse.json();
      console.log('Login response:', loginData);

      if (loginData.success && loginData.token) {
        console.log('✅ Login successful with token');
        console.log('✅ Authentication flow working correctly!');
        console.log('Users should now be redirected to dashboard.html after login/registration');
      } else {
        console.log('❌ Login failed');
      }
    } else {
      console.log('❌ Registration failed');
    }

  } catch (error) {
    console.error('Error:', error);
  }
}

testAuthFlow();