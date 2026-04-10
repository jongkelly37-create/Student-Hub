# Quick Reference Card

## 🔥 Quick Start (Copy & Paste)

```bash
# Terminal 1: Backend
cd "c:\Users\Jong Kelly\Desktop\Student hub\backend"
npm install
npm run dev

# Terminal 2: Frontend
cd "c:\Users\Jong Kelly\Desktop\Student hub"
python -m http.server 3000
```

Visit: **http://localhost:3000**

---

## 📚 Key Files by Feature

| Feature | Backend | Frontend |
|---------|---------|----------|
| Login/Register | `auth.js` | `login.html`, `register.html` |
| API Calls | `routes/` | `js/api.js` |
| User Profile | `users.js` | `dashboard.html` |
| Notes | `notes.js` | `notes.html` |
| Jobs | `jobs.js` | `jobs.html` |
| Forum | `forum.js` | `forum.html` |
| Marketplace | `marketplace.js` | `marketplace.html` |
| Chat | `chat.js` | `chat.html` |
| Database | `models/` | N/A |

---

## 🔌 API Endpoints (Quick Reference)

### Auth
```
POST   /api/auth/register      - Sign up
POST   /api/auth/login         - Sign in
POST   /api/auth/logout        - Sign out
POST   /api/auth/forgot-password
POST   /api/auth/reset-password
```

### Users
```
GET    /api/users/profile      - Get my profile
PUT    /api/users/profile      - Update profile
GET    /api/users/search       - Search users
POST   /api/users/follow/:id   - Follow user
POST   /api/users/unfollow/:id - Unfollow
GET    /api/users/:id/followers
GET    /api/users/:id/following
```

### Notes
```
GET    /api/notes              - List all
POST   /api/notes              - Create
GET    /api/notes/:id          - Get one
PUT    /api/notes/:id          - Update
DELETE /api/notes/:id          - Delete
POST   /api/notes/:id/like
POST   /api/notes/:id/comment
GET    /api/notes/:id/download
```

### Jobs
```
GET    /api/jobs               - List all
POST   /api/jobs               - Post job
GET    /api/jobs/:id           - Get one
PUT    /api/jobs/:id           - Update
DELETE /api/jobs/:id           - Delete
POST   /api/jobs/:id/apply     - Apply
POST   /api/jobs/:id/save
GET    /api/jobs/:id/applications
```

### Marketplace
```
GET    /api/marketplace        - List items
POST   /api/marketplace        - Create listing
GET    /api/marketplace/:id    - Get item
PUT    /api/marketplace/:id    - Update
DELETE /api/marketplace/:id    - Delete
POST   /api/marketplace/:id/like
POST   /api/marketplace/:id/review
```

### Forum
```
GET    /api/forum              - List posts
POST   /api/forum              - Create post
GET    /api/forum/:id          - Get post
PUT    /api/forum/:id          - Update
DELETE /api/forum/:id          - Delete
POST   /api/forum/:id/reply
POST   /api/forum/:id/like
```

### Chat
```
GET    /api/messages           - Get conversations
GET    /api/messages/:userId   - Get chat history
POST   /api/messages           - Send message
DELETE /api/messages/:id       - Delete message
```

---

## 🛠️ Common Commands

```bash
# Backend
npm install                     # Install dependencies
npm start                       # Run production
npm run dev                     # Run development
npm test                        # Run tests

# Frontend
python -m http.server 3000     # Serve frontend
# or
npx http-server -p 3000

# MongoDB
mongod                          # Start local MongoDB
# Use MongoDB Compass GUI to inspect database
```

---

## 📝 Code Examples

### Login Frontend
```javascript
// Auto-loaded in login.html
const result = await api.login(email, password);
if (result.success) {
  window.location.href = '/dashboard.html';
}
```

### Create Note
```javascript
const note = await api.createNote({
  title: 'Physics Notes',
  subject: 'Physics',
  content: 'Quantum mechanics...',
  university: 'Harvard'
});
```

### Get Notes with Filter
```javascript
const notes = await api.getNotes({
  search: 'quantum',
  university: 'Harvard',
  subject: 'Physics',
  limit: 10,
  page: 1
});
```

### Follow User
```javascript
await api.followUser(userId);
const following = await api.getFollowing();
```

---

## 🔒 Authentication Flow

```mermaid
User → Register → backend/auth.js → User model → JWT token → localStorage
   ↓
User → Login → backend/auth.js → Verify password → JWT token → localStorage
   ↓
All API calls → js/api.js adds token to headers → Protected routes → Success
```

---

## 📂 Directory Structure

```
root/
├── index.html                  [Landing page]
├── login.html                  [Login form]
├── register.html               [Registration form]
├── dashboard.html              [Main page after login]
├── notes.html
├── jobs.html
├── forum.html
├── marketplace.html
├── chat.html
├── css/
│   └── style.css               [All styling]
├── js/
│   ├── app.js                  [Page logic]
│   ├── api.js                  [API wrapper]
│   └── auth-handler.js         [Auth flows]
├── uploads/                    [User uploads]
│   ├── images/
│   └── notes/
├── backend/
│   ├── server.js               [Express app]
│   ├── package.json
│   ├── .env                    [Config - create this!]
│   ├── controllers/
│   │   ├── auth.js
│   │   ├── users.js
│   │   ├── notes.js
│   │   ├── jobs.js
│   │   ├── marketplace.js
│   │   ├── forum.js
│   │   ├── chat.js
│   │   └── notifications.js
│   ├── models/
│   │   ├── User.js
│   │   ├── Note.js
│   │   ├── Job.js
│   │   ├── Post.js
│   │   ├── Message.js
│   │   ├── Group.js
│   │   ├── GroupMessage.js
│   │   ├── Item.js
│   │   └── Notification.js
│   ├── routes/
│   ├── middleware/
│   └── README.md
├── GETTING_STARTED.md          [This guide]
├── SETUP_GUIDE.md              [Detailed setup]
├── API_DOCUMENTATION.md        [All endpoints]
└── README.md                   [Project overview]
```

---

## ⚡ Debugging Tips

**Q: Page says "Cannot read properties of undefined"**
A: Check browser console. Add `console.log()` in js/app.js

**Q: Login fails silently**
A: Check backend console for errors. Ensure MongoDB is running.

**Q: API returns 401 (Unauthorized)**
A: Token might be expired or missing. Clear localStorage and login again:
```javascript
localStorage.clear();
location.reload();
```

**Q: Database not saving data**
A: Check MongoDB connection. See backend console for "MongoDB connected" message.

**Q: Port 3000/5000 already in use**
A: Kill process or use different port:
```bash
python -m http.server 4000  # Use 4000 instead
# Update api.baseURL in js/api.js to http://localhost:4000
```

---

## 🎯 Test Accounts

Create these for testing after initial setup:

```
Email: student1@example.edu
Password: TestPass123
University: Harvard
Department: Computer Science

Email: student2@example.edu
Password: TestPass456
University: MIT
Department: Physics
```

---

## 📞 Getting Help

1. **Check documentation first:**
   - README.md - Overview
   - SETUP_GUIDE.md - Setup instructions
   - API_DOCUMENTATION.md - All endpoints
   - GETTING_STARTED.md - Step by step (you are here)

2. **Check console errors:**
   - Browser console (F12)
   - Backend terminal output
   - Network tab in DevTools

3. **Check common issues:**
   - MongoDB not running
   - Frontend/Backend port mismatch
   - Missing .env file
   - Old authentication token

---

## ✅ You're All Set!

Your Student Hub is ready to:
- Deploy to production
- Handle real users
- Scale to thousands
- Support all planned features

**Start here:** Follow "Quick Start" section above!

Happy coding! 🚀
