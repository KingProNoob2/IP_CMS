<?php

namespace App\Controllers;

use App\Utils\Uuid;
use finfo;

/**
 * AttachmentController
 * 
 * Handles file uploads and safe file downloads.
 * Files are saved to: data/attachments/
 */
class AttachmentController {
    private string $uploadDir;
    private const MAX_BYTES = 5242880; // 5 MB

    // Safe allowed file extensions mapped by MIME type
    private const ALLOWED_TYPES = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
        'text/plain'      => 'txt',
    ];

    public function __construct(?string $uploadDir = null) {
        $this->uploadDir = $uploadDir ?? dirname(__DIR__, 2) . '/data/attachments';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    /**
     * POST /api/attachments
     * Uploads a file via multipart form-data (field name "file").
     */
    public function upload(): void {
        // 1. Check if a file was uploaded without errors
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $this->sendJson(400, [
                'error'   => 'bad_request',
                'message' => 'No file uploaded or an upload error occurred.'
            ]);
        }

        $uploaded = $_FILES['file'];

        // 2. Validate file size (max 5MB)
        if ($uploaded['size'] > self::MAX_BYTES) {
            $this->sendJson(422, [
                'error'   => 'validation_failed',
                'details' => ['file' => 'File size exceeds the 5MB limit.']
            ]);
        }

        // 3. Inspect the file's real MIME type
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($uploaded['tmp_name']);

        if (!isset(self::ALLOWED_TYPES[$mime])) {
            $this->sendJson(422, [
                'error'   => 'validation_failed',
                'details' => ['file' => "File type '{$mime}' is not allowed. Allowed: JPG, PNG, WEBP, PDF, TXT."]
            ]);
        }

        // 4. Generate a unique, safe filename
        $extension = self::ALLOWED_TYPES[$mime];
        $safeName = Uuid::v4() . '.' . $extension;
        $destination = $this->uploadDir . '/' . $safeName;

        // 5. Move the temporary uploaded file to our permanent attachments folder
        if (!move_uploaded_file($uploaded['tmp_name'], $destination)) {
            $this->sendJson(500, [
                'error'   => 'internal_error',
                'message' => 'Failed to save the uploaded file on the server.'
            ]);
        }

        $url = '/api/attachments/' . $safeName;
        header("Location: {$url}");
        $this->sendJson(201, [
            'filename'      => $safeName,
            'original_name' => basename($uploaded['name']),
            'mime'          => $mime,
            'size'          => $uploaded['size'],
            'url'           => $url,
        ]);
    }

    /**
     * GET /api/attachments/{filename}
     * Safely reads and streams an uploaded file to the browser.
     */
    public function serve(string $filename): void {
        // basename() prevents directory traversal attacks like "../../etc/passwd"
        $cleanName = basename($filename);
        $filePath = $this->uploadDir . '/' . $cleanName;

        if (!file_exists($filePath) || !is_file($filePath)) {
            $this->sendJson(404, [
                'error'   => 'not_found',
                'message' => "Attachment '{$cleanName}' not found."
            ]);
        }

        // Detect MIME type and send appropriate security headers
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($filePath) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        // Security headers: Prevent MIME confusion and force safe handling of attachments
        header('X-Content-Type-Options: nosniff');
        if ($mime === 'text/plain') {
            header('Content-Disposition: attachment; filename="' . $cleanName . '"');
        }

        readfile($filePath);
        exit;
    }

    /**
     * Sends a JSON response and exits.
     * 
     * @param int $status
     * @param array<string, mixed> $data
     * @return void
     */
    private function sendJson(int $status, array $data): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
}
