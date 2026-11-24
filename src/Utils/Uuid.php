<?php

namespace App\Utils;

class Uuid {
    /**
     * Generate an RFC 4122 compliant UUID version 4.
     */
    public static function v4(): string {
        $bytes = random_bytes(16);
        // Set version to 0100 (UUID v4)
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        // Set bits 6-7 to 10 (RFC 4122 variant)
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Check if a string matches UUID format.
     */
    public static function isValid(string $uuid): bool {
        return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid);
    }
}
