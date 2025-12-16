-- UltraWeb Infinity Core - Database Schema
-- A comprehensive, normalized MySQL database for the blog and community platform
-- Engine: InnoDB, Charset: utf8mb4

SET FOREIGN_KEY_CHECKS=0;

-- ============================================
-- ROLES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(50) UNIQUE NOT NULL,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- PERMISSIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(100) UNIQUE NOT NULL,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- ROLE_PERMISSIONS JUNCTION TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT NOT NULL,
  `permission_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `username` VARCHAR(50) UNIQUE NOT NULL,
  `email` VARCHAR(120) UNIQUE NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `first_name` VARCHAR(100),
  `last_name` VARCHAR(100),
  `avatar_url` VARCHAR(255),
  `bio` TEXT,
  `role_id` INT NOT NULL DEFAULT 4,
  `xp_points` INT DEFAULT 0,
  `webcoin_balance` INT DEFAULT 0,
  `verified_badge` BOOLEAN DEFAULT FALSE,
  `moderator_badge` BOOLEAN DEFAULT FALSE,
  `club_100k_badge` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login` TIMESTAMP NULL,
  `is_active` BOOLEAN DEFAULT TRUE,
  `ip_address` VARCHAR(45),
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SESSION TOKENS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `session_tokens` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `token` VARCHAR(255) UNIQUE NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `user_agent` VARCHAR(500),
  `ip_address` VARCHAR(45),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP,
  `is_valid` BOOLEAN DEFAULT TRUE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`user_id`, `is_valid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- LOGIN ATTEMPTS TABLE (Brute Force Protection)
-- ============================================
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `username` VARCHAR(50),
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `success` BOOLEAN DEFAULT FALSE,
  INDEX (`ip_address`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- POSTS TABLE (Blog Articles)
-- ============================================
CREATE TABLE IF NOT EXISTS `posts` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `author_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) UNIQUE NOT NULL,
  `content` LONGTEXT NOT NULL,
  `excerpt` VARCHAR(500),
  `featured_image_url` VARCHAR(255),
  `access_level` ENUM('public', 'members_only', 'premium') DEFAULT 'public',
  `is_published` BOOLEAN DEFAULT FALSE,
  `view_count` INT DEFAULT 0,
  `clap_count` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `published_at` TIMESTAMP NULL,
  FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`slug`),
  INDEX (`is_published`, `access_level`),
  INDEX (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- POST_DRAFTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `post_drafts` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `post_id` INT,
  `author_id` INT NOT NULL,
  `title` VARCHAR(255),
  `content` LONGTEXT,
  `excerpt` VARCHAR(500),
  `featured_image_url` VARCHAR(255),
  `access_level` ENUM('public', 'members_only', 'premium') DEFAULT 'public',
  `last_auto_saved_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`author_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- COMMENTS TABLE (Nested/Threaded Comments)
-- ============================================
CREATE TABLE IF NOT EXISTS `comments` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `post_id` INT NOT NULL,
  `author_id` INT NOT NULL,
  `parent_comment_id` INT,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_deleted` BOOLEAN DEFAULT FALSE,
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`parent_comment_id`) REFERENCES `comments`(`id`) ON DELETE CASCADE,
  INDEX (`post_id`),
  INDEX (`author_id`),
  INDEX (`parent_comment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CLAPS TABLE (Medium-Style Clapping Feature)
-- ============================================
CREATE TABLE IF NOT EXISTS `claps` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `post_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `clap_count` INT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY (`post_id`, `user_id`),
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CHAT MESSAGES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `message_content` TEXT NOT NULL,
  `message_type` ENUM('text', 'image', 'system') DEFAULT 'text',
  `image_url` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `is_deleted` BOOLEAN DEFAULT FALSE,
  `is_flagged` BOOLEAN DEFAULT FALSE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`created_at`),
  INDEX (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- AUDIT LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50),
  `entity_id` INT,
  `description` TEXT,
  `ip_address` VARCHAR(45),
  `user_agent` VARCHAR(500),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX (`user_id`),
  INDEX (`action`),
  INDEX (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- BADGES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `badges` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `name` VARCHAR(50) UNIQUE NOT NULL,
  `description` TEXT,
  `icon_url` VARCHAR(255),
  `criteria` VARCHAR(255),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- USER_BADGES JUNCTION TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `user_badges` (
  `user_id` INT NOT NULL,
  `badge_id` INT NOT NULL,
  `earned_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `badge_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`badge_id`) REFERENCES `badges`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- LEADERBOARD TABLE (Weekly XP Ranking)
-- ============================================
CREATE TABLE IF NOT EXISTS `leaderboard` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL UNIQUE,
  `weekly_xp` INT DEFAULT 0,
  `rank` INT,
  `week_start` DATE,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`rank`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SETTINGS TABLE (Global App Settings)
-- ============================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `setting_key` VARCHAR(100) UNIQUE NOT NULL,
  `setting_value` LONGTEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- XPEVENTS TABLE (XP Activity Log)
-- ============================================
CREATE TABLE IF NOT EXISTS `xp_events` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `event_type` VARCHAR(50) NOT NULL,
  `xp_gained` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TIP TRANSACTIONS TABLE (WebCoin Tipping)
-- ============================================
CREATE TABLE IF NOT EXISTS `tip_transactions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `from_user_id` INT NOT NULL,
  `to_user_id` INT NOT NULL,
  `post_id` INT,
  `amount` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`from_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`to_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE SET NULL,
  INDEX (`from_user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- CSRF_TOKENS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS `csrf_tokens` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT,
  `token` VARCHAR(255) UNIQUE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `expires_at` TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;

-- ============================================
-- SEED DATA
-- ============================================

-- Insert Roles
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'Super Admin', 'Full system access with all permissions'),
(2, 'Editor', 'Can create, edit, and moderate blog posts'),
(3, 'Moderator', 'Can moderate comments and chat'),
(4, 'Member', 'Regular user with posting and commenting rights');

-- Insert Permissions
INSERT INTO `permissions` (`name`, `description`) VALUES
('manage_users', 'Create, edit, delete users'),
('manage_roles', 'Create and modify roles'),
('manage_posts', 'Edit and delete any post'),
('manage_comments', 'Delete or edit any comment'),
('moderate_chat', 'Delete chat messages and manage bad words'),
('view_analytics', 'Access analytics dashboard'),
('manage_settings', 'Change global settings'),
('manage_badges', 'Create and assign badges'),
('view_audit_logs', 'View system audit logs'),
('create_posts', 'Author blog posts'),
('comment', 'Post comments on blogs'),
('send_messages', 'Send messages in community chat');

-- Insert Role-Permission Mappings
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10), (1, 11), (1, 12),
(2, 3), (2, 6), (2, 10), (2, 11), (2, 12),
(3, 4), (3, 5), (3, 11), (3, 12),
(4, 10), (4, 11), (4, 12);

-- Insert Super Admin User
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`, `verified_badge`, `is_active`) VALUES
(1, 'admin', 'admin@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'Super', 'Admin', 1, TRUE, TRUE);

-- Insert Editor Users
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`, `verified_badge`, `is_active`) VALUES
(2, 'editor1', 'editor1@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'John', 'Doe', 2, TRUE, TRUE),
(3, 'editor2', 'editor2@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'Jane', 'Smith', 2, TRUE, TRUE);

-- Insert Regular Users
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `first_name`, `last_name`, `role_id`, `is_active`) VALUES
(4, 'user1', 'user1@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'Alice', 'Johnson', 4, TRUE),
(5, 'user2', 'user2@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'Bob', 'Williams', 4, TRUE),
(6, 'user3', 'user3@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'Carol', 'Davis', 4, TRUE),
(7, 'user4', 'user4@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'David', 'Miller', 4, TRUE),
(8, 'user5', 'user5@ultraweb.local', '$2y$12$N9qo8uLOickgx2ZMRZoMyeIjZAgcg7b3XeKeUxWdeS86E36gI2Eni', 'Eve', 'Wilson', 4, TRUE);

-- Insert Dummy Blog Posts
INSERT INTO `posts` (`id`, `author_id`, `title`, `slug`, `content`, `excerpt`, `access_level`, `is_published`, `published_at`) VALUES
(1, 2, 'Getting Started with Core PHP 8.2', 'getting-started-with-core-php-82', '<p>Learn how to build modern applications using Core PHP 8.2 without frameworks. This comprehensive guide covers MVC patterns, OOP principles, and best practices for creating scalable web applications.</p><p>Core PHP offers incredible flexibility and performance when you understand the fundamentals.</p>', 'Learn how to build modern applications using Core PHP 8.2', 'public', TRUE, NOW()),
(2, 2, 'Advanced Security Patterns in PHP', 'advanced-security-patterns-php', '<p>Security is paramount in web development. In this article, we explore PDO prepared statements, password hashing with bcrypt, CSRF protection, and session management.</p><p>Protecting user data should be your highest priority.</p>', 'Master security patterns in modern PHP applications', 'public', TRUE, NOW()),
(3, 3, 'Building a Real-Time Chat with SSE', 'building-realtime-chat-sse', '<p>Server-Sent Events provide a lightweight alternative to WebSockets for real-time communication. Learn how to build a scalable chat system using PHP and vanilla JavaScript.</p><p>SSE is perfect for high-performance applications.</p>', 'Implement real-time communication with SSE in PHP', 'public', TRUE, NOW()),
(4, 2, 'Database Design Best Practices', 'database-design-best-practices', '<p>A well-designed database is the foundation of any robust application. Learn normalization, indexing strategies, and how to design schemas that scale.</p><p>Good database design prevents future headaches.</p>', 'Create efficient and scalable database schemas', 'members_only', TRUE, NOW()),
(5, 3, 'Vanilla JavaScript Performance Tips', 'vanilla-js-performance-tips', '<p>Modern browsers are incredibly fast. Learn how to write vanilla JavaScript that performs as well as any framework while keeping your bundle size small.</p><p>You might be surprised how much you can accomplish without dependencies.</p>', 'Optimize your vanilla JavaScript applications', 'public', TRUE, NOW()),
(6, 2, 'The Art of REST API Design', 'art-of-rest-api-design', '<p>RESTful APIs are the backbone of modern web applications. This guide covers resource naming, HTTP methods, status codes, and versioning strategies.</p><p>Design APIs that developers love to use.</p>', 'Create excellent REST APIs with best practices', 'members_only', TRUE, NOW()),
(7, 3, 'Understanding MVC Architecture', 'understanding-mvc-architecture', '<p>The Model-View-Controller pattern is fundamental to web development. Learn how to structure your code for maintainability and scalability.</p><p>MVC separates concerns and makes testing easier.</p>', 'Master the fundamentals of MVC architecture', 'public', TRUE, NOW()),
(8, 2, 'CSS Grid Mastery', 'css-grid-mastery', '<p>CSS Grid is a powerful layout tool. In this article, we explore grid lines, tracks, areas, and how to build responsive layouts without frameworks.</p><p>Grid gives you control and flexibility.</p>', 'Create complex layouts with CSS Grid', 'public', TRUE, NOW()),
(9, 3, 'Premium: Advanced System Architecture', 'premium-advanced-system-architecture', '<p>This premium article covers enterprise-grade system design, microservices patterns, and scalability principles used by major tech companies.</p><p>Learn from architects who build systems for millions of users.</p>', 'Unlock enterprise architecture knowledge', 'premium', TRUE, NOW()),
(10, 2, 'Testing Strategies for PHP Applications', 'testing-strategies-php-applications', '<p>Comprehensive testing ensures reliability. Learn unit testing, integration testing, and how to achieve high code coverage in your PHP applications.</p><p>Tests are your safety net.</p>', 'Build reliable applications with comprehensive tests', 'public', TRUE, NOW());

-- Insert Sample Comments
INSERT INTO `comments` (`post_id`, `author_id`, `content`) VALUES
(1, 4, 'Great introduction to PHP 8.2! Very helpful for beginners.'),
(1, 5, 'This is exactly what I needed to get started.'),
(1, 6, 'Could you cover namespaces in more detail?'),
(2, 7, 'Excellent coverage of security. Bookmarking this!'),
(3, 8, 'SSE is amazing. Why doesn\'t everyone use it?'),
(5, 4, 'Vanilla JS is underrated. Thanks for this post!');

-- Insert Nested Comment (Reply)
INSERT INTO `comments` (`post_id`, `author_id`, `parent_comment_id`, `content`) VALUES
(1, 2, 1, 'Thank you! I\'m glad you found it helpful. Feel free to ask questions in the comments.');

-- Insert Claps
INSERT INTO `claps` (`post_id`, `user_id`, `clap_count`) VALUES
(1, 4, 5),
(1, 5, 3),
(2, 6, 7),
(2, 7, 2),
(3, 8, 10),
(5, 4, 4),
(7, 5, 6);

-- Insert Chat Messages
INSERT INTO `chat_messages` (`user_id`, `message_content`) VALUES
(1, 'Welcome to the UltraWeb Infinity Core community chat!'),
(2, 'This is a real-time SSE-powered chat. Pretty fast!'),
(4, 'Amazing project! Can\'t wait to explore more.'),
(5, 'The UI is so smooth and modern.'),
(3, 'Great work on the implementation!');

-- Insert Badges
INSERT INTO `badges` (`name`, `description`, `icon_url`, `criteria`) VALUES
('Verified Writer', 'Published at least one article', '/assets/badges/verified-writer.png', 'post_count >= 1'),
('Chat Moderator', 'Promoted to moderator status', '/assets/badges/moderator.png', 'role = moderator'),
('100k Club', 'Earned 100,000 XP', '/assets/badges/100k-club.png', 'xp_points >= 100000'),
('Prolific Author', 'Published 10 articles', '/assets/badges/prolific.png', 'post_count >= 10'),
('Community Star', 'Top contributor this month', '/assets/badges/star.png', 'leaderboard_rank <= 10');

-- Assign Badges to Users
INSERT INTO `user_badges` (`user_id`, `badge_id`) VALUES
(2, 1), (2, 3), (2, 4),
(3, 1), (3, 3),
(4, 1),
(5, 1);

-- Initialize Leaderboard
INSERT INTO `leaderboard` (`user_id`, `weekly_xp`, `rank`, `week_start`) VALUES
(2, 450, 1, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)),
(3, 320, 2, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)),
(4, 280, 3, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)),
(5, 250, 4, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)),
(6, 190, 5, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)),
(7, 160, 6, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY)),
(8, 130, 7, DATE_SUB(CURDATE(), INTERVAL DAYOFWEEK(CURDATE())-2 DAY));

-- Insert Global Settings
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('app_name', 'UltraWeb Infinity Core'),
('app_description', 'The ultimate blog and community platform'),
('bad_words_filter', 'badword1,badword2,badword3,offensive,spam'),
('max_login_attempts', '5'),
('login_attempt_cooldown_minutes', '15'),
('enable_premium_content', 'true'),
('enable_chat', 'true'),
('chat_max_message_length', '1000'),
('daily_xp_limit', '500'),
('base_url', 'http://localhost:8000'),
('items_per_page', '10'),
('enable_dark_mode', 'true');

-- Update Auto Increment Values
ALTER TABLE `roles` AUTO_INCREMENT = 5;
ALTER TABLE `users` AUTO_INCREMENT = 9;
ALTER TABLE `posts` AUTO_INCREMENT = 11;
ALTER TABLE `comments` AUTO_INCREMENT = 8;
