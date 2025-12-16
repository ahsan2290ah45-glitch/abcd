<?php
/**
 * Chat Model
 * Handles community chat database operations
 */

namespace UltraWeb\Models;

use UltraWeb\Core\Database;
use UltraWeb\Utils\Security;

class Chat
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Send a message
     */
    public function sendMessage(array $data): int
    {
        if (Security::containsBadWords($data['content'])) {
            $data['is_flagged'] = true;
        }

        $messageData = [
            'user_id' => $data['user_id'],
            'message_content' => Security::filterBadWords($data['content']),
            'message_type' => $data['type'] ?? 'text',
            'image_url' => $data['image_url'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'is_flagged' => $data['is_flagged'] ?? false
        ];

        return $this->db->insert('chat_messages', $messageData);
    }

    /**
     * Get recent messages
     */
    public function getMessages(int $limit = 50): array
    {
        return $this->db->fetchAll(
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
     * Get messages since timestamp (for polling)
     */
    public function getMessagesSince(string $timestamp): array
    {
        return $this->db->fetchAll(
            'SELECT m.*, u.username, u.avatar_url, u.first_name
             FROM chat_messages m
             JOIN users u ON m.user_id = u.id
             WHERE m.is_deleted = FALSE AND m.created_at > ?
             ORDER BY m.created_at ASC',
            [$timestamp]
        );
    }

    /**
     * Get message by ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT m.*, u.username, u.avatar_url, u.first_name
             FROM chat_messages m
             JOIN users u ON m.user_id = u.id
             WHERE m.id = ?',
            [$id]
        );
    }

    /**
     * Delete message
     */
    public function deleteMessage(int $id): int
    {
        return $this->db->update('chat_messages', [
            'is_deleted' => true
        ], 'id = ?', [$id]);
    }

    /**
     * Flag message as inappropriate
     */
    public function flagMessage(int $id): int
    {
        return $this->db->update('chat_messages', [
            'is_flagged' => true
        ], 'id = ?', [$id]);
    }

    /**
     * Get flagged messages
     */
    public function getFlaggedMessages(int $limit = 50): array
    {
        return $this->db->fetchAll(
            'SELECT m.*, u.username, u.avatar_url
             FROM chat_messages m
             JOIN users u ON m.user_id = u.id
             WHERE m.is_flagged = TRUE
             ORDER BY m.created_at DESC
             LIMIT ?',
            [$limit]
        );
    }

    /**
     * Upload image for chat
     */
    public function uploadImage(array $file): ?string
    {
        if (!Security::validateFileUpload($file)) {
            return null;
        }

        $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $filepath = UPLOAD_DIR . '/chat/' . $filename;

        if (!is_dir(UPLOAD_DIR . '/chat')) {
            mkdir(UPLOAD_DIR . '/chat', 0755, true);
        }

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return '/uploads/chat/' . $filename;
        }

        return null;
    }

    /**
     * Get online user count
     */
    public function getOnlineCount(): int
    {
        $fiveMinutesAgo = date('Y-m-d H:i:s', time() - 300);
        return $this->db->count(
            'chat_messages',
            'created_at > ?',
            [$fiveMinutesAgo]
        );
    }
}
