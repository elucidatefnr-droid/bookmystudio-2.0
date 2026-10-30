<?php
/**
 * StudioHub CMS Pages Model
 */

namespace App\Models;

use App\Core\Model;

class Cms extends Model {
    protected string $table = 'cms_pages';

    public function getBySlug(string $slug): ?array {
        return $this->findWhere('slug', $slug);
    }

    public function updatePage(string $slug, string $title, string $content): bool {
        $existing = $this->getBySlug($slug);
        if ($existing) {
            return $this->execute("UPDATE cms_pages SET title = :t, content = :c WHERE slug = :s", [
                't' => $title,
                'c' => $content,
                's' => $slug
            ]);
        }
        return (bool)$this->create([
            'slug' => $slug,
            'title' => $title,
            'content' => $content
        ]);
    }
}
