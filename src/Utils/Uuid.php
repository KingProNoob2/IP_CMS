<?php

namespace App\Utils;

/**
 * Uuid
 * 
 * Generates unique 36-character identifiers (UUID v4).
 * Example: "c1a9c39e-4b62-4f10-9b6d-88b502476d01"
 * 
 * Why this is useful:
 * Instead of auto-incrementing numbers (1, 2, 3), UUIDs are random
 * and globally unique. Clients or servers can create IDs without conflicting.
 */
class Uuid {
    /**
     * Generates a random UUID version 4 string.
     * 
     * @return string 36-character UUID
     */
    public static function v4(): string {
        // 1. Generate 16 random cryptographic bytes
        $bytes = random_bytes(16);

        // 2. Set the 4 version bits to 0100 (UUID version 4)
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);

        // 3. Set the 2 variant bits to 10 (RFC 4122 variant)
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        // 4. Format as 8-4-4-4-12 hex characters
        $hex = bin2hex($bytes);
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }
}
