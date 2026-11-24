<?php

namespace App\Repositories;

use App\Database;
use PDO;

/**
 * NovinkyRepository
 * 
 * Handles reading from and writing to the `novinky` MySQL table.
 * All database operations use prepared statements to prevent SQL injection.
 */
class NovinkyRepository {
    private PDO $db;

    /**
     * @param PDO|null $db Optional database connection (defaults to Database::getConnection())
     */
    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Returns all news articles, newest first.
     * 
     * @return array<int, array<string, mixed>> List of articles
     */
    public function findAll(): array {
        $query = "SELECT * FROM `novinky` ORDER BY `timestamp` DESC";
        $statement = $this->db->query($query);
        $rows = $statement->fetchAll();

        // Convert the raw database rows into clean PHP arrays
        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->formatRow($row);
        }
        return $results;
    }

    /**
     * Finds a single news article by its unique UID.
     * 
     * @param string $uid The 36-character UUID
     * @return array<string, mixed>|null The article data or null if not found
     */
    public function findByUid(string $uid): ?array {
        $query = "SELECT * FROM `novinky` WHERE `uid` = :uid LIMIT 1";
        $statement = $this->db->prepare($query);
        $statement->execute(['uid' => $uid]);

        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        return $this->formatRow($row);
    }

    /**
     * Creates a new news record in the database.
     * 
     * @param array<string, mixed> $data Article details (uid, title, subtitle, content, prilohy, timestamp)
     * @return array<string, mixed>|null The newly created record
     */
    public function create(array $data): ?array {
        $sql = "INSERT INTO `novinky` (`uid`, `title`, `subtitle`, `content`, `prilohy`, `timestamp`)
                VALUES (:uid, :title, :subtitle, :content, :prilohy, :timestamp)";

        $statement = $this->db->prepare($sql);
        $statement->execute([
            'uid'       => $data['uid'],
            'title'     => $data['title'],
            'subtitle'  => $data['subtitle'],
            'content'   => $data['content'],
            'prilohy'   => isset($data['prilohy']) ? json_encode($data['prilohy'], JSON_UNESCAPED_UNICODE) : null,
            'timestamp' => $data['timestamp'],
        ]);

        return $this->findByUid($data['uid']);
    }

    /**
     * Updates an existing news record.
     * 
     * @param string $uid The UID of the record to update
     * @param array<string, mixed> $data Updated details
     * @return array<string, mixed>|null The updated record or null if not found
     */
    public function update(string $uid, array $data): ?array {
        if (!$this->findByUid($uid)) {
            return null;
        }

        $sql = "UPDATE `novinky`
                SET `title` = :title,
                    `subtitle` = :subtitle,
                    `content` = :content,
                    `prilohy` = :prilohy
                WHERE `uid` = :uid";

        $statement = $this->db->prepare($sql);
        $statement->execute([
            'uid'      => $uid,
            'title'    => $data['title'],
            'subtitle' => $data['subtitle'],
            'content'  => $data['content'],
            'prilohy'  => isset($data['prilohy']) ? json_encode($data['prilohy'], JSON_UNESCAPED_UNICODE) : null,
        ]);

        return $this->findByUid($uid);
    }

    /**
     * Deletes a news record by UID.
     * 
     * @param string $uid The UID of the article to delete
     * @return bool True if deleted, false if record did not exist
     */
    public function delete(string $uid): bool {
        $statement = $this->db->prepare("DELETE FROM `novinky` WHERE `uid` = :uid");
        $statement->execute(['uid' => $uid]);
        return $statement->rowCount() > 0;
    }

    /**
     * Helper to decode JSON columns (prilohy) into real PHP arrays.
     * 
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row): array {
        return [
            'uid'       => $row['uid'],
            'title'     => $row['title'],
            'subtitle'  => $row['subtitle'],
            'content'   => $row['content'],
            'prilohy'   => $row['prilohy'] !== null ? json_decode($row['prilohy'], true) : null,
            'timestamp' => $row['timestamp'],
        ];
    }
}
