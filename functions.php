<?php
/**
 * Helper Functions
 * Reusable utility functions for the application
 */

use UltraWeb\Core\Database;
use UltraWeb\Middleware\AuthMiddleware;
use UltraWeb\Utils\Security;

/**
 * Get database instance
 */
function db(): Database
{
    return Database::getInstance();
}

/**
 * Get auth middleware instance
 */
function auth(): AuthMiddleware
{
    static $auth = null;
    if ($auth === null) {
        $auth = new AuthMiddleware();
    }
    return $auth;
}

/**
 * Get current authenticated user
 */
function currentUser(): ?array
{
    return auth()->getCurrentUser();
}

/**
 * Check if user is authenticated
 */
function isAuthenticated(): bool
{
    return auth()->isAuthenticated();
}

/**
 * Check if user has permission
 */
function checkPermission(string $permission): bool
{
    return auth()->hasPermission($permission);
}

/**
 * Check if user has role
 */
function checkRole(string $role): bool
{
    return auth()->hasRole($role);
}

/**
 * Get CSRF token
 */
function csrf(): string
{
    return auth()->generateCSRFToken();
}

/**
 * Verify CSRF token
 */
function verifyCsrf(string $token): bool
{
    return auth()->verifyCSRFToken($token);
}

/**
 * Get user by ID
 */
function getUser(int $userId): ?array
{
    return db()->fetchOne(
        'SELECT u.*, r.name as role_name FROM users u 
         JOIN roles r ON u.role_id = r.id 
         WHERE u.id = ?',
        [$userId]
    );
}

/**
 * Get post by ID
 */
function getPost(int $postId): ?array
{
    return db()->fetchOne(
        'SELECT p.*, u.username, u.first_name, u.last_name, u.avatar_url,
                (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND is_deleted = FALSE) as comment_count
         FROM posts p
         JOIN users u ON p.author_id = u.id
         WHERE p.id = ?',
        [$postId]
    );
}

/**
 * Get posts paginated
 */
function getPosts(int $page = 1, int $limit = ITEMS_PER_PAGE, array $filters = []): array
{
    $offset = ($page - 1) * $limit;
    $where = 'is_published = TRUE';
    $params = [];

    if (!empty($filters['access_level'])) {
        $where .= ' AND access_level = ?';
        $params[] = $filters['access_level'];
    }

    if (!empty($filters['author_id'])) {
        $where .= ' AND author_id = ?';
        $params[] = $filters['author_id'];
    }

    $posts = db()->fetchAll(
        "SELECT p.*, u.username, u.first_name, u.last_name, u.avatar_url,
                (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND is_deleted = FALSE) as comment_count
         FROM posts p
         JOIN users u ON p.author_id = u.id
         WHERE {$where}
         ORDER BY p.published_at DESC
         LIMIT ? OFFSET ?",
        array_merge($params, [$limit, $offset])
    );

    $total = db()->count('posts', $where, $params);

    return [
        'posts' => $posts,
        'total' => $total,
        'page' => $page,
        'limit' => $limit,
        'pages' => ceil($total / $limit)
    ];
}

/**
 * Get comments for a post
 */
function getComments(int $postId, ?int $parentId = null): array
{
    $where = 'post_id = ? AND is_deleted = FALSE';
    $params = [$postId];

    if ($parentId === null) {
        $where .= ' AND parent_comment_id IS NULL';
    } else {
        $where .= ' AND parent_comment_id = ?';
        $params[] = $parentId;
    }

    return db()->fetchAll(
        'SELECT c.*, u.username, u.avatar_url, u.first_name, u.last_name
         FROM comments c
         JOIN users u ON c.author_id = u.id
         WHERE ' . $where . '
         ORDER BY c.created_at ASC',
        $params
    );
}

/**
 * Get chat messages
 */
function getChatMessages(int $limit = 50): array
{
    return db()->fetchAll(
        'SELECT m.*, u.username, u.avatar_url, u.first_name
         FROM chat_messages m
         JOIN users u ON m.user_id = u.id
         WHERE m.is_deleted = FALSE
         ORDER BY m.created_at DESC
         LIMIT ?',
        [$limit]
    );
}

/**
 * Get leaderboard
 */
function getLeaderboard(int $limit = 10): array
{
    return db()->fetchAll(
        'SELECT l.*, u.username, u.avatar_url, u.first_name, u.last_name,
                (SELECT COUNT(*) FROM posts WHERE author_id = u.id AND is_published = TRUE) as post_count
         FROM leaderboard l
         JOIN users u ON l.user_id = u.id
         ORDER BY l.rank ASC
         LIMIT ?',
        [$limit]
    );
}

/**
 * Format time ago
 */
function formatTimeAgo(string $timestamp): string
{
    $now = new DateTime();
    $date = new DateTime($timestamp);
    $interval = $date->diff($now);

    if ($interval->y > 0) return $interval->y . ' year' . ($interval->y > 1 ? 's' : '') . ' ago';
    if ($interval->m > 0) return $interval->m . ' month' . ($interval->m > 1 ? 's' : '') . ' ago';
    if ($interval->d > 0) return $interval->d . ' day' . ($interval->d > 1 ? 's' : '') . ' ago';
    if ($interval->h > 0) return $interval->h . ' hour' . ($interval->h > 1 ? 's' : '') . ' ago';
    if ($interval->i > 0) return $interval->i . ' minute' . ($interval->i > 1 ? 's' : '') . ' ago';

    return 'just now';
}

/**
 * Sanitize input
 */
function sanitize(string $input): string
{
    return Security::sanitizeInput($input);
}

/**
 * Sanitize HTML
 */
function sanitizeHtml(string $html): string
{
    return Security::sanitizeHTML($html);
}

/**
 * Generate slug
 */
function generateSlug(string $title): string
{
    return Security::generateSlug($title);
}

/**
 * Truncate string
 */
function truncate(string $string, int $length = 100): string
{
    return Security::truncate($string, $length);
}

/**
 * Redirect to URL
 */
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . $path);
    exit;
}

/**
 * Return JSON response
 */
function json(array $data, int $statusCode = 200): void
{
    header('Content-Type: application/json');
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

/**
 * Log action to audit trail
 */
function logAudit(string $action, string $entityType = null, int $entityId = null, string $description = null): void
{
    $user = currentUser();
    db()->insert('audit_logs', [
        'user_id' => $user['id'] ?? null,
        'action' => $action,
        'entity_type' => $entityType,
        'entity_id' => $entityId,
        'description' => $description,
        'ip_address' => getClientIP(),
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ]);
}

/**
 * Get client IP
 */
function getClientIP(): string
{
    $ip = '';
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED'];
    } elseif (!empty($_SERVER['HTTP_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_FORWARDED_FOR'];
    } elseif (!empty($_SERVER['HTTP_FORWARDED'])) {
        $ip = $_SERVER['HTTP_FORWARDED'];
    } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }

    return trim($ip);
}

/**
 * Award XP to user
 */
function awardXP(int $userId, string $eventType, int $xpAmount): void
{
    $user = getUser($userId);
    if (!$user) return;

    $totalXP = (int)$user['xp_points'] + $xpAmount;
    if ($totalXP > DAILY_XP_LIMIT) {
        $xpAmount = DAILY_XP_LIMIT - (int)$user['xp_points'];
    }

    if ($xpAmount <= 0) return;

    db()->update('users', ['xp_points' => db()->getPDO()->query("SELECT xp_points + $xpAmount")->fetchColumn()], 'id = ?', [$userId]);

    db()->insert('xp_events', [
        'user_id' => $userId,
        'event_type' => $eventType,
        'xp_gained' => $xpAmount,
        'created_at' => date('Y-m-d H:i:s')
    ]);

    updateLeaderboard($userId);
}

/**
 * Update leaderboard ranking
 */
function updateLeaderboard(int $userId): void
{
    $weekStart = date('Y-m-d', strtotime('monday this week'));
    $weeklyXP = db()->fetchOne(
        'SELECT COALESCE(SUM(xp_gained), 0) as total FROM xp_events 
         WHERE user_id = ? AND DATE(created_at) >= ?',
        [$userId, $weekStart]
    );

    $existingRank = db()->fetchOne(
        'SELECT id FROM leaderboard WHERE user_id = ? AND week_start = ?',
        [$userId, $weekStart]
    );

    if ($existingRank) {
        db()->update('leaderboard', [
            'weekly_xp' => $weeklyXP['total'],
            'updated_at' => date('Y-m-d H:i:s')
        ], 'user_id = ? AND week_start = ?', [$userId, $weekStart]);
    } else {
        db()->insert('leaderboard', [
            'user_id' => $userId,
            'weekly_xp' => $weeklyXP['total'],
            'week_start' => $weekStart,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    }

    // Update ranks
    $rankings = db()->fetchAll(
        'SELECT user_id FROM leaderboard WHERE week_start = ? ORDER BY weekly_xp DESC',
        [$weekStart]
    );

    foreach ($rankings as $index => $rank) {
        db()->update('leaderboard', ['rank' => $index + 1], 'user_id = ?', [$rank['user_id']]);
    }
}

/**
 * Get setting value
 */
function getSetting(string $key, string $default = ''): string
{
    $setting = db()->fetchOne(
        'SELECT setting_value FROM settings WHERE setting_key = ?',
        [$key]
    );

    return $setting['setting_value'] ?? $default;
}

/**
 * Set setting value
 */
function setSetting(string $key, string $value): void
{
    $existing = db()->fetchOne(
        'SELECT id FROM settings WHERE setting_key = ?',
        [$key]
    );

    if ($existing) {
        db()->update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
    } else {
        db()->insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
    }
}

/**
 * Get online user count
 */
function getOnlineUserCount(): int
{
    $fiveMinutesAgo = date('Y-m-d H:i:s', time() - 300);
    return db()->count(
        'chat_messages',
        'created_at > ?',
        [$fiveMinutesAgo]
    );
}

/**
 * Check if content is premium
 */
function isPremiumContent(array $post): bool
{
    return $post['access_level'] === 'premium';
}

/**
 * Check if user can view content
 */
function canViewPost(array $post, ?array $user = null): bool
{
    if ($post['access_level'] === 'public') {
        return true;
    }

    if ($post['access_level'] === 'members_only' && $user !== null) {
        return true;
    }

    if ($post['access_level'] === 'premium' && $user !== null && $user['role_id'] !== 4) {
        return true;
    }

    return false;
}
