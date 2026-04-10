# PHP Backend Quick Start - 5 Minute Setup

## 🚀 5-Minute Setup

### Step 1: Import Database (2 minutes)

```bash
# Open MySQL and run this:
mysql -u root -p < "php-backend/db/schema.sql"

# OR paste the schema file content in MySQL Workbench or phpMyAdmin
```

### Step 2: Configure Database (1 minute)

Edit `php-backend/config/Database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // ← Change this
define('DB_PASS', '');              // ← Change this (your MySQL password)
define('DB_NAME', 'student_hub');
```

### Step 3: Set JWT Secret (1 minute)

Edit `php-backend/config/Database.php`:

```php
define('JWT_SECRET', 'your-super-secret-key-min-32-chars-change-me');
// Change to something strong like: abc123def456ghij789klmnopqrstu
```

### Step 4: Test the API (1 minute)

```bash
# Test health check
curl http://localhost:5000/api/health

# Expected response:
# {"success":true,"status":200,"message":"API is running","data":{"status":"OK"}...}
```

## 🔑 First User Registration

```bash
curl -X POST http://localhost:5000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "university": "Harvard University",
    "department": "Computer Science",
    "year_of_study": "Sophomore"
  }'
```

Response includes JWT token - save it!

## 📝 Common First Tasks

### Login User
```bash
curl -X POST http://localhost:5000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### Get Current User
```bash
curl http://localhost:5000/api/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Create Study Note
```bash
curl -X POST http://localhost:5000/api/notes \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "title": "Algorithms Basics",
    "description": "Introduction to algorithms",
    "subject": "Computer Science",
    "content": "Bubble sort, Quick sort, Merge sort...",
    "is_public": true
  }'
```

### Post a Job
```bash
curl -X POST http://localhost:5000/api/jobs \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "title": "Full Stack Developer",
    "company": "Tech Company",
    "description": "Looking for developers",
    "job_type": "Full-time"
  }'
```

## 📊 Database Overview

23 tables created:
- users, notes, jobs, marketplace_items, forum_posts, messages, notifications, etc.

All with proper relationships and performance indexes!

## 🔐 Authentication

1. Register → Get account
2. Login → Get JWT token
3. Use token in `Authorization: Bearer TOKEN` header
4. Token expires in 30 days

## 📂 File Upload

Files uploaded to:
- `uploads/profiles/` - Profile pics (10MB max)
- `uploads/images/` - General images
- `uploads/notes/` - Note documents
- `uploads/marketplace/` - Product images
- `uploads/resumes/` - Job resumes

## ✅ Verification

```bash
# Check database imported
mysql -u root -p student_hub -e "SHOW TABLES;"

# Should show 23 tables

# Check API running
curl http://localhost:5000/api/health

# Test user registration
curl -X POST http://localhost:5000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Test","email":"test@example.com","password":"pass123","university":"Harvard","department":"CS","year_of_study":"Sophomore"}'
```

## 🆘 Troubleshooting

| Issue | Solution |
|-------|----------|
| Cannot connect to DB | Check credentials in config/Database.php |
| 404 errors | Enable mod_rewrite in Apache |
| Permission denied uploads | `chmod 755 php-backend/uploads/` |
| Token invalid | User needs to login again |
| API not responding | Check PHP server is running |

## 𝌐 API Base Endpoints

```
POST   /api/auth/register
POST   /api/auth/login
GET    /api/auth/me
POST   /api/notes
GET    /api/notes
GET    /api/jobs
POST   /api/jobs
GET    /api/forum
POST   /api/forum
POST   /api/chat/messages
GET    /api/notifications
```

Full API docs in `php-backend/README.md`

## 🎯 Next Steps

1. Import database schema
2. Update database config
3. Change JWT secret
4. Test endpoints with cURL
5. Open frontend in browser
6. Register and test features

---

**Ready!** Your professional PHP backend is operational 🚀
