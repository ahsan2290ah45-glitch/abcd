<?php
/**
 * UltraWeb Infinity Core - Entry Point
 * Main router and application dispatcher
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'UltraWeb\\';
    if (strpos($class, $prefix) !== 0) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = SRC_PATH . '/' . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

use UltraWeb\Core\Router;
use UltraWeb\Core\Database;

try {
    // Initialize database
    $db = Database::getInstance();

    // Create router
    $router = new Router();

    // ============================================
    // PUBLIC ROUTES
    // ============================================

    // Home page
    $router->get('/', function () {
        require VIEWS_PATH . '/home.php';
    });

    // Login page
    $router->get('/login', function () {
        if (isAuthenticated()) {
            redirect('/');
        }
        require VIEWS_PATH . '/auth/login.php';
    });

    // Register page
    $router->get('/register', function () {
        if (isAuthenticated()) {
            redirect('/');
        }
        require VIEWS_PATH . '/auth/register.php';
    });

    // Post register (AJAX)
    $router->post('/api/register', function () {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';
        $firstName = $_POST['first_name'] ?? '';
        $lastName = $_POST['last_name'] ?? '';
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        // Validation
        if (!Security::isValidUsername($username)) {
            json(['success' => false, 'message' => 'Invalid username format'], 400);
        }

        if (!Security::isValidEmail($email)) {
            json(['success' => false, 'message' => 'Invalid email format'], 400);
        }

        if (strlen($password) < 8) {
            json(['success' => false, 'message' => 'Password must be at least 8 characters'], 400);
        }

        if ($password !== $passwordConfirm) {
            json(['success' => false, 'message' => 'Passwords do not match'], 400);
        }

        // Check if user exists
        $existing = db()->fetchOne('SELECT id FROM users WHERE username = ? OR email = ?', [$username, $email]);
        if ($existing) {
            json(['success' => false, 'message' => 'Username or email already taken'], 409);
        }

        // Create user
        $userId = db()->insert('users', [
            'username' => $username,
            'email' => $email,
            'password_hash' => Security::hashPassword($password),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'role_id' => 4,
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        logAudit('REGISTER', 'users', $userId);

        json(['success' => true, 'message' => 'Account created successfully']);
    });

    // Post login (AJAX)
    $router->post('/login', function () {
        if (isAuthenticated()) {
            json(['success' => false, 'message' => 'Already logged in'], 400);
        }

        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        try {
            if (auth()->authenticate($username, $password)) {
                logAudit('LOGIN', 'users', currentUser()['id']);
                json(['success' => true, 'redirect' => '/']);
            } else {
                json(['success' => false, 'message' => 'Invalid credentials'], 401);
            }
        } catch (\Exception $e) {
            json(['success' => false, 'message' => $e->getMessage()], 429);
        }
    });

    // Logout
    $router->get('/logout', function () {
        if (!isAuthenticated()) {
            redirect('/');
        }

        $user = currentUser();
        logAudit('LOGOUT', 'users', $user['id']);
        auth()->logout();
        redirect('/');
    });

    // Blog listing
    $router->get('/blog', function () {
        $page = (int)($_GET['page'] ?? 1);
        $result = getPosts($page);
        $posts = $result['posts'];
        $pagination = $result;
        require VIEWS_PATH . '/blog/index.php';
    });

    // View post
    $router->get('/blog/view/{id}', function ($id) {
        $id = (int)$id;
        $post = getPost($id);

        if (!$post || !$post['is_published']) {
            http_response_code(404);
            require VIEWS_PATH . '/404.php';
            return;
        }

        $user = currentUser();
        if (!canViewPost($post, $user)) {
            http_response_code(403);
            require VIEWS_PATH . '/403.php';
            return;
        }

        // Increment views
        db()->execute('UPDATE posts SET view_count = view_count + 1 WHERE id = ?', [$id]);

        $comments = getComments($id);
        require VIEWS_PATH . '/blog/view.php';
    });

    // Create post page
    $router->get('/blog/create', function () {
        if (!isAuthenticated()) {
            redirect('/login');
        }

        if (!checkPermission('create_posts')) {
            http_response_code(403);
            require VIEWS_PATH . '/403.php';
            return;
        }

        $drafts = [];
        require VIEWS_PATH . '/blog/create.php';
    });

    // Edit post page
    $router->get('/blog/edit/{id}', function ($id) {
        if (!isAuthenticated()) {
            redirect('/login');
        }

        $id = (int)$id;
        $post = getPost($id);

        if (!$post || $post['author_id'] !== currentUser()['id']) {
            http_response_code(403);
            require VIEWS_PATH . '/403.php';
            return;
        }

        require VIEWS_PATH . '/blog/edit.php';
    });

    // Chat page
    $router->get('/chat', function () {
        require VIEWS_PATH . '/chat/index.php';
    });

    // User profile
    $router->get('/profile/{id}', function ($id) {
        $id = (int)$id;
        $profileUser = getUser($id);

        if (!$profileUser) {
            http_response_code(404);
            require VIEWS_PATH . '/404.php';
            return;
        }

        $userPosts = getPosts(1, 5, ['author_id' => $id]);
        $badges = db()->fetchAll(
            'SELECT b.* FROM badges b
             JOIN user_badges ub ON b.id = ub.badge_id
             WHERE ub.user_id = ?',
            [$id]
        );

        require VIEWS_PATH . '/profile/view.php';
    });

    // Leaderboard
    $router->get('/leaderboard', function () {
        $leaderboard = getLeaderboard(10);
        require VIEWS_PATH . '/leaderboard.php';
    });

    // Search
    $router->get('/search', function () {
        $query = $_GET['q'] ?? '';
        $page = (int)($_GET['page'] ?? 1);

        if (empty($query)) {
            redirect('/blog');
        }

        $result = db()->fetchAll(
            'SELECT p.*, u.username, u.first_name, u.last_name
             FROM posts p
             JOIN users u ON p.author_id = u.id
             WHERE p.is_published = TRUE AND (p.title LIKE ? OR p.excerpt LIKE ?)
             LIMIT 20',
            ['%' . $query . '%', '%' . $query . '%']
        );

        $posts = $result;
        require VIEWS_PATH . '/search.php';
    });

    // ============================================
    // ADMIN ROUTES
    // ============================================

    $router->get('/admin', function () {
        if (!isAuthenticated()) {
            redirect('/login');
        }

        if (!checkRole('Super Admin')) {
            http_response_code(403);
            require VIEWS_PATH . '/403.php';
            return;
        }

        require VIEWS_PATH . '/admin/dashboard.php';
    });

    // ============================================
    // API ROUTES
    // ============================================

    // Create post (API)
    $router->post('/api/posts/create', function () {
        if (!isAuthenticated()) {
            json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $title = sanitize($_POST['title'] ?? '');
        $content = sanitizeHtml($_POST['content'] ?? '');
        $excerpt = sanitize($_POST['excerpt'] ?? '');
        $accessLevel = $_POST['access_level'] ?? 'public';
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        if (empty($title) || empty($content)) {
            json(['success' => false, 'message' => 'Title and content are required'], 400);
        }

        $user = currentUser();
        $slug = generateSlug($title);

        // Check slug uniqueness
        $existing = db()->fetchOne('SELECT id FROM posts WHERE slug = ?', [$slug]);
        if ($existing) {
            $slug .= '-' . time();
        }

        $postId = db()->insert('posts', [
            'author_id' => $user['id'],
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'excerpt' => $excerpt,
            'access_level' => $accessLevel,
            'is_published' => false,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        logAudit('CREATE_POST', 'posts', $postId, $title);
        awardXP($user['id'], 'post', XP_POST);

        json(['success' => true, 'post_id' => $postId, 'redirect' => '/blog/edit/' . $postId]);
    });

    // Update post (API)
    $router->post('/api/posts/{id}/update', function ($id) {
        if (!isAuthenticated()) {
            json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $id = (int)$id;
        $post = getPost($id);

        if (!$post) {
            json(['success' => false, 'message' => 'Post not found'], 404);
        }

        if ($post['author_id'] !== currentUser()['id'] && !checkRole('Super Admin')) {
            json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $title = sanitize($_POST['title'] ?? '');
        $content = sanitizeHtml($_POST['content'] ?? '');
        $excerpt = sanitize($_POST['excerpt'] ?? '');
        $isPublished = isset($_POST['is_published']) ? (bool)$_POST['is_published'] : false;
        $accessLevel = $_POST['access_level'] ?? 'public';
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        if (empty($title) || empty($content)) {
            json(['success' => false, 'message' => 'Title and content are required'], 400);
        }

        db()->update('posts', [
            'title' => $title,
            'content' => $content,
            'excerpt' => $excerpt,
            'access_level' => $accessLevel,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? date('Y-m-d H:i:s') : null,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$id]);

        logAudit('UPDATE_POST', 'posts', $id, $title);

        json(['success' => true, 'message' => 'Post updated successfully']);
    });

    // Delete post (API)
    $router->post('/api/posts/{id}/delete', function ($id) {
        if (!isAuthenticated()) {
            json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $id = (int)$id;
        $post = getPost($id);

        if (!$post) {
            json(['success' => false, 'message' => 'Post not found'], 404);
        }

        if ($post['author_id'] !== currentUser()['id'] && !checkRole('Super Admin')) {
            json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $csrfToken = $_POST['csrf_token'] ?? '';
        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        db()->delete('posts', 'id = ?', [$id]);
        logAudit('DELETE_POST', 'posts', $id);

        json(['success' => true, 'message' => 'Post deleted successfully']);
    });

    // Add comment (API)
    $router->post('/api/comments/create', function () {
        if (!isAuthenticated()) {
            json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $postId = (int)($_POST['post_id'] ?? 0);
        $content = sanitize($_POST['content'] ?? '');
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        if (!getPost($postId)) {
            json(['success' => false, 'message' => 'Post not found'], 404);
        }

        if (empty($content) || strlen($content) < 2) {
            json(['success' => false, 'message' => 'Comment too short'], 400);
        }

        $commentId = db()->insert('comments', [
            'post_id' => $postId,
            'author_id' => currentUser()['id'],
            'parent_comment_id' => $parentId,
            'content' => $content,
            'created_at' => date('Y-m-d H:i:s')
        ]);

        logAudit('CREATE_COMMENT', 'comments', $commentId);
        awardXP(currentUser()['id'], 'comment', XP_COMMENT);

        json(['success' => true, 'comment_id' => $commentId, 'message' => 'Comment added successfully']);
    });

    // Add clap (API)
    $router->post('/api/posts/{id}/clap', function ($id) {
        if (!isAuthenticated()) {
            json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $id = (int)$id;
        $post = getPost($id);

        if (!$post) {
            json(['success' => false, 'message' => 'Post not found'], 404);
        }

        $user = currentUser();
        $count = (int)($_POST['count'] ?? 1);

        db()->execute(
            'INSERT INTO claps (post_id, user_id, clap_count, created_at, updated_at) 
             VALUES (?, ?, ?, NOW(), NOW()) 
             ON DUPLICATE KEY UPDATE clap_count = clap_count + ?',
            [$id, $user['id'], $count, $count]
        );

        // Update post clap count
        $totalClaps = db()->fetchOne(
            'SELECT COALESCE(SUM(clap_count), 0) as total FROM claps WHERE post_id = ?',
            [$id]
        );

        db()->update('posts', ['clap_count' => $totalClaps['total']], 'id = ?', [$id]);

        json(['success' => true, 'clap_count' => $totalClaps['total']]);
    });

    // Send chat message (API)
    $router->post('/api/chat/send', function () {
        if (!isAuthenticated()) {
            json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $content = sanitize($_POST['message'] ?? '');
        $csrfToken = $_POST['csrf_token'] ?? '';

        if (!verifyCsrf($csrfToken)) {
            json(['success' => false, 'message' => 'Invalid CSRF token'], 403);
        }

        if (empty($content) || strlen($content) < 1) {
            json(['success' => false, 'message' => 'Message cannot be empty'], 400);
        }

        if (strlen($content) > MAX_CHAT_MESSAGE_LENGTH) {
            json(['success' => false, 'message' => 'Message too long'], 400);
        }

        $messageId = db()->insert('chat_messages', [
            'user_id' => currentUser()['id'],
            'message_content' => $content,
            'message_type' => 'text',
            'created_at' => date('Y-m-d H:i:s'),
            'is_flagged' => false
        ]);

        json(['success' => true, 'message_id' => $messageId]);
    });

    // Get chat messages (API - for SSE/polling)
    $router->get('/api/chat/messages', function () {
        $since = $_GET['since'] ?? date('Y-m-d H:i:s', time() - 300);
        $limit = (int)($_GET['limit'] ?? 50);

        $messages = db()->fetchAll(
            'SELECT m.*, u.username, u.avatar_url, u.first_name
             FROM chat_messages m
             JOIN users u ON m.user_id = u.id
             WHERE m.is_deleted = FALSE AND m.created_at >= ?
             ORDER BY m.created_at DESC
             LIMIT ?',
            [$since, $limit]
        );

        json(['success' => true, 'messages' => array_reverse($messages)]);
    });

    // Server-Sent Events endpoint for chat
    $router->get('/api/chat/stream', function () {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');

        $lastId = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

        while (true) {
            $messages = db()->fetchAll(
                'SELECT m.*, u.username, u.avatar_url, u.first_name
                 FROM chat_messages m
                 JOIN users u ON m.user_id = u.id
                 WHERE m.is_deleted = FALSE AND m.id > ?
                 ORDER BY m.created_at ASC',
                [$lastId]
            );

            if (!empty($messages)) {
                foreach ($messages as $message) {
                    echo "data: " . json_encode($message) . "\n\n";
                    $lastId = $message['id'];
                }
                flush();
            }

            sleep(1);
        }
    });

    // Dispatch the request
    $router->dispatch();

} catch (\Exception $e) {
    if (DEBUG_MODE) {
        http_response_code(500);
        echo '<h1>Error</h1>';
        echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        http_response_code(500);
        echo 'Internal Server Error';
    }
}
