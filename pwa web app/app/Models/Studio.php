<?php
/**
 * StudioHub Studio Model
 */

namespace App\Models;

use App\Core\Model;

class Studio extends Model {
    protected string $table = 'studios';
    private static bool $editableColumnsReady = false;

    /**
     * Keep owner create/edit working on databases that have not yet received
     * the optional studio metadata migrations. The SQL here is deliberately
     * allow-listed and idempotent; core listing fields still come from the
     * normal application migrations.
     */
    private function ensureEditableColumns(): void {
        if (self::$editableColumnsReady) return;
        $optionalColumns = [
            'equipment' => '`equipment` TEXT DEFAULT NULL',
            'deleted_at' => '`deleted_at` DATETIME DEFAULT NULL',
            'latitude' => '`latitude` DECIMAL(10,8) DEFAULT NULL',
            'longitude' => '`longitude` DECIMAL(11,8) DEFAULT NULL',
            'google_map_link' => '`google_map_link` VARCHAR(2000) DEFAULT NULL',
            'portfolio_video_1' => '`portfolio_video_1` VARCHAR(500) DEFAULT NULL',
            'portfolio_video_2' => '`portfolio_video_2` VARCHAR(500) DEFAULT NULL',
            'portfolio_video_3' => '`portfolio_video_3` VARCHAR(500) DEFAULT NULL',
            'instagram_url' => '`instagram_url` VARCHAR(255) DEFAULT NULL',
            'linkedin_url' => '`linkedin_url` VARCHAR(255) DEFAULT NULL',
            'twitter_url' => '`twitter_url` VARCHAR(255) DEFAULT NULL',
            'youtube_url' => '`youtube_url` VARCHAR(255) DEFAULT NULL',
            'facebook_url' => '`facebook_url` VARCHAR(255) DEFAULT NULL',
        ];

        $columnInfo = $this->db->query(
            "SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'studios'"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        foreach ($optionalColumns as $column => $definition) {
            if (!array_key_exists($column, $columnInfo)) {
                try {
                    $this->db->exec("ALTER TABLE `studios` ADD COLUMN {$definition}");
                } catch (\PDOException $error) {
                    // Another request may have added the same column after
                    // our information_schema check.
                    if ((string)$error->getCode() !== '42S21') throw $error;
                }
            }
        }
        $coordinateTypes = $this->db->query(
            "SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'studios'
             AND COLUMN_NAME IN ('latitude', 'longitude')"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        if (isset($columnInfo['google_map_link']) && (int)$columnInfo['google_map_link'] < 2000) {
            $this->db->exec('ALTER TABLE studios MODIFY google_map_link VARCHAR(2000) DEFAULT NULL');
        }
        foreach (['latitude' => 'decimal(10,8)', 'longitude' => 'decimal(11,8)'] as $column => $type) {
            if (strtolower((string)($coordinateTypes[$column] ?? '')) !== $type) {
                $this->db->exec("ALTER TABLE `studios` MODIFY COLUMN `{$column}` DECIMAL(" . ($column === 'latitude' ? '10,8' : '11,8') . ') DEFAULT NULL');
            }
        }
        $hasNearbyIndex = $this->queryOne(
            "SELECT INDEX_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'studios' AND INDEX_NAME = 'idx_studios_nearby' LIMIT 1"
        );
        if (!$hasNearbyIndex) {
            $this->db->exec("ALTER TABLE `studios` ADD INDEX `idx_studios_nearby` (`is_approved`, `status`, `latitude`, `longitude`)");
        }
        if ((int)($columnInfo['category'] ?? 0) < 500) {
            $this->db->exec("ALTER TABLE `studios` MODIFY COLUMN `category` VARCHAR(500) NOT NULL");
        }
        self::$editableColumnsReady = true;
    }

    public function create(array $data): int {
        $this->ensureEditableColumns();
        if (array_key_exists('name', $data) && array_key_exists('city', $data)) {
            $hasSlugColumn = $this->queryOne("SHOW COLUMNS FROM `studios` LIKE 'slug'");
            if ($hasSlugColumn) {
                $base = $this->makeSlug($data['name'] . '-' . $data['city']);
                $slug = $base;
                $suffix = 2;
                while ($this->queryOne('SELECT id FROM studios WHERE slug = :slug LIMIT 1', ['slug' => $slug])) $slug = substr($base, 0, 174) . '-' . $suffix++;
                $data['slug'] = $slug;
            }
        }
        return parent::create($data);
    }

    public function update(mixed $id, array $data): bool {
        $this->ensureEditableColumns();
        return parent::update($id, $data);
    }

    private function makeSlug(string $value): string {
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-'));
        return $slug !== '' ? substr($slug, 0, 180) : 'studio';
    }

    public function getPublicBySlug(string $slug): ?array {
        $this->ensureEditableColumns();
        if (!$this->queryOne("SHOW COLUMNS FROM `studios` LIKE 'slug'")) return null;
        $studio = $this->queryOne("SELECT s.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone,
                AVG(r.rating) as avg_rating, COUNT(DISTINCT r.id) as review_count
                FROM studios s JOIN users u ON s.owner_id = u.id
                LEFT JOIN reviews r ON s.id = r.studio_id AND r.status = 'approved'
                WHERE s.slug = :slug AND s.deleted_at IS NULL AND s.is_approved = 1 AND s.status = 'active'
                GROUP BY s.id LIMIT 1", ['slug' => $slug]);
        if (!$studio) return null;
        $studio['images'] = $this->getImages((int)$studio['id']);
        $studio['facilities'] = $this->getFacilities((int)$studio['id']);
        return $studio;
    }

    public function getPublicListingCities(): array {
        return $this->query("SELECT DISTINCT city FROM studios WHERE is_approved = 1 AND status = 'active' AND deleted_at IS NULL AND city <> '' ORDER BY city ASC");
    }

    public function searchStudios(array $filters = [], ?int $limit = null, int $offset = 0): array {
        $this->ensureEditableColumns();
        $sql = "SELECT s.*, u.name as owner_name,
                (SELECT image_url FROM studio_images WHERE studio_id = s.id AND is_primary = 1 LIMIT 1) as primary_image,
                AVG(r.rating) as avg_rating,
                COALESCE(MAX(facility_summary.facility_names), '') as facility_names,
                COUNT(DISTINCT r.id) as review_count
                FROM `studios` s
                JOIN `users` u ON s.owner_id = u.id
                LEFT JOIN `reviews` r ON s.id = r.studio_id AND r.status = 'approved'
                LEFT JOIN (
                    SELECT sf.studio_id, GROUP_CONCAT(DISTINCT f.name ORDER BY f.name SEPARATOR ',') AS facility_names
                    FROM studio_facilities sf JOIN facilities f ON f.id = sf.facility_id GROUP BY sf.studio_id
                ) facility_summary ON facility_summary.studio_id = s.id
                WHERE s.is_approved = 1 AND s.status = 'active' AND s.deleted_at IS NULL";

        $params = [];

        if (!empty($filters['q'])) {
            $sql .= " AND (s.name LIKE :q OR s.description LIKE :q OR s.city LIKE :q OR s.address LIKE :q OR s.state LIKE :q OR s.pincode LIKE :q OR s.category LIKE :q)";
            $params['q'] = '%' . $filters['q'] . '%';
        }

        if (!empty($filters['category'])) {
            $sql .= " AND FIND_IN_SET(:category, REPLACE(s.category, ', ', ',')) > 0";
            $params['category'] = $filters['category'];
        }

        if (!empty($filters['city'])) {
            $city = trim((string)$filters['city']);
            $cityAliases = [
                'Chhatrapati Sambhajinagar (Aurangabad)' => ['Chhatrapati Sambhajinagar (Aurangabad)', 'Chhatrapati Sambhajinagar', 'Aurangabad'],
                'Chhatrapati Sambhajinagar' => ['Chhatrapati Sambhajinagar', 'Aurangabad'],
                'Aurangabad' => ['Chhatrapati Sambhajinagar', 'Aurangabad'],
                'Prayagraj (Allahabad)' => ['Prayagraj (Allahabad)', 'Prayagraj', 'Allahabad'],
                'Prayagraj' => ['Prayagraj', 'Allahabad'],
                'Allahabad' => ['Prayagraj', 'Allahabad'],
                'Durg–Bhilai' => ['Durg–Bhilai', 'Durg-Bhilai', 'Durg', 'Bhilai'],
                'Hubballi–Dharwad' => ['Hubballi–Dharwad', 'Hubballi-Dharwad', 'Hubballi', 'Dharwad'],
            ];
            $matchingCities = $cityAliases[$city] ?? [$city];
            $cityPlaceholders = [];
            foreach ($matchingCities as $index => $matchingCity) {
                $placeholder = 'city_' . $index;
                $cityPlaceholders[] = ':' . $placeholder;
                $params[$placeholder] = $matchingCity;
            }
            $sql .= ' AND LOWER(s.city) IN (' . implode(', ', array_map(static fn(string $placeholder): string => 'LOWER(' . $placeholder . ')', $cityPlaceholders)) . ')';
        }

        if (!empty($filters['state'])) {
            $sql .= " AND s.state = :state";
            $params['state'] = $filters['state'];
        }

        if (!empty($filters['pincode'])) {
            $sql .= " AND s.pincode = :pincode";
            $params['pincode'] = $filters['pincode'];
        }

        if (!empty($filters['has_coordinates'])) {
            $sql .= ' AND s.latitude BETWEEN -90 AND 90 AND s.longitude BETWEEN -180 AND 180';
        }

        foreach (['min_latitude' => '>=', 'max_latitude' => '<=', 'min_longitude' => '>=', 'max_longitude' => '<='] as $field => $operator) {
            if (isset($filters[$field]) && is_numeric($filters[$field])) {
                $column = str_contains($field, 'latitude') ? 'latitude' : 'longitude';
                $sql .= " AND s.{$column} {$operator} :{$field}";
                $params[$field] = (float)$filters[$field];
            }
        }

        if (!empty($filters['min_price'])) {
            $sql .= " AND s.hourly_rate > 0 AND s.hourly_rate >= :min_price";
            $params['min_price'] = (float)$filters['min_price'];
        }

        if (!empty($filters['max_price'])) {
            $sql .= " AND s.hourly_rate > 0 AND s.hourly_rate <= :max_price";
            $params['max_price'] = (float)$filters['max_price'];
        }

        if (!empty($filters['facilities']) && is_array($filters['facilities'])) {
            $facilityIds = implode(',', array_map('intval', $filters['facilities']));
            if (!empty($facilityIds)) {
                $sql .= " AND s.id IN (SELECT studio_id FROM studio_facilities WHERE facility_id IN ({$facilityIds}))";
            }
        }

        $sql .= " GROUP BY s.id";

        if (!empty($filters['min_rating'])) {
            $sql .= " HAVING AVG(r.rating) >= " . (float)$filters['min_rating'];
        }

        if (!empty($filters['sort'])) {
            switch ($filters['sort']) {
                case 'price_asc': $sql .= " ORDER BY s.is_verified DESC, CASE WHEN s.hourly_rate <= 0 THEN 1 ELSE 0 END ASC, s.hourly_rate ASC"; break;
                case 'price_desc': $sql .= " ORDER BY s.is_verified DESC, CASE WHEN s.hourly_rate <= 0 THEN 1 ELSE 0 END ASC, s.hourly_rate DESC"; break;
                case 'rating_desc': $sql .= " ORDER BY (AVG(r.rating) IS NULL) ASC, s.is_verified DESC, AVG(r.rating) DESC"; break;
                default: $sql .= " ORDER BY s.is_verified DESC, s.id DESC"; break;
            }
        } else {
            $sql .= " ORDER BY s.is_verified DESC, s.id DESC";
        }

        if ($limit !== null) {
            $limit = max(1, min(301, $limit));
            $offset = max(0, min(10000, $offset));
            $sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;
        }

        return $this->query($sql, $params);
    }

    /** Search active, published studios by distance using a bounded Haversine query. */
    public function searchNearby(float $latitude, float $longitude, int $radiusKm, string $sort, string $category, string $city, int $offset = 0, int $limit = 12, string $query = '', array $filters = []): array {
        $this->ensureEditableColumns();
        $limit = max(1, min(300, $limit));
        $offset = max(0, min(12000, $offset));

        if (!is_finite($latitude) || !is_finite($longitude) || abs($latitude) > 90 || abs($longitude) > 180) {
            throw new \InvalidArgumentException('Invalid search coordinates.');
        }
        $radiusKm = max(1, min(100, $radiusKm));

        $angularRadius = $radiusKm / 6371;
        $latitudeDelta = rad2deg($angularRadius);
        $minLatitude = max(-90, $latitude - $latitudeDelta);
        $maxLatitude = min(90, $latitude + $latitudeDelta);
        $conditions = [
            "s.is_approved = 1", "s.status = 'active'", 's.deleted_at IS NULL',
            's.latitude BETWEEN -90 AND 90', 's.longitude BETWEEN -180 AND 180',
            's.latitude BETWEEN ? AND ?'
        ];
        $params = [
            $latitude, $latitude, $longitude,
            $minLatitude, $maxLatitude
        ];

        $cosLatitude = cos(deg2rad($latitude));
        if ($minLatitude > -90 && $maxLatitude < 90 && abs($cosLatitude) > 0.000001) {
            $longitudeDelta = rad2deg(asin(min(1, sin($angularRadius) / abs($cosLatitude))));
            if ($longitudeDelta < 180) {
                $minLongitude = $longitude - $longitudeDelta;
                $maxLongitude = $longitude + $longitudeDelta;
                if ($minLongitude >= -180 && $maxLongitude <= 180) {
                    $conditions[] = 's.longitude BETWEEN ? AND ?';
                    $params[] = $minLongitude;
                    $params[] = $maxLongitude;
                }
            }
        }

        if ($category !== '') {
            $conditions[] = "FIND_IN_SET(?, REPLACE(s.category, ', ', ',')) > 0";
            $params[] = $category;
        }
        if ($city !== '') {
            $conditions[] = 'LOWER(s.city) = LOWER(?)';
            $params[] = $city;
        }
        foreach (['state' => 'state', 'pincode' => 'pincode'] as $filter => $column) {
            if (!empty($filters[$filter])) {
                $conditions[] = "LOWER(s.{$column}) = LOWER(?)";
                $params[] = (string)$filters[$filter];
            }
        }
        if ($query !== '') {
            $conditions[] = '(s.name LIKE ? OR s.description LIKE ? OR s.address LIKE ? OR s.state LIKE ? OR s.pincode LIKE ? OR s.category LIKE ?)';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
            $params[] = '%' . $query . '%';
        }
        if (isset($filters['bounds']) && is_array($filters['bounds'])) {
            $mapBounds = $filters['bounds'];
            if (isset($mapBounds['south'], $mapBounds['north']) && is_numeric($mapBounds['south']) && is_numeric($mapBounds['north'])) {
                $conditions[] = 's.latitude BETWEEN ? AND ?';
                $params[] = (float)$mapBounds['south'];
                $params[] = (float)$mapBounds['north'];
            }
            if (isset($mapBounds['west'], $mapBounds['east']) && is_numeric($mapBounds['west']) && is_numeric($mapBounds['east'])) {
                $conditions[] = 's.longitude BETWEEN ? AND ?';
                $params[] = (float)$mapBounds['west'];
                $params[] = (float)$mapBounds['east'];
            }
        }
        if (isset($filters['min_price'])) {
            $conditions[] = 's.hourly_rate > 0 AND s.hourly_rate >= ?';
            $params[] = (float)$filters['min_price'];
        }
        if (isset($filters['max_price'])) {
            $conditions[] = 's.hourly_rate > 0 AND s.hourly_rate <= ?';
            $params[] = (float)$filters['max_price'];
        }
        if (!empty($filters['facilities']) && is_array($filters['facilities'])) {
            $facilityIds = array_slice(array_values(array_unique(array_filter(array_map('intval', $filters['facilities']), static fn(int $id): bool => $id > 0))), 0, 30);
            if ($facilityIds) {
                $conditions[] = 'EXISTS (SELECT 1 FROM studio_facilities sf WHERE sf.studio_id = s.id AND sf.facility_id IN (' . implode(',', array_fill(0, count($facilityIds), '?')) . '))';
                array_push($params, ...$facilityIds);
            }
        }

        $orderBy = match ($sort) {
            'nearest' => 'distance_km ASC',
            'rating_desc' => '(AVG(r.rating) IS NULL) ASC, AVG(r.rating) DESC, distance_km ASC',
            'price_asc' => 'CASE WHEN s.hourly_rate <= 0 THEN 1 ELSE 0 END ASC, s.hourly_rate ASC, distance_km ASC',
            'price_desc' => 'CASE WHEN s.hourly_rate <= 0 THEN 1 ELSE 0 END ASC, s.hourly_rate DESC, distance_km ASC',
            default => '(AVG(r.rating) IS NULL) ASC, AVG(r.rating) DESC, distance_km ASC'
        };
        $distanceExpression = '(6371 * 2 * ASIN(SQRT(LEAST(1, POWER(SIN(RADIANS(s.latitude - ?) / 2), 2) + COS(RADIANS(?)) * COS(RADIANS(s.latitude)) * POWER(SIN(RADIANS(s.longitude - ?) / 2), 2)))))';
        // The SELECT expression's placeholders appear before the WHERE placeholders in SQL.
        $params = array_merge([$latitude, $latitude, $longitude], array_slice($params, 3));
        $params[] = $radiusKm;
        $ratingSql = '';
        if (isset($filters['min_rating'])) {
            $ratingSql = ' AND avg_rating >= ?';
            $params[] = (float)$filters['min_rating'];
        }
        $sql = "SELECT s.id, s.name, s.slug, s.category, s.address, s.city, s.state, s.pincode, s.latitude, s.longitude,
                       s.hourly_rate, s.is_verified,
                       (SELECT image_url FROM studio_images WHERE studio_id = s.id AND is_primary = 1 LIMIT 1) AS primary_image,
                       AVG(r.rating) AS avg_rating,
                       COUNT(DISTINCT r.id) AS review_count,
                       {$distanceExpression} AS distance_km
                FROM studios s
                JOIN users u ON u.id = s.owner_id
                LEFT JOIN reviews r ON r.studio_id = s.id AND r.status = 'approved'
                WHERE " . implode(' AND ', $conditions) . "
                GROUP BY s.id
                HAVING distance_km <= ?{$ratingSql}
                ORDER BY " . ($sort === 'recommended' ? 's.is_verified DESC, ' : '') . "{$orderBy}, s.id ASC
                LIMIT " . ($limit + 1) . " OFFSET " . $offset;
        $rows = $this->query($sql, $params);
        $hasMore = count($rows) > $limit;
        if ($hasMore) array_pop($rows);
        return ['studios' => $rows, 'has_more' => $hasMore];
    }

    public function getDetails(int $id): ?array {
        $this->ensureEditableColumns();
        $sql = "SELECT s.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone,
                AVG(r.rating) as avg_rating,
                COUNT(DISTINCT r.id) as review_count
                FROM `studios` s
                JOIN `users` u ON s.owner_id = u.id
                LEFT JOIN `reviews` r ON s.id = r.studio_id AND r.status = 'approved'
                WHERE s.id = :id AND s.deleted_at IS NULL
                GROUP BY s.id LIMIT 1";
        
        $studio = $this->queryOne($sql, ['id' => $id]);
        if (!$studio) return null;

        $studio['images'] = $this->getImages($id);
        $studio['facilities'] = $this->getFacilities($id);
        return $studio;
    }

    public function getImages(int $studioId): array {
        return $this->query("SELECT * FROM studio_images WHERE studio_id = :id ORDER BY is_primary DESC, id ASC", ['id' => $studioId]);
    }

    public function getFacilities(int $studioId): array {
        return $this->query("SELECT f.* FROM facilities f JOIN studio_facilities sf ON f.id = sf.facility_id WHERE sf.studio_id = :id", ['id' => $studioId]);
    }

    public function getByOwner(int $ownerId): array {
        $this->ensureEditableColumns();
        return $this->query("SELECT s.*, (SELECT image_url FROM studio_images WHERE studio_id = s.id AND is_primary = 1 LIMIT 1) as primary_image FROM studios s WHERE s.owner_id = :owner_id AND s.deleted_at IS NULL ORDER BY s.id DESC", ['owner_id' => $ownerId]);
    }

    public function saveImages(int $studioId, array $uploadedFiles): void {
        $existingPrimary = $this->queryOne("SELECT id FROM studio_images WHERE studio_id = :sid AND is_primary = 1 LIMIT 1", ['sid' => $studioId]);
        foreach ($uploadedFiles as $idx => $fileInfo) {
            $isPrimary = (!$existingPrimary && $idx === 0) ? 1 : 0;
            $this->execute(
                "INSERT INTO studio_images (studio_id, image_url, is_primary) VALUES (:sid, :url, :p)",
                [
                    'sid' => $studioId,
                    'url' => $fileInfo['url'],
                    'p'   => $isPrimary
                ]
            );
        }
    }

    public function removeImages(int $studioId, array $imageIds): void {
        $imageIds = array_values(array_unique(array_filter(array_map('intval', $imageIds), static fn(int $id): bool => $id > 0)));
        foreach ($imageIds as $imageId) {
            $this->execute('DELETE FROM studio_images WHERE id = :image_id AND studio_id = :studio_id', [
                'image_id' => $imageId,
                'studio_id' => $studioId
            ]);
        }

        $images = $this->getImages($studioId);
        if ($images && !array_filter($images, static fn(array $image): bool => !empty($image['is_primary']))) {
            $this->execute('UPDATE studio_images SET is_primary = 0 WHERE studio_id = :studio_id', ['studio_id' => $studioId]);
            $this->execute('UPDATE studio_images SET is_primary = 1 WHERE id = :image_id AND studio_id = :studio_id', [
                'image_id' => (int)$images[0]['id'],
                'studio_id' => $studioId
            ]);
        }
    }

    public function setPrimaryImage(int $studioId, int $imageId): bool {
        $image = $this->queryOne('SELECT id FROM studio_images WHERE id = :image_id AND studio_id = :studio_id LIMIT 1', [
            'image_id' => $imageId,
            'studio_id' => $studioId
        ]);
        if (!$image) return false;
        $this->execute('UPDATE studio_images SET is_primary = 0 WHERE studio_id = :studio_id', ['studio_id' => $studioId]);
        return $this->execute('UPDATE studio_images SET is_primary = 1 WHERE id = :image_id AND studio_id = :studio_id', [
            'image_id' => $imageId,
            'studio_id' => $studioId
        ]);
    }

    public function syncFacilities(int $studioId, array $facilityIds): void {
        $this->execute("DELETE FROM studio_facilities WHERE studio_id = :id", ['id' => $studioId]);
        foreach ($facilityIds as $fid) {
            $this->execute("INSERT INTO studio_facilities (studio_id, facility_id) VALUES (:sid, :fid)", ['sid' => $studioId, 'fid' => $fid]);
        }
    }

    public function getAvailability(int $studioId, string $date): array {
        // Fetch booked slots for date
        $booked = $this->query("SELECT start_time, end_time FROM bookings WHERE studio_id = :sid AND booking_date = :bdate AND status IN ('confirmed', 'completed', 'pending')", [
            'sid' => $studioId,
            'bdate' => $date
        ]);

        // Fetch blocked slots for date
        $blocked = $this->query("SELECT start_time, end_time, reason FROM blocked_dates WHERE studio_id = :sid AND block_date = :bdate", [
            'sid' => $studioId,
            'bdate' => $date
        ]);

        return [
            'date' => $date,
            'booked' => $booked,
            'blocked' => $blocked
        ];
    }
}
