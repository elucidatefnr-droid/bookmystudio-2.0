<?php
namespace App\Models;

use App\Core\Model;

class BlogPost extends Model {
    protected string $table = 'blog_posts';

    public function __construct() {
        parent::__construct();
        $this->db->exec("CREATE TABLE IF NOT EXISTS blog_posts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(180) NOT NULL,
            slug VARCHAR(200) NOT NULL UNIQUE,
            excerpt VARCHAR(320) NOT NULL DEFAULT '',
            content MEDIUMTEXT NOT NULL,
            cover_image VARCHAR(2048) NULL,
            status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            published_at DATETIME NULL,
            author_id INT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_blog_public (status, published_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool {
        $sql = 'SELECT id FROM blog_posts WHERE slug = :slug' . ($exceptId ? ' AND id <> :id' : '') . ' LIMIT 1';
        $params = ['slug' => $slug];
        if ($exceptId) $params['id'] = $exceptId;
        return $this->queryOne($sql, $params) !== null;
    }

    public function publishedPage(int $page, int $perPage = 9): array {
        $total = (int)($this->queryOne("SELECT COUNT(*) AS total FROM blog_posts WHERE status='published' AND published_at <= NOW()")['total'] ?? 0);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $posts = $this->query("SELECT id,title,slug,excerpt,cover_image,published_at FROM blog_posts WHERE status='published' AND published_at <= NOW() ORDER BY published_at DESC,id DESC LIMIT {$perPage} OFFSET {$offset}");
        return ['posts' => $posts, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function publishedBySlug(string $slug): ?array {
        return $this->queryOne("SELECT * FROM blog_posts WHERE slug=:slug AND status='published' AND published_at <= NOW() LIMIT 1", ['slug' => $slug]);
    }

    public function publishedForSitemap(): array {
        return $this->query("SELECT title,slug,excerpt,published_at,updated_at,cover_image FROM blog_posts WHERE status='published' AND published_at <= NOW() ORDER BY published_at DESC,id DESC");
    }

    public function latestPublished(int $limit = 50): array {
        $limit = max(1, min(100, $limit));
        return $this->query("SELECT title,slug,excerpt,published_at,updated_at FROM blog_posts WHERE status='published' AND published_at <= NOW() ORDER BY published_at DESC,id DESC LIMIT {$limit}");
    }
}
