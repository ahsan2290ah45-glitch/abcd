<?php
/**
 * User Model
 * Handles user-related database operations
 */

namespace UltraWeb\Models;

use UltraWeb\Core\Database;
use UltraWeb\Utils\Security;

class User
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new user
     */
    public function create(array $data): int
    {
        $userData = [
            'username' => $data['username'],
            'email' => $data['email'],
            'password_hash' => Security::hashPassword($data['password']),
            'first_name' => $data['first_name'] ?? '',
            'last_name' => $data['last_name'] ?? '',
            'role_id' => $data['role_id'] ?? 4,
            'is_active' => true,
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->db->insert('users', $userData);
    }

    /**
     * Get user by ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT u.*, r.name as role_name FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.id = ?',
            [$id]
        );
    }

    /**
     * Get user by username
     */
    public function getByUsername(string $username): ?array
    {
        return $this->db->fetchOne(
            'SELECT u.*, r.name as role_name FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.username = ?',
            [$username]
        );
    }

    /**
     * Get user by email
     */
    public function getByEmail(string $email): ?array
    {
        return $this->db->fetchOne(
            'SELECT u.*, r.name as role_name FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.email = ?',
            [$email]
        );
    }

    /**
     * Update user
     */
    public function update(int $id, array $data): int
    {
        $updateData = [];

        if (isset($data['email'])) {
            $updateData['email'] = $data['email'];
        }
        if (isset($data['first_name'])) {
            $updateData['first_name'] = $data['first_name'];
        }
        if (isset($data['last_name'])) {
            $updateData['last_name'] = $data['last_name'];
        }
        if (isset($data['bio'])) {
            $updateData['bio'] = $data['bio'];
        }
        if (isset($data['avatar_url'])) {
            $updateData['avatar_url'] = $data['avatar_url'];
        }
        if (isset($data['password'])) {
            $updateData['password_hash'] = Security::hashPassword($data['password']);
        }
        if (isset($data['role_id'])) {
            $updateData['role_id'] = $data['role_id'];
        }
        if (isset($data['is_active'])) {
            $updateData['is_active'] = $data['is_active'];
        }

        $updateData['updated_at'] = date('Y-m-d H:i:s');

        return $this->db->update('users', $updateData, 'id = ?', [$id]);
    }

    /**
     * Delete user
     */
    public function delete(int $id): int
    {
        return $this->db->delete('users', 'id = ?', [$id]);
    }

    /**
     * Get all users with pagination
     */
    public function getAll(int $page = 1, int $limit = ITEMS_PER_PAGE): array
    {
        $offset = ($page - 1) * $limit;

        $users = $this->db->fetchAll(
            'SELECT u.*, r.name as role_name FROM users u 
             JOIN roles r ON u.role_id = r.id 
             ORDER BY u.created_at DESC
             LIMIT ? OFFSET ?',
            [$limit, $offset]
        );

        $total = $this->db->count('users');

        return [
            'users' => $users,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * Get user badges
     */
    public function getBadges(int $userId): array
    {
        return $this->db->fetchAll(
            'SELECT b.* FROM badges b
             JOIN user_badges ub ON b.id = ub.badge_id
             WHERE ub.user_id = ?
             ORDER BY ub.earned_at DESC',
            [$userId]
        );
    }

    /**
     * Award badge to user
     */
    public function awardBadge(int $userId, int $badgeId): bool
    {
        $existing = $this->db->fetchOne(
            'SELECT id FROM user_badges WHERE user_id = ? AND badge_id = ?',
            [$userId, $badgeId]
        );

        if ($existing) {
            return true;
        }

        $this->db->insert('user_badges', [
            'user_id' => $userId,
            'badge_id' => $badgeId,
            'earned_at' => date('Y-m-d H:i:s')
        ]);

        return true;
    }

    /**
     * Get user XP summary
     */
    public function getXPSummary(int $userId): array
    {
        $user = $this->getById($userId);

        $events = $this->db->fetchAll(
            'SELECT event_type, COUNT(*) as count, SUM(xp_gained) as total 
             FROM xp_events 
             WHERE user_id = ? 
             GROUP BY event_type',
            [$userId]
        );

        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weeklyXP = $this->db->fetchOne(
            'SELECT COALESCE(SUM(xp_gained), 0) as total FROM xp_events 
             WHERE user_id = ? AND DATE(created_at) >= ?',
            [$userId, $weekStart]
        );

        return [
            'total_xp' => (int)$user['xp_points'],
            'weekly_xp' => (int)$weeklyXP['total'],
            'events' => $events
        ];
    }

    /**
     * Verify username uniqueness
     */
    public function isUsernameAvailable(string $username, ?int $excludeId = null): bool
    {
        $query = 'SELECT id FROM users WHERE username = ?';
        $params = [$username];

        if ($excludeId) {
            $query .= ' AND id != ?';
            $params[] = $excludeId;
        }

        return $this->db->fetchOne($query, $params) === null;
    }

    /**
     * Verify email uniqueness
     */
    public function isEmailAvailable(string $email, ?int $excludeId = null): bool
    {
        $query = 'SELECT id FROM users WHERE email = ?';
        $params = [$email];

        if ($excludeId) {
            $query .= ' AND id != ?';
            $params[] = $excludeId;
        }

        return $this->db->fetchOne($query, $params) === null;
    }

    /**
     * Get user posts
     */
    public function getPosts(int $userId, int $page = 1, int $limit = ITEMS_PER_PAGE): array
    {
        $offset = ($page - 1) * $limit;

        $posts = $this->db->fetchAll(
            'SELECT p.* FROM posts p
             WHERE p.author_id = ?
             ORDER BY p.created_at DESC
             LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        );

        $total = $this->db->count('posts', 'author_id = ?', [$userId]);

        return [
            'posts' => $posts,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }
}
