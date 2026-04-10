# Student Hub PHP Backend

A professional, production-ready PHP backend for the Student Hub platform with MySQL database.

## Overview

This is a complete replacement for the Node.js backend, built with:
- **PHP 7.4+** - Modern PHP with strong typing support
- **MySQL 5.7+** - Robust relational database
- **JWT** - Secure token-based authentication
- **RESTful API** - Clean API endpoints

## Directory Structure

```
php-backend/
├── api/                 # API endpoints
│   ├── auth.php        # Authentication endpoints
│   ├── users.php       # User profile management
│   ├── notes.php       # Study notes management
│   ├── marketplace.php # Marketplace operations
│   ├── jobs.php        # Job board management
│   ├── forum.php       # Forum discussions
│   ├── chat.php        # Messaging system
│   ├── notifications.php # Notifications
│   └── BaseAPI.php     # Base API class
├── config/             # Configuration files
│   └── Database.php    # Database connection & config
├── middleware/         # Middleware components
│   └── Middleware.php  # Auth, CORS, Rate limiting
├── helpers/            # Helper utilities
│   └── Helper.php      # Response, JWT, Validation, File upload
├── db/                 # Database files
│   └── schema.sql      # MySQL database schema
├── uploads/            # File uploads directory
├── .htaccess          # Apache configuration
├── index.php          # Main router
└── README.md          # This file
```

## Installation

### 1. Database Setup

```bash
# Import the database schema
mysql -u root -p < db/schema.sql

# Or manually run in MySQL:
# mysql> SOURCE path/to/db/schema.sql;
```

### 2. Configure Database

Edit `config/Database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'student_hub');
```

### 3. Set JWT Secret

In `config/Database.php`, change the JWT secret:

```php
define('JWT_SECRET', 'your-super-secret-key-min-32-chars-change-in-production');
```

### 4. Setup File Permissions

```bash
# Make uploads directory writable
chmod -R 755 uploads/
chmod -R 755 logs/

# For Apache (if running as www-data)
chown -R www-data:www-data uploads/
chown -R www-data:www-data logs/
```

### 5. Apache Configuration

Ensure `mod_rewrite` is enabled:

```bash
# On Ubuntu/Debian
sudo a2enmod rewrite
sudo systemctl restart apache2
```

## API Endpoints

### Authentication
- `POST /api/auth/register` - Register new user
- `POST /api/auth/login` - Login user
- `POST /api/auth/logout` - Logout user
- `GET /api/auth/me` - Get current user
- `POST /api/auth/forgot-password` - Request password reset
- `POST /api/auth/reset-password` - Reset password

### Users
- `GET /api/users` - Get all users (paginated)
- `GET /api/users/{id}` - Get user by ID
- `PUT /api/users/{id}` - Update user profile
- `POST /api/users/{id}/upload-picture` - Upload profile picture
- `POST /api/users/{id}/follow` - Follow user
- `DELETE /api/users/{id}/follow` - Unfollow user

### Notes
- `GET /api/notes` - Get all notes
- `GET /api/notes/{id}` - Get note by ID
- `POST /api/notes` - Create note
- `PUT /api/notes/{id}` - Update note
- `DELETE /api/notes/{id}` - Delete note
- `POST /api/notes/{id}/like` - Like note
- `DELETE /api/notes/{id}/like` - Unlike note
- `POST /api/notes/{id}/comments` - Add comment
- `GET /api/notes/{id}/comments` - Get comments

### Marketplace
- `GET /api/marketplace` - Get all items
- `GET /api/marketplace/{id}` - Get item by ID
- `POST /api/marketplace` - Create listing
- `PUT /api/marketplace/{id}` - Update listing
- `DELETE /api/marketplace/{id}` - Delete listing
- `POST /api/marketplace/{id}/favorite` - Add to favorites
- `DELETE /api/marketplace/{id}/favorite` - Remove from favorites
- `POST /api/marketplace/{id}/review` - Add review

### Jobs
- `GET /api/jobs` - Get all jobs
- `GET /api/jobs/{id}` - Get job by ID
- `POST /api/jobs` - Post job
- `PUT /api/jobs/{id}` - Update job
- `DELETE /api/jobs/{id}` - Delete job
- `POST /api/jobs/{id}/apply` - Apply for job
- `POST /api/jobs/{id}/save` - Save job

### Forum
- `GET /api/forum` - Get all posts
- `GET /api/forum/{id}` - Get post by ID
- `POST /api/forum` - Create post
- `PUT /api/forum/{id}` - Update post
- `DELETE /api/forum/{id}` - Delete post
- `POST /api/forum/{id}/replies` - Add reply
- `GET /api/forum/{id}/replies` - Get replies

### Chat
- `GET /api/chat/messages` - Get messages with user
- `POST /api/chat/messages` - Send message
- `GET /api/chat/conversations` - Get conversations
- `POST /api/chat/groups` - Create group
- `GET /api/chat/groups/{id}/messages` - Get group messages
- `POST /api/chat/groups/{id}/messages` - Send group message
- `POST /api/chat/groups/{id}/members` - Add member to group

### Notifications
- `GET /api/notifications` - Get notifications
- `GET /api/notifications/{id}` - Get single notification
- `PUT /api/notifications/{id}/read` - Mark as read
- `PUT /api/notifications/read-all` - Mark all as read
- `DELETE /api/notifications/{id}` - Delete notification
- `GET /api/notifications/unread-count` - Get unread count
- `DELETE /api/notifications` - Delete all notifications

## Request/Response Format

### Request Headers
```
Content-Type: application/json
Authorization: Bearer {token}
```

### Success Response
```json
{
  "success": true,
  "status": 200,
  "message": "Success message",
  "data": { /* response data */ },
  "timestamp": "2024-04-02 10:30:00"
}
```

### Error Response
```json
{
  "success": false,
  "status": 400,
  "message": "Error message",
  "data": null,
  "timestamp": "2024-04-02 10:30:00"
}
```

### Paginated Response
```json
{
  "success": true,
  "status": 200,
  "message": "Success message",
  "data": [ /* array of items */ ],
  "pagination": {
    "total": 100,
    "page": 1,
    "limit": 10,
    "totalPages": 10
  },
  "timestamp": "2024-04-02 10:30:00"
}
```

## Authentication

All protected routes require a JWT token in the Authorization header:

```
Authorization: Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...
```

Token is valid for **30 days** by default. After expiration, user must login again.

## Database Schema

The MySQL database includes these tables:

- `users` - User accounts
- `user_skills` - User skills
- `user_interests` - User interests
- `user_badges` - User achievements
- `user_follows` - Follow relationships
- `notes` - Study notes
- `note_likes` - Note likes
- `note_comments` - Note comments
- `marketplace_items` - Product listings
- `marketplace_favorites` - Favorite items
- `marketplace_reviews` - Product reviews
- `jobs` - Job listings
- `job_applications` - Job applications
- `saved_jobs` - Saved jobs
- `forum_posts` - Forum posts
- `forum_replies` - Post replies
- `forum_reply_upvotes` - Reply upvotes
- `messages` - Direct messages
- `groups` - Chat groups
- `group_members` - Group members
- `group_messages` - Group chat messages
- `notifications` - User notifications

## File Upload

File uploads are handled in the `uploads/` directory with subdirectories:

- `uploads/profiles/` - Profile pictures
- `uploads/images/` - General images
- `uploads/notes/` - Note files
- `uploads/marketplace/` - Marketplace images
- `uploads/documents/` - Documents (resumes, etc.)
- `uploads/resumes/` - Job application resumes

**Max file size**: 10MB
**Allowed image types**: jpg, jpeg, png, gif, webp
**Allowed document types**: pdf, doc, docx, xlsx, xls, ppt, pptx, txt

## Security Features

- **Password Hashing**: bcrypt with 12 rounds
- **JWT Authentication**: Secure token-based auth
- **CORS**: Configured for allowed origins
- **Rate Limiting**: 100 requests per 15 minutes per IP
- **Input Validation**: All inputs sanitized
- **SQL Injection Protection**: Prepared statements
- **XSS Protection**: HTML escaping
- **Security Headers**: Comprehensive HTTP headers

## Error Handling

The API returns appropriate HTTP status codes:

- `200 OK` - Successful GET/PUT request
- `201 Created` - Successful POST request
- `204 No Content` - Successful DELETE request
- `400 Bad Request` - Invalid input
- `401 Unauthorized` - Missing/invalid token
- `403 Forbidden` - Insufficient permissions
- `404 Not Found` - Resource not found
- `405 Method Not Allowed` - Wrong HTTP method
- `429 Too Many Requests` - Rate limit exceeded
- `500 Internal Server Error` - Server error

## Logging

Logs are stored in `logs/` directory with daily log files:
- `logs/2024-04-02.log`
- `logs/2024-04-03.log`

Logs include:
- User registration/login
- Data modifications
- API errors
- Security issues

## Development

### Running Locally

```bash
# Using built-in PHP server
cd php-backend
php -S localhost:5000

# API available at http://localhost:5000/api
```

### Testing with cURL

```bash
# Register
curl -X POST http://localhost:5000/api/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "university": "Harvard",
    "department": "Computer Science",
    "year_of_study": "Sophomore"
  }'

# Login
curl -X POST http://localhost:5000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'

# Get current user (with token)
curl -X GET http://localhost:5000/api/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN"
```

## Troubleshooting

### Database Connection Error
- Check Database.php credentials
- Ensure MySQL is running
- Verify database exists

### Permission Denied on Uploads
```bash
chmod 755 uploads/
sudo chown www-data:www-data uploads/
```

### mod_rewrite Not Working
```bash
# Enable rewrite module
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### CORS Errors
- Check allowed origins in config/Database.php
- Verify frontend is sending correct origin header

## Performance Tips

1. **Use indexes**: Database schema includes strategic indexes
2. **Pagination**: Always use pagination for large datasets
3. **Caching**: Implement caching for frequently accessed data
4. **Compression**: .htaccess enables gzip compression
5. **Connection pooling**: Database connection is singleton

## Production Deployment

1. Change JWT secret in config/Database.php
2. Set ENVIRONMENT to 'production' in config/Database.php
3. Enable HTTPS and uncomment HTTPS redirect in .htaccess
4. Set proper file permissions (755 for directories, 644 for files)
5. Enable database backups
6. Monitor logs for errors
7. Set up error tracking (e.g., Sentry)

## License

Educational License - Use for learning purposes

## Support

For issues and questions, contact the development team.
