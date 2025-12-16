# UltraWeb Infinity Core - Implementation Guide

## Overview

**UltraWeb Infinity Core** is an enterprise-grade blog and community platform built with **Core PHP 8.2+**, **MySQL**, and **Vanilla JavaScript ES6+**. It features a custom MVC architecture, advanced security, real-time SSE-powered chat, and comprehensive gamification.

## Project Structure

```
.
├── config.php                 # Global configuration
├── functions.php              # Helper functions library
├── database.sql               # Complete database schema with seed data
├── public/
│   ├── index.php             # Main entry point and router
│   └── .htaccess             # Apache rewrite rules
├── src/
│   ├── Database.php          # PDO Singleton database class
│   ├── Router.php            # Custom URL router
│   ├── middleware/
│   │   └── AuthMiddleware.php # Authentication and CSRF protection
│   ├── models/
│   │   ├── User.php          # User operations
│   │   ├── Post.php          # Blog post operations
│   │   ├── Comment.php       # Comment operations
│   │   └── Chat.php          # Chat message operations
│   ├── utils/
│   │   └── Security.php      # Security utilities and sanitization
│   └── views/                # All HTML templates
├── assets/
│   ├── css/
│   │   └── style.css         # Tailwind + custom glassmorphism styles
│   ├── js/
│   │   └── script.js         # Vanilla ES6+ monolithic application
│   └── images/               # Static assets
├── logs/                     # Application and error logs
├── cache/                    # Temporary cache files
└── uploads/                  # User-uploaded files

```

## Key Features

### 1. Security Fortress (Enterprise Grade)

**Core Security:**
- PDO Prepared Statements for all queries (SQL injection prevention)
- CSRF Protection using double-submit cookies
- XSS Sanitization via `htmlspecialchars()` and HTML tag filtering
- Bcrypt password hashing with cost factor 12

**Rate Limiting:**
- Brute force protection on login (5 attempts = 15-minute IP block)
- Tracked in `login_attempts` table

**Session Management:**
- Secure session tokens stored in database
- HTTPOnly and Secure cookie flags
- Force logout on all devices feature
- Session expiration after 1 hour of inactivity

**Audit Trails:**
- Complete logging of sensitive actions (CREATE, UPDATE, DELETE)
- Tracks: Who, What, When, IP, User Agent

### 2. Advanced Blog Engine (V2)

**Access Control:**
- Public: Visible to everyone
- Members Only: Requires authentication
- Premium: Requires elevated role

**Editor Features:**
- WYSIWYG-like content editor
- Markdown and HTML support
- Drag-and-drop image uploading
- Auto-save to localStorage every 30 seconds
- Draft management

**Rich Interactions:**
- Threaded comments (nested replies)
- Medium-style "Clap" feature for posts
- Social sharing buttons
- Text-to-Speech with speed controls

### 3. Real-Time Community Chat

**Architecture:**
- Server-Sent Events (SSE) for real-time messaging (no WebSockets)
- Long-polling fallback for compatibility
- Single global chat room for all users

**Features:**
- Image sharing support (drag & drop)
- Bad word filtering (auto-deletes, warns user)
- Message flagging for moderation
- Online user counter

### 4. Gamification & Social Economy

**XP System:**
- +10 XP for creating a post
- +5 XP for posting a comment
- +1 XP per minute reading (scroll-based detection)
- Daily XP cap: 500 points
- Real-time updates

**Leaderboard:**
- Top 10 users ranked by weekly XP
- Updated automatically
- Public rankings page

**Badges:**
- Verified Writer (published at least 1 article)
- Chat Moderator (assigned by admins)
- 100k Club (earned 100,000+ XP)
- Prolific Author (published 10+ articles)
- Community Star (top contributor)

**Virtual Currency:**
- WebCoins earned through XP
- "Tip" article authors with WebCoins
- Transaction history tracked

### 5. God Mode Admin Dashboard

**Live Analytics:**
- Real-time online user count
- Total user, post, and comment statistics
- Recent activity feed
- Server health indicators

**Granular RBAC:**
- 4 default roles: Super Admin, Editor, Moderator, Member
- Customizable permissions via checkbox interface
- 12 core permissions system
- Role-permission junction table for flexibility

**Maintenance Tools:**
- Database backup export (.sql)
- Cache clearing
- Audit log viewer
- System configuration manager

**SEO Center:**
- Meta-tag preview generator
- Sitemap generator
- Open Graph support

## Database Schema

### Core Tables

**users**
- ID, username, email, password_hash
- First/last name, bio, avatar
- Role ID (foreign key to roles)
- XP points, WebCoin balance
- Badge flags (verified, moderator, 100k)
- Created/updated timestamps, last login

**posts**
- ID, author_id, title, slug (URL-friendly)
- Content (LONGTEXT), excerpt
- Featured image URL
- Access level enum (public, members_only, premium)
- Published status and timestamps
- View count, clap count

**comments**
- ID, post_id, author_id
- Parent comment ID (for threading)
- Content, created/updated timestamps
- Soft delete flag

**chat_messages**
- ID, user_id, message_content
- Type enum (text, image, system)
- Image URL for attachments
- Created timestamp
- Delete and flag flags

**roles & permissions**
- Role-permission junction table
- 4 predefined roles with 12 permissions

**Additional Tables:**
- session_tokens (secure session management)
- login_attempts (brute force tracking)
- post_drafts (auto-save functionality)
- claps (like counter junction table)
- audit_logs (action tracking)
- badges & user_badges (achievement system)
- leaderboard (weekly rankings)
- xp_events (XP history)
- tip_transactions (economy tracking)
- csrf_tokens (CSRF protection)
- settings (global key-value store)

## Getting Started

### 1. Setup Database

```bash
mysql -u root -p
CREATE DATABASE ultraweb_infinity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ultraweb_infinity;
SOURCE database.sql;
```

### 2. Configure Environment

Create `.env` file in project root:

```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=ultraweb_infinity
DB_USER=root
DB_PASS=
BASE_URL=http://localhost:8000
APP_ENV=development
```

### 3. Setup Web Server

**Apache:**
```bash
# Ensure mod_rewrite is enabled
a2enmod rewrite
# Edit vhost configuration
<Directory /path/to/ultraweb/public>
    AllowOverride All
    Require all granted
</Directory>
```

**Built-in PHP Server (Development):**
```bash
cd public
php -S localhost:8000
```

### 4. Default Login Credentials

- **Username:** admin
- **Password:** password (Bcrypt hashed)
- **Role:** Super Admin

Test users (all with same password):
- editor1 (Editor role)
- editor2 (Editor role)
- user1-5 (Member role)

## API Endpoints

### Authentication
- `GET /login` - Login page
- `POST /login` - Submit login
- `GET /logout` - Logout and destroy session
- `GET /register` - Registration page
- `POST /api/register` - Create account

### Blog Posts
- `GET /blog` - Browse published posts
- `GET /blog/view/{id}` - View single post
- `GET /blog/create` - Create post form
- `POST /api/posts/create` - Submit new post
- `GET /blog/edit/{id}` - Edit post form
- `POST /api/posts/{id}/update` - Update post
- `POST /api/posts/{id}/delete` - Delete post
- `GET /search?q=query` - Search posts

### Comments
- `POST /api/comments/create` - Add comment to post

### Interactions
- `POST /api/posts/{id}/clap` - Add clap/like to post

### Chat
- `GET /chat` - Chat page
- `POST /api/chat/send` - Send message
- `GET /api/chat/messages` - Get recent messages (polling)
- `GET /api/chat/stream` - SSE stream endpoint

### Admin
- `GET /admin` - Admin dashboard (requires Super Admin role)

### Profiles & Social
- `GET /profile/{id}` - User profile
- `GET /leaderboard` - Weekly leaderboard

## Code Patterns

### Using the Database

```php
use UltraWeb\Core\Database;

$db = Database::getInstance();

// Fetch one row
$user = $db->fetchOne('SELECT * FROM users WHERE id = ?', [1]);

// Fetch all rows
$users = $db->fetchAll('SELECT * FROM users WHERE role_id = ?', [2]);

// Insert
$userId = $db->insert('users', [
    'username' => 'john',
    'email' => 'john@example.com',
    'password_hash' => password_hash('password', PASSWORD_BCRYPT)
]);

// Update
$db->update('users', ['email' => 'new@example.com'], 'id = ?', [1]);

// Delete
$db->delete('users', 'id = ?', [1]);

// Count
$count = $db->count('posts', 'author_id = ?', [1]);
```

### Authentication & Authorization

```php
// Check if authenticated
if (isAuthenticated()) {
    $user = currentUser();
    echo $user['username'];
}

// Check permission
if (!checkPermission('create_posts')) {
    http_response_code(403);
    exit;
}

// Check role
if (!checkRole('Super Admin')) {
    http_response_code(403);
    exit;
}

// Login
if (auth()->authenticate($username, $password)) {
    redirect('/');
}

// Logout
auth()->logout();

// CSRF Protection
$token = csrf(); // Generate token
if (!verifyCsrf($_POST['csrf_token'])) {
    json(['error' => 'Invalid CSRF token'], 403);
}
```

### Security Functions

```php
use UltraWeb\Utils\Security;

// Sanitize input
$clean = Security::sanitizeInput($userInput);

// Sanitize HTML
$html = Security::sanitizeHTML($richContent);

// Hash password
$hash = Security::hashPassword($password);

// Verify password
if (Security::verifyPassword($input, $hash)) {
    // Password matches
}

// Validate email
if (Security::isValidEmail($email)) {
    // Valid
}

// Generate slug
$slug = Security::generateSlug('My Blog Post');

// Filter bad words
$clean = Security::filterBadWords($content);

// Check for bad words
if (Security::containsBadWords($content)) {
    // Flag or reject
}
```

### Routing

```php
// GET request
$router->get('/blog/{id}', function ($id) {
    $post = getPost((int)$id);
    require VIEWS_PATH . '/blog/view.php';
});

// POST request
$router->post('/api/posts/create', function () {
    $title = sanitize($_POST['title']);
    // Process form
    json(['success' => true]);
});

// Access URL parameters
// /blog/123 → $id = '123'

// Generate URL
$url = $router->url('/blog', ['page' => 2]);
```

### Views & Templating

```php
<?php if (isAuthenticated()): ?>
    <p>Welcome, <?= sanitize(currentUser()['username']) ?></p>
    <a href="/logout">Logout</a>
<?php else: ?>
    <a href="/login">Login</a>
<?php endif; ?>

<?php foreach ($posts as $post): ?>
    <article>
        <h2><?= sanitize($post['title']) ?></h2>
        <p><?= truncate($post['excerpt'], 100) ?></p>
        <time><?= formatTimeAgo($post['published_at']) ?></time>
    </article>
<?php endforeach; ?>
```

### JavaScript Module Usage

```javascript
// API requests
APIClient.post('/api/posts/create', {
    title: 'My Post',
    content: 'Content here'
}).then(({ ok, data }) => {
    if (ok) {
        alert(data.message);
    }
});

// Chat
const chat = new ChatModule();
chat.sendMessage('Hello world').then((response) => {
    console.log('Message sent:', response.message_id);
});

// Blog editor
const editor = new BlogEditor('content');
editor.loadDraft();
// Auto-saves every 30 seconds

// Notifications
showNotification('Article published!', 'success');
showNotification('An error occurred', 'error');

// Image upload
ImageUploader.uploadImage(file).then((url) => {
    console.log('Uploaded to:', url);
});

// Text-to-speech
const tts = new TextToSpeech();
tts.speak(text, { rate: 1.5 });
```

## Development Notes

### Adding a New Permission

1. Add to database:
```sql
INSERT INTO permissions (name, description) VALUES ('new_permission', 'Description');
```

2. Assign to role:
```sql
INSERT INTO role_permissions (role_id, permission_id) 
VALUES (1, (SELECT id FROM permissions WHERE name = 'new_permission'));
```

3. Use in code:
```php
if (checkPermission('new_permission')) {
    // Allow action
}
```

### Creating a New API Endpoint

```php
$router->post('/api/custom/action', function () {
    if (!isAuthenticated()) {
        json(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!verifyCsrf($csrfToken)) {
        json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
    }

    // Process request
    logAudit('CUSTOM_ACTION', 'entity_type', $entityId);

    json(['success' => true, 'data' => $result]);
});
```

### Performance Optimization

- **Database Indexing:** All frequently queried columns are indexed
- **Pagination:** Large datasets use pagination (10 items/page default)
- **Lazy Loading:** Images use data-lazy attribute
- **Caching:** LocalStorage for draft auto-save
- **Compression:** .htaccess enables GZIP compression
- **Minification:** CSS via Tailwind CDN, JS is production-ready

### XP and Leaderboard Update

XP is awarded automatically via `awardXP()` function:

```php
awardXP($userId, 'post', XP_POST); // +10 XP
awardXP($userId, 'comment', XP_COMMENT); // +5 XP
```

Leaderboard updates weekly (Monday):

```php
updateLeaderboard($userId);
```

## Security Considerations

✅ **Implemented:**
- Prepared statements (PDO) - prevents SQL injection
- Bcrypt hashing (cost 12) - strong password storage
- CSRF tokens - prevents cross-site request forgery
- XSS sanitization - prevents script injection
- HTTPOnly cookies - prevents XSS access to session
- Secure flag - HTTPS-only in production
- Rate limiting - prevents brute force attacks
- SQL foreign keys - ensures referential integrity
- Soft deletes - preserves audit trail
- Audit logging - tracks all sensitive actions

⚠️ **Important for Production:**
- Set `APP_ENV=production` in .env
- Use HTTPS in production (Secure flag auto-enabled)
- Rotate the APP_NAME secret for session tokens
- Regular database backups
- Monitor logs/ directory for errors
- Keep PHP 8.2+ updated
- Use a WAF (Web Application Firewall)
- Enable firewall rules on server
- Review audit logs regularly

## Troubleshooting

**Routes returning 404:**
- Ensure .htaccess is enabled (mod_rewrite)
- Check BASE_URL configuration
- Verify file permissions

**Database connection errors:**
- Check DB credentials in config.php
- Ensure MySQL is running
- Verify database exists
- Check user permissions

**Session not persisting:**
- Check session_start() is called
- Verify SESSION_TIMEOUT value
- Ensure cookie domain is correct
- Check browser cookie settings

**Email validation failing:**
- Ensure filter_var() is available
- Check PHP version (8.2+)

## Future Enhancements

Potential features for future versions:
- Email notifications
- User following/subscribers
- Bookmarking system
- Content recommendations
- Advanced analytics dashboard
- API rate limiting with tokens
- File attachment support
- Categories/tags system
- Newsletter functionality
- Two-factor authentication
- OAuth2 integration
- Mobile app (React Native)

## License

This project is proprietary. All rights reserved.

## Support

For issues and questions, please refer to the inline code documentation and database schema comments.
