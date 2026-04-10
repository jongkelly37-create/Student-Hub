# 🚀 Student Hub - Start Here (Choose Your Path)

## ⚡ QUICKEST WAY TO TEST (2 Minutes - No Installation)

### Option A: Demo Mode (In-Memory Storage)
```bash
# Option 1: Using Python (if installed)
python -m http.server 5501

# Option 2: Using Node.js (if installed)
npx http-server -p 5501

# Then open browser:
http://localhost:5501
```

**Demo Features:**
- ✅ Create account with any email/password
- ✅ Login works
- ✅ All pages load
- ✅ Navigation works
- ✅ Perfect for UI/UX testing
- ⚠️ Data stored in browser (lost on refresh)

---

## 🔧 LOCAL DEVELOPMENT (5-10 Minutes Setup)

### Prerequisites
1. **PHP 7.4+**
   - Windows: Use XAMPP (free) or download from windows.php.net
   - Mac/Linux: Usually pre-installed or use Homebrew
   
2. **MySQL 5.7+**
   - Windows: Use XAMPP or download from dev.mysql.com
   - Mac: Use Homebrew → `brew install mysql`
   - Linux: `sudo apt install mysql-server`

3. **Node.js** (optional for frontend server)
   - Download from nodejs.org

### Setup Steps

#### 1️⃣ Start MySQL
```bash
# Windows (XAMPP)
- Open XAMPP Control Panel
- Click "Start" next to MySQL

# Mac
brew services start mysql

# Linux
sudo systemctl start mysql
```

#### 2️⃣ Create Database
```bash
# Connect to MySQL
mysql -u root -p
# Press Enter if no password

# Then run inside MySQL:
CREATE DATABASE student_hub;
USE student_hub;
SOURCE php-backend/db/schema.sql;
EXIT;
```

Or simpler:
```bash
mysql -u root < php-backend/db/schema.sql
```

#### 3️⃣ Configure Database
Edit: `php-backend/config/Database.php`

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');             // Your MySQL password (leave blank if none)
define('DB_NAME', 'student_hub');
define('JWT_SECRET', 'change-this-to-random-32-chars-min');
```

#### 4️⃣ Start Servers

**Terminal 1 - Backend:**
```bash
cd php-backend
php -S localhost:8000
```

**Terminal 2 - Frontend:**
```bash
cd Student\ hub  (or wherever your project is)
npx http-server -p 5501
```

#### 5️⃣ Visit Website
```
http://localhost:5501
```

---

## ☁️ DEPLOY TO PRODUCTION (Heroku Example)

### Prerequisites
- Heroku account (free): heroku.com
- Git installed: git-scm.com
- Heroku CLI: devcenter.heroku.com/articles/heroku-cli

### Deploy Steps

```bash
# 1. Login to Heroku
heroku login

# 2. Create app
heroku create your-app-name

# 3. Set secret key
heroku config:set JWT_SECRET=your-long-random-key-here

# 4. Add MySQL database (use free Heroku MySQL or PlanetScale)
# Go to Heroku Dashboard → Add-ons → Search "MySQL"
# Or use PlanetScale free tier: planetscale.com

# 5. Deploy code
git init
git add .
git commit -m "Initial commit"
git push heroku main

# 6. View app
heroku open

# 7. Check logs
heroku logs --tail
```

---

## 🐛 TROUBLESHOOTING

### "Cannot connect to API"
```bash
# Check if backend is running
curl http://localhost:8000/api/health

# If error, visit:
# Terminal 1: cd php-backend && php -S localhost:8000
```

### "Login/Register not working"
- **In Demo Mode?** Works immediately, try creating account
- **With Backend?** Check:
```bash
# Is database running?
mysql -u root -p (should connect)

# Is database created?
mysql -u root -e "USE student_hub; SHOW TABLES;" (should list tables)

# Check config file
php-backend/config/Database.php (credentials correct?)
```

### "Database connection error"
```bash
# 1. Restart MySQL
# Windows: XAMPP Control Panel → Restart MySQL
# Mac: brew services restart mysql
# Linux: sudo systemctl restart mysql

# 2. Check database exists
mysql -u root -e "SHOW DATABASES;" | grep student_hub

# 3. If not exists, create it
mysql -u root < php-backend/db/schema.sql
```

### "Page redirects to login when shouldn't"
- Clear browser cache and localStorage:
  - File deleted (Ctrl+Shift+Delete)
  - DevTools → Application → Local Storage → Clear All
  - Try in Incognito/Private mode

### "404 errors for pages"
- Files must be in correct location:
  - `index.html` → in root
  - `login.html` → in root
  - `feed.html` → in root
  - `js/api.js` → in `js` folder
  - All lowercase, no spaces in filenames

---

## 📱 Features to Test

### Basic Flow
1. ✅ Open http://localhost:5501
2. ✅ Click "Register" or "Sign Up"
3. ✅ Create account with email/password
4. ✅ Login with credentials
5. ✅ Visit Feed page
6. ✅ Visit Profile page
7. ✅ Create a post/note
8. ✅ Search for content
9. ✅ Logout

### Advanced Testing
- [ ] Upload profile picture
- [ ] Post on feed
- [ ] Upload notes
- [ ] Create job posting
- [ ] Search notes by keywords
- [ ] Check admin dashboard (if admin)
- [ ] Test on mobile (F12 DevTools → Toggle Device)

---

## 📚 API Reference (Backend Only)

### Authentication
```javascript
// Register
POST /api/auth/register
{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "university": "MIT",
  "department": "CS",
  "year_of_study": "Junior"
}

// Login
POST /api/auth/login
{
  "email": "john@example.com",
  "password": "password123"
}

// Logout
POST /api/auth/logout

// Get current user
GET /api/auth/me
```

### Posts/Feed
```javascript
GET  /api/posts              // Get all posts
POST /api/posts              // Create post
GET  /api/posts/{id}         // Get single post
POST /api/posts/{id}/like    // Like post
```

### Notes
```javascript
GET  /api/notes              // Get all notes
POST /api/notes              // Create note
GET  /api/notes/{id}         // Get note
END /api/notes/{id}          // Delete note
```

### Jobs
```javascript
GET  /api/jobs               // Get all jobs
POST /api/jobs               // Post job
GET  /api/jobs/{id}          // Get job
POST /api/jobs/{id}/apply    // Apply for job
```

---

## 🔐 Security Checklist

- [ ] Changed JWT_SECRET to random 32+ char key
- [ ] Changed MySQL password from default
- [ ] Set DATABASE_URL in production
- [ ] Enabled HTTPS on production domain
- [ ] Set FRONTEND_URL to production domain in config
- [ ] Tested file upload limits
- [ ] Tested SQL injection (should fail safely)
- [ ] Tested XSS protection (should fail safely)

---

## 📞 Need Help?

### Common Issues & Fixes

| Issue | Fix |
|-------|-----|
| Port 5501 already in use | `npx http-server -p 5502` (use different port) |
| Port 8000 already in use | `php -S localhost:8001` (use different port) |
| Can't find php command | Add PHP to PATH or use full path: `C:\php\php.exe` |
| MySQL won't start | Check MySQL service, restart computer |
| "Database doesn't exist" | Run: `mysql -u root < php-backend/db/schema.sql` |
| "403 Forbidden" errors | Check file permissions: `chmod 755 uploads/` |

### Useful Commands

```bash
# Check if PHP is installed
php --version

# Check if MySQL is running
mysql -u root -p -e "SELECT 1;"

# Check if port is in use (Windows)
netstat -a -n -o | find "5501"

# Check if port is in use (Mac/Linux)
lsof -i :5501

# Stop PHP server (graceful)
# Press Ctrl+C in the terminal

# View PHP error log
# Windows: Application Event Viewer
# Mac/Linux: tail -f /var/log/php-errors.log
```

---

## ✅ Verification Checklist

### Before Showing to Others
- [ ] Try to register - works
- [ ] Try to login - works
- [ ] Navigate to feed - works
- [ ] Navigate to profile - works
- [ ] Create a post/note - works
- [ ] Mobile view works (F12)
- [ ] No console errors (F12)
- [ ] Responsive design looks good
- [ ] All links work
- [ ] Images load correctly

### Before Production
- [ ] Database backed up
- [ ] SSL certificate installed
- [ ] Environment variables set
- [ ] File uploads to correct folder
- [ ] Rate limiting enabled
- [ ] Error logging to file
- [ ] Admin can manage users
- [ ] Tested with different browsers
- [ ] Tested on mobile devices
- [ ] Performance is acceptable

---

## 📖 Project Structure

```
Student Hub/
├── index.html              # Landing page
├── login.html              # Login page
├── register.html           # Registration page
├── dashboard.html          # User dashboard
├── feed.html               # Social feed
├── profile.html            # User profile
├── jobs.html               # Job listings
├── notes.html              # Shared notes
├── marketplace.html        # Buy/sell items
├── forum.html              # Discussion forum
├── chat.html               # Messaging
├── admin-dashboard.html    # Admin panel
│
├── css/
│   └── style.css           # Global styles
│
├── js/
│   ├── api.js              # API service (WORKS IN DEMO & PRODUCTION)
│   ├── auth-handler.js     # Authentication logic
│   ├── app.js              # General utilities
│   └── *.js                # Feature-specific scripts
│
├── php-backend/
│   ├── index.php           # API router
│   ├── config/
│   │   └── Database.php    # Database config (EDIT THIS)
│   ├── api/
│   │   ├── auth.php
│   │   ├── users.php
│   │   ├── notes.php
│   │   ├── jobs.php
│   │   ├── forum.php
│   │   ├── chat.php
│   │   └── marketplace.php
│   ├── helpers/
│   │   ├── JWT.php
│   │   ├── Password.php
│   │   ├── Validator.php
│   │   └── Response.php
│   └── db/
│       └── schema.sql      # Database structure (IMPORT THIS)
│
├── uploads/                # User uploaded files
├── COMPLETE_SETUP_GUIDE.md # This file
└── README.md               # Project overview
```

---

**Last Updated:** April 2026
**Status:** ✅ Ready for Testing & Production
**Version:** 2.0 Professional Release

Start with Demo Mode, then upgrade to Local Development, then Deploy to Production!
