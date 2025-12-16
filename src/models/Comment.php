<?php
/**
 * Comment Model
 * Handles comment database operations with threading support
 */

namespace UltraWeb\Models;

use UltraWeb\Core\Database;
use UltraWeb\Utils\Security;

class Comment
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new comment
     */
    public function create(array $data): int
    {
        $commentData = [
            'post_id' => $data['post_id'],
            'author_id' => $data['author_id'],
            'parent_comment_id' => $data['parent_comment_id'] ?? null,
            'content' => Security::filterBadWords($data['content']),
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->db->insert('comments', $commentData);
    }

    /**
     * Get comment by ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT c.*, u.username, u.avatar_url, u.first_name, u.last_name
             FROM comments c
             JOIN users u ON c.author_id = u.id
             WHERE c.id = ?',
            [$id]
        );
    }

    /**
     * Get comments for a post with threading
     */
    public function getByPost(int $postId, int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        $topLevel = $this->db->fetchAll(
            'SELECT c.*, u.username, u.avatar_url, u.first_name, u.last_name
             FROM comments c
             JOIN users u ON c.author_id = u.id
             WHERE c.post_id = ? AND c.parent_comment_id IS NULL AND c.is_deleted = FALSE
             ORDER BY c.created_at DESC
             LIMIT ? OFFSET ?',
            [$postId, $limit, $offset]
        );

        foreach ($topLevel as &$comment) {
            $comment['replies'] = $this->getReplies($comment['id']);
        }

        $total = $this->db->count(
            'comments',
            'post_id = ? AND parent_comment_id IS NULL AND is_deleted = FALSE',
            [$postId]
        );

        return [
            'comments' => $topLevel,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * Get replies to a comment
     */
    public function getReplies(int $parentCommentId): array
    {
        return $this->db->fetchAll(
            'SELECT c.*, u.username, u.avatar_url, u.first_name, u.last_name
             FROM comments c
             JOIN users u ON c.author_id = u.id
             WHERE c.parent_comment_id = ? AND c.is_deleted = FALSE
             ORDER BY c.created_at ASC',
            [$parentCommentId]
        );
    }

    /**
     * Update comment
     */
    public function update(int $id, string $content): int
    {
        return $this->db->update('comments', [
            'content' => Security::filterBadWords($content),
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$id]);
    }

    /**
     * Soft delete comment
     */
    public function delete(int $id): int
    {
        return $this->db->update('comments', [
            'is_deleted' => true,
            'updated_at' => date('Y-m-d H:i:s')
        ], 'id = ?', [$id]);
    }

    /**
     * Get comment count for post
     */
    public function getCountByPost(int $postId): int
    {
        return $this->db->count(
            'comments',
            'post_id = ? AND is_deleted = FALSE',
            [$postId]
        );
    }
}
