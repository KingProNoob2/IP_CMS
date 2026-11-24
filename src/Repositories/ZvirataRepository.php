<?php

namespace App\Repositories;

use App\Database;
use PDO;

/**
 * ZvirataRepository
 * 
 * Handles reading from and writing to the `zvirata` MySQL table.
 * Supports filtering by status and sorting by price or date.
 */
class ZvirataRepository {
    private PDO $db;

    // Strict whitelists: never allow arbitrary user strings in SQL ORDER BY
    private const ALLOWED_STATUSES = ['available', 'reserved', 'sold'];
    private const ALLOWED_SORT_COLUMNS = ['price', 'datum_pridani'];
    private const ALLOWED_DIRECTIONS = ['ASC', 'DESC'];

    /**
     * @param PDO|null $db Optional database connection
     */
    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Lists animals with optional filtering and sorting.
     * 
     * @param string|null $stav Filter by status: "available", "reserved", "sold"
     * @param string|null $sortBy Column to sort by: "price" or "datum_pridani"
     * @param string|null $direction "asc" (low to high) or "desc" (high to low)
     * @return array<int, array<string, mixed>> List of animals
     */
    public function findAll(?string $stav = null, ?string $sortBy = null, ?string $direction = null): array {
        $sql = "SELECT * FROM `zvirata`";
        $parameters = [];

        // 1. Optional status filter
        if ($stav !== null && in_array(strtolower($stav), self::ALLOWED_STATUSES, true)) {
            $sql .= " WHERE `stav` = :stav";
            $parameters['stav'] = strtolower($stav);
        }

        // 2. Sorting column (defaults to newest first)
        $column = 'datum_pridani';
        if ($sortBy !== null && in_array(strtolower($sortBy), self::ALLOWED_SORT_COLUMNS, true)) {
            $column = strtolower($sortBy);
        }

        // 3. Sorting order (defaults to DESC)
        $order = 'DESC';
        if ($direction !== null && in_array(strtoupper($direction), self::ALLOWED_DIRECTIONS, true)) {
            $order = strtoupper($direction);
        }

        $sql .= " ORDER BY `{$column}` {$order}";

        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        $rows = $statement->fetchAll();

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->formatRow($row);
        }
        return $results;
    }

    /**
     * Finds a single animal by UID.
     * 
     * @param string $uid The 36-character UUID
     * @return array<string, mixed>|null The animal data or null
     */
    public function findByUid(string $uid): ?array {
        $statement = $this->db->prepare("SELECT * FROM `zvirata` WHERE `uid` = :uid LIMIT 1");
        $statement->execute(['uid' => $uid]);

        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        return $this->formatRow($row);
    }

    /**
     * Creates a new animal listing.
     * 
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function create(array $data): ?array {
        $sql = "INSERT INTO `zvirata` (`uid`, `name`, `content`, `price`, `image`, `datum_pridani`, `stav`)
                VALUES (:uid, :name, :content, :price, :image, :datum_pridani, :stav)";

        $statement = $this->db->prepare($sql);
        $statement->execute([
            'uid'           => $data['uid'],
            'name'          => $data['name'],
            'content'       => $data['content'],
            'price'         => $data['price'],
            'image'         => $data['image'] ?? null,
            'datum_pridani' => $data['datum_pridani'],
            'stav'          => $data['stav'] ?? 'available',
        ]);

        return $this->findByUid($data['uid']);
    }

    /**
     * Updates an animal record.
     * 
     * @param string $uid
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function update(string $uid, array $data): ?array {
        if (!$this->findByUid($uid)) {
            return null;
        }

        $sql = "UPDATE `zvirata`
                SET `name` = :name,
                    `content` = :content,
                    `price` = :price,
                    `image` = :image,
                    `stav` = :stav
                WHERE `uid` = :uid";

        $statement = $this->db->prepare($sql);
        $statement->execute([
            'uid'     => $uid,
            'name'    => $data['name'],
            'content' => $data['content'],
            'price'   => $data['price'],
            'image'   => $data['image'] ?? null,
            'stav'    => $data['stav'],
        ]);

        return $this->findByUid($uid);
    }

    /**
     * Deletes an animal record by UID.
     * 
     * @param string $uid
     * @return bool
     */
    public function delete(string $uid): bool {
        $statement = $this->db->prepare("DELETE FROM `zvirata` WHERE `uid` = :uid");
        $statement->execute(['uid' => $uid]);
        return $statement->rowCount() > 0;
    }

    /**
     * Formats animal row: casts price to a float number for JSON output.
     * 
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array {
        return [
            'uid'           => $row['uid'],
            'name'          => $row['name'],
            'content'       => $row['content'],
            'price'         => (float) $row['price'],
            'image'         => $row['image'],
            'datum_pridani' => $row['datum_pridani'],
            'stav'          => $row['stav'],
        ];
    }
}
