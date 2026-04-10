# Student Hub - Complete Setup & Deployment Guide

## 🚀 Quick Start (Choose One Option)

### ⚡ OPTION 1: DEMO MODE (No Setup Required - Test Immediately)
Perfect for testing the website layout and features without installation!

```bash
1. Open index.html in a browser OR
2. Run: npx http-server -p 5501
3. Visit: http://localhost:5501
4. Create account with any email/password
5. Login to access all features
```

**Demo Features:**
- Works immediately with in-memory storage
- Perfect for frontend testing and design review
- All pages and navigation work
- Sign up and login functionality

---

### 🔧 OPTION 2: LOCAL DEVELOPMENT (PHP + MySQL Setup - 10 Minutes)

#### Prerequisites
1. **PHP 7.4+** - [Download](https://windows.php.net/download/)
   - Or use **XAMPP** (PHP + MySQL bundled) - [Download](https://www.apachefriends.org/)
   - Or use **WAMP/LAMP** stack

2. **MySQL 5.7+** - [Download](https://dev.mysql.com/downloads/mysql/)
   - Usually included in XAMPP/WAMP

3. **Node.js** - [Download](https://nodejs.org/) (for frontend server)

#### Step 1: Install PHP & MySQL
```bash
# If using XAMPP:
1. Download and install XAMPP
2. Start Apache and MySQL from XAMPP Control Panel
3. Go to http://localhost/phpmyadmin

# If standalone:
1. Install PHP and add to PATH
2. Install MySQL and add to PATH
```

#### Step 2: Create Database
```bash
# Open MySQL command line or phpMyAdmin
# Run this SQL:

CREATE DATABASE student_hub;
USE student_hub;

-- Copy all SQL from php-backend/db/schema.sql and paste it here
```

Or via command line:
```bash
mysql -u root -p < php-backend/db/schema.sql
```

#### Step 3: Configure Database
Edit `php-backend/config/Database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Your MySQL username
define('DB_PASS', '');             // Your MySQL password (leave empty if none)
define('DB_NAME', 'student_hub');
define('JWT_SECRET', 'your-unique-secret-key-min-32-chars-long');
```

#### Step 4: Start Servers

**Terminal 1 - Backend:**
```bash
cd php-backend
php -S localhost:8000
```

**Terminal 2 - Frontend:**
```bash
cd path/to/Student\ hub
npx http-server -p 5501
```

**Or use the automated script:**
```bash
# Windows
.\start.bat

# Mac/Linux
./start.sh
```

#### Step 5: Test
- Open: http://localhost:5501
- Click **Register**
- Create an account
- Login
- Explore all features

---

### ☁️ OPTION 3: DEPLOY TO PRODUCTION

#### A. Heroku (Free tier available)

```bash
# 1. Install Heroku CLI
# https://devcenter.heroku.com/articles/heroku-cli

# 2. Login
heroku login

# 3. Create app
heroku create your-app-name

# 4. Add environment variables
heroku config:set JWT_SECRET=your-secret-key-here

# 5. Add MySQL database (use PlanetScale or Heroku MySQL)
heroku config:set DATABASE_URL=mysql://user:pass@host/db

# 6. Deploy
git push heroku main
```

#### B. DigitalOcean Droplet

```bash
# 1. Create Ubuntu 20.04+ Droplet
# 2. SSH into server
ssh root@your_ip

# 3. Install dependencies
apt update && apt upgrade
apt install php apache2 php-mysql mysql-server

# 4. Upload files via SCP or Git
git clone your-repo
cd Student\ hub/php-backend

# 5. Configure Apache virtual host
# Edit /etc/apache2/sites-available/student-hub.conf

# 6. Restart Apache
systemctl restart apache2
```

#### C. Shared Hosting (Hostinger, Bluehost, etc.)

```bash
1. Upload files via FTP/File Manager
2. Create MySQL database via cPanel/Plesk
3. Import schema.sql via phpMyAdmin
4. Update Database.php with hosting credentials
5. Set domain DNS to hosting IP address
6. Access via your domain
```

---

## 📋 Configuration for Production

### Update API Base URL
Edit `js/api.js` line 6:

```javascript
// For production
this.baseURL = 'https://api.yourdomain.com';

// For self-hosted
this.baseURL = 'https://yourdomain.com/api';
```

### Update Frontend URL
Edit `php-backend/config/Database.php`:

```php
define('FRONTEND_URL', 'https://yourdomain.com');
define('API_URL', 'https://api.yourdomain.com');
```

### Enable HTTPS
- Get SSL certificate from Let's Encrypt (free)
- Configure your hosting to redirect HTTP → HTTPS

---

## 🧪 Testing Checklist

### Before Going Live
- [ ] User Registration Works
- [ ] Login/Logout Works
- [ ] Profile Page Loads
- [ ] Feed/Posts Load
- [ ] Upload Files (Notes, Images)
- [ ] Search Functions Work
- [ ] Mobile Responsive (Test on phone)
- [ ] All Navigation Links Work
- [ ] No Console Errors (F12 DevTools)

### Test Login
```bash
# Create test account
Email: test@example.com
Password: Test123!

# Or use any email/password in demo mode
```

---

## 🔍 Troubleshooting

### "Cannot connect to API"
- Check if backend is running: `http://localhost:8000/api/health`
- Check CORS settings in `php-backend/config/Database.php`
- Check browser console for specific errors (F12)

### "Database connection error"
- Verify MySQL is running
- Check credentials in `Database.php`
- Confirm database exists: `SHOW DATABASES;`
- Check user permissions

### "Page redirects to login"
- Clear browser localStorage: DevTools → Application → Local Storage → Clear
- Try incognito/private mode
- Check auth token in localStorage

### "Upload doesn't work"
- Check folder permissions: `chmod 777 uploads/`
- Check max upload size in `Database.php`
- Check disk space

---

## 📱 API Endpoints Reference

### Auth
```
POST /api/auth/register       - Register new user
POST /api/auth/login          - Login with email/password
POST /api/auth/logout         - Logout
GET  /api/auth/me             - Get current user
```

### Users
```
GET  /api/users/{id}          - Get user profile
PUT  /api/users/profile       - Update profile
POST /api/users/avatar        - Upload avatar
```

### Posts/Feed
```
GET  /api/posts               - Get all posts
POST /api/posts               - Create post
GET  /api/posts/{id}          - Get post details
```

### Notes
```
GET  /api/notes               - Get all notes
POST /api/notes               - Create note
GET  /api/notes/{id}          - Get note
DELETE /api/notes/{id}        - Delete note
```

---

## 🔐 Security Best Practices

1. **Change JWT_SECRET**
   ```php
   // Generate a strong key (at least 32 chars)
   define('JWT_SECRET', 'your-very-long-random-secret-key-here');
   ```

2. **Enable HTTPS**
   - Never send passwords over HTTP
   - Let's Encrypt provides free SSL

3. **Keep Dependencies Updated**
   ```bash
   npm update
   composer update  # if using PHP composer
   ```

4. **Regular Backups**
   ```bash
   mysqldump -u root -p student_hub > backup.sql
   ```

5. **Monitor Logs**
   - Check error logs regularly
   - Set up alerts for suspicious activity

---

## 📞 Support Resources

- **PHP Issues**: https://www.php.net/docs.php
- **MySQL Issues**: https://dev.mysql.com/doc/
- **JavaScript**: https://developer.mozilla.org/en-US/docs/Web/JavaScript
- **Deployment**: https://devcenter.heroku.com/, https://www.digitalocean.com/docs/
- **Free hosting** (limited): Netlify, Vercel (frontend only)

---

## 🎯 Next Steps

1. **Choose your deployment option** (DEMO/Local/Production)
2. **Follow the setup steps** for your chosen option
3. **Test all features** using the checklist above
4. **Deploy to production** when ready
5. **Monitor and maintain** your live site

---

**Last Updated:** April 2026
**Version:** 2.0 - Professional Release
