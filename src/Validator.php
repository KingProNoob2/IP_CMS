<?php

namespace App;

class Validator {
    /**
     * @var array<string, string>
     */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param bool $isUpdate
     * @return bool
     */
    public function validateNovinky(array $data, bool $isUpdate = false): bool {
        $this->errors = [];

        // Title
        if (!isset($data['Title']) || !is_string($data['Title']) || trim($data['Title']) === '') {
            $this->errors['Title'] = 'Title is required and cannot be empty.';
        }

        // Subtitle
        if (!isset($data['Subtitle']) || !is_string($data['Subtitle']) || trim($data['Subtitle']) === '') {
            $this->errors['Subtitle'] = 'Subtitle is required and cannot be empty.';
        }

        // Content
        if (!isset($data['Content']) || !is_string($data['Content']) || trim($data['Content']) === '') {
            $this->errors['Content'] = 'Content is required and cannot be empty.';
        }

        // Přílohy (optional, array of strings or null)
        $prilohy = $data['Přílohy'] ?? ($data['prilohy'] ?? null);
        if ($prilohy !== null) {
            if (!is_array($prilohy)) {
                $this->errors['Přílohy'] = 'Přílohy must be an array of strings or null.';
            } else {
                foreach ($prilohy as $idx => $item) {
                    if (!is_string($item)) {
                        $this->errors['Přílohy'] = "Přílohy item at index {$idx} must be a string.";
                        break;
                    }
                }
            }
        }

        return empty($this->errors);
    }

    /**
     * @param array<string, mixed> $data
     * @param bool $isUpdate
     * @return bool
     */
    public function validateZvirata(array $data, bool $isUpdate = false): bool {
        $this->errors = [];

        // Name
        if (!isset($data['Name']) || !is_string($data['Name']) || trim($data['Name']) === '') {
            $this->errors['Name'] = 'Name is required and cannot be empty.';
        }

        // Content
        if (!isset($data['Content']) || !is_string($data['Content']) || trim($data['Content']) === '') {
            $this->errors['Content'] = 'Content is required and cannot be empty.';
        }

        // Price
        if (!isset($data['Price']) || !is_numeric($data['Price']) || (float)$data['Price'] < 0) {
            $this->errors['Price'] = 'Price is required, must be numeric and non-negative.';
        }

        // Image (URL string ≤ 500 chars; required on create, optional on update if omitted)
        if (!$isUpdate || array_key_exists('Image', $data)) {
            if (!isset($data['Image']) || !is_string($data['Image']) || trim($data['Image']) === '') {
                $this->errors['Image'] = 'Image is required and must be a valid URL/string.';
            } elseif (mb_strlen($data['Image']) > 500) {
                $this->errors['Image'] = 'Image path/URL must not exceed 500 characters.';
            }
        }

        // Stav
        $allowedStav = ['available', 'reserved', 'sold'];
        if (!isset($data['Stav']) || !in_array($data['Stav'], $allowedStav, true)) {
            $this->errors['Stav'] = 'Stav is required and must be one of: ' . implode(', ', $allowedStav) . '.';
        }

        return empty($this->errors);
    }

    /**
     * @return array<string, string>
     */
    public function getErrors(): array {
        return $this->errors;
    }
}
