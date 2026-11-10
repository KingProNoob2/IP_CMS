<?php

namespace App\Repositories;

use App\Database;
use PDO;

class NovinkyRepository {
    private PDO $db;

    /**
     * @param PDO|null $db
     */
    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAll(): array {
        $stmt = $this->db->query("SELECT * FROM `novinky` ORDER BY `timestamp` DESC");
        $rows = $stmt->fetchAll();
        return array_map([$this, 'formatRow'], $rows);
    }

    /**
     * @param string $uid
     * @return array<string, mixed>|null
     */
    public function findByUid(string $uid): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `novinky` WHERE `uid` = :uid LIMIT 1");
        $stmt->execute(['uid' => $uid]);
        $row = $stmt->fetch();
        return $row ? $this->formatRow($row) : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function create(array $data): ?array {
        $sql = "INSERT INTO `novinky` (`uid`, `title`, `subtitle`, `content`, `prilohy`, `timestamp`)
                VALUES (:uid, :title, :subtitle, :content, :prilohy, :timestamp)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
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
     * @param string $uid
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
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

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'uid'      => $uid,
            'title'    => $data['title'],
            'subtitle' => $data['subtitle'],
            'content'  => $data['content'],
            'prilohy'  => isset($data['prilohy']) ? json_encode($data['prilohy'], JSON_UNESCAPED_UNICODE) : null,
        ]);

        return $this->findByUid($uid);
    }

    /**
     * @param string $uid
     * @return bool
     */
    public function delete(string $uid): bool {
        $stmt = $this->db->prepare("DELETE FROM `novinky` WHERE `uid` = :uid");
        $stmt->execute(['uid' => $uid]);
        return $stmt->rowCount() > 0;
    }

    /**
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
