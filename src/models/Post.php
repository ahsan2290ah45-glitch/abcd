<?php
/**
 * Post Model
 * Handles blog post database operations
 */

namespace UltraWeb\Models;

use UltraWeb\Core\Database;
use UltraWeb\Utils\Security;

class Post
{
    private Database $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Create a new post
     */
    public function create(array $data): int
    {
        $postData = [
            'author_id' => $data['author_id'],
            'title' => $data['title'],
            'slug' => $data['slug'] ?? Security::generateSlug($data['title']),
            'content' => $data['content'],
            'excerpt' => $data['excerpt'] ?? '',
            'featured_image_url' => $data['featured_image_url'] ?? null,
            'access_level' => $data['access_level'] ?? 'public',
            'is_published' => $data['is_published'] ?? false,
            'published_at' => ($data['is_published'] ?? false) ? date('Y-m-d H:i:s') : null,
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->db->insert('posts', $postData);
    }

    /**
     * Get post by ID
     */
    public function getById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT p.*, u.username, u.first_name, u.last_name, u.avatar_url,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND is_deleted = FALSE) as comment_count
             FROM posts p
             JOIN users u ON p.author_id = u.id
             WHERE p.id = ?',
            [$id]
        );
    }

    /**
     * Get post by slug
     */
    public function getBySlug(string $slug): ?array
    {
        return $this->db->fetchOne(
            'SELECT p.*, u.username, u.first_name, u.last_name, u.avatar_url,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND is_deleted = FALSE) as comment_count
             FROM posts p
             JOIN users u ON p.author_id = u.id
             WHERE p.slug = ?',
            [$slug]
        );
    }

    /**
     * Update post
     */
    public function update(int $id, array $data): int
    {
        $updateData = [];

        if (isset($data['title'])) {
            $updateData['title'] = $data['title'];
        }
        if (isset($data['content'])) {
            $updateData['content'] = $data['content'];
        }
        if (isset($data['excerpt'])) {
            $updateData['excerpt'] = $data['excerpt'];
        }
        if (isset($data['featured_image_url'])) {
            $updateData['featured_image_url'] = $data['featured_image_url'];
        }
        if (isset($data['access_level'])) {
            $updateData['access_level'] = $data['access_level'];
        }
        if (isset($data['is_published'])) {
            $updateData['is_published'] = $data['is_published'];
            if ($data['is_published'] && !$this->getById($id)['published_at']) {
                $updateData['published_at'] = date('Y-m-d H:i:s');
            }
        }

        $updateData['updated_at'] = date('Y-m-d H:i:s');

        return $this->db->update('posts', $updateData, 'id = ?', [$id]);
    }

    /**
     * Delete post
     */
    public function delete(int $id): int
    {
        return $this->db->delete('posts', 'id = ?', [$id]);
    }

    /**
     * Get published posts paginated
     */
    public function getPublished(int $page = 1, int $limit = ITEMS_PER_PAGE, array $filters = []): array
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

        $posts = $this->db->fetchAll(
            "SELECT p.*, u.username, u.first_name, u.last_name, u.avatar_url,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND is_deleted = FALSE) as comment_count
             FROM posts p
             JOIN users u ON p.author_id = u.id
             WHERE {$where}
             ORDER BY p.published_at DESC
             LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        );

        $total = $this->db->count('posts', $where, $params);

        return [
            'posts' => $posts,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * Get draft posts for user
     */
    public function getDrafts(int $authorId, int $page = 1, int $limit = ITEMS_PER_PAGE): array
    {
        $offset = ($page - 1) * $limit;

        $posts = $this->db->fetchAll(
            'SELECT p.* FROM posts p
             WHERE p.author_id = ? AND p.is_published = FALSE
             ORDER BY p.created_at DESC
             LIMIT ? OFFSET ?',
            [$authorId, $limit, $offset]
        );

        $total = $this->db->count('posts', 'author_id = ? AND is_published = FALSE', [$authorId]);

        return [
            'posts' => $posts,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }

    /**
     * Increment view count
     */
    public function incrementViews(int $id): void
    {
        $this->db->execute(
            'UPDATE posts SET view_count = view_count + 1 WHERE id = ?',
            [$id]
        );
    }

    /**
     * Add clap to post
     */
    public function addClap(int $postId, int $userId, int $count = 1): void
    {
        $existing = $this->db->fetchOne(
            'SELECT id, clap_count FROM claps WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        );

        if ($existing) {
            $this->db->update('claps', [
                'clap_count' => $existing['clap_count'] + $count,
                'updated_at' => date('Y-m-d H:i:s')
            ], 'id = ?', [$existing['id']]);
        } else {
            $this->db->insert('claps', [
                'post_id' => $postId,
                'user_id' => $userId,
                'clap_count' => $count,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }

        // Update post clap count
        $totalClaps = $this->db->fetchOne(
            'SELECT COALESCE(SUM(clap_count), 0) as total FROM claps WHERE post_id = ?',
            [$postId]
        );

        $this->db->update('posts', [
            'clap_count' => $totalClaps['total']
        ], 'id = ?', [$postId]);
    }

    /**
     * Get user claps on post
     */
    public function getUserClaps(int $postId, int $userId): int
    {
        $clap = $this->db->fetchOne(
            'SELECT clap_count FROM claps WHERE post_id = ? AND user_id = ?',
            [$postId, $userId]
        );

        return (int)($clap['clap_count'] ?? 0);
    }

    /**
     * Save draft
     */
    public function saveDraft(int $authorId, ?int $postId, array $data): int
    {
        $draftData = [
            'author_id' => $authorId,
            'post_id' => $postId,
            'title' => $data['title'] ?? null,
            'content' => $data['content'] ?? null,
            'excerpt' => $data['excerpt'] ?? null,
            'featured_image_url' => $data['featured_image_url'] ?? null,
            'access_level' => $data['access_level'] ?? 'public',
            'last_auto_saved_at' => date('Y-m-d H:i:s')
        ];

        $existing = $this->db->fetchOne(
            'SELECT id FROM post_drafts WHERE author_id = ? AND post_id = ?',
            [$authorId, $postId]
        );

        if ($existing) {
            $this->db->update('post_drafts', $draftData, 'id = ?', [$existing['id']]);
            return $existing['id'];
        }

        return $this->db->insert('post_drafts', $draftData);
    }

    /**
     * Get draft
     */
    public function getDraft(int $draftId): ?array
    {
        return $this->db->fetchOne(
            'SELECT * FROM post_drafts WHERE id = ?',
            [$draftId]
        );
    }

    /**
     * Search posts
     */
    public function search(string $query, int $page = 1, int $limit = ITEMS_PER_PAGE): array
    {
        $offset = ($page - 1) * $limit;
        $searchQuery = '%' . $query . '%';

        $posts = $this->db->fetchAll(
            'SELECT p.*, u.username, u.first_name, u.last_name, u.avatar_url,
                    (SELECT COUNT(*) FROM comments WHERE post_id = p.id AND is_deleted = FALSE) as comment_count
             FROM posts p
             JOIN users u ON p.author_id = u.id
             WHERE p.is_published = TRUE AND (p.title LIKE ? OR p.content LIKE ? OR p.excerpt LIKE ?)
             ORDER BY p.published_at DESC
             LIMIT ? OFFSET ?',
            [$searchQuery, $searchQuery, $searchQuery, $limit, $offset]
        );

        $total = $this->db->count(
            'posts',
            'is_published = TRUE AND (title LIKE ? OR content LIKE ? OR excerpt LIKE ?)',
            [$searchQuery, $searchQuery, $searchQuery]
        );

        return [
            'posts' => $posts,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'pages' => ceil($total / $limit)
        ];
    }
}
