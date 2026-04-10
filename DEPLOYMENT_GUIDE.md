# Student Hub - Deployment & Hosting Guide

This guide will help you deploy the Student Hub platform to production and make it accessible online.

---

## Table of Contents
1. [Pre-Deployment Checklist](#pre-deployment-checklist)
2. [Choosing a Hosting Provider](#choosing-a-hosting-provider)
3. [Database Hosting (MongoDB)](#database-hosting-mongodb)
4. [Backend Deployment](#backend-deployment)
5. [Frontend Deployment](#frontend-deployment)
6. [Domain Setup](#domain-setup)
7. [SSL/HTTPS Configuration](#sslhttps-configuration)
8. [Post-Deployment Verification](#post-deployment-verification)
9. [Monitoring & Maintenance](#monitoring--maintenance)

---

## Pre-Deployment Checklist

Before deploying to production, complete these tasks:

### Code Review
- [ ] Remove all `console.log()` debug statements
- [ ] Review all error messages for user-friendliness
- [ ] Check for hardcoded localhost URLs
- [ ] Verify no sensitive data in comments
- [ ] Update API endpoints from http/localhost to https/domain

### Security
- [ ] Change `JWT_SECRET` to a strong random string:
  ```bash
  node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"
  ```
- [ ] Set `NODE_ENV=production`
- [ ] Enable HTTPS only
- [ ] Set `JWT_EXPIRE` to reasonable value (e.g., 7d, not 30d)
- [ ] Review CORS origins - should not include localhost
- [ ] Ensure `.env` is in `.gitignore` (not in repository)
- [ ] Update `secure` flag in cookie options

### Performance
- [ ] Minify CSS and JavaScript (optional but recommended)
- [ ] Enable gzip compression on server
- [ ] Add CDN for static assets (optional)
- [ ] Test with production database size
- [ ] Verify database indexes are created

### Testing
- [ ] Run full testing suite locally
- [ ] Test on staging/production-like environment
- [ ] Verify response times are acceptable
- [ ] Test error handling scenarios
- [ ] Confirm all features work

### Configuration
- [ ] Update all URLs to use production domain
- [ ] Set appropriate rate limiting
- [ ] Configure backup strategy
- [ ] Plan for monitoring and logging

---

## Choosing a Hosting Provider

### Backend Hosting Options

#### Option 1: Heroku (Easiest for Beginners)
**Pros**: Simple deployment, free tier available, built-in MongoDB support  
**Cons**: Limited free tier, slower performance than alternatives  
**Cost**: Free tier or $5-7/month  

#### Option 2: Railway (Recommended)
**Pros**: Modern interface, good free tier, auto-deployment from GitHub  
**Cons**: Limited free tier hours  
**Cost**: Free tier or pay-as-you-go (~$5-10/month)  

#### Option 3: Render (Free & Easy)
**Pros**: Free tier available, auto-deploy from GitHub  
**Cons**: Services spin down after inactivity  
**Cost**: Free or $7/month  

#### Option 4: DigitalOcean (Most Popular)
**Pros**: Affordable, reliable, full control  
**Cons**: More setup required, manual deployment  
**Cost**: $4-5/month for basic droplet  

#### Option 5: AWS / Google Cloud / Azure
**Pros**: Scalable, powerful, professional  
**Cons**: Complex setup, can be expensive  
**Cost**: Variable, often $10-20+/month  

### Frontend Hosting Options

#### Option 1: Vercel (Best for Frontend)
**Pros**: Optimized for web apps, instant deployment from GitHub, free tier  
**Cons**: Limited backend capabilities  
**Cost**: Free tier or $20/month  

#### Option 2: Netlify (Great Alternative)
**Pros**: Simple deployment, good free tier  
**Cons**: Limited backend  
**Cost**: Free tier or $20/month  

#### Option 3: GitHub Pages (Free)
**Pros**: Completely free  
**Cons**: Static only, no backend support  
**Cost**: Free  

#### Option 4: Same Server as Backend
**Pros**: Simple, one server to manage  
**Cons**: Single point of failure  
**Cost**: Same as backend  

---

## Database Hosting (MongoDB)

### Option 1: MongoDB Atlas (Recommended)
MongoDB's official hosting service. Most popular choice for production.

#### Setup Steps:
1. Go to [mongodb.com/cloud/atlas](https://www.mongodb.com/cloud/atlas)
2. Sign up for free account
3. Create a new cluster:
   - Choose cloud provider (AWS, Google Cloud, Azure)
   - Select free tier if available
   - Choose nearest region to your users
4. Create database credentials:
   - Add Database User with strong password
   - Configure IP whitelist
5. Get connection string:
   ```
   mongodb+srv://username:password@cluster.mongodb.net/studenthub?retryWrites=true&w=majority
   ```
6. Update `.env` with connection string:
   ```env
   MONGODB_URI=mongodb+srv://username:password@cluster.mongodb.net/studenthub
   ```

#### Security Configuration:
- Set `requireAuth` to `true`
- Use strong passwords (MongoDB generates suggestions)
- Configure IP whitelist to allow only your server IPs
- Enable network access rules
- Enable encryption at rest (paid tier)

### Option 2: Self-Hosted MongoDB
If you want to manage MongoDB yourself on a VPS:
```bash
# On your server
sudo apt-get install mongodb
sudo systemctl start mongodb
sudo systemctl enable mongodb
```

Then connect with:
```env
MONGODB_URI=mongodb://username:password@your-server-ip:27017/studenthub
```

### Backup Strategy
- Enable automatic backups in MongoDB Atlas
- Configure backup frequency (daily/weekly)
- Test restore procedures regularly
- Keep offsite backups if self-hosted

---

## Backend Deployment

### Method 1: Deploy to Heroku

**Prerequisites**: Git, Heroku CLI

```bash
# 1. Create Heroku account at heroku.com
# 2. Install Heroku CLI
npm install -g heroku

# 3. Login to Heroku
heroku login

# 4. Create new app
heroku create student-hub-app

# 5. Set environment variables
heroku config:set NODE_ENV=production
heroku config:set JWT_SECRET=your-strong-secret-here
heroku config:set MONGODB_URI=mongodb+srv://user:pass@cluster.mongodb.net/studenthub
heroku config:set CLIENT_URL=https://your-domain.com

# 6. Deploy
git push heroku main

# 7. View logs
heroku logs --tail

# 8. Get URL
heroku open
```

**Important**: Update the generated URL in frontend `api.js`

### Method 2: Deploy to Railway

**Prerequisites**: GitHub account, Railway account

```bash
# 1. Go to railway.app
# 2. Sign in with GitHub
# 3. Click "New Project" → "Deploy from GitHub repo"
# 4. Select your Student Hub repository
# 5. Add services:
#    - Node.js backend
#    - MongoDB (Railway can provide)
# 6. Set environment variables:
#    - NODE_ENV=production
#    - JWT_SECRET=your-secret
#    - MONGODB_URI=your-connection-string
#    - CLIENT_URL=https://your-domain.com
# 7. Railway auto-deploys from pushed commits
```

### Method 3: Deploy to DigitalOcean App Platform

```bash
# 1. Create DigitalOcean account
# 2. Go to App Platform
# 3. Click "Create App" → Connect GitHub repo
# 4. Configure:
#    - Root directory: backend
#    - Build: npm install
#    - Run: npm start
# 5. Set environment variables
# 6. Select database: Managed MongoDB
# 7. Deploy
```

### Method 4: Manual Deployment to VPS

```bash
# On your VPS/server
# 1. Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt-get install -y nodejs

# 2. Install MongoDB
sudo apt-get install -y mongodb

# 3. Clone repository
git clone https://github.com/your-username/student-hub.git
cd student-hub/backend

# 4. Install dependencies
npm install

# 5. Create .env file
nano .env
# Paste configuration with production values

# 6. Start with PM2 (process manager)
npm install -g pm2
pm2 start server.js --name "studenthub"
pm2 startup
pm2 save

# 7. Setup Nginx reverse proxy
sudo apt-get install -y nginx
# Configure nginx to proxy requests to port 5000

# 8. Setup SSL with Let's Encrypt
sudo apt-get install -y certbot python3-certbot-nginx
sudo certbot certonly --nginx -d your-domain.com
```

### Environment Variables for Production

```env
# .env for production
NODE_ENV=production
PORT=5000
MONGODB_URI=mongodb+srv://username:password@cluster.mongodb.net/studenthub
JWT_SECRET=<long-random-string-from-crypto>
JWT_EXPIRE=7d
JWT_COOKIE_EXPIRE=7
CLIENT_URL=https://your-domain.com
SERVER_URL=https://api.your-domain.com
REQUIRE_EMAIL_VERIFICATION=true
EMAIL_SERVICE=gmail
EMAIL_USER=your-email@gmail.com
EMAIL_PASSWORD=your-app-password
```

---

## Frontend Deployment

### Method 1: Deploy to Vercel

```bash
# 1. Create Vercel account at vercel.com
# 2. Install Vercel CLI
npm install -g vercel

# 3. Deploy
vercel

# 4. Follow prompts:
#    - Link to GitHub account
#    - Select repository
#    - Configure project root (frontend directory)

# 5. Set environment variables in Vercel dashboard:
VITE_API_URL=https://api.your-domain.com
```

### Method 2: Deploy to Netlify

```bash
# 1. Create Netlify account
# 2. Connect GitHub repository
# 3. Configure:
#    - Base directory: (leave empty or ./)
#    - Build command: (leave empty - static files)
#    - Publish directory: ./ or public/
# 4. Deploy
```

### Method 3: Deploy to GitHub Pages

```bash
# 1. Push frontend HTML/CSS/JS to GitHub
# 2. Go to repository Settings → Pages
# 3. Select source: Deploy from a branch
# 4. Select branch: main
# 5. Site published at https://username.github.io/student-hub

# Note: Frontend must be static HTML (no build step required)
```

### Method 4: Deploy Same Server as Backend

If hosting on same server as backend:

```bash
# Create public directory
mkdir -p backend/public

# Copy frontend files
cp -r *.html css/ js/ backend/public/

# In server.js, add static file serving
app.use(express.static('public'));
```

### Update API URLs for Production

In `js/api.js`, update the baseURL detection:

```javascript
this.baseURL = window.location.hostname === 'localhost' 
  ? 'http://localhost:5000/api'
  : 'https://api.your-domain.com/api';
```

Or set it directly for production:

```javascript
this.baseURL = process.env.REACT_APP_API_URL || '/api';
```

---

## Domain Setup

### Purchase Domain
1. Go to domain registrar:
   - Namecheap
   - GoDaddy
   - Google Domains
   - Cloudflare
2. Search for available domain
3. Purchase for 1-2 years

### Configure DNS Records

For **separate frontend and backend servers**:

```
Domain: your-domain.com
Frontend A record: points to Vercel/Netlify IP
Backend CNAME: api.your-domain.com → your-backend-server
```

For **same server**:

```
Domain: your-domain.com
A record: points to your VPS IP address
```

### DNS Configuration Example:

| Type | Name | Value |
|------|------|-------|
| A | @ | your-vps-ip (e.g., 123.45.67.89) |
| A | www | your-vps-ip |
| CNAME | api | your-backend.herokuapp.com |
| CNAME | mail | mail.your-domain.com |

---

## SSL/HTTPS Configuration

### Let's Encrypt (Free)

**For Heroku:**
Heroku provides free SSL by default - no additional setup needed.

**For Railway:**
Railway provides free SSL automatically.

**For Self-Hosted VPS:**
```bash
sudo apt-get install certbot python3-certbot-nginx
sudo certbot certonly --standalone -d your-domain.com -d api.your-domain.com
# Certs stored in /etc/letsencrypt/live/your-domain.com/

# Configure auto-renewal
sudo certbot renew --dry-run
```

**For other services:**
Check their SSL documentation - most provide free SSL.

### Update Backend Configuration

```env
# For HTTPS
SECURE_COOKIES=true
SAME_SITE=strict

# In server.js
const options = {
  expires: new Date(...),
  httpOnly: true,
  secure: process.env.NODE_ENV === 'production', // Require HTTPS
  sameSite: 'strict'
};
```

---

## Post-Deployment Verification

### 1. Test API Endpoints
```bash
# Test from command line
curl https://api.your-domain.com/api/health

# Should return:
# {"status":"OK","timestamp":"2024-01-15T10:30:45.123Z"}
```

### 2. Test Authentication
```bash
# Test registration
curl -X POST https://api.your-domain.com/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{"name":"Test","email":"test@example.com",...}'

# Test login
curl -X POST https://api.your-domain.com/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"..."}'
```

### 3. Test Frontend
1. Open https://your-domain.com in browser
2. Test registration
3. Test login
4. Test all features
5. Check browser console for errors (F12)

### 4. Check HTTPS
1. Visit https://your-domain.com (not http)
2. Check SSL certificate is valid
3. Verify no mixed content warnings

### 5. Test CORS
```bash
curl -X OPTIONS https://api.your-domain.com/api/auth/login \
  -H "Origin: https://your-domain.com" \
  -H "Access-Control-Request-Method: POST" \
  -v

# Should see Access-Control-Allow-Origin header
```

### 6. Test Database
```bash
# In MongoDB Atlas dashboard:
# 1. Check connection count
# 2. Verify queries are being logged
# 3. Check storage space used
# 4. Monitor performance
```

---

## Monitoring & Maintenance

### Enable Logging
```env
NODE_ENV=production
LOG_LEVEL=info
LOG_FILE=/var/log/studenthub/app.log
```

### Monitor Performance
- Setup error tracking: Sentry, LogRocket, or similar
- Monitor database performance in MongoDB Atlas
- Setup uptime monitoring: UptimeRobot, Pingdom
- Monitor server resources: CPU, RAM, disk space

### Regular Backups
```bash
# MongoDB Atlas automatically backs up
# For self-hosted MongoDB:
mongodump --out /backups/$(date +%Y%m%d)
# Upload to cloud storage

# Automate with cron:
# 0 2 * * * mongodump --out /backups/$(date +\%Y\%m\%d)
```

### Email Configuration
For production, setup proper email service:
```env
EMAIL_SERVICE=gmail
EMAIL_USER=noreply@your-domain.com
EMAIL_PASSWORD=your-app-password
OR
EMAIL_SERVICE=sendgrid
SENDGRID_API_KEY=your-key
```

### Security Hardening
- [ ] Enable 2FA on all accounts
- [ ] Setup WAF (Web Application Firewall)
- [ ] Configure DDoS protection (Cloudflare)
- [ ] Review security headers
- [ ] Perform security audit
- [ ] Setup intrusion detection

### Update Dependencies
```bash
# Regularly update packages
npm update
npm audit fix

# Check for security vulnerabilities
npm audit
```

### Database Maintenance
- Monitor query performance
- Optimize slow queries
- Create indexes if needed
- Archive old data if applicable
- Test restore procedures

---

## Troubleshooting Deployment

### Frontend Not Loading
- Check domain DNS configuration
- Verify frontend files are served
- Check browser console for errors
- Verify API URL is correct

### Backend Not Responding
- Check server is running: `curl https://api.your-domain.com/api/health`
- Check logs: `heroku logs --tail` or server logs
- Verify database connection string
- Check firewall rules

### CORS Errors
- Update `CLIENT_URL` in backend `.env`
- Ensure CORS configured for your domain
- Check certificate is valid (HTTPS)

### Database Connection Issues
- Verify connection string is correct
- Check IP whitelist in MongoDB Atlas
- Verify database user credentials
- Test connection from production server

### SSL Certificate Issues
- Check certificate is not expired
- Renew certificate if needed: `sudo certbot renew`
- Verify domain matches certificate
- Check mixed content (http vs https)

### Performance Issues
- Check database indexes
- Monitor server resources
- Analyze slow queries
- Implement caching if needed
- Optimize large files/transfers

---

## Rollback Procedure

If something goes wrong in production:

```bash
# Heroku
heroku rollback

# Manual Git
git revert <commit-hash>
git push heroku main

# Docker
docker run -d -p 5000:5000 --env-file .env student-hub:previous-version
```

---

## Production Deployment Checklist

- [ ] All code tested locally
- [ ] All dependencies pinned to specific versions
- [ ] Environment variables configured
- [ ] Database backups enabled
- [ ] Logging enabled
- [ ] Error tracking setup (Sentry)
- [ ] Monitoring enabled
- [ ] SSL/HTTPS configured
- [ ] Domain configured and pointing
- [ ] API health check working
- [ ] Authentication working
- [ ] All features tested
- [ ] Database secure (IP whitelist)
- [ ] Passwords strong
- [ ] Rate limiting enabled
- [ ] CORS configured for production domain
- [ ] Email service configured
- [ ] Error messages user-friendly
- [ ] No debug console logs
- [ ] Performance acceptable
- [ ] Scaling plan in place

---

## Getting Help

If you encounter issues:

1. Check logs:
   - Heroku: `heroku logs --tail`
   - Railway: Check dashboard logs
   - VPS: Check `/var/log/` files
   
2. Check MongoDB:
   - MongoDB Atlas dashboard for errors
   - Query logs
   - Performance monitoring

3. Test APIs:
   - Use Postman or cURL
   - Check response status and body
   - Verify headers

4. Browser console:
   - Check for JavaScript errors
   - Verify API calls are being made
   - Check network tab requests/responses

---

**Deployment Complete!**  
Your Student Hub is now live and accessible to the world.

Remember to:
- Monitor performance
- Keep dependencies updated
- Backup data regularly
- Review logs for errors
- Plan for scaling as users grow

Good luck with your platform! 🚀
