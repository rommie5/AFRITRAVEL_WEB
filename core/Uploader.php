<?php

namespace Core;

/**
 * AFRITRAVEL Uploader
 *
 * Handles secure single and multiple file uploads:
 *  - MIME type & extension validation
 *  - Blocked extension enforcement (from security config)
 *  - Max file size enforcement
 *  - Unique filename generation
 *  - Optional image thumbnails (GD)
 */
class Uploader
{
    private string $uploadDir;
    private array $allowedMimes;
    private int $maxSizeBytes;
    private string $lastError = '';

    public function __construct(
        string $directory = 'uploads',
        array $allowedMimes = [],
        int $maxSizeMb = MAX_UPLOAD_SIZE_MB
        )
    {
        $this->uploadDir = rtrim(UPLOAD_PATH, '/') . '/' . trim($directory, '/');
        $this->allowedMimes = $allowedMimes ?: ALLOWED_IMAGE_TYPES;
        $this->maxSizeBytes = $maxSizeMb * 1024 * 1024;

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    // ──────────────────────────────────────────────
    // Upload
    // ──────────────────────────────────────────────

    /**
     * Upload a single file.
     *
     * @param array       $file   Entry from $_FILES
     * @param string|null $name   Optional custom filename (without extension)
     * @return string|null  Relative path on success, null on failure
     */
    public function upload(array $file, ?string $name = null): ?string
    {
        if (!$this->validate($file)) {
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = ($name ? $this->sanitizeFilename($name) : bin2hex(random_bytes(16))) . '.' . $ext;
        $destPath = $this->uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            $this->lastError = 'Failed to move uploaded file.';
            return null;
        }

        // Return relative path (strip UPLOAD_PATH prefix)
        return str_replace(rtrim(UPLOAD_PATH, '/') . '/', '', $destPath);
    }

    /**
     * Upload multiple files from a multi-file input.
     *
     * @param array $files  $_FILES['input_name']
     * @return array  Array of relative paths for successful uploads
     */
    public function uploadMultiple(array $files): array
    {
        $paths = [];
        $count = is_array($files['name']) ? count($files['name']) : 0;

        for ($i = 0; $i < $count; $i++) {
            $single = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];

            $path = $this->upload($single);
            if ($path) {
                $paths[] = $path;
            }
        }

        return $paths;
    }

    // ──────────────────────────────────────────────
    // Delete
    // ──────────────────────────────────────────────

    /**
     * Delete a stored file by its relative path.
     */
    public function delete(string $relativePath): bool
    {
        $fullPath = rtrim(UPLOAD_PATH, '/') . '/' . ltrim($relativePath, '/');
        if (file_exists($fullPath)) {
            return unlink($fullPath);
        }
        return false;
    }

    // ──────────────────────────────────────────────
    // Image Resize (GD)
    // ──────────────────────────────────────────────

    /**
     * Resize an image to fit within maxWidth × maxHeight (preserves ratio).
     * Overwrites the file in-place.
     */
    public function resizeImage(string $relativePath, int $maxWidth = 1200, int $maxHeight = 800): bool
    {
        $fullPath = rtrim(UPLOAD_PATH, '/') . '/' . ltrim($relativePath, '/');

        if (!file_exists($fullPath) || !function_exists('imagecreatefromjpeg')) {
            return false;
        }

        [$origW, $origH, $type] = getimagesize($fullPath);

        if ($origW <= $maxWidth && $origH <= $maxHeight) {
            return true; // Already within bounds
        }

        $ratio = min($maxWidth / $origW, $maxHeight / $origH);
        $newW = (int)($origW * $ratio);
        $newH = (int)($origH * $ratio);

        $source = match ($type) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($fullPath),
                IMAGETYPE_PNG => imagecreatefrompng($fullPath),
                IMAGETYPE_WEBP => imagecreatefromwebp($fullPath),
                IMAGETYPE_GIF => imagecreatefromgif($fullPath),
                default => null,
            };

        if (!$source)
            return false;

        $dest = imagecreatetruecolor($newW, $newH);

        // Preserve transparency for PNG
        if ($type === IMAGETYPE_PNG) {
            imagealphablending($dest, false);
            imagesavealpha($dest, true);
        }

        imagecopyresampled($dest, $source, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $result = match ($type) {
                IMAGETYPE_JPEG => imagejpeg($dest, $fullPath, 85),
                IMAGETYPE_PNG => imagepng($dest, $fullPath, 8),
                IMAGETYPE_WEBP => imagewebp($dest, $fullPath, 85),
                IMAGETYPE_GIF => imagegif($dest, $fullPath),
                default => false,
            };

        imagedestroy($source);
        imagedestroy($dest);

        return (bool)$result;
    }

    // ──────────────────────────────────────────────
    // Error
    // ──────────────────────────────────────────────

    public function getError(): string
    {
        return $this->lastError;
    }

    // ──────────────────────────────────────────────
    // Internals
    // ──────────────────────────────────────────────

    private function validate(array $file): bool
    {
        // Upload error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->lastError = $this->uploadErrorMessage($file['error']);
            return false;
        }

        // Size
        if ($file['size'] > $this->maxSizeBytes) {
            $mb = round($this->maxSizeBytes / 1024 / 1024);
            $this->lastError = "File exceeds maximum size of {$mb}MB.";
            return false;
        }

        // Blocked extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, BLOCKED_EXTENSIONS, true)) {
            $this->lastError = "File type .{$ext} is not allowed.";
            return false;
        }

        // MIME type (use finfo for accuracy over user-supplied type)
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $this->allowedMimes, true)) {
            $this->lastError = "File type {$mimeType} is not allowed.";
            return false;
        }

        return true;
    }

    private function sanitizeFilename(string $name): string
    {
        $name = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $name);
        return strtolower(substr($name, 0, 60));
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the allowed size.',
                UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server error: missing temporary folder.',
                UPLOAD_ERR_CANT_WRITE => 'Server error: failed to write file.',
                UPLOAD_ERR_EXTENSION => 'Upload blocked by a server extension.',
                default => 'Unknown upload error.',
            };
    }
}