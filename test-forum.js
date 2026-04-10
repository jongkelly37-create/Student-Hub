// Test script for forum endpoints with authentication
async function testForum() {
  try {
    const token = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpZCI6IjY5Y2IyNzdlNTA0YmNlOWRiZWEwZmM2NCIsImlhdCI6MTc3NTc1OTU5MSwiZXhwIjoxNzc4MzUxNTkxfQ.rXH-WabU4Bj8brbNTTpmdjq9WQrsEH-6O2QcRrXV9NE';

    // Test get posts
    console.log('Testing get posts...');
    const postsResponse = await fetch('http://localhost:5000/api/forum', {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${token}`
      }
    });

    const postsData = await postsResponse.json();
    console.log('Posts response:', JSON.stringify(postsData, null, 2));

  } catch (error) {
    console.error('Error:', error);
  }
}

testForum();