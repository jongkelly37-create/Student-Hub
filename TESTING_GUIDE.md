# Student Hub - Complete Testing Guide

## Prerequisites
Before testing, ensure you have:
- MongoDB running locally on `mongodb://localhost:27017/studenthub`
- Node.js and npm installed
- Backend dependencies installed (`cd backend && npm install`)
- A modern web browser (Chrome, Firefox, Safari, or Edge)

---

## Part 1: Setting Up the Development Environment

### 1.1 Start MongoDB
Open a terminal and ensure MongoDB is running:
```bash
# For Windows, if MongoDB is installed as a service
mongo

# Or if you need to start it manually
mongod
```

### 1.2 Start the Backend Server
```bash
cd backend
npm start
# Or if using nodemon for auto-reload
nodemon server.js
```

Expected output:
```
Server running on port 5000
Environment: development
MongoDB connected successfully
```

### 1.3 Start the Frontend Development Server
Open a new terminal window and run:
```bash
# From project root directory
# Use Live Server extension in VS Code, or use Python's http.server

# Option 1: Using Python (Python 3)
python -m http.server 5500

# Option 2: Using Node.js http-server
npx http-server -p 5500

# Option 3: Use VS Code Live Server extension
# Right-click on index.html → Open with Live Server
```

Expected: Server starts on `http://localhost:5500`

---

## Part 2: Authentication Testing

### 2.1 Test Registration
1. Navigate to `http://localhost:5500/register.html`
2. Fill in the registration form:
   - **Full Name**: `John Doe` (or any name)
   - **Email**: `john@example.com` (use unique email)
   - **Password**: `Password123` (min 6 characters)
   - **Confirm Password**: `Password123` (must match)
   - **University**: `Example University`
   - **Department**: `Computer Science`
   - **Year of Study**: `2024`
3. Click **Register**
4. **Expected Results**:
   - Success notification appears
   - Redirected to dashboard after 1 second
   - User data stored in localStorage

**Troubleshooting Registration**:
- If you see "Email already exists", use a different email address
- If you see "Network error", verify backend is running on port 5000
- If password validation fails, ensure password is at least 6 characters

### 2.2 Test Login
1. Navigate to `http://localhost:5500/login.html`
2. Use credentials from the registration:
   - **Email**: `john@example.com`
   - **Password**: `Password123`
3. Click **Log in**
4. **Expected Results**:
   - Success notification appears
   - Redirected to dashboard
   - User can see their profile information

**Test Variations**:
- **Test invalid email**: Enter non-existent email → Should see "Invalid email or password"
- **Test wrong password**: Enter correct email but wrong password → Should see "Invalid email or password"
- **Test empty fields**: Leave email or password empty → Should see appropriate validation error
- **Test invalid email format**: Enter `notanemail` → Should see "Please enter a valid email address"

### 2.3 Test Session Persistence
1. After logging in, refresh the page (`F5`)
2. **Expected**: Should stay logged in (not redirected to login)
3. Check browser console (F12) → Application → Local Storage:
   - Should see `studentHubToken` (JWT token)
   - Should see `currentUser` (user JSON data)

### 2.4 Test Logout
1. After logging in, click on profile menu/logout button
2. Click **Logout**
3. **Expected Results**:
   - Redirected to login page
   - localStorage tokens cleared
   - Cannot access dashboard without logging in again

---

## Part 3: Dashboard and Profile Testing

### 3.1 Test Dashboard Access
1. Log in successfully
2. Navigate to `http://localhost:5500/dashboard.html`
3. **Expected**: Dashboard loads with user's information visible

### 3.2 Test Profile Page
1. From dashboard, click on **Profile** or navigate to `http://localhost:5500/profile.html`
2. **Expected**: Should see logged-in user's profile information:
   - Name, email, university, department, year of study
   - Profile picture (if uploaded)
   - Follow/Unfollow buttons for other users
3. Test **Edit Profile** if available:
   - Update name or other fields
   - Click Save
   - Verify changes persist on refresh

### 3.3 Test Settings Page
1. Navigate to `http://localhost:5500/settings.html`
2. **Expected**: Settings page loads with various options:
   - Account settings
   - Notification preferences
   - Privacy settings
3. Test updating settings and verify they save

---

## Part 4: Feature Testing

### 4.1 Test Notes Feature
1. Navigate to `http://localhost:5500/notes.html`
2. **Create a Note**:
   - Click "Create Note"
   - Enter title and content
   - Click Save
   - **Expected**: Note appears in your notes list
3. **View Note Details**:
   - Click on a note
   - **Expected**: Full content displays
4. **Edit Note**:
   - Click edit button
   - Modify content
   - Save changes
5. **Delete Note**:
   - Click delete button
   - **Expected**: Note removed from list
6. **Test File Upload** (if applicable):
   - Upload a PDF or image
   - **Expected**: File preview or download link appears

### 4.2 Test Forum Feature
1. Navigate to `http://localhost:5500/forum.html`
2. **Create a Post**:
   - Click "Create Post"
   - Enter title and content
   - Click Post
   - **Expected**: Post appears in forum feed
3. **Reply to Post**:
   - Click on a post
   - Type a reply
   - Click Reply
   - **Expected**: Reply appears under the post
4. **Like Post**:
   - Click like button
   - **Expected**: Like count increases
5. **Search Posts**:
   - Use search bar
   - Enter keywords
   - **Expected**: Posts filtered by search term

### 4.3 Test Jobs Feature
1. Navigate to `http://localhost:5500/jobs.html`
2. **Browse Jobs**:
   - **Expected**: List of available jobs displays
3. **View Job Details**:
   - Click on a job
   - **Expected**: Full job description, requirements, salary show
4. **Apply for Job**:
   - Click "Apply" button
   - **Expected**: Application submitted, confirmation message
5. **Post a Job** (if user is employer):
   - Click "Post Job"
   - Fill in job details
   - **Expected**: Job appears in list

### 4.4 Test Marketplace Feature
1. Navigate to `http://localhost:5500/marketplace.html`
2. **Browse Items**:
   - **Expected**: List of items for sale displays
3. **View Item Details**:
   - Click on an item
   - **Expected**: Price, description, seller info show
4. **Sell an Item**:
   - Click "Sell Item"
   - Upload image, enter title, price, description
   - Submit
   - **Expected**: Item appears in marketplace
5. **Contact Seller**:
   - Click "Contact Seller" button
   - **Expected**: Opens chat or message interface

### 4.5 Test Chat Feature
1. Navigate to `http://localhost:5500/chat.html`
2. **Start a Conversation**:
   - Click "New Chat"
   - Search for a user
   - Select user
   - **Expected**: Chat window opens
3. **Send Message**:
   - Type message
   - Click Send (or press Enter)
   - **Expected**: Message appears in chat
4. **Receive Messages**:
   - Have another user logged in (open second browser tab)
   - Send message to first user
   - **Expected**: Message appears in real-time
5. **Real-time Typing Indicator** (if implemented):
   - Start typing in chat
   - **Expected**: Shows "User is typing..."

---

## Part 5: API Testing

### 5.1 Test API Endpoints with cURL or Postman

#### Test Registration Endpoint
```bash
curl -X POST http://localhost:5000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "Password123",
    "university": "Example University",
    "department": "Computer Science",
    "yearOfStudy": "2024"
  }'
```

**Expected Response**:
```json
{
  "success": true,
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "user": {
    "_id": "...",
    "name": "John Doe",
    "email": "john@example.com",
    "university": "Example University",
    "department": "Computer Science",
    "yearOfStudy": "2024"
  }
}
```

#### Test Login Endpoint
```bash
curl -X POST http://localhost:5000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "Password123"
  }'
```

**Expected Response**: Same as registration (returns token and user)

#### Test GET Current User Endpoint
```bash
curl -X GET http://localhost:5000/api/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

**Expected Response**:
```json
{
  "success": true,
  "data": {
    "_id": "...",
    "name": "John Doe",
    "email": "john@example.com",
    ... other user fields
  }
}
```

#### Test Health Check
```bash
curl http://localhost:5000/api/health
```

**Expected Response**:
```json
{
  "status": "OK",
  "timestamp": "2024-01-15T10:30:45.123Z"
}
```

### 5.2 Test CORS Headers
```bash
curl -X OPTIONS http://localhost:5000/api/auth/login \
  -H "Origin: http://localhost:5500" \
  -H "Access-Control-Request-Method: POST" \
  -v
```

**Expected**: Should see `Access-Control-Allow-Origin: http://localhost:5500` in response headers

---

## Part 6: Database Testing

### 6.1 Check MongoDB Documents
Open MongoDB Atlas or local MongoDB terminal:

```bash
# Connect to MongoDB
mongo
use studenthub
db.users.find()
```

**Expected**: Should see user documents with fields: name, email, password (hashed), university, department, yearOfStudy

### 6.2 Verify Password Hashing
```bash
db.users.findOne({ email: "john@example.com" })
```

**Expected**: Password field should be a bcrypt hash (starts with `$2a$`, `$2b$`, or `$2y$`), not plain text

### 6.3 Test Database Persistence
1. Create a user
2. Stop MongoDB
3. Restart MongoDB
4. Try to log in
5. **Expected**: User still exists, login works

---

## Part 7: Error Handling & Edge Cases

### 7.1 Test Network Errors
1. Stop the backend server
2. Try to register/login
3. **Expected**: See "Network error" or "Connection failed" message

### 7.2 Test Validation Errors
- **Empty fields**: Submit form without filling fields → Should show "Please fill in all fields"
- **Short password**: Enter password with 3 characters → Should show "Password must be at least 6 characters"
- **Mismatched passwords**: Confirm password doesn't match → Should show "Passwords do not match"
- **Invalid email**: Enter "notanemail" → Should show "Please enter a valid email address"

### 7.3 Test Rate Limiting
1. Send 100+ API requests in quick succession
2. **Expected**: After limit, should see "Too many requests" error
3. Wait 15 minutes (or as configured) to reset

### 7.4 Test Token Expiration
1. Log in and get token
2. Set token expiration time to 10 seconds in `.env`:
   ```env
   JWT_EXPIRE=10s
   ```
3. Wait 10 seconds
4. Try to access protected route
5. **Expected**: See "Session expired. Please login again"

---

## Part 8: Performance Testing

### 8.1 Test Page Load Times
- Open browser DevTools (F12)
- Go to Performance tab
- Load each page and check load time
- **Expected**: Should load in under 2-3 seconds

### 8.2 Test with Large Data Sets
1. Create 100+ notes/posts/items
2. Navigate through pages
3. Use filters and search
4. **Expected**: Pages still responsive, no significant slowdown

### 8.3 Test File Upload Performance
1. Upload files of different sizes
2. Upload multiple files simultaneously
3. **Expected**: Files upload successfully without timeout

---

## Part 9: Cross-Browser Testing

Test on:
- ✅ Chrome
- ✅ Firefox
- ✅ Safari
- ✅ Edge

**Check for**:
- Responsive design on different screen sizes
- Console errors (F12 → Console)
- Styling consistency
- Form functionality

---

## Part 10: Security Testing

### 10.1 Test Authentication
- Try accessing protected routes without token → Should redirect to login
- Try accessing routes with expired token → Should show error
- Try accessing routes with invalid token → Should show error

### 10.2 Test CORS
- Try accessing API from different origin → Should fail with CORS error (expected)
- Requests from localhost:5500 → Should succeed

### 10.3 Test Input Validation
- Submit forms with special characters
- Submit forms with SQL injection attempts
- **Expected**: Should be sanitized and safely stored

### 10.4 Test Password Security
- Verify passwords are hashed in database
- Verify password never sent in responses
- Verify password field is not visible in network tab

---

## Part 11: Debugging Commands

### Check Backend Logs
```bash
# If running with nodemon, logs appear in terminal
npm start
```

### Check Frontend Console
In browser: `F12` → `Console` tab to see any JavaScript errors

### Check Network Requests
In browser: `F12` → `Network` tab
- Watch API requests being made
- Check response status and body
- Verify correct headers being sent

### Check Local Storage
In browser: `F12` → `Application` → `Local Storage`
- Verify `studentHubToken` is stored after login
- Verify `currentUser` contains user JSON

### Check MongoDB
```bash
mongo
use studenthub
db.users.find()
db.notes.find()
db.posts.find()
# etc.
```

---

## Part 12: Troubleshooting Checklist

### Registration/Login Not Working?
- [ ] Backend running on port 5000?
- [ ] MongoDB running and accessible?
- [ ] Frontend running on port 5500?
- [ ] API base URL correct in `js/api.js`?
- [ ] `.env` file has correct configuration?
- [ ] Console shows any errors (F12)?
- [ ] Network tab shows correct API calls?

### Can't Connect to Backend?
- [ ] Is backend server running? (`npm start` in `/backend`)
- [ ] Is MongoDB running?
- [ ] Check firewall allowing port 5000?
- [ ] Is CORS properly configured?

### User Data Not Saving?
- [ ] Is MongoDB running?
- [ ] Check MongoDB connection string in `.env`
- [ ] Check `/uploads` folder permissions

### Real-time Messages Not Working?
- [ ] Is Socket.io connected?
- [ ] Browser console shows Socket connection status?
- [ ] Are users in the same chat room?

### Password Hash Issues?
- [ ] Is bcryptjs installed? (`npm list bcryptjs`)
- [ ] Check password comparison logic in `comparePassword` method
- [ ] Verify password not stored in plain text

---

## Part 13: Before Going to Production

### Final Checklist
- [ ] All tests passed locally
- [ ] No console errors on any page
- [ ] All CRUD operations work (Create, Read, Update, Delete)
- [ ] Real-time features work (Socket.io)
- [ ] File uploads work
- [ ] Search and filters work
- [ ] Responsive design confirmed on mobile
- [ ] Change JWT_SECRET to a strong random string
- [ ] Set NODE_ENV=production
- [ ] Update CLIENT_URL to your production domain
- [ ] Test on different browsers
- [ ] Remove console.log() debug statements
- [ ] Review all error messages are user-friendly
- [ ] Test rate limiting is appropriate
- [ ] Verify .env is not committed to git
- [ ] Test with real data (realistic user scenarios)

---

## Part 14: Getting Help

### Common Error Messages and Solutions

| Error | Cause | Solution |
|-------|-------|----------|
| "Network error" | Backend not running | Start backend with `npm start` |
| "MongoDB connection error" | MongoDB not running | Start MongoDB service |
| "CORS error" | Wrong origin | Check server.js CORS config |
| "Invalid credentials" | Wrong email/password | Check registration successful first |
| "Email already exists" | Email registered | Use different email |
| "Token expired" | Old token | Log out and log in again |
| "socket.io connection failed" | Socket.io not available | Check backend running |
| "File too large" | File exceeds 10MB | Check limit in server.js |
| "Database error" | MongoDB issue | Check MongoDB is running, check syntax |

---

## Quick Start Commands

```bash
# Terminal 1: Start MongoDB
mongod

# Terminal 2: Start Backend
cd backend
npm start

# Terminal 3: Start Frontend
# Using Python 3
python -m http.server 5500

# Then visit: http://localhost:5500
```

---

**Testing Status**: ✅ Complete  
**Last Updated**: 2024  
**Test Coverage**: Authentication, CRUD Operations, Real-time Features, Error Handling, Security
