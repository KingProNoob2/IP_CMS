<?php

namespace App\Controllers;

use App\Utils\Uuid;

class AttachmentController {
    private string $uploadDir;
    private const MAX_FILE_SIZE = 5242880; // 5 MB

    private const ALLOWED_MIME_TYPES = [
        'image/jpeg'       => 'jpg',
        'image/png'        => 'png',
        'image/webp'       => 'webp',
        'application/pdf'  => 'pdf',
        'text/plain'       => 'txt',
    ];

    /**
     * @param string|null $uploadDir
     */
    public function __construct(?string $uploadDir = null) {
        $this->uploadDir = $uploadDir ?? dirname(__DIR__, 2) . '/data/attachments';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * POST /api/attachments
     * Upload an attachment (multipart/form-data with field 'file')
     * @return void
     */
    public function upload(): void {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $this->jsonResponse(400, [
                'error'   => 'bad_request',
                'message' => 'No file uploaded or upload error occurred.'
            ]);
        }

        $file = $_FILES['file'];

        // 1. Validate size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            $this->jsonResponse(422, [
                'error'   => 'validation_failed',
                'details' => ['file' => 'File size exceeds 5MB limit.']
            ]);
        }

        // 2. Validate MIME type
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset(self::ALLOWED_MIME_TYPES[$mime])) {
            $this->jsonResponse(422, [
                'error'   => 'validation_failed',
                'details' => [
                    'file' => "Disallowed file type: {$mime}. Allowed types: " . implode(', ', array_keys(self::ALLOWED_MIME_TYPES))
                ]
            ]);
        }

        // 3. Generate safe unique filename
        $extension = self::ALLOWED_MIME_TYPES[$mime];
        $filename = Uuid::v4() . '.' . $extension;
        $destination = $this->uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $this->jsonResponse(500, [
                'error'   => 'internal_error',
                'message' => 'Failed to store attachment.'
            ]);
        }

        $url = '/api/attachments/' . $filename;
        header("Location: {$url}");
        $this->jsonResponse(201, [
            'filename'      => $filename,
            'original_name' => basename($file['name']),
            'mime'          => $mime,
            'size'          => $file['size'],
            'url'           => $url,
        ]);
    }

    /**
     * GET /api/attachments/{filename}
     * Serve a stored attachment safely
     * @param string $filename
     * @return void
     */
    public function serve(string $filename): void {
        // Prevent path traversal
        $safeFilename = basename($filename);
        $filepath = $this->uploadDir . '/' . $safeFilename;

        if (!file_exists($filepath) || !is_file($filepath)) {
            $this->jsonResponse(404, [
                'error'   => 'not_found',
                'message' => "Attachment '{$safeFilename}' not found."
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($filepath) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit;
    }

    /**
     * @param int $status
     * @param array<string, mixed> $data
     * @return void
     */
    private function jsonResponse(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
