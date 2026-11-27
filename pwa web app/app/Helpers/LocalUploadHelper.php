<?php
/**
 * StudioHub local file storage for Hostinger and other PHP hosts.
 */

namespace App\Helpers;

class LocalUploadHelper {

    public static function uploadBlogCover(array $file): array {
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = $extensions[$file['type'] ?? ''] ?? null;
        if ($extension === null || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'message' => 'The selected blog cover image is invalid.'];
        }
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'message' => 'Upload folder could not be created.'];
        }
        $fileName = 'blog_cover_' . bin2hex(random_bytes(12)) . '.' . $extension;
        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            return ['success' => false, 'message' => 'Failed to save the blog cover image.'];
        }
        return ['success' => true, 'url' => rtrim(APP_URL, '/') . '/uploads/' . $fileName, 'path' => $uploadDir . $fileName];
    }

    public static function deleteBlogCover(?string $url): void {
        if (!$url) return;
        $path = (string)parse_url($url, PHP_URL_PATH);
        if (!preg_match('~(?:^|/)uploads/(blog_cover_[a-f0-9]{24}\.(?:jpg|png|webp))$~i', $path, $match)) return;
        $filePath = dirname(__DIR__, 2) . '/public/uploads/' . basename($match[1]);
        if (is_file($filePath)) @unlink($filePath);
    }

    public static function validateUploads(array $files, ?int $maximumCount = null): array {
        $maximumCount ??= MAX_STUDIO_IMAGES;
        $errors = [];
        $validFiles = [];

        if (!isset($files['name']) || !is_array($files['name'])) {
            return [
                'errors' => [],
                'files' => []
            ];
        }

        $count = 0;
        foreach ($files['name'] as $idx => $name) {
            if (($files['error'][$idx] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && !empty($name)) {
                $count++;
            }
        }

        if ($count > $maximumCount) {
            $errors[] = "A maximum of {$maximumCount} studio images can be uploaded.";
        }

        foreach ($files['name'] as $idx => $name) {
            $uploadError = $files['error'][$idx] ?? UPLOAD_ERR_NO_FILE;
            if ($uploadError === UPLOAD_ERR_NO_FILE || empty($name)) {
                continue;
            }
            if ($uploadError !== UPLOAD_ERR_OK) {
                $errors[] = "Image '{$name}' could not be uploaded. Please choose it again.";
                continue;
            }

            $size = (int)($files['size'][$idx] ?? 0);
            $tmpName = (string)($files['tmp_name'][$idx] ?? '');
            $type = $tmpName !== '' && is_file($tmpName) ? mime_content_type($tmpName) : false;

            if ($size > MAX_IMAGE_SIZE_BYTES) {
                $errors[] = "Image '{$name}' exceeds maximum allowed size of " . round(MAX_IMAGE_SIZE_BYTES / 1024 / 1024) . " MB.";
            }

            if (!in_array($type, ALLOWED_IMAGE_TYPES, true)) {
                $errors[] = "Image '{$name}' has unsupported format. Only JPG, PNG, and WEBP are allowed.";
                continue;
            }

            $validFiles[] = [
                'tmp_name' => $tmpName,
                'name' => $name,
                'type' => $type,
                'size' => $size
            ];
        }

        return [
            'errors' => $errors,
            'files' => $validFiles
        ];
    }

    public static function uploadImage(array $file, ?int $studioId = null, ?int $sequence = null): array {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($studioId !== null && isset(['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file['type'] ?? ''])) {
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file['type']];
        }
        $prefix = $studioId !== null && $studioId > 0 && $sequence !== null && $sequence > 0
            ? 'studio_' . $studioId . '_' . str_pad((string)$sequence, 2, '0', STR_PAD_LEFT) . '_'
            : 'studio_';
        $fileName = $prefix . bin2hex(random_bytes(12)) . '.' . $extension;
        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['success' => false, 'message' => 'Upload folder could not be created.'];
        }

        $targetFile = $uploadDir . $fileName;

        if (move_uploaded_file($file['tmp_name'], $targetFile)) {
            return [
                'success' => true,
                'url' => APP_URL . '/uploads/' . $fileName,
                'file_id' => null
            ];
        }

        return [
            'success' => false,
            'message' => 'Failed to save uploaded image.'
        ];
    }

}
