# Student Hub - Complete Setup & Deployment Guide

## 🎓 Project Overview

**Student Hub** is a professional, full-stack web platform connecting students worldwide for:
- 📚 Study Material Sharing (Notes)
- 💼 Job Postings & Career Support
- 🛒 Marketplace (Buy/Sell Items)
- 💬 Real-time Chat & Groups
- 📰 Discussion Forums
- 👥 Social Networking

**Stack:**
- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** Node.js, Express.js
- **Database:** MongoDB
- **Real-time:** Socket.io
- **Authentication:** JWT

---

## 🚀 QUICK START (5 MINUTES)

### Prerequisites
- Node.js ≥ 16.0.0
- MongoDB (Community or Atlas)
- npm or yarn

### 1. Clone & Setup Backend

```bash
cd backend
npm install
cp .env.example .env
# Edit .env with your credentials
node server.js
```

### 2. MongoDB Setup

**Option A: Local MongoDB**
```bash
# Install MongoDB Community Edition
# Start MongoDB service
mongod
```

**Option B: MongoDB Atlas (Cloud)**
```
1. Go to mongodb.com/cloud/atlas
2. Create free account
3. Create cluster
4. Copy connection string
5. Update MONGODB_URI in .env
   mongodb+srv://username:password@cluster.mongodb.net/studenthub
```

### 3. Environment Variables

Create `backend/.env`:
```
NODE_ENV=development
PORT=5000
MONGODB_URI=mongodb://localhost:27017/studenthub
JWT_SECRET=your_super_secret_key_here_change_in_production
JWT_EXPIRE=7d
CLIENT_URL=http://localhost:3000
```

### 4. Start Frontend

Open `index.html` in browser or use local server:
```bash
# Using Python
python -m http.server 3000

# Using Node
npx http-server -p 3000
```

**Access:** http://localhost:3000

---

## 📁 PROJECT STRUCTURE

```
Student Hub/
├── backend/
│   ├── server.js           # Express server entry
│   ├── package.json        # Dependencies
│   ├── .env.example        # Environment template
│   ├── controllers/        # Business logic
│   │   ├── auth.js
│   │   ├── users.js
│   │   ├── notes.js
│   │   ├── jobs.js
│   │   ├── forum.js
│   │   ├── chat.js
│   │   ├── marketplace.js
│   │   └── notifications.js
│   ├── models/            # Database schemas
│   │   ├── User.js
│   │   ├── Note.js
│   │   ├── Job.js
│   │   ├── Post.js
│   │   ├── Message.js
│   │   ├── Group.js
│   │   ├── Item.js
│   │   └── Notification.js
│   ├── routes/            # API routes
│   ├── middleware/        # Custom middleware
│   │   ├── auth.js
│   │   ├── error.js
│   │   └── upload.js
│   └── uploads/          # User uploads
│
├── frontend/
│   ├── index.html        # Home page
│   ├── login.html        # Login page
│   ├── register.html     # Registration
│   ├── dashboard.html    # Main dashboard
│   ├── notes.html        # Notes listing
│   ├── jobs.html         # Jobs listing
│   ├── marketplace.html  # Marketplace
│   ├── forum.html        # Forum
│   ├── chat.html         # Chat interface
│   ├── css/
│   │   └── style.css    # Global styles
│   └── js/
│       ├── api.js        # API wrapper
│       ├── auth-handler.js
│       ├── app.js        # Common logic
│       ├── auth.js       # Auth flows
│       ├── chat.js       # Chat logic
│       └── ...
└── README.md
```

---

## 🔌 API DOCUMENTATION

### Authentication

**Register:**
```bash
POST /api/auth/register
{
  "name": "John Doe",
  "email": "john@university.edu",
  "password": "securepass123",
  "confirmPassword": "securepass123",
  "university": "MIT",
  "department": "Computer Science",
  "yearOfStudy": "Junior"
}
```

**Login:**
```bash
POST /api/auth/login
{
  "email": "john@university.edu",
  "password": "securepass123"
}

Response:
{
  "success": true,
  "token": "eyJhbGciOiJIUzI1NiIs...",
  "user": { ...userData }
}
```

**All subsequent requests must include:**
```
Authorization: Bearer eyJhbGciOiJIUzI1NiIs...
```

### Notes API

**Create Note:**
```bash
POST /api/notes
Authorization: Bearer {token}
{
  "title": "Newton's Laws of Motion",
  "description": "Complete study guide with examples",
  "content": "<h1>Laws of Motion</h1>...",
  "subject": "Physics",
  "course": "PHY101",
  "university": "MIT",
  "department": "Physics",
  "yearOfStudy": "Sophomore",
  "tags": "physics,mechanics,newton",
  "visibility": "public"
}
```

**Get Notes:**
```bash
GET /api/notes?search=physics&subject=Physics&page=1&limit=10
```

**Get Single Note:**
```bash
GET /api/notes/{noteId}
```

**Like Note:**
```bash
POST /api/notes/{noteId}/like
Authorization: Bearer {token}
```

**Add Comment:**
```bash
POST /api/notes/{noteId}/comment
Authorization: Bearer {token}
{
  "text": "Great notes!"
}
```

### Jobs API

**Post Job:**
```bash
POST /api/jobs
Authorization: Bearer {token}
{
  "title": "Junior Software Engineer",
  "company": {
    "name": "TechCorp",
    "logo": "url",
    "website": "techcorp.com",
    "description": "..."
  },
  "description": "We're looking for...",
  "requirements": ["JavaScript", "React", "MongoDB"],
  "responsibilities": ["Code", "Test", "Deploy"],
  "type": "Full-time",
  "category": "Technology",
  "location": "San Francisco, CA",
  "isRemote": true,
  "salary": {
    "currency": "USD",
    "min": 80000,
    "max": 120000
  },
  "deadline": "2024-12-31"
}
```

**Get Jobs:**
```bash
GET /api/jobs?category=Technology&type=Internship&page=1&limit=10
```

**Apply for Job:**
```bash
POST /api/jobs/{jobId}/apply
Authorization: Bearer {token}
```

### Marketplace API

**Create Item:**
```bash
POST /api/marketplace
Authorization: Bearer {token}
{
  "title": "Calculus Textbook",
  "description": "Used for one semester",
  "category": "Textbooks",
  "price": 45,
  "condition": "Good",
  "location": "Harvard Square",
  "university": "Harvard"
}
```

**Get Items:**
```bash
GET /api/marketplace?category=Textbooks&search=calculus
```

### Forum API

**Create Post:**
```bash
POST /api/forum
Authorization: Bearer {token}
{
  "title": "Study Group for Organic Chemistry",
  "content": "Looking for students interested in...",
  "category": "Study Group",
  "tags": "chemistry,organic,study"
}
```

**Get Posts:**
```bash
GET /api/forum?category=Study%20Group&search=chemistry
```

**Reply to Post:**
```bash
POST /api/forum/{postId}/reply
Authorization: Bearer {token}
{
  "content": "I'm interested! When should we meet?"
}
```

---

## 💾 DATABASE SETUP

### Collections & Schemas

**Users**
```javascript
{
  _id: ObjectId,
  name: String,
  email: String (unique),
  password: String (hashed),
  university: String,
  department: String,
  yearOfStudy: String,
  profilePicture: String,
  bio: String,
  skills: [String],
  interests: [String],
  followers: [UserId],
  following: [UserId],
  reputation: Number,
  isOnline: Boolean,
  lastLogin: Date,
  createdAt: Date,
  updatedAt: Date
}
```

**Notes**
```javascript
{
  _id: ObjectId,
  title: String,
  description: String,
  content: String,
  subject: String,
  university: String,
  author: UserId,
  tags: [String],
  likes: [UserId],
  comments: [{user, text, createdAt}],
  downloads: Number,
  views: Number,
  visibility: String (public/private/friends),
  createdAt: Date
}
```

**Jobs**
```javascript
{
  _id: ObjectId,
  title: String,
  company: {name, logo, website},
  description: String,
  requirements: [String],
  type: String (Full-time/Part-time/Internship),
  category: String,
  location: String,
  salary: {currency, min, max},
  postedBy: UserId,
  applicants: [{user, status, appliedAt}],
  views: Number,
  deadline: Date,
  createdAt: Date
}
```

### Create Indexes (for performance)

```javascript
// In MongoDB shell
db.users.createIndex({ email: 1 });
db.users.createIndex({ name: "text" });
db.notes.createIndex({ author: 1, createdAt: -1 });
db.notes.createIndex({ subject: 1 });
db.jobs.createIndex({ category: 1 });
db.jobs.createIndex({ title: "text", description: "text" });
db.posts.createIndex({ createdAt: -1 });
```

---

## 🔐 SECURITY BEST PRACTICES

### For Production:

1. **Enable HTTPS**
   - Get SSL certificate (Let's Encrypt is free)
   - Update CLIENT_URL in .env

2. **Environment Variables**
   - Never commit .env to git
   - Use strong JWT_SECRET
   - Rotate secrets regularly

3. **Database**
   - Enable MongoDB authentication
   - Use IP whitelist
   - Enable encryption at rest

4. **CORS**
   - Specify allowed origins in .env
   - Don't use "*" in production

5. **Rate Limiting**
   - Already implemented (15 min, 100 requests)
   - Adjust as needed

6. **Input Validation**
   - All routes validate input
   - Sanitize file uploads
   - Prevent NoSQL injection

---

## 🚀 DEPLOYMENT

### Deploy to Heroku

```bash
# 1. Create Heroku app
heroku create your-app-name

# 2. Set environment variables
heroku config:set JWT_SECRET=your_production_secret
heroku config:set MONGODB_URI=your_atlas_uri

# 3. Deploy
git push heroku main

# 4. Check logs
heroku logs --tail
```

### Deploy to AWS

```bash
# Use Elastic Beanstalk or EC2
# Update package.json scripts for production
# Configure security groups
# Set environment variables
# Deploy code
```

### Deploy Frontend to Netlify

```bash
# Install Netlify CLI
npm install -g netlify-cli

# Deploy
netlify deploy --prod --dir=.
```

---

## 🧪 TESTING

### Manual API Testing

```bash
# Using curl
curl -X POST http://localhost:5000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@test.com","password":"password123"}'

# Using Postman
# Import collection from postman/student-hub.postman_collection.json
```

### Frontend Testing

- Test login/register
- Create notes, jobs
- Search and filter
- Real-time chat
- Notifications

---

## 📊 MONITORING & LOGS

```bash
# View server logs
npm run dev

# Monitor database
# MongoDB Atlas dashboard: https://cloud.mongodb.com

# Check performance
# Use MongoDB Compass for visual monitoring
```

---

## 🆘 TROUBLESHOOTING

### MongoDB Connection Error
```
Solution: Ensure MongoDB service is running
# Linux/Mac
mongod

# Or check MongoDB Atlas connection string
```

### Port 5000 Already in Use
```
Solution: Change PORT in .env
# Or kill existing process
# Linux/Mac: killall -9 node
# Windows: taskkill /F /IM node.exe
```

### CORS Errors
```
Solution: Update CLIENT_URL in .env to match your frontend URL
```

### Authentication Failures
```
Solution: 
1. Check token in localStorage
2. Clear localStorage and re-login
3. Verify JWT_SECRET is same
```

---

## 📝 KEY FEATURES IMPLEMENTED

### ✅ Complete
- JWT Authentication with password hashing
- User profiles and following system
- Notes CRUD with likes, comments, downloads
- Job postings with applications
- Forum discussions with replies
- Marketplace item listing
- Real-time chat with Socket.io
- Notifications system
- Search and filtering
- File uploads
- Error handling & validation

### 🔄 Ready for Further Enhancement
- Email notifications (setup ready)
- Payment processing (Stripe ready)
- Image uploads to cloud (Cloudinary ready)
- Admin dashboard
- Advanced analytics
- Mobile app compatibility

---

## 📞 SUPPORT

For issues or questions:
1. Check troubleshooting section
2. Review API documentation
3. Check MongoDB logs
4. Review backend console output

---

## 📄 LICENSE

MIT License - Feel free to use and modify

---

**Happy Building! 🎓**
