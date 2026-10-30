<?php
/**
 * Validates editable studio listing details shared by the owner and admin portals.
 */

namespace App\Helpers;

class StudioDetailsHelper {
    public const CATEGORIES = [
        'Music Studios',
        'Recording Studios',
        'Podcast Studios',
        'Photography Studios',
        'Videography Studios',
        'Teaching Studios',
        'Rehearsal Studios',
        'Content Creator Studios'
    ];

    public static function validate(array $input, ?array $availableCategories = null): array {
        $availableCategories ??= self::CATEGORIES;
        $showPrice = !array_key_exists('show_price', $input)
            || (is_scalar($input['show_price']) && filter_var($input['show_price'], FILTER_VALIDATE_BOOLEAN));
        $data = [
            'name' => self::text($input, 'name'),
            'description' => self::text($input, 'description'),
            'equipment' => self::equipment($input['equipment'] ?? ''),
            'category' => self::categories($input['category'] ?? [], $availableCategories),
            'address' => self::text($input, 'address'),
            'city' => self::text($input, 'city'),
            'state' => self::text($input, 'state'),
            'pincode' => self::text($input, 'pincode'),
            'phone' => self::text($input, 'phone'),
            'email' => self::text($input, 'email'),
            'hourly_rate' => $showPrice && is_numeric($input['hourly_rate'] ?? null) ? (float)$input['hourly_rate'] : 0,
            'opening_time' => self::text($input, 'opening_time'),
            'closing_time' => self::text($input, 'closing_time'),
            'latitude' => self::text($input, 'latitude'),
            'longitude' => self::text($input, 'longitude'),
            'google_map_link' => self::text($input, 'google_map_link'),
            'portfolio_video_1' => self::webUrl($input['portfolio_video_1'] ?? ''),
            'portfolio_video_2' => self::webUrl($input['portfolio_video_2'] ?? ''),
            'portfolio_video_3' => self::webUrl($input['portfolio_video_3'] ?? ''),
            'instagram_url' => self::social($input['instagram_url'] ?? '', 'instagram.com'),
            'linkedin_url' => self::social($input['linkedin_url'] ?? '', 'linkedin.com'),
            'twitter_url' => self::social($input['twitter_url'] ?? '', 'x.com', 'twitter.com'),
            'youtube_url' => self::social($input['youtube_url'] ?? '', 'youtube.com', 'youtu.be'),
            'facebook_url' => self::social($input['facebook_url'] ?? '', 'facebook.com')
        ];

        $errors = [];
        foreach (['name', 'address', 'city', 'state', 'phone', 'email', 'opening_time', 'closing_time'] as $field) {
            if ($data[$field] === '') $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }

        if ($data['category'] === '') {
            $errors[] = 'Choose at least one valid studio category.';
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid studio email address.';
        }
        if (strlen($data['name']) > 150 || strlen($data['email']) > 150 || strlen($data['pincode']) > 10) {
            $errors[] = 'Studio name, email, or pincode is too long.';
        }
        if (strlen($data['equipment']) > 20000) {
            $errors[] = 'Equipment details must be 20,000 characters or fewer.';
        }
        foreach (['portfolio_video_1', 'portfolio_video_2', 'portfolio_video_3'] as $videoField) {
            if (strlen($data[$videoField]) > 500) $errors[] = 'Portfolio video URLs must be 500 characters or fewer.';
            if ($data[$videoField] !== '') {
                $parts = parse_url($data[$videoField]);
                $host = strtolower((string)($parts['host'] ?? ''));
                if (!self::isHttpUrl($data[$videoField]) || !in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true)) {
                    $errors[] = 'Portfolio videos must use a valid YouTube URL.';
                }
            }
        }
        foreach (['instagram_url', 'linkedin_url', 'twitter_url', 'youtube_url', 'facebook_url'] as $socialField) {
            if ($data[$socialField] === false) {
                $errors[] = 'Enter a valid ' . ucfirst(str_replace('_url', '', $socialField)) . ' profile URL or handle.';
                $data[$socialField] = '';
            } elseif (strlen($data[$socialField]) > 255) {
                $errors[] = 'Social profile URLs must be 255 characters or fewer.';
            }
        }
        if (strlen($data['category']) > 500) $errors[] = 'Select fewer categories; the combined category list is too long.';
        if ($data['phone'] !== '' && WhatsAppHelper::normalizeNumber($data['phone']) === null) {
            $errors[] = 'Enter a valid studio WhatsApp number with its country code.';
        }
        if ($showPrice && $data['hourly_rate'] <= 0) {
            $errors[] = 'Hourly rate must be greater than zero.';
        }
        $mapLink = $data['google_map_link'];
        if (strlen($mapLink) > GoogleMapsLocationHelper::MAX_URL_LENGTH) $errors[] = 'Map links must be 2,000 characters or fewer.';
        $missingCoordinates = false;
        foreach (['latitude' => [-90, 90], 'longitude' => [-180, 180]] as $field => [$min, $max]) {
            if ($data[$field] !== '' && (!is_numeric($data[$field]) || !is_finite((float)$data[$field]) || (float)$data[$field] < $min || (float)$data[$field] > $max)) {
                $errors[] = ucfirst($field) . ' must be a valid coordinate.';
            } elseif ($data[$field] === '') {
                $missingCoordinates = true;
                $data[$field] = null;
            } else {
                $data[$field] = (float)$data[$field];
            }
        }
        if ($mapLink === '') {
            $errors[] = 'Paste a map pin URL for this studio.';
        } elseif (!self::isGoogleMapsUrl($mapLink)) {
            $errors[] = 'Use a Google Maps, Apple Maps, Bing Maps or OpenStreetMap link.';
        }
        $mapCoordinates = GoogleMapsLocationHelper::resolveCoordinates($mapLink);
        if ($mapCoordinates !== null) {
            $data['latitude'] = $mapCoordinates['latitude'];
            $data['longitude'] = $mapCoordinates['longitude'];
            $missingCoordinates = false;
        }
        if ($missingCoordinates) $errors[] = 'This link could not be resolved to a studio pin. Share the exact pin or enter its latitude and longitude, then save again.';
        $timePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/';
        if (!preg_match($timePattern, $data['opening_time']) || !preg_match($timePattern, $data['closing_time'])) {
            $errors[] = 'Enter valid opening and closing times.';
        } elseif (strtotime($data['closing_time']) <= strtotime($data['opening_time'])) {
            $errors[] = 'Closing time must be later than opening time.';
        }

        if (!$errors) {
            $data['opening_time'] = strlen($data['opening_time']) === 5 ? $data['opening_time'] . ':00' : $data['opening_time'];
            $data['closing_time'] = strlen($data['closing_time']) === 5 ? $data['closing_time'] . ':00' : $data['closing_time'];
            $data['hourly_rate'] = round($data['hourly_rate'], 2);
        }

        return ['data' => $data, 'errors' => $errors];
    }

    private static function text(array $input, string $key): string {
        $value = $input[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private static function categories(mixed $value, array $availableCategories): string {
        $values = is_array($value) ? $value : (is_string($value) ? explode(',', $value) : []);
        $selected = [];
        foreach ($values as $category) {
            if (is_string($category) && in_array(trim($category), $availableCategories, true)) $selected[] = trim($category);
        }
        return implode(',', array_values(array_unique($selected)));
    }

    private static function webUrl(mixed $value): string {
        return is_string($value) ? trim($value) : '';
    }

    private static function social(mixed $value, string ...$domains): string|false {
        if (!is_string($value) || trim($value) === '') return '';
        $value = trim($value);
        if (str_starts_with($value, '@')) $value = substr($value, 1);
        if (preg_match('/^[A-Za-z0-9._-]{1,100}$/', $value)) return $value;
        if (!self::isHttpUrl($value)) return false;
        $host = strtolower((string)(parse_url($value, PHP_URL_HOST) ?? ''));
        foreach ($domains as $domain) if ($host === $domain || str_ends_with($host, '.' . $domain)) return $value;
        return false;
    }

    private static function isHttpUrl(string $value): bool {
        $parts = parse_url($value);
        return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true);
    }

    private static function isGoogleMapsUrl(string $value): bool {
        return GoogleMapsLocationHelper::isGoogleMapsUrl($value);
    }

    private static function equipment(mixed $value): string {
        if (is_string($value)) return trim($value);
        if (!is_array($value)) return '';

        $allowedIcons = ['bi-camera-reels', 'bi-camera', 'bi-mic', 'bi-headphones', 'bi-lightbulb', 'bi-display', 'bi-speaker', 'bi-music-note-beamed', 'bi-sliders', 'bi-pc-display', 'bi-webcam', 'bi-box-seam'];
        $items = [];
        foreach (array_slice($value, 0, 100) as $row) {
            if (is_string($row)) {
                $name = trim($row);
                $icon = 'bi-camera-reels';
            } elseif (is_array($row)) {
                $name = is_string($row['name'] ?? null) ? trim($row['name']) : '';
                $icon = is_string($row['icon'] ?? null) && in_array($row['icon'], $allowedIcons, true) ? $row['icon'] : 'bi-camera-reels';
            } else {
                continue;
            }
            if ($name !== '') $items[] = ['name' => substr($name, 0, 120), 'icon' => $icon];
        }

        return json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }
}
