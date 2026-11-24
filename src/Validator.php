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

        // 1. Title is required, cannot be blank, max 255 characters
        if (!isset($data['Title']) || !is_string($data['Title']) || trim($data['Title']) === '') {
            $this->errors['Title'] = 'Title is required and cannot be empty.';
        } elseif (mb_strlen(trim($data['Title'])) > 255) {
            $this->errors['Title'] = 'Title must not exceed 255 characters.';
        }

        // 2. Subtitle is required, cannot be blank, max 255 characters
        if (!isset($data['Subtitle']) || !is_string($data['Subtitle']) || trim($data['Subtitle']) === '') {
            $this->errors['Subtitle'] = 'Subtitle is required and cannot be empty.';
        } elseif (mb_strlen(trim($data['Subtitle'])) > 255) {
            $this->errors['Subtitle'] = 'Subtitle must not exceed 255 characters.';
        }

        // 3. Content is required and cannot be blank
        if (!isset($data['Content']) || !is_string($data['Content']) || trim($data['Content']) === '') {
            $this->errors['Content'] = 'Content is required and cannot be empty.';
        }

        // 4. Přílohy (optional): must be a list of URL/path strings if provided
        $attachments = array_key_exists('Přílohy', $data)
            ? $data['Přílohy']
            : ($data['prilohy'] ?? null);

        if ($attachments !== null) {
            if (!is_array($attachments)) {
                $this->errors['Přílohy'] = 'Přílohy must be a list (array) of strings.';
            } else {
                foreach ($attachments as $index => $item) {
                    if (!is_string($item) || trim($item) === '') {
                        $this->errors['Přílohy'] = "Attachment at index {$index} must be a non-empty string.";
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

        // 1. Name is required, max 255 characters
        if (!isset($data['Name']) || !is_string($data['Name']) || trim($data['Name']) === '') {
            $this->errors['Name'] = 'Name is required and cannot be empty.';
        } elseif (mb_strlen(trim($data['Name'])) > 255) {
            $this->errors['Name'] = 'Name must not exceed 255 characters.';
        }

        // 2. Content is required
        if (!isset($data['Content']) || !is_string($data['Content']) || trim($data['Content']) === '') {
            $this->errors['Content'] = 'Content is required and cannot be empty.';
        }

        // 3. Price must be a valid non-negative number within DECIMAL(10,2) range
        if (!isset($data['Price']) || !is_numeric($data['Price'])) {
            $this->errors['Price'] = 'Price is required and must be a valid number.';
        } else {
            $price = (float) $data['Price'];
            if (!is_finite($price) || $price < 0 || $price > 99999999.99) {
                $this->errors['Price'] = 'Price must be between 0 and 99,999,999.99.';
            }
        }

        // 4. Image URL (required on creation, max 500 characters)
        if (!$isUpdate || array_key_exists('Image', $data)) {
            if (!isset($data['Image']) || !is_string($data['Image']) || trim($data['Image']) === '') {
                $this->errors['Image'] = 'Image URL is required.';
            } elseif (mb_strlen(trim($data['Image'])) > 500) {
                $this->errors['Image'] = 'Image URL must be at most 500 characters.';
            }
        }

        // 5. Stav must be one of the three allowed values
        $validStatuses = ['available', 'reserved', 'sold'];
        if (!isset($data['Stav']) || !in_array($data['Stav'], $validStatuses, true)) {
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
