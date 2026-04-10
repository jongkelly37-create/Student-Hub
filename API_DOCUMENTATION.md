# Student Hub API Documentation

## Base URL
```
http://localhost:5000/api
```

## Authentication
All protected routes require the JWT token in the Authorization header:
```
Authorization: Bearer {token}
```

---

## Authentication Endpoints

### Register User
```
POST /auth/register
Public

Body:
{
  "name": "John Doe",
  "email": "john@university.edu",
  "password": "securepass123",
  "confirmPassword": "securepass123",
  "university": "MIT",
  "department": "Computer Science",
  "yearOfStudy": "Junior"
}

Response:
{
  "success": true,
  "message": "Registration successful",
  "token": "eyJhbGc...",
  "user": { ...userData }
}
```

### Login
```
POST /auth/login
Public

Body:
{
  "email": "john@university.edu",
  "password": "securepass123"
}

Response:
{
  "success": true,
  "message": "Login successful",
  "token": "eyJhbGc...",
  "user": { ...userData }
}
```

### Get Current User
```
GET /auth/me
Protected

Response:
{
  "success": true,
  "user": { ...userData }
}
```

### Logout
```
POST /auth/logout
Protected

Response:
{
  "success": true,
  "message": "Logout successful"
}
```

### Forgot Password
```
POST /auth/forgot-password
Public

Body:
{
  "email": "john@university.edu"
}

Response:
{
  "success": true,
  "message": "Password reset link sent to email"
}
```

### Reset Password
```
PUT /auth/reset-password/{resetToken}
Public

Body:
{
  "password": "newpassword123",
  "confirmPassword": "newpassword123"
}

Response:
{
  "success": true,
  "message": "Password reset successful",
  "token": "eyJhbGc...",
  "user": { ...userData }
}
```

---

## User Endpoints

### Get User Profile
```
GET /users/{userId}
Public

Response:
{
  "success": true,
  "user": {
    "_id": "...",
    "name": "John Doe",
    "email": "john@...",
    "university": "MIT",
    "profilePicture": "...",
    "bio": "...",
    "followers": [...],
    "following": [...],
    "reputation": 150
  }
}
```

### Search Users
```
GET /users?query=john&limit=10&page=1
Public

Query Parameters:
- query: search term
- limit: results per page (default 10)
- page: page number (default 1)

Response:
{
  "success": true,
  "users": [...],
  "pagination": {
    "total": 50,
    "page": 1,
    "limit": 10,
    "pages": 5
  }
}
```

### Update Profile
```
PUT /users/{userId}
Protected

Body:
{
  "name": "John Doe",
  "bio": "Computer Science student",
  "skills": ["JavaScript", "React", "MongoDB"],
  "interests": ["Web Dev", "AI"],
  "profilePicture": "imageUrl",
  "university": "MIT",
  "department": "CS",
  "yearOfStudy": "Junior"
}

Response:
{
  "success": true,
  "user": { ...updatedUser }
}
```

### Follow User
```
POST /users/{userId}/follow
Protected

Response:
{
  "success": true,
  "message": "User followed successfully",
  "user": { ...currentUserData }
}
```

### Unfollow User
```
POST /users/{userId}/unfollow
Protected

Response:
{
  "success": true,
  "message": "User unfollowed successfully",
  "user": { ...currentUserData }
}
```

### Get Followers
```
GET /users/{userId}/followers
Public

Response:
{
  "success": true,
  "followers": [...]
}
```

### Get Following
```
GET /users/{userId}/following
Public

Response:
{
  "success": true,
  "following": [...]
}
```

### Delete Account
```
DELETE /users/{userId}
Protected

Response:
{
  "success": true,
  "message": "Account deleted successfully"
}
```

---

## Notes Endpoints

### Create Note
```
POST /notes
Protected

Body:
{
  "title": "Newton's Laws",
  "description": "Complete study guide",
  "content": "<h1>Laws</h1>...",
  "subject": "Physics",
  "course": "PHY101",
  "university": "MIT",
  "department": "Physics",
  "yearOfStudy": "Sophomore",
  "tags": "physics,newton,mechanics",
  "visibility": "public",
  "isPremium": false,
  "price": 0
}

Response:
{
  "success": true,
  "message": "Note created successfully",
  "note": { ...noteData }
}
```

### Get Notes (List)
```
GET /notes?search=physics&subject=Physics&university=MIT&page=1&limit=10&sort=-createdAt
Public

Query Parameters:
- search: text search
- subject: filter by subject
- university: filter by university
- department: filter by department
- yearOfStudy: filter by year
- sort: sort order (e.g., -createdAt, rating)
- page: page number
- limit: results per page

Response:
{
  "success": true,
  "notes": [...],
  "pagination": { ... }
}
```

### Get Single Note
```
GET /notes/{noteId}
Public

Response:
{
  "success": true,
  "note": {
    "_id": "...",
    "title": "...",
    "content": "...",
    "author": { "name": "...", "profilePicture": "..." },
    "likes": [...],
    "comments": [...],
    "views": 250,
    "downloads": 15,
    "rating": 4.5
  }
}
```

### Update Note
```
PUT /notes/{noteId}
Protected

Body:
{
  "title": "Updated Title",
  "description": "...",
  "content": "...",
  "subject": "Physics",
  "tags": "...",
  "visibility": "public",
  "isPremium": false,
  "price": 0
}

Response:
{
  "success": true,
  "message": "Note updated successfully",
  "note": { ...updatedNote }
}
```

### Delete Note
```
DELETE /notes/{noteId}
Protected

Response:
{
  "success": true,
  "message": "Note deleted successfully"
}
```

### Like Note
```
POST /notes/{noteId}/like
Protected

Response:
{
  "success": true,
  "message": "Note liked successfully",
  "note": { ...noteData }
}
```

### Add Comment
```
POST /notes/{noteId}/comment
Protected

Body:
{
  "text": "Great notes!"
}

Response:
{
  "success": true,
  "message": "Comment added successfully",
  "note": { ...noteData }
}
```

### Download Note
```
GET /notes/{noteId}/download
Protected

Response:
{
  "success": true,
  "message": "Download initiated"
}
```

### Get User's Notes
```
GET /notes/user/{userId}
Public

Response:
{
  "success": true,
  "notes": [...]
}
```

---

## Jobs Endpoints

### Create Job
```
POST /jobs
Protected

Body:
{
  "title": "Junior Software Engineer",
  "company": {
    "name": "TechCorp",
    "logo": "url",
    "website": "techcorp.com",
    "description": "..."
  },
  "description": "We're looking for...",
  "requirements": ["JavaScript", "React"],
  "responsibilities": ["Code", "Test"],
  "type": "Full-time",
  "category": "Technology",
  "location": "San Francisco, CA",
  "isRemote": true,
  "salary": {
    "currency": "USD",
    "min": 80000,
    "max": 120000
  },
  "skills": [...],
  "deadline": "2024-12-31"
}

Response:
{
  "success": true,
  "message": "Job posted successfully",
  "job": { ...jobData }
}
```

### Get Jobs (List)
```
GET /jobs?search=engineer&type=Full-time&category=Technology&location=San&isRemote=true&page=1&limit=10
Public

Query Parameters:
- search: text search
- type: job type
- category: job category
- location: location filter
- isRemote: remote jobs only
- sort: sort order
- page: page number
- limit: results per page

Response:
{
  "success": true,
  "jobs": [...],
  "pagination": { ... }
}
```

### Get Single Job
```
GET /jobs/{jobId}
Public

Response:
{
  "success": true,
  "job": {
    "_id": "...",
    "title": "...",
    "company": { ... },
    "description": "...",
    "applicants": [...],
    "views": 120,
    "saves": [...],
    "deadline": "..."
  }
}
```

### Update Job
```
PUT /jobs/{jobId}
Protected (only by creator)

Body: any job fields to update

Response:
{
  "success": true,
  "message": "Job updated successfully",
  "job": { ...updatedJob }
}
```

### Delete Job
```
DELETE /jobs/{jobId}
Protected (only by creator)

Response:
{
  "success": true,
  "message": "Job deleted successfully"
}
```

### Apply for Job
```
POST /jobs/{jobId}/apply
Protected

Response:
{
  "success": true,
  "message": "Application submitted successfully",
  "job": { ...jobData }
}
```

### Save Job
```
POST /jobs/{jobId}/save
Protected

Response:
{
  "success": true,
  "message": "Job saved successfully",
  "job": { ...jobData }
}
```

### Get User's Jobs
```
GET /jobs/user/{userId}/posted
Public

Response:
{
  "success": true,
  "jobs": [...]
}
```

### Update Application Status
```
PUT /jobs/{jobId}/application/{userId}
Protected (only by job creator)

Body:
{
  "status": "accepted"  // or: reviewing, rejected
}

Response:
{
  "success": true,
  "message": "Application status updated",
  "job": { ...jobData }
}
```

---

## Forum Endpoints

### Create Post
```
POST /forum
Protected

Body:
{
  "title": "Study Group for Organic Chemistry",
  "content": "Looking for students...",
  "category": "Study Group",
  "tags": "chemistry,organic,study"
}

Response:
{
  "success": true,
  "message": "Post created successfully",
  "post": { ...postData }
}
```

### Get Posts (List)
```
GET /forum?search=chemistry&category=Study%20Group&page=1&limit=10
Public

Query Parameters:
- search: text search
- category: filter by category
- page: page number
- limit: results per page
- sort: sort order

Response:
{
  "success": true,
  "posts": [...],
  "pagination": { ... }
}
```

### Get Single Post
```
GET /forum/{postId}
Public

Response:
{
  "success": true,
  "post": {
    "_id": "...",
    "title": "...",
    "content": "...",
    "author": { ... },
    "likes": [...],
    "replies": [...],
    "views": 120
  }
}
```

### Update Post
```
PUT /forum/{postId}
Protected (only by creator)

Body:
{
  "title": "...",
  "content": "...",
  "category": "...",
  "tags": "..."
}

Response:
{
  "success": true,
  "message": "Post updated successfully",
  "post": { ...updatedPost }
}
```

### Delete Post
```
DELETE /forum/{postId}
Protected (only by creator)

Response:
{
  "success": true,
  "message": "Post deleted successfully"
}
```

### Like Post
```
POST /forum/{postId}/like
Protected

Response:
{
  "success": true,
  "message": "Post liked successfully",
  "post": { ...postData }
}
```

### Add Reply
```
POST /forum/{postId}/reply
Protected

Body:
{
  "content": "I'm interested! When do we meet?"
}

Response:
{
  "success": true,
  "message": "Reply added successfully",
  "post": { ...postData }
}
```

---

## Marketplace Endpoints

### Create Item
```
POST /marketplace
Protected

Body:
{
  "title": "Calculus Textbook",
  "description": "Used for one semester, excellent condition",
  "category": "Textbooks",
  "price": 45,
  "currency": "USD",
  "condition": "Good",
  "location": "Harvard Square",
  "university": "Harvard"
}

Response:
{
  "success": true,
  "message": "Item created successfully",
  "item": { ...itemData }
}
```

### Get Items (List)
```
GET /marketplace?search=calculus&category=Textbooks&condition=Good&page=1&limit=10
Public

Query Parameters:
- search: text search
- category: filter by category
- condition: filter by condition
- location: filter by location
- page: page number
- limit: results per page
- sort: sort order (price, createdAt)

Response:
{
  "success": true,
  "items": [...],
  "pagination": { ... }
}
```

### Get Single Item
```
GET /marketplace/{itemId}
Public

Response:
{
  "success": true,
  "item": {
    "_id": "...",
    "title": "...",
    "price": 45,
    "seller": { ... },
    "images": [...],
    "likes": [...],
    "reviews": [...],
    "views": 120
  }
}
```

### Update Item
```
PUT /marketplace/{itemId}
Protected (only by seller)

Body: any item fields to update

Response:
{
  "success": true,
  "message": "Item updated successfully",
  "item": { ...updatedItem }
}
```

### Delete Item
```
DELETE /marketplace/{itemId}
Protected (only by seller)

Response:
{
  "success": true,
  "message": "Item deleted successfully"
}
```

### Like Item
```
POST /marketplace/{itemId}/like
Protected

Response:
{
  "success": true,
  "message": "Item liked successfully",
  "item": { ...itemData }
}
```

---

## Chat Endpoints

### Get Conversations
```
GET /chat/conversations
Protected

Response:
{
  "success": true,
  "conversations": [...]
}
```

### Get Messages
```
GET /chat/conversations/{conversationId}
Protected

Response:
{
  "success": true,
  "messages": [...]
}
```

### Send Message
```
POST /chat/conversations/{conversationId}/messages
Protected

Body:
{
  "content": "Hey, how are you?"
}

Response:
{
  "success": true,
  "message": { ...messageData }
}
```

---

## Notification Endpoints

### Get Notifications
```
GET /notifications
Protected

Response:
{
  "success": true,
  "notifications": [...]
}
```

### Get Unread Count
```
GET /notifications/unread
Protected

Response:
{
  "success": true,
  "unreadCount": 5
}
```

### Mark as Read
```
PUT /notifications/{notificationId}/read
Protected

Response:
{
  "success": true,
  "notification": { ...notificationData }
}
```

---

## Health Check

### Server Status
```
GET /health

Response:
{
  "status": "OK",
  "timestamp": "2024-03-30T..."
}
```

---

## Error Responses

All errors follow this format:
```json
{
  "success": false,
  "message": "Error description"
}
```

Common HTTP Status Codes:
- 200: Success
- 201: Created
- 400: Bad Request
- 401: Unauthorized
- 403: Forbidden
- 404: Not Found
- 500: Server Error

---

## Rate Limiting

- General: 100 requests per 15 minutes per IP
- Authentication: More permissive limits

---

## WebSocket Events (Socket.io)

### Authentication
```javascript
socket.emit('authenticate', userId);
```

### Private Messages
```javascript
socket.emit('private_message', {
  senderId: userId,
  receiverId: otherUserId,
  content: "...",
  messageType: "text"
});

socket.on('private_message', (message) => {
  // Handle incoming message
});
```

### Group Messages
```javascript
socket.emit('group_message', {
  senderId: userId,
  groupId: groupId,
  content: "...",
  messageType: "text"
});

socket.on('group_message', (message) => {
  // Handle incoming message
});
```

---

**Last Updated:** March 2024
