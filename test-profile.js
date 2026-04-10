// Test script for user profile endpoint
async function testUserProfile() {
  try {
    const token = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpZCI6IjY5Y2IyNzdlNTA0YmNlOWRiZWEwZmM2NCIsImlhdCI6MTc3NTc1OTU5MSwiZXhwIjoxNzc4MzUxNTkxfQ.rXH-WabU4Bj8brbNTTpmdjq9WQrsEH-6O2QcRrXV9NE';

    // Test get user profile
    console.log('Testing get user profile...');
    const profileResponse = await fetch('http://localhost:5000/api/auth/me', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
      }
    });

    const profileData = await profileResponse.json();
    console.log('Profile response:', JSON.stringify(profileData, null, 2));

  } catch (error) {
    console.error('Error:', error);
  }
}

testUserProfile();