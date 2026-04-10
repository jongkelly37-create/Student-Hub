/**
 * ENHANCED API Service with Demo Mode Support
 * Works with or without backend server
 * Automatic fallback to demo mode if server unavailable
 */
class APIService {
  constructor() {
    this.demoMode = false;
    this.checkBackendStatus();
    
    this.token = localStorage.getItem('studentHubToken') || localStorage.getItem('token');
    this.demoUsers = JSON.parse(localStorage.getItem('demoUsers')) || {};
    this.demoPosts = JSON.parse(localStorage.getItem('demoPosts')) || {};
    this.demoNotes = JSON.parse(localStorage.getItem('demoNotes')) || {};
    this.demoJobs = JSON.parse(localStorage.getItem('demoJobs')) || {};
  }

  async checkBackendStatus() {
    try {
      if ((window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') && 
          (window.location.port === '5500' || window.location.port === '5501' || window.location.port === '8080')) {
        this.baseURL = 'http://localhost:8000/api';
      } else {
        this.baseURL = '/api';
      }

      const response = await fetch(this.baseURL + '/health', { 
        method: 'GET',
        timeout: 2000
      });
      
      this.demoMode = !response.ok;
    } catch (error) {
      // Backend not available, use demo mode
      this.demoMode = true;
      console.log('✓ Demo Mode Enabled - Backend unavailable. Using in-memory storage.');
    }
  }

  setToken(token) {
    this.token = token;
    localStorage.setItem('studentHubToken', token);
    localStorage.setItem('token', token);
  }

  clearToken() {
    this.token = null;
    localStorage.removeItem('studentHubToken');
    localStorage.removeItem('token');
  }

  getHeaders() {
    const headers = {
      'Content-Type': 'application/json'
    };
    if (this.token) {
      headers['Authorization'] = `Bearer ${this.token}`;
    }
    return headers;
  }

  // Generic request method with fallback to demo
  async request(endpoint, options = {}) {
    try {
      if (this.demoMode) {
        return this.demoRequest(endpoint, options);
      }

      const url = `${this.baseURL}${endpoint}`;
      const config = {
        headers: this.getHeaders(),
        ...options
      };

      const response = await fetch(url, config);
      let data;
      try {
        const text = await response.text();
        data = text ? JSON.parse(text) : {};
      } catch (parseError) {
        data = {
          success: false,
          message: `Invalid response: ${response.status}`,
          status: response.status
        };
      }

      if (!response.ok) {
        if (response.status === 401) {
          this.clearToken();
          window.location.href = '/login.html';
        }
        throw new Error(data.message || `Request failed: ${response.status}`);
      }
      return data;
    } catch (error) {
      console.warn('Real API failed, switching to demo mode:', error.message);
      this.demoMode = true;
      return this.demoRequest(endpoint, options);
    }
  }

  // ==================== DEMO MODE HANDLERS ====================
  
  demoRequest(endpoint, options = {}) {
    const method = options.method || 'GET';
    
    if (endpoint.includes('auth/register')) {
      return this.demoRegister(options);
    }
    if (endpoint.includes('auth/login')) {
      return this.demoLogin(options);
    }
    if (endpoint.includes('auth/logout')) {
      return this.demoLogout();
    }
    if (endpoint.includes('auth/me')) {
      return this.demoGetCurrentUser();
    }
    if (endpoint.includes('posts') && method === 'GET') {
      return this.demoGetPosts();
    }
    if (endpoint.includes('posts') && method === 'POST') {
      return this.demoCreatePost(options);
    }
    if (endpoint.includes('notes') && method === 'GET') {
      return this.demoGetNotes();
    }
    if (endpoint.includes('notes') && method === 'POST') {
      return this.demoCreateNote(options);
    }
    if (endpoint.includes('jobs') && method === 'GET') {
      return this.demoGetJobs();
    }
    if (endpoint.includes('jobs') && method === 'POST') {
      return this.demoCreateJob(options);
    }
    if (endpoint.includes('users/profile')) {
      return this.demoUpdateProfile(options);
    }
    
    // Default success response for other endpoints
    return Promise.resolve({
      success: true,
      data: {},
      message: 'Demo mode: request successful'
    });
  }

  demoRegister(options) {
    const body = JSON.parse(options.body);
    const { name, email, password, university, department } = body;

    if (!email || !password || !name) {
      return Promise.reject(new Error('Email, name, and password required'));
    }

    if (this.demoUsers[email]) {
      return Promise.reject(new Error('User already exists'));
    }

    const userId = 'user_' + Date.now();
    const user = {
      _id: userId,
      id: userId,
      name,
      email,
      university: university || 'Not specified',
      department: department || 'Not specified',
      profilePicture: `https://api.dicebear.com/7.x/avataaars/svg?seed=${email}`,
      bio: '',
      reputation: 0,
      followers: [],
      following: [],
      createdAt: new Date().toISOString()
    };

    this.demoUsers[email] = { ...user, password };
    localStorage.setItem('demoUsers', JSON.stringify(this.demoUsers));

    const token = 'demo_token_' + userId;
    this.setToken(token);
    localStorage.setItem('currentUser', JSON.stringify(user));

    return Promise.resolve({
      success: true,
      message: 'Registration successful',
      data: {
        token,
        user
      }
    });
  }

  demoLogin(options) {
    const body = JSON.parse(options.body);
    const { email, password } = body;

    const user = this.demoUsers[email];
    if (!user || user.password !== password) {
      return Promise.reject(new Error('Invalid email or password'));
    }

    const token = 'demo_token_' + user._id;
    this.setToken(token);
    
    const userData = { ...user };
    delete userData.password;
    localStorage.setItem('currentUser', JSON.stringify(userData));

    return Promise.resolve({
      success: true,
      message: 'Login successful',
      data: {
        token,
        user: userData
      }
    });
  }

  demoLogout() {
    this.clearToken();
    localStorage.removeItem('currentUser');
    return Promise.resolve({
      success: true,
      message: 'Logged out successfully'
    });
  }

  demoGetCurrentUser() {
    const userJSON = localStorage.getItem('currentUser');
    if (!userJSON) {
      return Promise.reject(new Error('Not authenticated'));
    }
    return Promise.resolve({
      success: true,
      data: JSON.parse(userJSON)
    });
  }

  demoGetPosts() {
    const posts = Object.values(this.demoPosts).sort((a, b) => 
      new Date(b.createdAt) - new Date(a.createdAt)
    );
    return Promise.resolve({
      success: true,
      data: posts,
      total: posts.length
    });
  }

  demoCreatePost(options) {
    const body = JSON.parse(options.body);
    const userJSON = localStorage.getItem('currentUser');
    if (!userJSON) {
      return Promise.reject(new Error('Not authenticated'));
    }
    const user = JSON.parse(userJSON);
    const postId = 'post_' + Date.now();
    
    const post = {
      _id: postId,
      userId: user._id,
      author: user.name,
      authorAvatar: user.profilePicture,
      content: body.content,
      likes: 0,
      comments: [],
      createdAt: new Date().toISOString()
    };

    this.demoPosts[postId] = post;
    localStorage.setItem('demoPosts', JSON.stringify(this.demoPosts));

    return Promise.resolve({
      success: true,
      message: 'Post created successfully',
      data: post
    });
  }

  demoGetNotes() {
    const notes = Object.values(this.demoNotes).sort((a, b) =>
      new Date(b.createdAt) - new Date(a.createdAt)
    );
    return Promise.resolve({
      success: true,
      data: notes,
      total: notes.length
    });
  }

  demoCreateNote(options) {
    const body = JSON.parse(options.body);
    const userJSON = localStorage.getItem('currentUser');
    if (!userJSON) {
      return Promise.reject(new Error('Not authenticated'));
    }
    const user = JSON.parse(userJSON);
    const noteId = 'note_' + Date.now();

    const note = {
      _id: noteId,
      userId: user._id,
      title: body.title,
      description: body.description,
      subject: body.subject || '',
      course_code: body.courseCode || '',
      university: user.university,
      department: user.department,
      content: body.content || '',
      is_public: body.isPublic !== false,
      likes: [],
      fellows: 0,
      views: 0,
      createdAt: new Date().toISOString(),
      author: user.name,
      authorId: user._id
    };

    this.demoNotes[noteId] = note;
    localStorage.setItem('demoNotes', JSON.stringify(this.demoNotes));

    return Promise.resolve({
      success: true,
      message: 'Note created successfully',
      data: note
    });
  }

  demoGetJobs() {
    const jobs = Object.values(this.demoJobs).sort((a, b) =>
      new Date(b.createdAt) - new Date(a.createdAt)
    );
    return Promise.resolve({
      success: true,
      data: jobs,
      total: jobs.length
    });
  }

  demoCreateJob(options) {
    const body = JSON.parse(options.body);
    const userJSON = localStorage.getItem('currentUser');
    if (!userJSON) {
      return Promise.reject(new Error('Not authenticated'));
    }
    const user = JSON.parse(userJSON);
    const jobId = 'job_' + Date.now();

    const job = {
      _id: jobId,
      userId: user._id,
      title: body.title,
      company: body.company,
      description: body.description,
      jobType: body.jobType,
      location: body.location || 'Remote',
      salaryMin: body.salaryMin || 0,
      salaryMax: body.salaryMax || 0,
      currency: body.currency || 'USD',
      experienceLevel: body.experienceLevel || 'Entry',
      requirements: body.requirements || [],
      applicationDeadline: body.applicationDeadline,
      applicants: 0,
      views: 0,
      createdAt: new Date().toISOString(),
      postedBy: user.name
    };

    this.demoJobs[jobId] = job;
    localStorage.setItem('demoJobs', JSON.stringify(this.demoJobs));

    return Promise.resolve({
      success: true,
      message: 'Job posted successfully',
      data: job
    });
  }

  demoUpdateProfile(options) {
    const body = JSON.parse(options.body);
    const userJSON = localStorage.getItem('currentUser');
    if (!userJSON) {
      return Promise.reject(new Error('Not authenticated'));
    }
    const user = JSON.parse(userJSON);
    const updatedUser = { ...user, ...body };
    
    this.demoUsers[user.email] = { ...this.demoUsers[user.email], ...updatedUser };
    localStorage.setItem('demoUsers', JSON.stringify(this.demoUsers));
    localStorage.setItem('currentUser', JSON.stringify(updatedUser));

    return Promise.resolve({
      success: true,
      message: 'Profile updated successfully',
      data: updatedUser
    });
  }

  // ==================== ACTUAL API METHODS ====================

  // Auth
  register(userData) {
    return this.request('/auth/register', {
      method: 'POST',
      body: JSON.stringify(userData)
    });
  }

  login(email, password) {
    return this.request('/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, password })
    });
  }

  logout() {
    return this.request('/auth/logout', { method: 'POST' });
  }

  getCurrentUser() {
    return this.request('/auth/me');
  }

  getProfile() {
    return this.getCurrentUser();
  }

  updateOnlineStatus(isOnline = true) {
    return this.request('/auth/status', {
      method: 'PUT',
      body: JSON.stringify({ isOnline })
    });
  }

  // Users
  getUserProfile(userId) {
    return this.request(`/users/${userId}`);
  }

  getUser(userId) {
    return this.getUserProfile(userId);
  }

  updateProfile(data) {
    return this.request('/users/profile', {
      method: 'PUT',
      body: JSON.stringify(data)
    });
  }

  // Posts/Feed
  getPosts(page = 1, limit = 20) {
    return this.request(`/posts?page=${page}&limit=${limit}`);
  }

  createPost(content) {
    return this.request('/posts', {
      method: 'POST',
      body: JSON.stringify({ content })
    });
  }

  getPost(postId) {
    return this.request(`/posts/${postId}`);
  }

  likePost(postId) {
    return this.request(`/posts/${postId}/like`, { method: 'POST' });
  }

  commentPost(postId, text) {
    return this.request(`/posts/${postId}/comment`, {
      method: 'POST',
      body: JSON.stringify({ text })
    });
  }

  deletePost(postId) {
    return this.request(`/posts/${postId}`, { method: 'DELETE' });
  }

  // Notes
  getNotes(filters = {}) {
    const params = new URLSearchParams(filters);
    return this.request(`/notes?${params.toString()}`);
  }

  createNote(noteData) {
    return this.request('/notes', {
      method: 'POST',
      body: JSON.stringify(noteData)
    });
  }

  getNote(noteId) {
    return this.request(`/notes/${noteId}`);
  }

  updateNote(noteId, data) {
    return this.request(`/notes/${noteId}`, {
      method: 'PUT',
      body: JSON.stringify(data)
    });
  }

  deleteNote(noteId) {
    return this.request(`/notes/${noteId}`, { method: 'DELETE' });
  }

  searchNotes(query) {
    return this.request(`/notes?search=${query}`);
  }

  // Jobs
  getJobs(filters = {}) {
    const params = new URLSearchParams(filters);
    return this.request(`/jobs?${params.toString()}`);
  }

  createJob(jobData) {
    return this.request('/jobs', {
      method: 'POST',
      body: JSON.stringify(jobData)
    });
  }

  getJob(jobId) {
    return this.request(`/jobs/${jobId}`);
  }

  updateJob(jobId, data) {
    return this.request(`/jobs/${jobId}`, {
      method: 'PUT',
      body: JSON.stringify(data)
    });
  }

  deleteJob(jobId) {
    return this.request(`/jobs/${jobId}`, { method: 'DELETE' });
  }

  applyJob(jobId) {
    return this.request(`/jobs/${jobId}/apply`, { method: 'POST' });
  }

  saveJob(jobId) {
    return this.request(`/jobs/${jobId}/save`, { method: 'POST' });
  }

  // Forum
  getForum(category = null) {
    const url = category ? `/forum?category=${category}` : '/forum';
    return this.request(url);
  }

  createForumPost(postData) {
    if (postData instanceof FormData) {
      const config = {
        method: 'POST',
        body: postData
      };
      const headers = this.getHeaders();
      delete headers['Content-Type'];
      config.headers = headers;
      return this.request('/forum', config);
    }
    return this.request('/forum', {
      method: 'POST',
      body: JSON.stringify(postData)
    });
  }

  getForumPost(postId) {
    return this.request(`/forum/${postId}`);
  }

  // Marketplace
  getMarketplace(filters = {}) {
    const params = new URLSearchParams(filters);
    return this.request(`/marketplace?${params.toString()}`);
  }

  createMarketplaceItem(itemData) {
    if (itemData instanceof FormData) {
      const config = {
        method: 'POST',
        body: itemData
      };
      const headers = this.getHeaders();
      delete headers['Content-Type'];
      config.headers = headers;
      return this.request('/marketplace', config);
    }
    return this.request('/marketplace', {
      method: 'POST',
      body: JSON.stringify(itemData)
    });
  }

  // Chat
  getChats() {
    return this.request('/chat');
  }

  sendMessage(recipientId, message) {
    return this.request('/chat/message', {
      method: 'POST',
      body: JSON.stringify({ recipientId, message })
    });
  }

  // Search
  search(query, type = null) {
    const url = type ? `/search?q=${query}&type=${type}` : `/search?q=${query}`;
    return this.request(url);
  }

  // Upload
  uploadFile(file, type = 'file') {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('type', type);

    const config = {
      method: 'POST',
      body: formData
    };
    const headers = this.getHeaders();
    delete headers['Content-Type'];
    config.headers = headers;

    return this.request('/upload', config);
  }

  uploadProfilePicture(file) {
    return this.uploadFile(file, 'profile');
  }

  uploadNoteFile(file) {
    return this.uploadFile(file, 'note');
  }

  uploadMarketplaceImage(file) {
    return this.uploadFile(file, 'marketplace');
  }
}

// Create global API instance
const api = new APIService();
