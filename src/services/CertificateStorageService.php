<?php

/**
 * Stores calibration certificate uploads outside the public web root
 * (storage/certificates) so files can only be reached through the
 * authenticated /api/calibration-records/{id}/certificate route.
 */
class CertificateStorageService
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png'];
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const MIME_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    private string $baseDir;

    public function __construct()
    {
        $this->baseDir = __DIR__ . '/../../storage/certificates';
    }

    /**
     * @throws InvalidArgumentException when the upload is missing/invalid
     */
    public function save(array $file): string
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('No valid file uploaded');
        }

        if ($file['size'] > self::MAX_BYTES) {
            throw new InvalidArgumentException('File exceeds the 10MB size limit');
        }

        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Only PDF, JPG, and PNG files are allowed');
        }

        if (!is_dir($this->baseDir)) {
            mkdir($this->baseDir, 0755, true);
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;

        if (!move_uploaded_file($file['tmp_name'], $this->baseDir . '/' . $storedName)) {
            throw new RuntimeException('Failed to store uploaded file');
        }

        return $storedName;
    }

    public function delete(?string $storedName): void
    {
        if (!$storedName) {
            return;
        }

        $path = $this->baseDir . '/' . basename($storedName);
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function path(string $storedName): string
    {
        return $this->baseDir . '/' . basename($storedName);
    }

    public function mimeType(string $storedName): string
    {
        $extension = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));

        return self::MIME_TYPES[$extension] ?? 'application/octet-stream';
    }
}
