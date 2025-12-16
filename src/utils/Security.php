<?php
/**
 * Security Utility Class
 * Handles XSS sanitization, input validation, and security operations
 */

namespace UltraWeb\Utils;

class Security
{
    /**
     * Sanitize user input to prevent XSS
     */
    public static function sanitizeInput(string $input): string
    {
        return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitize HTML content (for blog posts)
     */
    public static function sanitizeHTML(string $html): string
    {
        $allowed = '<p><br><strong><em><u><ol><ul><li><a><img><blockquote><h1><h2><h3><h4><h5><h6><code><pre><hr>';
        return strip_tags($html, $allowed);
    }

    /**
     * Hash password using bcrypt
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    }

    /**
     * Verify password
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Validate email format
     */
    public static function isValidEmail(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validate username format
     */
    public static function isValidUsername(string $username): bool
    {
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username) === 1;
    }

    /**
     * Generate a secure random string
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Escape string for database query (secondary layer, PDO prepared statements are primary)
     */
    public static function escapeString(string $string): string
    {
        return addslashes($string);
    }

    /**
     * Filter bad words from content
     */
    public static function filterBadWords(string $content): string
    {
        $badWords = BAD_WORDS_FILTER;
        foreach ($badWords as $word) {
            $pattern = '/\b' . preg_quote($word, '/') . '\b/i';
            $content = preg_replace($pattern, str_repeat('*', strlen($word)), $content);
        }
        return $content;
    }

    /**
     * Check if content contains bad words
     */
    public static function containsBadWords(string $content): bool
    {
        $badWords = BAD_WORDS_FILTER;
        foreach ($badWords as $word) {
            $pattern = '/\b' . preg_quote($word, '/') . '\b/i';
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Validate file upload
     */
    public static function validateFileUpload(array $file, array $allowedTypes = []): bool
    {
        if (empty($allowedTypes)) {
            $allowedTypes = ALLOWED_IMAGE_TYPES;
        }

        if (!isset($file['error']) || is_array($file['error'])) {
            return false;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        if ($file['size'] > MAX_UPLOAD_SIZE) {
            return false;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        return in_array($mimeType, $allowedTypes);
    }

    /**
     * Generate slug from title
     */
    public static function generateSlug(string $title): string
    {
        $slug = strtolower($title);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug;
    }

    /**
     * Truncate string with ellipsis
     */
    public static function truncate(string $string, int $length = 100): string
    {
        if (strlen($string) <= $length) {
            return $string;
        }
        return substr($string, 0, $length) . '...';
    }

    /**
     * Rate limiter check (generic)
     */
    public static function checkRateLimit(string $identifier, int $maxAttempts = 5, int $windowSeconds = 60): bool
    {
        $cacheFile = CACHE_PATH . '/ratelimit_' . md5($identifier) . '.tmp';

        if (file_exists($cacheFile)) {
            $data = unserialize(file_get_contents($cacheFile));
            if ($data['expires'] > time()) {
                $data['attempts']++;
                if ($data['attempts'] > $maxAttempts) {
                    return false;
                }
                file_put_contents($cacheFile, serialize($data));
                return true;
            }
        }

        $data = [
            'attempts' => 1,
            'expires' => time() + $windowSeconds
        ];
        file_put_contents($cacheFile, serialize($data));
        return true;
    }

    /**
     * Create double submit CSRF cookie
     */
    public static function createCSRFCookie(): string
    {
        $token = self::generateToken();
        setcookie('csrf_token', $token, [
            'expires' => time() + CSRF_TOKEN_LIFETIME,
            'path' => '/',
            'httponly' => false,
            'secure' => APP_ENV === 'production',
            'samesite' => 'Lax'
        ]);
        return $token;
    }

    /**
     * Verify CSRF double submit cookie
     */
    public static function verifyCSRFCookie(string $token): bool
    {
        if (empty($_COOKIE['csrf_token'])) {
            return false;
        }

        return hash_equals($_COOKIE['csrf_token'], $token);
    }
}
