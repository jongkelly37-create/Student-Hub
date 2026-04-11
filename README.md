<<<<<<< HEAD
<<<<<<< HEAD
# Student Hub - Professional Education Platform

A comprehensive web platform designed for students to connect, collaborate, and access opportunities within their educational community.

![Status](https://img.shields.io/badge/Status-Production%20Ready-brightgreen)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-orange)
[![License](https://img.shields.io/badge/License-Educational-blue)]()

---

## ✨ Key Features

### 📚 Study & Learning
- **Share Study Notes** - Upload, download, and organize academic notes
- **Discussion Forum** - Ask questions and engage in academic discussions  
- **Like & Comment** - Interact with community content
- **Search & Filter** - Find notes by subject, university, or course

### 💼 Career Development
- **Job Board** - Browse internships and employment opportunities
- **Job Applications** - Apply directly to positions
- **Saved Jobs** - Bookmark opportunities for later
- **Job Filtering** - Find roles matching your interests

### 🛍️ Marketplace
- **Buy & Sell** - Trade books, electronics, and essentials
- **Item Listings** - Create detailed product listings with images
- **User Ratings** - Build reputation through transactions
- **Secure Messaging** - Contact sellers safely

### 💬 Community & Networking  
- **Real-Time Chat** - Instant messaging with other students
- **Group Conversations** - Create study group chats
- **User Profiles** - Build your academic identity
- **Follow System** - Connect with and follow other students
- **Discussion Forum** - Share knowledge and ask questions

### 🔔 Smart Notifications
- **Real-Time Alerts** - Instant notifications for messages, comments, follows
- **Activity Tracking** - See who interacted with your content
- **Customizable Settings** - Control notification preferences

---

## 🛠️ Technology Stack

### Frontend
- **HTML5** - Semantic markup
- **CSS3** - Responsive design
- **Vanilla JavaScript** - Interactive features
- **Fetch API** - RESTful communication
- **Socket.io Client** - Real-time messaging
- **LocalStorage** - Session persistence

### Backend  
- **PHP 7.4+** - Server-side scripting
- **MySQL** - Relational database
- **JWT** - Secure authentication
- **Password Hashing** - Argon2ID algorithm
- **RESTful APIs** - Clean API design
- **Error Handling** - Comprehensive logging
- **Security Middleware** - CORS, rate limiting, input validation

---

## 🚀 Quick Start (2 Minutes)

### Prerequisites
- PHP 7.4+
- MySQL 5.7+
- Web server (Apache/Nginx) or PHP built-in server

### Step 1: Setup Database
```sql
-- Run the SQL schema
mysql -u root -p < php-backend/db/schema.sql
```

### Step 2: Start the Application
**Windows:** Double-click `start.bat`

**Or manually:**
```bash
# Start PHP server
cd php-backend && php -S localhost:8000

# In another terminal: Frontend
npx http-server -p 5501
```

### Step 3: Open Browser
Visit: **http://localhost:5501**

✅ **Done!** Register/login and explore all features.

# Option C: Using any static server
# Then open http://localhost:3000
```

### Step 5: Access the Platform
Open your browser and visit:
```
http://localhost:3000
```

## 📁 Project Structure

```
Student Hub/
├── backend/                 # Express.js server
│   ├── server.js
│   ├── package.json
│   ├── .env.example
│   ├── controllers/        # Business logic (8 controllers)
│   ├── models/            # MongoDB schemas (9 models)
│   ├── routes/            # API endpoints (8 route files)
│   ├── middleware/        # Auth, error handling, uploads
│   ├── uploads/           # User uploaded files
│   └── README.md
│
├── css/                   # Global styling
├── js/                    # Frontend logic
│   ├── api.js            # API wrapper
│   ├── auth-handler.js   # Authentication
│   ├── app.js            # Common utilities
│   └── ...
│
├── *.html                 # HTML pages
├── SETUP_GUIDE.md        # Complete setup instructions
├── API_DOCUMENTATION.md  # API reference
└── README.md            # This file
```

## 🔑 Key Technologies

| Tech | Purpose |
|------|---------|
| **Express.js** | Backend framework |
| **MongoDB** | NoSQL database |
| **Mongoose** | Database ODM |
| **JWT** | Token-based authentication |
| **Socket.io** | Real-time messaging |
| **bcryptjs** | Password hashing |
| **Multer** | File uploads |
| **CORS** | Cross-origin requests |
| **Helmet** | Security headers |

## 🔐 Security Features

✅ JWT-based authentication
✅ Password hashing with bcryptjs
✅ CORS configuration
✅ Rate limiting (100 req/15 min)
✅ Input validation and sanitization
✅ MongoDB injection prevention
✅ XSS protection with Helmet
✅ Secure file uploads
✅ Environment variable protection

## 📊 Database Models

The platform includes 9 MongoDB collections:
- **User** - Student profiles with reputation
- **Note** - Study materials with metadata
- **Job** - Career opportunities
- **Post** - Thread discussions
- **Message** - Private messaging
- **Group** - Chat groups
- **GroupMessage** - Group conversations
- **Item** - Marketplace listings
- **Notification** - User notifications

All models include proper indexing for performance.

## 🌐 API Overview

All endpoints are documented in [API_DOCUMENTATION.md](API_DOCUMENTATION.md).

### Authentication
```bash
POST   /api/auth/register         # Register new user
POST   /api/auth/login            # Login user
POST   /api/auth/logout           # Logout
GET    /api/auth/me               # Current user
```

### Users
```bash
GET    /api/users/{id}            # Get profile
PUT    /api/users/{id}            # Update profile
POST   /api/users/{id}/follow     # Follow user
GET    /api/users/{id}/followers  # Get followers
```

### Notes
```bash
POST   /api/notes                 # Create note
GET    /api/notes                 # List notes with filters
GET    /api/notes/{id}            # Get single note
POST   /api/notes/{id}/like       # Like note
POST   /api/notes/{id}/comment    # Add comment
```

### Jobs
```bash
POST   /api/jobs                  # Post job
GET    /api/jobs                  # List jobs with filters
GET    /api/jobs/{id}             # Get job details
POST   /api/jobs/{id}/apply       # Apply for job
POST   /api/jobs/{id}/save        # Save job
```

### Forum
```bash
POST   /api/forum                 # Create post
GET    /api/forum                 # List posts
POST   /api/forum/{id}/reply      # Reply to post
POST   /api/forum/{id}/like       # Like post
```

### Marketplace
```bash
POST   /api/marketplace           # Create listing
GET    /api/marketplace           # List items
GET    /api/marketplace/{id}      # Get item
POST   /api/marketplace/{id}/like # Like item
```

Plus additional endpoints for chat and notifications.

## 🚀 Deployment

### Deploy to Heroku
```bash
heroku create your-app-name
heroku config:set JWT_SECRET=your_secret
heroku config:set MONGODB_URI=your_uri
git push heroku main
heroku logs --tail
```

### Deploy to AWS
Use Elastic Beanstalk or EC2 with the provided setup guide.

### Deploy Frontend to Netlify
```bash
npm install -g netlify-cli
netlify deploy --prod --dir=.
```

See [SETUP_GUIDE.md](SETUP_GUIDE.md) for detailed deployment instructions.

## 🧪 Testing

### Manual API Testing
```bash
# Using curl
curl -X POST http://localhost:5000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@test.com","password":"password123"}'
```

### Test Accounts
Register new accounts at `/register.html`

### Test Features
- [ ] User registration & login
- [ ] Profile creation
- [ ] Create & share notes
- [ ] Post job opportunities
- [ ] List marketplace items
- [ ] Forum discussions
- [ ] Real-time chat
- [ ] Notifications

## 📚 Documentation

- **[SETUP_GUIDE.md](SETUP_GUIDE.md)** - Complete setup and deployment
- **[API_DOCUMENTATION.md](API_DOCUMENTATION.md)** - Full API reference
- **[backend/README.md](backend/README.md)** - Backend-specific docs

## 🔧 Configuration

### Environment Variables
Copy `.env.example` to `.env` and configure:

```env
# Server
NODE_ENV=development
PORT=5000

# Database
MONGODB_URI=mongodb://localhost:27017/studenthub

# Authentication
JWT_SECRET=your_super_secret_key_change_in_production
JWT_EXPIRE=7d

# Frontend
CLIENT_URL=http://localhost:3000

# Optional Services (ready for integration)
CLOUDINARY_NAME=your_cloudinary_name
STRIPE_PUBLIC_KEY=your_stripe_key
EMAIL_SERVICE=gmail
```

## 🆘 Troubleshooting

### MongoDB Connection Error
```
Solution: Ensure mongod is running or update MONGODB_URI for Atlas
```

### Port Already in Use
```bash
# Change PORT in .env
# or kill process on port 5000
# Linux/Mac: lsof -ti:5000 | xargs kill -9
# Windows: netstat -ano | findstr :5000
```

### CORS Errors
```
Solution: Update CLIENT_URL in .env to match frontend URL
```

### Token Errors
```
Solution: Clear localStorage and re-login
localStorage.clear()
```

See [SETUP_GUIDE.md](SETUP_GUIDE.md) for more troubleshooting.

## 📈 Performance Features

- **Database Indexing:** Optimized queries on frequently accessed fields
- **Rate Limiting:** Prevents abuse and DDoS attacks
- **Caching Ready:** Architecture supports Redis integration
- **Pagination:** All list endpoints support pagination
- **Search Optimization:** Full-text search on relevant fields
- **Connection Pooling:** MongoDB connection optimization

## 🛣️ Roadmap

### Coming Soon
- [ ] Email verification and notifications
- [ ] Payment integration (Stripe)
- [ ] Image upload to cloud (Cloudinary)
- [ ] Advanced search with filters
- [ ] User ratings and reviews
- [ ] Admin dashboard
- [ ] Analytics and insights
- [ ] Mobile app (React Native)
- [ ] Dark mode
- [ ] Multi-language support

## 🤝 Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open Pull Request

## 📝 License

This project is licensed under the MIT License - see LICENSE file for details.

## 📞 Support

### Getting Help
1. Check [SETUP_GUIDE.md](SETUP_GUIDE.md) for setup issues
2. Review [API_DOCUMENTATION.md](API_DOCUMENTATION.md) for API questions
3. Check browser console for frontend errors
4. Check terminal for backend errors
5. Review backend logs: `npm run dev`

### Common Issues
- **Can't connect to MongoDB?** - Check connection string and ensure MongoDB is running
- **Frontend can't reach API?** - Check CLIENT_URL in .env and CORS settings
- **Authentication failing?** - Clear localStorage and re-login

## ⭐ Show Your Support

If you find this project helpful:
- ⭐ Star the repository
- 🍴 Fork for your use
- 📢 Share with other students

## 👨‍💻 Author

Created as a comprehensive student platform for connecting and supporting the global student community.

---

**Happy Learning! 🎓**

**[Get Started Now →](SETUP_GUIDE.md)**
=======
# Student-Hub
A website built to help students in all Academic levels to study, find Jobs and also post in marketplace what they might want to sell or purchase.
>>>>>>> 05c37fb75d9a08874e301716bb15952ca57a1409
=======
# Student-Hub
A website built to help students in all Academic levels to study, find Jobs and also post in marketplace what they might want to sell or purchase.
>>>>>>> 42ad3303752d3cfed980c43e55ed8d2f264cafa9
