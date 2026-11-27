<?php
namespace App\Models;

use App\Core\Model;

class StudioCategory extends Model {
    protected string $table = 'studio_categories';

    public function getNames(): array {
        return array_column($this->query('SELECT name FROM studio_categories ORDER BY name ASC'), 'name');
    }

    public function rename(int $id, string $name): bool {
        $this->db->beginTransaction();
        try {
            $old = $this->find($id);
            if (!$old) { $this->db->rollBack(); return false; }
            $stmt = $this->db->prepare('UPDATE studio_categories SET name = :name WHERE id = :id');
            $stmt->execute(['name' => $name, 'id' => $id]);
            $studios = $this->query('SELECT id, category FROM studios WHERE FIND_IN_SET(:old_name, REPLACE(category, ", ", ",")) > 0', ['old_name' => $old['name']]);
            foreach ($studios as $studio) {
                $categories = array_map('trim', explode(',', (string)$studio['category']));
                $categories = array_map(static fn(string $category): string => $category === $old['name'] ? $name : $category, $categories);
                $this->execute('UPDATE studios SET category = :category WHERE id = :id', ['category' => implode(',', array_unique($categories)), 'id' => $studio['id']]);
            }
            $this->db->commit();
            return true;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function usageCount(int $id): int {
        $category = $this->find($id);
        if (!$category) return 0;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM studios WHERE FIND_IN_SET(:name, REPLACE(category, ", ", ",")) > 0');
        $stmt->execute(['name' => $category['name']]);
        return (int)$stmt->fetchColumn();
    }
}
