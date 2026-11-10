<?php

namespace App;

/**
 * Validator
 * 
 * Inspects incoming data before saving it to the database.
 * If anything is missing or incorrect, it collects clear error messages.
 */
class Validator {
    /**
     * Map of field names to error messages.
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * Validates data for creating or updating a Novinka (news).
     * 
     * @param array<string, mixed> $data Incoming JSON payload
     * @param bool $isUpdate True when updating existing record
     * @return bool True if all fields are valid, false otherwise
     */
    public function validateNovinky(array $data, bool $isUpdate = false): bool {
        $this->errors = [];

        // 1. Title is required and cannot be blank
        if (empty($data['Title']) || !is_string($data['Title']) || trim($data['Title']) === '') {
            $this->errors['Title'] = 'Title is required and cannot be empty.';
        }

        // 2. Subtitle is required and cannot be blank
        if (empty($data['Subtitle']) || !is_string($data['Subtitle']) || trim($data['Subtitle']) === '') {
            $this->errors['Subtitle'] = 'Subtitle is required and cannot be empty.';
        }

        // 3. Content is required and cannot be blank
        if (empty($data['Content']) || !is_string($data['Content']) || trim($data['Content']) === '') {
            $this->errors['Content'] = 'Content is required and cannot be empty.';
        }

        // 4. Přílohy (optional): must be a list of URL/path strings if provided
        $attachments = $data['Přílohy'] ?? ($data['prilohy'] ?? null);
        if ($attachments !== null) {
            if (!is_array($attachments)) {
                $this->errors['Přílohy'] = 'Přílohy must be a list (array) of strings.';
            } else {
                foreach ($attachments as $index => $item) {
                    if (!is_string($item)) {
                        $this->errors['Přílohy'] = "Attachment at index {$index} must be a text URL.";
                        break;
                    }
                }
            }
        }

        return empty($this->errors);
    }

    /**
     * Validates data for creating or updating an Animal (Zvire).
     * 
     * @param array<string, mixed> $data Incoming JSON payload
     * @param bool $isUpdate True when updating existing record
     * @return bool True if all fields are valid, false otherwise
     */
    public function validateZvirata(array $data, bool $isUpdate = false): bool {
        $this->errors = [];

        // 1. Name is required
        if (empty($data['Name']) || !is_string($data['Name']) || trim($data['Name']) === '') {
            $this->errors['Name'] = 'Name is required and cannot be empty.';
        }

        // 2. Content is required
        if (empty($data['Content']) || !is_string($data['Content']) || trim($data['Content']) === '') {
            $this->errors['Content'] = 'Content is required and cannot be empty.';
        }

        // 3. Price must be a valid non-negative number
        if (!isset($data['Price']) || !is_numeric($data['Price']) || (float)$data['Price'] < 0) {
            $this->errors['Price'] = 'Price is required and must be a positive number (or 0).';
        }

        // 4. Image URL (required on creation, max 500 characters)
        if (!$isUpdate || array_key_exists('Image', $data)) {
            if (empty($data['Image']) || !is_string($data['Image']) || trim($data['Image']) === '') {
                $this->errors['Image'] = 'Image URL is required.';
            } elseif (strlen($data['Image']) > 500) {
                $this->errors['Image'] = 'Image URL must be at most 500 characters.';
            }
        }

        // 5. Stav must be one of the three allowed values
        $validStatuses = ['available', 'reserved', 'sold'];
        if (empty($data['Stav']) || !in_array($data['Stav'], $validStatuses, true)) {
            $this->errors['Stav'] = 'Stav must be one of: available, reserved, sold.';
        }

        return empty($this->errors);
    }

    /**
     * Returns list of errors found during validation.
     * 
     * @return array<string, string>
     */
    public function getErrors(): array {
        return $this->errors;
    }
}
