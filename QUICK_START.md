# Student Hub - Quick Start Guide

Get your Student Hub platform running locally in minutes!

---

## 📋 Prerequisites

Before starting, ensure you have installed:
- **Node.js** (v14 or higher): https://nodejs.org/
- **MongoDB** (local): https://www.mongodb.com/try/download/community
- **Git**: https://git-scm.com/
- **A text editor or IDE**: VS Code recommended (https://code.visualstudio.com/)

### Verify Installations
```bash
node --version    # Should show v14.x or higher
npm --version     # Should show 6.x or higher
mongod --version  # Should show MongoDB version
git --version     # Should show git version
```

---

## 🚀 Quick Start (3 Steps)

### Step 1: Setup Backend
```bash
# Navigate to backend directory
cd backend

# Install dependencies
npm install

# Start the backend server
npm start
```

**Expected Output:**
```
Server running on port 5000
Environment: development
MongoDB connected successfully
```

### Step 2: Setup Frontend
Open a new terminal window and run:

```bash
# From project root directory (Student hub folder)
# Option A: Using Python 3 (Recommended)
python -m http.server 5500

# Option B: Using Node.js
npx http-server -p 5500

# Option C: VS Code Live Server
# Right-click on index.html → "Open with Live Server"
```

**Expected Output:**
```
Serving HTTP on 0.0.0.0 port 5500
```

### Step 3: Open in Browser
Visit: **http://localhost:5500**

✅ **You're Done!** The application is now running locally.

---

## 📱 Using the Application

### Create an Account
1. Click **Register** on the home page
2. Fill in all required fields:
   - Full Name
   - Email (use a test email)
   - Password (min 6 characters)
   - University
   - Department
   - Year of Study
3. Click **Register**
4. You'll be redirected to the dashboard

### Log In
1. Click **Login** on the home page
2. Enter your email and password
3. Click **Log in**
4. Access your dashboard and explore features

### Features to Try
- **Notes**: Create, edit, download notes
- **Forum**: Post questions, reply to discussions
- **Jobs**: Browse jobs, apply for positions
- **Marketplace**: Buy and sell items
- **Chat**: Message other students
- **Profile**: Update your profile information
- **Settings**: Configure your preferences

---

## 🛠️ Project Structure

```
Student hub/
├── index.html              # Home page
├── login.html              # Login page
├── register.html           # Registration page
├── dashboard.html          # Main dashboard
├── profile.html            # User profile
├── settings.html           # User settings
├── notes.html              # Notes feature
├── forum.html              # Forum feature
├── jobs.html               # Jobs feature
├── marketplace.html        # Marketplace feature
├── chat.html               # Chat feature
├── css/
│   └── style.css           # Main stylesheet
├── js/
│   ├── app.js              # Main app logic
│   ├── api.js              # API service
│   ├── auth-handler.js     # Auth logic
│   └── chat.js             # Chat logic
├── backend/
│   ├── server.js           # Express server
│   ├── package.json        # Backend dependencies
│   ├── .env                # Environment config
│   ├── controllers/        # API logic
│   ├── models/             # Database schemas
│   ├── routes/             # API endpoints
│   └── middleware/         # Express middleware
└── uploads/                # User uploaded files
```

---

## 🔧 Available Commands

### Backend Commands
```bash
cd backend

# Start development server (with auto-reload)
npm start

# Or use nodemon for faster development
npx nodemon server.js

# Install new package
npm install <package-name>

# Update dependencies
npm update
```

### Frontend Development

```bash
# Start HTTP server on port 5500
python -m http.server 5500

# Or using npx
npx http-server -p 5500

# Or use any other local server on port 5500
```

---

## 🗄️ Database Setup

### MongoDB Running Locally

**Windows:**
```bash
# MongoDB installed via installer runs as service
# Check if running: Services → MongoDB Server

# Or start manually:
mongod
```

**Mac:**
```bash
# Using Homebrew
brew services start mongodb-community
```

**Linux:**
```bash
sudo systemctl start mongodb
```

### Verify MongoDB Connection
```bash
# In a new terminal
mongo
use studenthub
db.users.find()
```

---

## 📝 Environment Configuration

The `.env` file in the `backend/` folder contains configuration:

```env
# Port
PORT=5000
NODE_ENV=development

# Database
MONGODB_URI=mongodb://localhost:27017/studenthub

# Authentication
JWT_SECRET=your-secret-key-change-this-in-production
JWT_EXPIRE=30d
JWT_COOKIE_EXPIRE=30

# Frontend
CLIENT_URL=http://localhost:5500
SERVER_URL=http://localhost:5000

# Email (optional for development)
REQUIRE_EMAIL_VERIFICATION=false
```

### Modify Configuration
```bash
# Open .env in text editor
nano backend/.env

# Or use VS Code
code backend/.env
```

After making changes, restart the backend server.

---

## ✅ Verification Checklist

To confirm everything is working:

- [ ] Backend running on port 5000
  ```bash
  curl http://localhost:5000/api/health
  ```

- [ ] Frontend accessible on port 5500
  ```bash
  http://localhost:5500
  ```

- [ ] MongoDB connected
  ```bash
  mongo
  use studenthub
  show collections
  ```

- [ ] Can create account
  - Register new account
  - Check user appears in MongoDB

- [ ] Can login
  - Use registered account to login

- [ ] Can access protected pages
  - After login, access dashboard, profile, etc.

- [ ] Browser console has no errors
  - Press F12 → Console → Check for red errors

---

## 🐛 Troubleshooting

### "Cannot connect to MongoDB"
```bash
# Solution: Start MongoDB
mongod
# or
sudo systemctl start mongodb
```

### "Port 5000 already in use"
```bash
# Find what's using port 5000
lsof -i :5000

# Or change PORT in .env
PORT=5001
```

### "Port 5500 already in use"
```bash
# Use different port
python -m http.server 5501

# Then visit http://localhost:5501
```

### "Network error" when registering/logging in
- Check backend is running: `npm start` in backend folder
- Check MongoDB is running: `mongod`
- Check browser console (F12) for details
- Verify API URL in `js/api.js`

### "Module not found" error
```bash
# Reinstall dependencies
cd backend
rm -rf node_modules/
npm install
npm start
```

### "API returns 401 Unauthorized"
- Token expired - Log in again
- Token not sent - Check localStorage for `studentHubToken`
- Invalid token - Clear localStorage and log in again

### Frontend not updating after code changes
- Hard refresh: `Ctrl+Shift+R` (Windows) or `Cmd+Shift+R` (Mac)
- Clear browser cache
- Check `js/api.js` is pointing to correct server

---

## 🔐 Security Notes for Development

⚠️ **These settings are for LOCAL DEVELOPMENT ONLY**

For production, you must:
1. Change `JWT_SECRET` to a strong random string
2. Set `NODE_ENV=production`
3. Use HTTPS (not HTTP)
4. Setup proper MongoDB Atlas (not local)
5. Enable CSRF protection
6. Add rate limiting
7. Implement proper authentication

See [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md) for production setup.

---

## 📚 Learning Resources

### About the Stack
- **Express.js**: Backend framework - https://expressjs.com/
- **MongoDB**: NoSQL database - https://docs.mongodb.com/
- **Mongoose**: MongoDB ODM - https://mongoosejs.com/
- **Socket.io**: Real-time communication - https://socket.io/
- **JWT**: Token authentication - https://jwt.io/

### Documentation
- [Testing Guide](TESTING_GUIDE.md) - How to test all features
- [Deployment Guide](DEPLOYMENT_GUIDE.md) - How to deploy online
- API Service: See `js/api.js` comments for all available endpoints

---

## 🎯 Next Steps

After verifying everything works:

1. **Explore the Features** - Try all platforms features
2. **Read Testing Guide** - Learn how to thoroughly test
3. **Test the API** - Try making API calls with Postman
4. **Customize Styling** - Edit `css/style.css` as needed
5. **Add Your Features** - Extend the platform

---

## 📞 Common Issues & Solutions

| Issue | Solution |
|-------|----------|
| "Cannot GET /" | Start frontend server on port 5500 |
| Login fails with "Network error" | Start backend with `npm start` |
| "MongoDB connection error" | Start MongoDB with `mongod` |
| Account created but can't login | Check email is correct, password is typed right |
| No real-time chat messages | Check Socket.io is connected in console |
| Uploaded files not showing | Check `uploads/` folder permissions |
| Styles not loading | Hard refresh with `Ctrl+Shift+R` |
| CORS error in console | Verify backend CORS config includes localhost:5500 |

---

## 🚀 You're Ready!

Your Student Hub is now running! Start exploring and testing.

For detailed testing procedures, see [TESTING_GUIDE.md](TESTING_GUIDE.md)  
For deployment to production, see [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md)

---

## ⚡ Pro Tips

### Fast Development Workflow
1. Open 3 terminals:
   - Terminal 1: `mongod` (MongoDB)
   - Terminal 2: `cd backend && npm start` (Backend)
   - Terminal 3: `python -m http.server 5500` (Frontend)

2. Keep browser DevTools open (F12) to see errors
3. Use VS Code extensions:
   - JavaScript (ES6) code snippets
   - Thunder Client or REST Client for API testing
   - MongoDB for Databases (connect to local MongoDB)

### Debug API Calls
Open browser console (F12) and type:
```javascript
// Get current user
api.getCurrentUser().then(console.log)

// Test login
api.login('test@example.com', 'password').then(console.log)

// Get notes
api.getNotes().then(console.log)
```

### Monitor Database
```bash
# In another terminal
mongo
use studenthub
db.users.find()      # See all users
db.notes.find()      # See all notes
db.posts.find()      # See all forum posts
```

---

**Happy coding! 🎉**
