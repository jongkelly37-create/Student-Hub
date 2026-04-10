const express = require('express');
const cors = require('cors');
const helmet = require('helmet');
const rateLimit = require('express-rate-limit');
const fs = require('fs');
const path = require('path');
const jwt = require('jsonwebtoken');

const app = express();
const PORT = 8000;

// Security middleware
app.use(helmet());
app.use(cors({
  origin: ["http://localhost:3000", "http://127.0.0.1:3000", "http://localhost:5500", "http://127.0.0.1:5500", "http://localhost:5501", "http://127.0.0.1:5501", "http://localhost:8080", "http://127.0.0.1:8080"],
  credentials: true
}));

// Rate limiting
const limiter = rateLimit({
  windowMs: 15 * 60 * 1000, // 15 minutes
  max: 100, // limit each IP to 100 requests per windowMs
  message: 'Too many requests from this IP, please try again later.'
});
app.use('/api/', limiter);

// Body parsing middleware
app.use(express.json({ limit: '10mb' }));
app.use(express.urlencoded({ extended: true, limit: '10mb' }));

// Static files
app.use('/uploads', express.static(path.join(__dirname, 'uploads')));

// Simple JSON-based database simulation
class JsonDatabase {
  constructor() {
    this.filePath = path.join(__dirname, 'db', 'storage.json');
    this.loadData();
  }

  loadData() {
    try {
      if (fs.existsSync(this.filePath)) {
        const content = fs.readFileSync(this.filePath, 'utf8');
        this.data = JSON.parse(content);
      } else {
        this.data = this.getInitialData();
        this.saveData();
      }
    } catch (error) {
      console.error('Error loading data:', error);
      this.data = this.getInitialData();
    }
  }

  saveData() {
    try {
      fs.writeFileSync(this.filePath, JSON.stringify(this.data, null, 2));
    } catch (error) {
      console.error('Error saving data:', error);
    }
  }

  getInitialData() {
    return {
      users: [],
      user_follows: [],
      forum_posts: [],
      forum_replies: [],
      post_likes: [],
      messages: [],
      notifications: []
    };
  }

  find(table, conditions = {}) {
    if (!this.data[table]) return [];
    return this.data[table].filter(item => {
      return Object.keys(conditions).every(key => item[key] === conditions[key]);
    });
  }

  findOne(table, conditions = {}) {
    const results = this.find(table, conditions);
    return results[0] || null;
  }

  insert(table, data) {
    if (!this.data[table]) this.data[table] = [];
    const id = this.data[table].length + 1;
    const newItem = { id, ...data, created_at: new Date().toISOString() };
    this.data[table].push(newItem);
    this.saveData();
    return id;
  }

  update(table, id, data) {
    if (!this.data[table]) return false;
    const index = this.data[table].findIndex(item => item.id == id);
    if (index === -1) return false;
    this.data[table][index] = { ...this.data[table][index], ...data, updated_at: new Date().toISOString() };
    this.saveData();
    return true;
  }

  delete(table, id) {
    if (!this.data[table]) return false;
    const index = this.data[table].findIndex(item => item.id == id);
    if (index === -1) return false;
    this.data[table].splice(index, 1);
    this.saveData();
    return true;
  }
}

const db = new JsonDatabase();

// JWT Secret
const JWT_SECRET = 'student_hub_super_secret_jwt_key_2024_change_in_production';

// Middleware to verify JWT
const authenticate = (req, res, next) => {
  const authHeader = req.headers.authorization;
  if (!authHeader || !authHeader.startsWith('Bearer ')) {
    return res.status(401).json({ error: 'No token provided' });
  }

  const token = authHeader.substring(7);
  try {
    const decoded = jwt.verify(token, JWT_SECRET);
    req.userId = decoded.id;
    next();
  } catch (error) {
    return res.status(401).json({ error: 'Invalid token' });
  }
};

// API Routes

// Health check
app.get('/api/health', (req, res) => {
  res.json({ status: 'OK', timestamp: new Date().toISOString() });
});

// Auth routes
app.post('/api/auth/register', (req, res) => {
  try {
    const { name, email, password, university, department, year_of_study } = req.body;

    // Check if user exists
    const existingUser = db.findOne('users', { email });
    if (existingUser) {
      return res.status(400).json({ error: 'User already exists' });
    }

    // Hash password (simple for demo)
    const hashedPassword = password; // In production, use bcrypt

    const userId = db.insert('users', {
      name,
      email,
      password: hashedPassword,
      university: university || null,
      department,
      year_of_study,
      is_verified: 0,
      reputation: 0
    });

    const token = jwt.sign({ id: userId }, JWT_SECRET, { expiresIn: '30d' });

    res.status(201).json({
      message: 'User registered successfully',
      token,
      user: { id: userId, name, email, university, department, year_of_study }
    });
  } catch (error) {
    res.status(500).json({ error: 'Registration failed' });
  }
});

app.post('/api/auth/login', (req, res) => {
  try {
    const { email, password } = req.body;

    const user = db.findOne('users', { email });
    if (!user || user.password !== password) {
      return res.status(401).json({ error: 'Invalid credentials' });
    }

    const token = jwt.sign({ id: user.id }, JWT_SECRET, { expiresIn: '30d' });

    res.json({
      message: 'Login successful',
      token,
      user: {
        id: user.id,
        name: user.name,
        email: user.email,
        university: user.university,
        department: user.department,
        year_of_study: user.year_of_study
      }
    });
  } catch (error) {
    res.status(500).json({ error: 'Login failed' });
  }
});

// User routes
app.get('/api/users/profile', authenticate, (req, res) => {
  const user = db.findOne('users', { id: req.userId });
  if (!user) return res.status(404).json({ error: 'User not found' });

  res.json({
    id: user.id,
    name: user.name,
    email: user.email,
    university: user.university,
    department: user.department,
    year_of_study: user.year_of_study,
    reputation: user.reputation,
    profile_picture: user.profile_picture,
    bio: user.bio
  });
});

// Follow/Unfollow
app.post('/api/users/:id/follow', authenticate, (req, res) => {
  const targetUserId = parseInt(req.params.id);

  if (req.userId === targetUserId) {
    return res.status(400).json({ error: 'Cannot follow yourself' });
  }

  const existingFollow = db.findOne('user_follows', {
    follower_id: req.userId,
    following_id: targetUserId
  });

  if (existingFollow) {
    return res.status(400).json({ error: 'Already following' });
  }

  db.insert('user_follows', {
    follower_id: req.userId,
    following_id: targetUserId
  });

  res.json({ message: 'Followed successfully' });
});

app.delete('/api/users/:id/follow', authenticate, (req, res) => {
  const targetUserId = parseInt(req.params.id);

  const follow = db.findOne('user_follows', {
    follower_id: req.userId,
    following_id: targetUserId
  });

  if (!follow) {
    return res.status(400).json({ error: 'Not following' });
  }

  db.delete('user_follows', follow.id);
  res.json({ message: 'Unfollowed successfully' });
});

// Forum routes
app.get('/api/forum', (req, res) => {
  const posts = db.find('forum_posts');
  const postsWithAuthors = posts.map(post => {
    const author = db.findOne('users', { id: post.user_id });
    return {
      ...post,
      author: author ? { name: author.name, profile_picture: author.profile_picture } : null
    };
  });

  res.json(postsWithAuthors);
});

app.post('/api/forum', authenticate, (req, res) => {
  const { title, content, category } = req.body;

  const postId = db.insert('forum_posts', {
    user_id: req.userId,
    title,
    content,
    category: category || 'General',
    views: 0,
    likes: 0,
    dislikes: 0
  });

  res.status(201).json({ message: 'Post created', id: postId });
});

app.post('/api/forum/:id/like', authenticate, (req, res) => {
  const postId = parseInt(req.params.id);

  const existingLike = db.findOne('post_likes', {
    post_id: postId,
    user_id: req.userId
  });

  if (existingLike) {
    return res.status(400).json({ error: 'Already liked' });
  }

  db.insert('post_likes', {
    post_id: postId,
    user_id: req.userId,
    type: 'like'
  });

  // Update post likes count
  const post = db.findOne('forum_posts', { id: postId });
  if (post) {
    db.update('forum_posts', postId, { likes: post.likes + 1 });
  }

  res.json({ message: 'Liked successfully' });
});

// Chat routes
app.get('/api/chat/messages/:userId', authenticate, (req, res) => {
  const otherUserId = parseInt(req.params.userId);

  const messages = db.find('messages').filter(msg =>
    (msg.sender_id === req.userId && msg.receiver_id === otherUserId) ||
    (msg.sender_id === otherUserId && msg.receiver_id === req.userId)
  ).sort((a, b) => new Date(a.created_at) - new Date(b.created_at));

  res.json(messages);
});

app.post('/api/chat/messages/:userId', authenticate, (req, res) => {
  const receiverId = parseInt(req.params.userId);
  const { content } = req.body;

  const messageId = db.insert('messages', {
    sender_id: req.userId,
    receiver_id: receiverId,
    content,
    is_read: 0
  });

  res.status(201).json({ message: 'Message sent', id: messageId });
});

// Start server
app.listen(PORT, () => {
  console.log(`PHP Backend Server running on http://localhost:${PORT}`);
});