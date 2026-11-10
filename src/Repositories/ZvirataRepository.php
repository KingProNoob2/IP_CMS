<?php

namespace App\Repositories;

use App\Database;
use PDO;

class ZvirataRepository {
    private PDO $db;

    private const ALLOWED_STAV = ['available', 'reserved', 'sold'];
    private const ALLOWED_SORT = ['price', 'datum_pridani'];
    private const ALLOWED_ORDER = ['ASC', 'DESC'];

    /**
     * @param PDO|null $db
     */
    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * @param string|null $stav
     * @param string|null $sort
     * @param string|null $order
     * @return array<int, array<string, mixed>>
     */
    public function findAll(?string $stav = null, ?string $sort = null, ?string $order = null): array {
        $sql = "SELECT * FROM `zvirata`";
        $params = [];

        if ($stav !== null && in_array(strtolower($stav), self::ALLOWED_STAV, true)) {
            $sql .= " WHERE `stav` = :stav";
            $params['stav'] = strtolower($stav);
        }

        // Whitelist order by & direction - never interpolate unchecked strings
        $sortCol = 'datum_pridani';
        if ($sort !== null && in_array(strtolower($sort), self::ALLOWED_SORT, true)) {
            $sortCol = strtolower($sort);
        }

        $orderDir = 'DESC';
        if ($order !== null && in_array(strtoupper($order), self::ALLOWED_ORDER, true)) {
            $orderDir = strtoupper($order);
        }

        $sql .= " ORDER BY `{$sortCol}` {$orderDir}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map([$this, 'formatRow'], $rows);
    }

    /**
     * @param string $uid
     * @return array<string, mixed>|null
     */
    public function findByUid(string $uid): ?array {
        $stmt = $this->db->prepare("SELECT * FROM `zvirata` WHERE `uid` = :uid LIMIT 1");
        $stmt->execute(['uid' => $uid]);
        $row = $stmt->fetch();
        return $row ? $this->formatRow($row) : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>|null
     */
    public function create(array $data): ?array {
        $sql = "INSERT INTO `zvirata` (`uid`, `name`, `content`, `price`, `image`, `datum_pridani`, `stav`)
                VALUES (:uid, :name, :content, :price, :image, :datum_pridani, :stav)";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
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

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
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
     * @param string $uid
     * @return bool
     */
    public function delete(string $uid): bool {
        $stmt = $this->db->prepare("DELETE FROM `zvirata` WHERE `uid` = :uid");
        $stmt->execute(['uid' => $uid]);
        return $stmt->rowCount() > 0;
    }

    /**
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
