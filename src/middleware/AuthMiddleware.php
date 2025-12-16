<?php
/**
 * Authentication Middleware
 * Handles session validation, CSRF protection, and user authentication
 */

namespace UltraWeb\Middleware;

use UltraWeb\Core\Database;
use UltraWeb\Utils\Security;

class AuthMiddleware
{
    private Database $db;
    private ?array $currentUser = null;
    private const SESSION_KEY = 'authenticated_user';
    private const CSRF_TOKEN_KEY = 'csrf_token';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool
    {
        if ($this->currentUser !== null) {
            return true;
        }

        if (!isset($_SESSION[self::SESSION_KEY])) {
            return false;
        }

        $userId = (int)$_SESSION[self::SESSION_KEY];
        $user = $this->db->fetchOne(
            'SELECT u.*, r.name as role_name FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.id = ? AND u.is_active = TRUE',
            [$userId]
        );

        if ($user && $this->validateSessionToken($userId)) {
            $this->currentUser = $user;
            return true;
        }

        $this->logout();
        return false;
    }

    /**
     * Get current authenticated user
     */
    public function getCurrentUser(): ?array
    {
        if ($this->isAuthenticated()) {
            return $this->currentUser;
        }
        return null;
    }

    /**
     * Authenticate user with username and password
     */
    public function authenticate(string $username, string $password): bool
    {
        $ipAddress = $this->getClientIP();

        // Check rate limiting
        if ($this->isRateLimited($ipAddress)) {
            $this->logLoginAttempt($ipAddress, $username, false);
            throw new \Exception('Too many login attempts. Please try again later.');
        }

        $user = $this->db->fetchOne(
            'SELECT u.*, r.name as role_name FROM users u 
             JOIN roles r ON u.role_id = r.id 
             WHERE u.username = ? AND u.is_active = TRUE',
            [$username]
        );

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->logLoginAttempt($ipAddress, $username, false);
            return false;
        }

        // Update last login
        $this->db->update('users', [
            'last_login' => date('Y-m-d H:i:s'),
            'ip_address' => $ipAddress
        ], 'id = ?', [$user['id']]);

        // Create session
        $this->createSession($user);
        $this->logLoginAttempt($ipAddress, $username, true);

        return true;
    }

    /**
     * Create user session and token
     */
    private function createSession(array $user): void
    {
        $_SESSION[self::SESSION_KEY] = $user['id'];
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $_SESSION['ip_address'] = $this->getClientIP();

        // Create session token in database
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash_hmac('sha256', $token, APP_NAME);

        $this->db->insert('session_tokens', [
            'user_id' => $user['id'],
            'token' => $token,
            'token_hash' => $tokenHash,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'ip_address' => $this->getClientIP(),
            'expires_at' => date('Y-m-d H:i:s', time() + SESSION_TIMEOUT)
        ]);

        setcookie('session_token', $token, [
            'expires' => time() + SESSION_TIMEOUT,
            'path' => '/',
            'httponly' => true,
            'secure' => APP_ENV === 'production',
            'samesite' => 'Lax'
        ]);

        $this->currentUser = $user;
    }

    /**
     * Validate session token
     */
    private function validateSessionToken(int $userId): bool
    {
        if (!isset($_COOKIE['session_token'])) {
            return false;
        }

        $token = $_COOKIE['session_token'];
        $tokenHash = hash_hmac('sha256', $token, APP_NAME);

        $session = $this->db->fetchOne(
            'SELECT * FROM session_tokens 
             WHERE user_id = ? AND token = ? AND is_valid = TRUE 
             AND expires_at > NOW()',
            [$userId, $token]
        );

        return $session !== null;
    }

    /**
     * Check if user has permission
     */
    public function hasPermission(string $permissionName): bool
    {
        if (!$this->isAuthenticated()) {
            return false;
        }

        $permission = $this->db->fetchOne(
            'SELECT p.id FROM permissions p
             JOIN role_permissions rp ON p.id = rp.permission_id
             WHERE rp.role_id = ? AND p.name = ?',
            [$this->currentUser['role_id'], $permissionName]
        );

        return $permission !== null;
    }

    /**
     * Check if user has role
     */
    public function hasRole(string $roleName): bool
    {
        if (!$this->isAuthenticated()) {
            return false;
        }

        return strtolower($this->currentUser['role_name'] ?? '') === strtolower($roleName);
    }

    /**
     * Generate CSRF token
     */
    public function generateCSRFToken(): string
    {
        if (empty($_SESSION[self::CSRF_TOKEN_KEY])) {
            $_SESSION[self::CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CSRF_TOKEN_KEY];
    }

    /**
     * Verify CSRF token
     */
    public function verifyCSRFToken(string $token): bool
    {
        if (empty($_SESSION[self::CSRF_TOKEN_KEY])) {
            return false;
        }

        return hash_equals($_SESSION[self::CSRF_TOKEN_KEY], $token);
    }

    /**
     * Logout user and invalidate all sessions
     */
    public function logout(bool $allDevices = false): void
    {
        $userId = $_SESSION[self::SESSION_KEY] ?? null;

        if ($allDevices && $userId) {
            $this->db->update('session_tokens', [
                'is_valid' => false
            ], 'user_id = ?', [$userId]);
        } else {
            // Invalidate only current session
            if (isset($_COOKIE['session_token'])) {
                $token = $_COOKIE['session_token'];
                $this->db->update('session_tokens', [
                    'is_valid' => false
                ], 'token = ?', [$token]);
            }
        }

        session_destroy();
        setcookie('session_token', '', time() - 3600, '/');
        $this->currentUser = null;
    }

    /**
     * Check if IP is rate limited
     */
    private function isRateLimited(string $ipAddress): bool
    {
        $cutoffTime = date('Y-m-d H:i:s', time() - LOGIN_ATTEMPT_COOLDOWN);

        $failedAttempts = $this->db->count(
            'login_attempts',
            'ip_address = ? AND attempted_at > ? AND success = FALSE',
            [$ipAddress, $cutoffTime]
        );

        return $failedAttempts >= MAX_LOGIN_ATTEMPTS;
    }

    /**
     * Log login attempt
     */
    private function logLoginAttempt(string $ipAddress, string $username, bool $success): void
    {
        $this->db->insert('login_attempts', [
            'ip_address' => $ipAddress,
            'username' => $username,
            'attempted_at' => date('Y-m-d H:i:s'),
            'success' => $success
        ]);

        // Clean up old login attempts
        $this->db->delete(
            'login_attempts',
            'attempted_at < ?',
            [date('Y-m-d H:i:s', time() - 86400)]
        );
    }

    /**
     * Get client IP address
     */
    private function getClientIP(): string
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
}
