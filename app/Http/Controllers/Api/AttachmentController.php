<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadAttachmentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Handles secure file uploads and downloads via Laravel's private local Storage disk.
 * Files are stored outside public/ in storage/app/private/attachments/.
 */
class AttachmentController extends Controller
{
    private const STORAGE_DIR = 'attachments';

    /**
     * Strict map of allowed real MIME types to safe file extensions.
     *
     * @var array<string, string>
     */
    private const MIME_TO_EXTENSION = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
    ];

    /**
     * MIME types safe to display inline (non-active image formats only).
     *
     * @var list<string>
     */
    private const INLINE_SAFE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * POST /api/attachments
     * Uploads a file (multipart/form-data field "file") with a safe UUID filename.
     */
    public function upload(UploadAttachmentRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $mime = $file->getMimeType() ?? 'application/octet-stream';
        $extension = self::MIME_TO_EXTENSION[$mime] ?? 'bin';

        // Generate a random UUID filename so user-supplied filenames never touch the disk
        $safeName = Str::uuid()->toString().'.'.$extension;
        $file->storeAs(self::STORAGE_DIR, $safeName, 'local');

        $url = '/api/attachments/'.$safeName;

        return response()->json([
            'filename' => $safeName,
            'original_name' => basename($file->getClientOriginalName()),
            'mime' => $mime,
            'size' => $file->getSize(),
            'url' => $url,
        ], 201)->header('Location', $url);
    }

    /**
     * GET /api/attachments/{filename}
     * Streams a stored attachment with strict security headers and sandboxed CSP.
     */
    public function serve(string $filename): StreamedResponse|JsonResponse
    {
        // Prevent path traversal attacks (e.g. "../../.env")
        $cleanName = basename($filename);
        $relativePath = self::STORAGE_DIR.'/'.$cleanName;

        $disk = Storage::disk('local');

        if ($cleanName === '' || ! $disk->exists($relativePath)) {
            return response()->json([
                'error' => 'not_found',
                'message' => "Attachment '{$cleanName}' not found.",
            ], 404);
        }

        $mime = $disk->mimeType($relativePath) ?: 'application/octet-stream';

        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'; sandbox",
        ];

        // Force download for active/document types (PDF, plain text) so untrusted content cannot execute on our origin
        $disposition = in_array($mime, self::INLINE_SAFE_MIMES, true) ? 'inline' : 'attachment';

        return $disk->response($relativePath, $cleanName, $headers, $disposition);
    }
}
