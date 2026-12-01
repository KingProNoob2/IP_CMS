<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates that an attachment reference is either a local /api/attachments/{filename}
 * path or a safe http:// / https:// URL (blocking javascript:, data:, protocol-relative //, etc.).
 */
class SafeAttachmentUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a valid URL or attachment path.');

            return;
        }

        $trimmed = trim($value);

        // Allow local stored attachment paths without path traversal
        if (preg_match('#^/api/attachments/[A-Za-z0-9._-]+$#', $trimmed) === 1 && ! str_contains($trimmed, '..')) {
            return;
        }

        // Allow only explicit http:// or https:// URLs with a valid host
        $parts = parse_url($trimmed);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';

        if (
            in_array($scheme, ['http', 'https'], true)
            && ! empty($parts['host'])
            && filter_var($trimmed, FILTER_VALIDATE_URL) !== false
        ) {
            return;
        }

        $fail('The :attribute must start with https://, http://, or /api/attachments/.');
    }
}
